<?php

use PdIt\VarTuiDumperBundle\Tests\Fixture\TestKernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;

require dirname(__DIR__, 2).'/vendor/autoload.php';

exit(new Application(new TestKernel('tcp', false))->run());
