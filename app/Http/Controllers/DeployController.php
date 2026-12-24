<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;
use Throwable;
use ZipArchive;

class DeployController extends Controller
{
    /**
     * Called by the GitHub Actions deploy workflow after the FTP upload.
     * Unpacks vendor.zip, runs pending database migrations and clears caches.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $expected = trim((string) config('billing.deploy_token'));
        $given = trim((string) ($request->header('X-Deploy-Token') ?? $request->input('token', '')));

        if ($expected === '' || $given === '' || ! hash_equals($expected, $given)) {
            abort(403, 'Invalid deploy token.');
        }

        try {
            $steps = [];
            $steps['vendor'] = $this->unpackVendor();

            Artisan::call('migrate', ['--force' => true]);
            $steps['migrate'] = trim(Artisan::output());

            Artisan::call('optimize:clear');
            $steps['cache'] = trim(Artisan::output());

            return response()->json(['ok' => true, 'steps' => $steps]);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    private function unpackVendor(): string
    {
        $root = base_path();
        $zipPath = $root.'/vendor.zip';

        if (! is_file($zipPath)) {
            return 'No vendor.zip file. Skipped.';
        }

        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP zip extension is missing.');
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Could not open vendor.zip.');
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);

            if (str_contains($name, '..') || str_starts_with($name, '/') || str_contains($name, '\\') || ! str_starts_with($name, 'vendor/')) {
                $zip->close();
                throw new RuntimeException('vendor.zip has an unsafe file path.');
            }
        }

        if (! $zip->extractTo($root)) {
            $zip->close();
            throw new RuntimeException('Could not unpack vendor.zip.');
        }

        $zip->close();

        if (! is_file($root.'/vendor/autoload.php')) {
            throw new RuntimeException('vendor.zip did not contain vendor/autoload.php.');
        }

        @unlink($zipPath);

        return 'Composer packages updated from vendor.zip.';
    }
}
