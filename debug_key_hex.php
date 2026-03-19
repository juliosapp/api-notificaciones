<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\FcmProject;

$project = FcmProject::where('project_id', 'agesol')->first();
if (!$project) {
    die("Project not found\n");
}

$key = $project->service_account_json['private_key'] ?? null;
if (!$key) {
    die("Key not found in JSON\n");
}

echo "Key Hex Header: " . bin2hex(substr($key, 0, 40)) . "\n";
echo "First 40 chars: " . substr($key, 0, 40) . "\n";
echo "Is Valid: " . (openssl_pkey_get_private($key) ? "YES" : "NO") . "\n";
echo "SSL Error: " . openssl_error_string() . "\n";
