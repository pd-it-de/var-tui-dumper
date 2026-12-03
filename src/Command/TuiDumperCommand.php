<?php

namespace PdIt\VarTuiDumperBundle\Command;

use PdIt\VarTuiDumperBundle\Tui\TuiDumpSession;
use PdIt\VarTuiDumperBundle\Tui\TuiDumpWidget;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\VarDumper\Server\DumpServer;

#[AsCommand(name: 'server:tui-dump', description: 'Start a dump server that displays dumps in an interactive terminal')]
final class TuiDumperCommand extends Command
{
    public function __construct(private readonly DumpServer $server)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('limit', 'l', InputOption::VALUE_REQUIRED, 'Maximum number of dumps to keep', TuiDumpWidget::DEFAULT_LIMIT)
            ->addOption('fifo', 'f', InputOption::VALUE_REQUIRED, 'Drop the oldest dump when full (on/off, 1/0, true/false)', 'off');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $limit = filter_var($input->getOption('limit'), \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (false === $limit) {
            $io->getErrorStyle()->error('The --limit option must be a positive integer.');

            return self::INVALID;
        }

        $fifoOption = $input->getOption('fifo');
        $fifo = match (\is_string($fifoOption) ? strtolower(trim($fifoOption)) : null) {
            'on', '1', 'true' => true,
            'off', '0', 'false' => false,
            default => null,
        };
        if (null === $fifo) {
            $io->getErrorStyle()->error('The --fifo option must be on, off, 1, 0, true, or false.');

            return self::INVALID;
        }

        if (!$input->isInteractive() || !stream_isatty(\STDIN) || !stream_isatty(\STDOUT)) {
            $io->getErrorStyle()->error('An interactive terminal is required. Run server:tui-dump directly in a terminal.');

            return self::FAILURE;
        }

        new TuiDumpSession()->run($this->server->getHost(), $limit, $fifo);

        return self::SUCCESS;
    }
}
