<?php

use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Server\Connection;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$host = getenv('VAR_DUMPER_SERVER');
$connection = new Connection('tcp://'.$host);
$cloner = new VarCloner();
foreach (array_slice($argv ?? [], 1) as $value) {
    if (!$connection->write($cloner->cloneVar($value))) {
        fwrite(\STDERR, sprintf("Could not send dump %s to %s.\n", $value, $host));
        exit(1);
    }
}
