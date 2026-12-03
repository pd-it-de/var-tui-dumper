<?php

namespace PdIt\VarTuiDumperBundle;

use PdIt\VarTuiDumperBundle\DependencyInjection\RegisterTuiCommandPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class VarTuiDumperBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new RegisterTuiCommandPass(), priority: 100);
    }
}
