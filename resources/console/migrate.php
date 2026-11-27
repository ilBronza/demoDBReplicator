<?php

use IlBronza\DemoDBReplicator\MySqlClient;
use Illuminate\Contracts\Console\Kernel;

// Run in the test deployment and verify its write connection before migrating.
require getcwd() . '/vendor/autoload.php';
require_once __DIR__ . '/../../src/MySqlClient.php';
$app = require getcwd() . '/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

if ((new MySqlClient)->databaseIdentity($argv[1]) !== $argv[2]) {
    fwrite(STDERR, "Staging migrations point to a different database.\n");
    exit(1);
}

exit($kernel->call('migrate', [
    '--database' => $argv[1],
    '--force' => true,
], new Symfony\Component\Console\Output\ConsoleOutput));
