<?php
if (($_GET['k'] ?? '') !== 'diag-9f3a2b') { http_response_code(404); exit; }
header('Content-Type: text/plain; charset=utf-8');
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$root = __DIR__.'/..';
echo 'env_file='.(is_file($root.'/.env') ? 'yes' : 'no')."\n";
echo 'config_token='.(config('billing.update_token') !== '' ? 'yes' : 'no')."\n";
echo 'deploy_token='.(config('billing.deploy_token') !== '' ? 'yes' : 'no')."\n";
if (is_file($root.'/.env')) {
    $keys = [];
    foreach (file($root.'/.env') as $line) {
        if (preg_match('/^\s*([A-Z0-9_]+)\s*=/', $line, $m)) { $keys[] = $m[1]; }
    }
    echo 'env_keys='.implode(',', $keys)."\n";
}
try {
    if (is_file($root.'/vendor.zip')) {
        $zip = new ZipArchive();
        if ($zip->open($root.'/vendor.zip') === true) {
            $zip->extractTo($root);
            $zip->close();
            @unlink($root.'/vendor.zip');
            echo "vendor=unpacked\n";
        } else {
            echo "vendor=open_failed\n";
        }
    } else {
        echo "vendor=no_zip\n";
    }
    Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
    echo "=== migrate ===\n".Illuminate\Support\Facades\Artisan::output();
    Illuminate\Support\Facades\Artisan::call('optimize:clear');
    echo "=== clear ===\n".Illuminate\Support\Facades\Artisan::output();
} catch (Throwable $e) {
    echo 'ERROR: '.$e->getMessage()."\n";
}
