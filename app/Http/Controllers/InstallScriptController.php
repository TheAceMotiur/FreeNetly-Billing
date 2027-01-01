<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Sends the OneNetly panel installer script to the visitor.
 *
 * The script lives in the private panel repository. This route fetches it
 * with the saved update token (Admin -> Settings, or UPDATE_TOKEN in .env),
 * so the site does not keep a second copy.
 */
class InstallScriptController extends Controller
{
    private const REPO = 'TheAceMotiur/OneNetly';

    private const REF = 'main';

    public function __invoke(): Response
    {
        $token = trim((string) config('billing.update_token'));

        if ($token === '') {
            abort(503, 'The installer is not set up yet.');
        }

        $url = 'https://api.github.com/repos/'.self::REPO.'/contents/install.sh?ref='.self::REF;

        try {
            $response = Http::withToken($token)
                ->withHeaders([
                    'Accept' => 'application/vnd.github.raw+json',
                    'User-Agent' => 'OneNetly',
                ])
                ->timeout(30)
                ->get($url);
        } catch (Throwable) {
            abort(502, 'The installer cannot be reached. Try again later.');
        }

        if ($response->failed() || trim($response->body()) === '') {
            abort(502, 'The installer cannot be downloaded. Try again later.');
        }

        return response($response->body(), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => 'inline; filename="install.sh"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
