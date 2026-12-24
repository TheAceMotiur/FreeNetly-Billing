<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DocsController extends Controller
{
    public const PAGES = [
        'install' => 'Install the panel',
        'activation' => 'Activate a license',
        'api' => 'License API',
        'billing' => 'Payments and Polar',
        'faq' => 'FAQ',
    ];

    public function index(): View
    {
        return view('docs.index', ['pages' => self::PAGES]);
    }

    public function show(string $page): View
    {
        abort_unless(array_key_exists($page, self::PAGES), 404);

        return view('docs.'.$page, [
            'slug' => $page,
            'title' => self::PAGES[$page],
            'pages' => self::PAGES,
        ]);
    }
}
