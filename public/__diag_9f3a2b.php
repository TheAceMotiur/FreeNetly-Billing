<?php
if (($_GET['k'] ?? '') !== 'diag-9f3a2b') { http_response_code(404); exit; }
header('Content-Type: text/plain; charset=utf-8');
foreach ([__DIR__.'/../storage/logs/laravel.log', __DIR__.'/storage/logs/laravel.log'] as $f) {
    if (is_file($f)) {
        $size = filesize($f);
        echo "=== $f ===\n";
        echo file_get_contents($f, false, null, max(0, $size - 9000));
        exit;
    }
}
echo 'no log';
