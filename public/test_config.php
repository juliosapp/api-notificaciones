<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "Config role: " . config('keycloak.required_role') . "\n";
echo "Env role: " . env('KEYCLOAK_REQUIRED_ROLE') . "\n";
echo "Server role: " . ($_SERVER['KEYCLOAK_REQUIRED_ROLE'] ?? 'NOT SET') . "\n";
