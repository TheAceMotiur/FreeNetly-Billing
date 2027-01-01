<?php
if (($_GET['k'] ?? '') !== 'diag-9f3a2b') { http_response_code(404); exit; }
header('Content-Type: text/plain; charset=utf-8');
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo "=== Plan.php ===\n";
echo file_get_contents(__DIR__.'/../app/Models/Plan.php');
echo "\n=== tables ===\n";
echo implode("\n", Illuminate\Support\Facades\Schema::getTableListing());
echo "\n=== migrations ===\n";
echo implode("\n", Illuminate\Support\Facades\DB::table('migrations')->orderBy('id')->pluck('migration')->all());
echo "\n=== settings token ===\n";
echo 'update='.(Illuminate\Support\Facades\DB::table('settings')->where('key','update_token')->value('value') !== null ? 'yes' : 'no');
echo ' deploy='.(Illuminate\Support\Facades\DB::table('settings')->where('key','deploy_token')->value('value') !== null ? 'yes' : 'no');
echo "\n";
