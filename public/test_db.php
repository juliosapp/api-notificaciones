<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "Default Connection: " . config('database.default') . "\n";
echo "Database: " . config('database.connections.sqlsrv.database') . "\n";
echo "DB_DATABASE Env: " . env('DB_DATABASE') . "\n";
echo "Server DB_DATABASE: " . ($_SERVER['DB_DATABASE'] ?? 'NOT SET') . "\n";
