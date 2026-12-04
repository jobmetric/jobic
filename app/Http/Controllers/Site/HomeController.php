<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\WebsiteLanguageRequest;
use App\Services\Languages\Languages;
use App\Support\Layouts\SiteThemes;
use App\Support\Layouts\ThemeManifest;
use App\Support\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View as Views;
use Illuminate\View\View;

/**
 * Serve the public website homepage.
 */
class HomeController extends Controller
{
    /**
     * Prepare the homepage with the active theme's header and declared positions.
     *
     * @param Request $request
     * @param SiteThemes $themes
     * @param ThemeManifest $manifest
     *
     *
     * @return View
     */
    public function __invoke(Request $request, SiteThemes $themes, ThemeManifest $manifest): View
    {
        Page::prepare('site-home', $request->session()->get('site_locale'));
        Page::addStyle('css/site-home.css');
        Page::addStyle('css/site-article-tiles.css');
        Page::addScript('js/site-carousel.js');

        $theme = $themes->active();
        $themeOptions = $themes->options($theme);

        $data = [
            'positions' => $theme ? array_keys($manifest->positions($theme->namespace)) : [],
            'headerNavigation' => $themes->headerNavigation($theme, $themeOptions),
            'themeOptions' => $themeOptions ?? [],
        ];
        $homepageView = $themes->homepageView($theme);

        return $homepageView === null
            ? view('site.home', $data)
            : Views::file($homepageView, $data + ['themeViewDirectory' => dirname($homepageView)]);
    }

    /**
     * Store the visitor's website language and return to the homepage.
     *
     * @param WebsiteLanguageRequest $request
     * @param Languages $languages
     *
     * @return JsonResponse|RedirectResponse
     */
    public function language(WebsiteLanguageRequest $request, Languages $languages): JsonResponse|RedirectResponse
    {
        $result = $languages->setWebsiteLanguage($request->validated());

        return $request->expectsJson() ? response()->json($result, $result->status) : redirect()->route('home');
    }
}
