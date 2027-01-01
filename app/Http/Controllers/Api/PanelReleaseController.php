<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * Gives the panel its private release list, download and checksum. The panel
 * has no GitHub token. This site keeps the read-only token and serves the
 * archive, so the panel can verify the update before it installs it.
 */
class PanelReleaseController extends Controller
{
    private const REPO = 'TheAceMotiur/OneNetly';

    private const TAG_REGEX = '/^[A-Za-z0-9._-]{1,40}$/';

    public function releases(): JsonResponse
    {
        $token = $this->token();

        if ($token === '') {
            return response()->json(['message' => 'The panel update source is not set up yet.'], 503);
        }

        try {
            $response = Http::withToken($token)
                ->withHeaders([
                    'Accept' => 'application/vnd.github+json',
                    'User-Agent' => 'OneNetly',
                ])
                ->timeout(30)
                ->get('https://api.github.com/repos/'.self::REPO.'/releases', ['per_page' => 50]);
        } catch (Throwable) {
            return response()->json(['message' => 'The panel update source cannot be reached.'], 502);
        }

        if ($response->failed()) {
            return response()->json(['message' => 'The panel update source answered with HTTP '.$response->status().'.'], 502);
        }

        $releases = $response->json();

        if (! is_array($releases)) {
            return response()->json([]);
        }

        if (isset($releases['tag_name'])) {
            $releases = [$releases];
        }

        $list = [];

        foreach ($releases as $release) {
            if (! is_array($release)) {
                continue;
            }

            $tag = (string) ($release['tag_name'] ?? '');

            if (preg_match(self::TAG_REGEX, $tag) !== 1) {
                continue;
            }

            $list[] = [
                'tag_name' => $tag,
                'name' => (string) ($release['name'] ?? ''),
                'prerelease' => (bool) ($release['prerelease'] ?? false),
                'published_at' => (string) ($release['published_at'] ?? ''),
                'download_url' => url('/api/v1/panel/download/'.rawurlencode($tag)),
            ];
        }

        return response()->json($list);
    }

    public function checksum(string $tag): JsonResponse
    {
        if (preg_match(self::TAG_REGEX, $tag) !== 1) {
            return response()->json(['message' => 'The release tag is not valid.'], 422);
        }

        try {
            $path = $this->archivePath($tag);
        } catch (Throwable $exception) {
            return response()->json(['message' => $exception->getMessage()], 502);
        }

        return response()->json([
            'tag' => $tag,
            'sha256' => hash_file('sha256', $path),
        ]);
    }

    public function download(string $tag): BinaryFileResponse
    {
        if (preg_match(self::TAG_REGEX, $tag) !== 1) {
            abort(422, 'The release tag is not valid.');
        }

        try {
            $path = $this->archivePath($tag);
        } catch (Throwable $exception) {
            abort(502, $exception->getMessage());
        }

        $sha256 = hash_file('sha256', $path);

        return response()->download($path, 'onenetly-panel-'.$tag.'.tar.gz', [
            'Content-Type' => 'application/gzip',
            'X-Checksum-Sha256' => $sha256,
            'Cache-Control' => 'no-store',
        ]);
    }

    private function archivePath(string $tag): string
    {
        $dir = storage_path('app/panel-updates');
        File::ensureDirectoryExists($dir, 0750);

        $path = $dir.'/'.str_replace(['/', '\\', '..'], '_', $tag).'.tar.gz';

        if (is_file($path) && filesize($path) > 0) {
            return $path;
        }

        $token = $this->token();

        if ($token === '') {
            throw new \RuntimeException('The panel update source is not set up yet.');
        }

        $response = Http::withToken($token)
            ->withHeaders([
                'Accept' => 'application/vnd.github+json',
                'User-Agent' => 'OneNetly',
            ])
            ->timeout(120)
            ->get('https://api.github.com/repos/'.self::REPO.'/tarball/'.rawurlencode($tag));

        if ($response->failed() || $response->body() === '') {
            throw new \RuntimeException('The panel archive cannot be downloaded (HTTP '.$response->status().').');
        }

        $temp = $path.'.'.bin2hex(random_bytes(4)).'.tmp';

        if (file_put_contents($temp, $response->body()) === false) {
            throw new \RuntimeException('The panel archive cannot be saved on this server.');
        }

        rename($temp, $path);

        return $path;
    }

    private function token(): string
    {
        return trim((string) config('billing.update_token'));
    }
}
