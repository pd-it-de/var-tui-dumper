<?php

/*
 * Adapted from the Symfony VarDumper TUI contribution.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace PdIt\VarTuiDumperBundle\Tests;

use PdIt\VarTuiDumperBundle\Tui\TuiDumpNode;
use PdIt\VarTuiDumperBundle\Tui\TuiDumpRenderer;
use PdIt\VarTuiDumperBundle\Tui\TuiDumpWidget;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Tui\Ansi\AnsiUtils;
use Symfony\Component\Tui\Input\Key;
use Symfony\Component\Tui\Render\RenderContext;
use Symfony\Component\VarDumper\Cloner\VarCloner;

class TuiDumpWidgetTest extends TestCase
{
    public function testAppendingPreservesSelectionAndExpandedNodes(): void
    {
        $renderer = new TuiDumpRenderer();
        $cloner = new VarCloner();
        $widget = new TuiDumpWidget();
        $context = new RenderContext(80, 12);
        $help = 'Up/Down navigate  Left/Right collapse/expand  ? help  q quit';
        $this->assertSame([$help, 'Waiting for dumps...'], \array_slice($widget->render($context), 0, 2));
        $this->assertSame('0/25 logs - change limit with l | FIFO: off', $widget->render($context)[11]);
        $widget->append($renderer->render($cloner->cloneVar(['nested' => ['hidden' => 42]])));

        $this->assertSame($help, $widget->render($context)[0]);
        $this->assertStringNotContainsString('Waiting for dumps...', $this->render($widget, $context));
        $this->assertStringNotContainsString('nested', $this->render($widget, $context));

        $widget->navigate(Key::RIGHT, 80, 12);
        $this->assertStringContainsString('► "nested"', $this->render($widget, $context));
        $this->assertStringNotContainsString('hidden', $this->render($widget, $context));

        $widget->navigate(Key::DOWN, 80, 12);
        $widget->navigate(Key::RIGHT, 80, 12);
        $before = $this->render($widget, $context);
        $this->assertStringContainsString('*   ▼ "nested"', $before);
        $this->assertStringContainsString('"hidden" => 42', $before);

        $widget->append($renderer->render($cloner->cloneVar('new dump')));
        $after = $this->render($widget, $context);
        $this->assertStringStartsWith(rtrim(explode('1/25 logs', $before)[0])."\n", $after);
        $this->assertStringContainsString('new dump', $after);

        $widget->navigate(Key::LEFT, 80, 12);
        $after = $this->render($widget, $context);
        $this->assertStringContainsString('*   ► "nested"', $after);
        $this->assertStringNotContainsString('hidden', $after);

        $widget->navigate(Key::RIGHT, 80, 12);
        $widget->navigate(Key::RIGHT, 80, 12);
        $widget->navigate(Key::shift(Key::LEFT), 80, 12);
        $this->assertStringContainsString('* ►', $this->render($widget, $context));
        $this->assertStringNotContainsString('nested', $this->render($widget, $context));

        $widget->navigate(Key::RIGHT, 80, 12);
        $this->assertStringContainsString('► "nested"', $this->render($widget, $context));
        $this->assertStringNotContainsString('hidden', $this->render($widget, $context));
    }

    public function testPageNavigationUsesViewportHeightAndClampsAtBoundaries(): void
    {
        $widget = new TuiDumpWidget();
        foreach (range(0, 9) as $row) {
            $widget->append(new TuiDumpNode('row '.$row));
        }

        $context = new RenderContext(80, 6);
        $widget->navigate(Key::PAGE_DOWN, 80, 6);
        $this->assertStringContainsString('*   row 3', $this->render($widget, $context));
        $this->assertStringContainsString('row 6', $this->render($widget, $context));

        $context = new RenderContext(80, 9);
        $widget->navigate(Key::PAGE_DOWN, 80, 9);
        $widget->navigate(Key::PAGE_DOWN, 80, 9);
        $this->assertStringContainsString('*   row 9', $this->render($widget, $context));
        $widget->navigate(Key::PAGE_UP, 80, 9);
        $this->assertStringContainsString('*   row 3', $this->render($widget, $context));
        $widget->navigate(Key::PAGE_UP, 80, 9);
        $this->assertStringContainsString('*   row 0', $this->render($widget, $context));
    }

    public function testToggleNavigationCopyAndHelpPreserveSelection(): void
    {
        $widget = new TuiDumpWidget();
        $renderer = new TuiDumpRenderer();
        $cloner = new VarCloner();
        $value = "two lines\nwithout dump formatting";
        $widget->append($renderer->render($cloner->cloneVar([
            'scalar' => $value,
            'first' => [42],
            'second' => [false],
        ])));
        $context = new RenderContext(80, 12);

        $widget->navigate(Key::RIGHT, 80, 12);
        $widget->navigate(Key::DOWN, 80, 12);
        $this->assertSame($value, $widget->getSelectedCopyText());
        $before = $this->render($widget, $context);
        $widget->showCopyPreview($value);
        $this->assertStringContainsString($value, $this->render($widget, $context));
        $this->assertStringNotContainsString('"scalar"', $this->render($widget, $context));
        $this->assertTrue($widget->closeCopyPreview());
        $this->assertSame($before, $this->render($widget, $context));

        $widget->navigate(Key::shift(Key::DOWN), 80, 12);
        $this->assertStringContainsString('*   ► "first"', $this->render($widget, $context));
        $this->assertNull($widget->getSelectedCopyText());

        $widget->navigate(Key::shift(Key::DOWN), 80, 12);
        $this->assertStringContainsString('*   ► "second"', $this->render($widget, $context));
        $widget->navigate(Key::shift(Key::UP), 80, 12);

        $before = $this->render($widget, $context);
        $widget->toggleHelp();
        $this->assertStringContainsString('Shift+Up/Down', $this->render($widget, $context));
        $this->assertStringContainsString('Return           Toggle the selected branch', $this->render($widget, $context));
        $this->assertStringContainsString('PgUp/PgDn', $this->render($widget, $context));
        $this->assertStringNotContainsString('"first"', $this->render($widget, $context));
        $widget->navigate(Key::DOWN, 80, 12);
        $widget->toggleHelp();
        $this->assertSame($before, $this->render($widget, $context));

        $widget->navigate(Key::ENTER, 80, 12);
        $this->assertStringContainsString('*   ▼ "first"', $this->render($widget, $context));
        $widget->navigate(Key::ENTER, 80, 12);
        $this->assertSame($before, $this->render($widget, $context));

        $widget->navigate(Key::shift(Key::RIGHT), 80, 12);
        $expanded = $this->render($widget, $context);
        $this->assertStringContainsString('*   ▼ "second"', $expanded);
        $this->assertStringContainsString('false', $expanded);
        $widget->navigate(Key::shift(Key::RIGHT), 80, 12);
        $this->assertSame($expanded, $this->render($widget, $context));
    }

    public function testChangingLimitTrimsDumpsAndAllowsNewOnesWhenRaised(): void
    {
        $widget = new TuiDumpWidget();
        $context = new RenderContext(100, 8);
        foreach (['first', 'second', 'third'] as $label) {
            $widget->append(new TuiDumpNode($label));
        }
        $widget->navigate(Key::PAGE_DOWN, 80, 8);

        $widget->openLimitInput();
        $this->assertStringContainsString('New limit', $widget->render($context)[7]);
        $widget->handleLimitInput("\x15");
        $widget->handleLimitInput('0');
        $widget->handleLimitInput("\r");
        $this->assertStringContainsString('Enter a positive integer', $widget->render($context)[7]);

        $widget->handleLimitInput("\x15");
        $widget->handleLimitInput('2');
        $widget->handleLimitInput("\r");
        $this->assertTrue($widget->isFull());
        $this->assertStringContainsString('*   second', $this->render($widget, $context));
        $this->assertStringNotContainsString('third', $this->render($widget, $context));
        $this->assertSame('2/2 logs - change limit with l | FIFO: off', $widget->render($context)[7]);
        $widget->showIgnoredDump('ignored first');
        $widget->showIgnoredDump('ignored latest');
        $this->assertStringNotContainsString('ignored first', $this->render($widget, $context));
        $this->assertStringContainsString("second\n  Limit exceeded. Press f for FIFO (drop oldest on new dumps). Ignored: ignored latest", $this->render($widget, $context));
        $this->assertStringContainsString("\033[1;33mLimit exceeded", $widget->render($context)[3]);

        $widget->openLimitInput();
        $widget->handleLimitInput("\x1b");
        $this->assertTrue($widget->isFull());

        $widget->openLimitInput();
        $widget->handleLimitInput("\x15");
        $widget->handleLimitInput('3');
        $widget->handleLimitInput("\r");
        $this->assertFalse($widget->isFull());
        $this->assertStringNotContainsString('Limit exceeded', $this->render($widget, $context));
        $widget->append(new TuiDumpNode('new dump'));
        $this->assertSame('3/3 logs - change limit with l | FIFO: off', $widget->render($context)[7]);
    }

    public function testFifoKeepsTheNewestDumpsAndPreservesSelection(): void
    {
        $widget = new TuiDumpWidget();
        $context = new RenderContext(100, 8);
        $widget->openLimitInput();
        $widget->handleLimitInput("\x15");
        $widget->handleLimitInput('2');
        $widget->handleLimitInput("\r");
        $oldest = new TuiDumpNode('oldest');
        $oldest->children = [new TuiDumpNode('child', 'child')];
        $oldest->expanded = true;
        $widget->append($oldest);
        $widget->append(new TuiDumpNode('second', 'second'));
        $widget->navigate(Key::DOWN, 100, 8);

        $this->assertSame('child', $widget->getSelectedCopyText());
        $this->assertFalse($widget->acceptsIncomingDump());
        $widget->showIgnoredDump('ignored');
        $widget->toggleFifo();
        $this->assertTrue($widget->acceptsIncomingDump());
        $this->assertStringNotContainsString('Limit exceeded', $this->render($widget, $context));

        $widget->append(new TuiDumpNode('third', 'third'));
        $this->assertSame('second', $widget->getSelectedCopyText());
        $this->assertStringNotContainsString('oldest', $this->render($widget, $context));
        $this->assertStringContainsString("*   second\n    third", $this->render($widget, $context));
        $this->assertStringContainsString('2/2 logs - change limit with l | FIFO: on', $this->render($widget, $context));

        $widget->navigate(Key::DOWN, 100, 8);
        $widget->append(new TuiDumpNode('fourth'));
        $this->assertSame('third', $widget->getSelectedCopyText());

        $widget->toggleFifo();
        $this->assertFalse($widget->acceptsIncomingDump());
        $widget->append(new TuiDumpNode('fifth'));
        $this->assertStringNotContainsString('fifth', $this->render($widget, $context));
        $this->assertStringContainsString('FIFO: off', $this->render($widget, $context));
    }

    private function render(TuiDumpWidget $widget, RenderContext $context): string
    {
        return AnsiUtils::stripAnsiCodes(implode("\n", $widget->render($context)));
    }
}
