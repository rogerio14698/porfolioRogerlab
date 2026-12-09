<?php

use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

if (! function_exists('localizedRouteUrl')) {
    /**
     * URL pública de una ruta localizada: el español usa la URL limpia y el resto añade ?lang.
     */
    function localizedRouteUrl(string $route, string $locale): string
    {
        $url = $locale === 'es' ? route($route) : route($route, ['lang' => $locale]);

        if ($url === rtrim(url('/'), '/')) {
            return $url.'/';
        }

        return preg_replace('#^(https?://[^/?]+)\?#', '$1/?', $url);
    }
}

if (! function_exists('renderSection')) {
    /**
     * Render a section page with SEO metadata.
     */
    function renderSection(
        string $section,
        ?string $pageTitle = null,
        ?string $pageMetaDescription = null,
        int $status = 200,
        ?string $robotsMeta = null,
        array $data = []
    ): Response {
        $view = view('index', array_merge($data, compact(
            'section',
            'pageTitle',
            'pageMetaDescription',
            'robotsMeta'
        )));

        return response($view, $status);
    }
}
