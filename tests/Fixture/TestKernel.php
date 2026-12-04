<?php

namespace PdIt\VarTuiDumperBundle\Tests\Fixture;

use PdIt\VarTuiDumperBundle\VarTuiDumperBundle;
use Symfony\Bundle\DebugBundle\DebugBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;

final class TestKernel extends Kernel
{
    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new VarTuiDumperBundle();
        if ('disabled' !== $this->getEnvironment()) {
            yield new DebugBundle();
        }
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(function (ContainerBuilder $container): void {
            $container->loadFromExtension('framework', ['secret' => 'fixture']);
            if ('disabled' !== $this->getEnvironment()) {
                $container->loadFromExtension('debug', ['dump_destination' => match ($this->getEnvironment()) {
                    'tcp' => 'tcp://%env(VAR_DUMPER_SERVER)%',
                    'stream' => 'php://stderr',
                    default => null,
                }]);
            }
        });
    }

    public function getCacheDir(): string
    {
        return (getenv('VAR_TUI_TEST_CACHE_DIR') ?: __DIR__.'/../var/cache').'/'.$this->getEnvironment();
    }

    public function getLogDir(): string
    {
        return __DIR__.'/../var/log';
    }
}
