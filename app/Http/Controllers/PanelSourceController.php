<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Sends the FreeNetly panel source archive to the installer.
 *
 * The panel code is in a private repository. The server downloads it with the
 * saved update token (Admin -> Settings, or UPDATE_TOKEN in .env), so the
 * installer does not need a token from the customer.
 */
class PanelSourceController extends Controller
{
    private const REPO = 'TheAceMotiur/FreeNetly';

    private const REF = 'main';

    public function __invoke(): Response
    {
        $token = trim((string) config('billing.update_token'));

        if ($token === '') {
            abort(503, 'The panel download is not set up yet.');
        }

        $url = 'https://api.github.com/repos/'.self::REPO.'/tarball/'.self::REF;

        try {
            $response = Http::withToken($token)
                ->withHeaders([
                    'Accept' => 'application/vnd.github+json',
                    'User-Agent' => 'FreeNetly',
                ])
                ->timeout(120)
                ->get($url);
        } catch (Throwable) {
            abort(502, 'The panel source cannot be reached. Try again later.');
        }

        if ($response->failed()) {
            abort(502, 'The panel source cannot be downloaded. Try again later.');
        }

        return response($response->body(), 200, [
            'Content-Type' => 'application/gzip',
            'Content-Disposition' => 'attachment; filename="freenetly-panel.tar.gz"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
