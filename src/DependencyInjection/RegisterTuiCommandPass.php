<?php

namespace PdIt\VarTuiDumperBundle\DependencyInjection;

use PdIt\VarTuiDumperBundle\Command\TuiDumperCommand;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\VarDumper\Command\ServerDumpCommand;

/** @internal */
final class RegisterTuiCommandPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        // DebugBundle substitutes a placeholder command for non-TCP destinations.
        if (!$container->hasDefinition('var_dumper.command.server_dump')
            || ServerDumpCommand::class !== $container->getDefinition('var_dumper.command.server_dump')->getClass()
        ) {
            return;
        }

        $container->register(TuiDumperCommand::class, TuiDumperCommand::class)
            ->setArguments([new Reference('var_dumper.dump_server')])
            ->addTag('console.command');
    }
}
