<?php

/*
 * Adapted from the Symfony VarDumper TUI contribution.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace PdIt\VarTuiDumperBundle\Tui;

use PdIt\VarTuiDumperBundle\Server\TuiDumpServer;
use Symfony\Component\Tui\Ansi\AnsiUtils;
use Symfony\Component\Tui\Event\InputEvent;
use Symfony\Component\Tui\Input\Key;
use Symfony\Component\Tui\Input\Keybindings;
use Symfony\Component\Tui\Tui;
use Symfony\Component\Tui\Widget\Util\StringUtils;
use Symfony\Component\VarDumper\Cloner\Data;

/**
 * @author Peter Dietrich <pd@pd-it.de>
 *
 * @internal
 */
final class TuiDumpSession
{
    private int $count = 0;
    private TuiDumpWidget $widget;
    private ?TuiDumpRenderer $renderer = null;

    public function run(string $host, int $limit, bool $fifo): void
    {
        $this->count = 0;
        $this->widget = new TuiDumpWidget($limit, $fifo);
        $navigation = [
            Key::UP, Key::DOWN, Key::LEFT, Key::RIGHT, Key::ENTER, Key::PAGE_UP, Key::PAGE_DOWN,
            Key::shift(Key::UP), Key::shift(Key::DOWN), Key::shift(Key::LEFT), Key::shift(Key::RIGHT),
        ];
        $keys = new Keybindings([
            'quit' => ['q'],
            'interrupt' => [Key::ctrl('c')],
            'limit' => ['l'],
            'fifo' => ['f'],
            'help' => ['?'],
            'closeHelp' => [Key::ESCAPE],
            'copy' => ['c'],
        ] + array_combine($navigation, array_map(static fn (string $key): array => [$key], $navigation)));
        $tui = new Tui(keybindings: $keys);
        $tui->add($this->widget);
        $tui->addListener(function (InputEvent $event) use ($keys, $tui, $navigation): void {
            if (!$keys->matches($event->getData(), 'interrupt') && $this->widget->handleLimitInput($event->getData())) {
                $event->stopPropagation();
                $tui->requestRender();

                return;
            }

            if ($keys->matches($event->getData(), 'quit') || $keys->matches($event->getData(), 'interrupt')) {
                $event->stopPropagation();
                $tui->stop();

                return;
            }

            if ($keys->matches($event->getData(), 'limit')) {
                $event->stopPropagation();
                $this->widget->openLimitInput();
                $tui->requestRender();

                return;
            }

            if ($keys->matches($event->getData(), 'fifo')) {
                $event->stopPropagation();
                $this->widget->toggleFifo();
                $tui->requestRender();

                return;
            }

            if (($keys->matches($event->getData(), 'closeHelp') || $keys->matches($event->getData(), 'copy'))
                && $this->widget->closeCopyPreview()
            ) {
                $event->stopPropagation();
                $tui->requestRender();

                return;
            }

            if ($keys->matches($event->getData(), 'help')
                || '?' === $keys->getParser()->decodePrintable($event->getData())
                || ($this->widget->isHelpVisible() && $keys->matches($event->getData(), 'closeHelp'))
            ) {
                $event->stopPropagation();
                $this->widget->closeCopyPreview();
                $this->widget->toggleHelp();
                $tui->requestRender();

                return;
            }

            if ($keys->matches($event->getData(), 'copy')) {
                $event->stopPropagation();
                if (!$this->widget->isHelpVisible() && null !== $value = $this->widget->getSelectedCopyText()) {
                    $tui->getTerminal()->write("\033]52;c;".base64_encode($value)."\007");
                    $this->widget->showCopyPreview($value);
                    $tui->requestRender();
                }

                return;
            }

            foreach ($navigation as $key) {
                if ($keys->matches($event->getData(), $key)) {
                    $event->stopPropagation();
                    $terminal = $tui->getTerminal();
                    $this->widget->navigate($key, $terminal->getColumns(), $terminal->getRows());
                    $tui->requestRender();

                    return;
                }
            }
        });

        new TuiDumpServer()->run($host, function (Data $data, array $context) use ($tui): void {
            $this->append($data, $context);
            $tui->requestRender();
        }, static function () use ($tui): void {
            $terminal = $tui->getTerminal();
            // Use the alternate screen buffer to preserve the shell's contents.
            $terminal->write("\033[?1049h");
            try {
                $terminal->clearScreen();
                $tui->run();
            } finally {
                $terminal->write("\033[?1049l");
            }
        });
    }

    /** @param array<array-key, mixed> $context */
    private function append(Data $data, array $context): void
    {
        $this->renderer ??= new TuiDumpRenderer();
        $source = $context['source'] ?? [];
        if (\is_array($source) && isset($source['name'], $source['line']) && \is_string($source['name']) && \is_int($source['line'])) {
            $label = $source['name'].':'.$source['line'];
        } else {
            $cli = $context['cli'] ?? null;
            $request = $context['request'] ?? null;
            $label = (\is_array($cli) ? ($cli['command_line'] ?? null) : null)
                ?? (\is_array($request) ? ($request['uri'] ?? null) : null);
        }
        $title = \is_string($label) ? StringUtils::stripControlBytes(StringUtils::sanitizeUtf8(str_replace(["\r", "\n", "\t"], ' ', $label))) : '';
        if (!$this->widget->acceptsIncomingDump()) {
            if ('' === $title) {
                $title = AnsiUtils::stripAnsiCodes($this->renderer->render($data->withMaxDepth(0))->label);
            }
            $this->widget->showIgnoredDump($title);

            return;
        }

        $dump = $this->renderer->render($data);
        $dump->context = '#'.++$this->count;
        if ('' !== $title) {
            $dump->context .= ' '.$title;
        }
        $this->widget->append($dump);
    }
}
