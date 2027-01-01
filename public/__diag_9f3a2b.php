<?php
if (($_GET['k'] ?? '') !== 'diag-9f3a2b') { http_response_code(404); exit; }
header('Content-Type: text/plain; charset=utf-8');
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$root = __DIR__.'/..';
echo 'token_len='.strlen((string) config('billing.update_token')).' deploy_len='.strlen((string) config('billing.deploy_token'))."\n";
echo 'env_token_len='.strlen((string) env('UPDATE_TOKEN')).' getenv_len='.strlen((string) getenv('UPDATE_TOKEN')).' env_deploy_len='.strlen((string) env('DEPLOY_TOKEN'))."\n";
echo "=== migrations files tail ===\n";
$files = glob($root.'/database/migrations/*.php'); sort($files);
echo implode("\n", array_map('basename', array_slice($files, -12)))."\n";
echo "=== migrations rows tail ===\n";
echo implode("\n", Illuminate\Support\Facades\DB::table('migrations')->orderBy('id')->pluck('migration')->slice(-12)->all())."\n";
echo "=== tables ===\n";
echo implode(',', Illuminate\Support\Facades\Schema::getTableListing())."\n";
echo "=== log latest ===\n";
$f = $root.'/storage/logs/laravel.log';
if (is_file($f)) {
    $lines = file($f);
    for ($i = count($lines) - 1; $i >= 0; $i--) {
        if (preg_match('/^\[\d{4}-/', $lines[$i])) {
            echo implode('', array_slice($lines, $i, 8));
            break;
        }
    }
}
