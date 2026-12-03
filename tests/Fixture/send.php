<?php

use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\ServerDumper;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$sender = new ServerDumper('tcp://'.getenv('VAR_DUMPER_SERVER'));
$cloner = new VarCloner();
foreach (array_slice($argv ?? [], 1) as $value) {
    $sender->dump($cloner->cloneVar($value));
}
