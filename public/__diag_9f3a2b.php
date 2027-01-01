<?php
if (($_GET['k'] ?? '') !== 'diag-9f3a2b') { http_response_code(404); exit; }
header('Content-Type: text/plain; charset=utf-8');
$f = __DIR__.'/../storage/logs/laravel.log';
if (!is_file($f)) { echo 'no log'; exit; }
$lines = file($f);
$n = count($lines);
for ($i = $n - 1; $i >= 0; $i--) {
    if (preg_match('/^\[\d{4}-/', $lines[$i])) {
        echo implode('', array_slice($lines, $i, min(30, $n - $i)));
        exit;
    }
}
echo 'no entries';
