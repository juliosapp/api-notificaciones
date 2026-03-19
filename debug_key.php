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

echo "Testing key from DB...\n";
$res = openssl_pkey_get_private($key);
if ($res) {
    echo "SUCCESS: Key is valid for OpenSSL\n";
} else {
    echo "FAILURE: OpenSSL error: " . openssl_error_string() . "\n";
    
    echo "Attempting to fix newlines...\n";
    $fixedKey = str_replace('\n', "\n", $key);
    $res2 = openssl_pkey_get_private($fixedKey);
    if ($res2) {
        echo "SUCCESS after fixing newlines!\n";
    } else {
        echo "STILL FAILURE: " . openssl_error_string() . "\n";
    }
}
