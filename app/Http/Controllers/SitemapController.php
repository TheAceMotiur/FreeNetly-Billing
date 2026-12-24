<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * Public pages that search engines can index.
     *
     * @return list<array{loc: string, changefreq: string, priority: string}>
     */
    private function pages(): array
    {
        $now = now()->toAtomString();
        $pages = [
            ['loc' => route('home'), 'changefreq' => 'daily', 'priority' => '1.0'],
            ['loc' => route('pricing'), 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => route('docs.index'), 'changefreq' => 'weekly', 'priority' => '0.8'],
        ];

        foreach (DocsController::PAGES as $slug => $label) {
            $pages[] = ['loc' => route('docs.show', $slug), 'changefreq' => 'monthly', 'priority' => '0.7'];
        }

        $pages[] = ['loc' => route('faq'), 'changefreq' => 'monthly', 'priority' => '0.6'];
        $pages[] = ['loc' => route('contact'), 'changefreq' => 'monthly', 'priority' => '0.5'];
        $pages[] = ['loc' => route('terms'), 'changefreq' => 'yearly', 'priority' => '0.3'];
        $pages[] = ['loc' => route('privacy'), 'changefreq' => 'yearly', 'priority' => '0.3'];
        $pages[] = ['loc' => route('refund'), 'changefreq' => 'yearly', 'priority' => '0.3'];

        return array_map(static fn (array $page) => $page + ['lastmod' => $now], $pages);
    }

    public function index(): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($this->pages() as $page) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>'.htmlspecialchars($page['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8')."</loc>\n";
            $xml .= '    <lastmod>'.$page['lastmod']."</lastmod>\n";
            $xml .= '    <changefreq>'.$page['changefreq']."</changefreq>\n";
            $xml .= '    <priority>'.$page['priority']."</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
