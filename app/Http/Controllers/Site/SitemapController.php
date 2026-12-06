<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Site\Sitemap;
use App\Support\LocalizedDate;
use App\Support\LocaleCatalog;
use App\Support\Page;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;
use XMLWriter;

/** Serve the sitemap protocol and its public browser presentation. */
final class SitemapController extends Controller
{
    /**
     * Serve the sitemap index or its HTML equivalent.
     *
     * @param Request $request
     * @param Sitemap $sitemap
     *
     * @return Response
     */
    public function index(Request $request, Sitemap $sitemap): Response
    {
        $fixed = $sitemap->fixed();
        $groups = [];
        $remaining = 50000;
        foreach ($sitemap->sources($fixed) as $key => $source) {
            try {
                $count = $sitemap->count($source);
            } catch (Throwable $error) {
                $this->logFailure($key, $error);
                continue;
            }
            $pages = (int) ceil($count / Sitemap::PAGE_SIZE);
            if ($pages > $remaining) {
                Log::warning('Sitemap index capacity exceeded.', ['source' => $key]);
                continue;
            }
            if ($pages) {
                $groups[$key] = ['label' => $source['label'], 'pages' => $pages];
                $remaining -= $pages;
            }
        }

        if ($request->routeIs('site.sitemap.html')) {
            Page::prepare('site-sitemap', $sitemap->locale());

            return response()->view('site.sitemap.readable', compact('fixed', 'groups', 'sitemap'));
        }

        $xml = $this->writer('sitemapindex', $sitemap);
        foreach ($groups as $key => $group) {
            for ($page = 1; $page <= $group['pages']; $page++) {
                $xml->startElement('sitemap');
                $xml->writeElement('loc', $sitemap->file($key, $page));
                $xml->endElement();
            }
        }

        return $this->xml($xml);
    }

    /**
     * Serve the canonical first fixed sitemap.
     *
     * @param Request $request
     * @param Sitemap $sitemap
     *
     * @return Response
     */
    public function fixed(Request $request, Sitemap $sitemap): Response
    {
        return $this->show($request, $sitemap, 'static', 1);
    }

    /**
     * Serve the selected source page as XML or readable HTML.
     *
     * @param Request $request
     * @param Sitemap $sitemap
     * @param string $source
     * @param int $page
     *
     * @return Response
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    public function show(Request $request, Sitemap $sitemap, string $source, int $page): Response
    {
        $html = $request->routeIs('site.sitemap.html.page');
        abort_if(! $html && $source === 'static' && $page === 1 && ! $request->routeIs('site.sitemap.fixed'), 404);
        $definition = $sitemap->sources($sitemap->fixed())[$source] ?? abort(404);
        try {
            $count = $sitemap->count($definition);
        } catch (Throwable $error) {
            $this->logFailure($source, $error);
            abort(503);
        }
        abort_if(($page - 1) * Sitemap::PAGE_SIZE >= $count, 404);
        try {
            $entries = $sitemap->entries($source, $definition, $page, $count);
        } catch (Throwable $error) {
            $this->logFailure($source, $error);
            abort(503);
        }
        abort_if($entries === [], 503);

        if ($html) {
            Page::prepare('site-sitemap', $sitemap->locale());
            $englishDates = LocaleCatalog::resolve('en') === 'en';
            foreach ($entries as &$entry) {
                $entry['displayDate'] = $englishDates
                    ? LocalizedDate::format($entry['lastmod'], withTime: false, locale: 'en')
                    : null;
            }
            unset($entry);
            $pages = (int) ceil($count / Sitemap::PAGE_SIZE);

            return response()->view('site.sitemap.readable', compact('entries', 'definition', 'source', 'page', 'pages', 'sitemap'));
        }

        $xml = $this->writer('urlset', $sitemap);
        $xml->writeAttribute('xmlns:image', 'http://www.google.com/schemas/sitemap-image/1.1');
        $xml->writeAttribute('xmlns:xhtml', 'http://www.w3.org/1999/xhtml');
        foreach ($entries as $entry) {
            $xml->startElement('url');
            $xml->writeElement('loc', $entry['loc']);
            if ($entry['lastmod']) {
                $xml->writeElement('lastmod', $entry['lastmod']);
            }
            foreach ($entry['images'] as $image) {
                $xml->startElement('image:image');
                $xml->writeElement('image:loc', $image);
                $xml->endElement();
            }
            foreach ($entry['alternates'] as $language => $url) {
                $xml->startElement('xhtml:link');
                $xml->writeAttribute('rel', 'alternate');
                $xml->writeAttribute('hreflang', $language);
                $xml->writeAttribute('href', $url);
                $xml->endElement();
            }
            $xml->endElement();
        }

        return $this->xml($xml);
    }

    /**
     * Render the same-origin stylesheet used by the sitemap XML files.
     *
     * @param Sitemap $sitemap
     *
     * @return Response
     */
    public function stylesheet(Sitemap $sitemap): Response
    {
        $fixed = $sitemap->fixed();
        $sources = $sitemap->sources($fixed);

        return response()->view('site.sitemap.stylesheet', compact('fixed', 'sources', 'sitemap'), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * Advertise the configured sitemap location to crawlers.
     *
     * @param Sitemap $sitemap
     *
     * @return Response
     */
    public function robots(Sitemap $sitemap): Response
    {
        return response("User-agent: *\nDisallow:\n\nSitemap: ".$sitemap->absolute('sitemap.xml')."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    /**
     * Initialize a UTF-8 sitemap document and its presentation instruction.
     *
     * @param string $root
     * @param Sitemap $sitemap
     *
     * @return XMLWriter
     */
    private function writer(string $root, Sitemap $sitemap): XMLWriter
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->writePi('xml-stylesheet', 'type="text/xsl" href="'.htmlspecialchars(parse_url($sitemap->absolute('sitemap.xsl'), PHP_URL_PATH), ENT_XML1).'"');
        $xml->startElement($root);
        $xml->writeAttribute('xmlns', Sitemap::XML_NAMESPACE);

        return $xml;
    }

    /**
     * Complete a standards-compliant sitemap response.
     *
     * @param XMLWriter $xml
     *
     * @return Response
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    private function xml(XMLWriter $xml): Response
    {
        $xml->endDocument();
        $document = $xml->outputMemory();
        abort_if(strlen($document) > 50 * 1024 * 1024, 503);

        return response($document, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /**
     * Log source failures without including payloads or database messages.
     *
     * @param string $source
     * @param Throwable $error
     *
     * @return void
     */
    private function logFailure(string $source, Throwable $error): void
    {
        Log::warning('Sitemap source failed.', ['source' => $source, 'exception' => $error::class]);
    }
}
