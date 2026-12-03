<?php

namespace PdIt\VarTuiDumperBundle\Tests;

use PdIt\VarTuiDumperBundle\Tests\Fixture\TestKernel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;

final class CommandRegistrationTest extends TestCase
{
    #[DataProvider('configurations')]
    public function testCommandRegistration(string $environment, bool $hasTui, bool $hasCore): void
    {
        $kernel = new TestKernel($environment, false);
        try {
            $application = new Application($kernel);
            $commands = $application->all();
            self::assertSame($hasTui, isset($commands['server:tui-dump']));
            self::assertSame($hasCore, isset($commands['server:dump']));
            if ($hasTui) {
                self::assertSame('server:tui-dump', $application->find('ser:tui')->getName());
                self::assertSame('server:dump', $application->find('ser:du')->getName());
            }
        } finally {
            $kernel->shutdown();
        }
    }

    /** @return iterable<string, array{string, bool, bool}> */
    public static function configurations(): iterable
    {
        yield 'TCP server' => ['tcp', true, true];
        yield 'stream output' => ['stream', false, true];
        yield 'no destination' => ['none', false, true];
        yield 'DebugBundle disabled' => ['disabled', false, false];
    }
}
