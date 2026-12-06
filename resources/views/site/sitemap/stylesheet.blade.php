@php echo '<?xml version="1.0" encoding="UTF-8"?>'; @endphp
<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform"
    xmlns:s="http://www.sitemaps.org/schemas/sitemap/0.9" exclude-result-prefixes="s">
    <xsl:output method="html" encoding="UTF-8"/>
    <xsl:template match="/">
        <html lang="en" dir="ltr">
            <head>
                <meta charset="UTF-8"/>
                <meta name="viewport" content="width=device-width, initial-scale=1"/>
                <title>{{ __('sitemap.title', [], 'en') }}</title>
                <link rel="stylesheet" href="{{ asset('css/sitemap.css') }}"/>
                <script src="{{ asset('js/sitemap.js') }}" defer="defer"></script>
            </head>
            <body class="sitemap-xml-page">
                <main class="sitemap-shell" data-sitemap="">
                    <nav class="sitemap-nav">
                        <xsl:choose>
                            <xsl:when test="s:sitemapindex">
                                <a href="{{ route('home') }}">{{ __('sitemap.back_home', [], 'en') }}</a>
                            </xsl:when>
                            <xsl:otherwise>
                                <a href="{{ route('site.sitemap.index') }}">{{ __('sitemap.back_index', [], 'en') }}</a>
                            </xsl:otherwise>
                        </xsl:choose>
                        <a href="{{ route('site.sitemap.html') }}">{{ __('sitemap.readable', [], 'en') }}</a>
                    </nav>
                    <header class="sitemap-hero">
                        <h1>{{ __('sitemap.title', [], 'en') }}</h1>
                        <span class="sitemap-count">
                            <xsl:value-of select="count(s:sitemapindex/s:sitemap | s:urlset/s:url)"/>
                            <xsl:text> </xsl:text>
                            <xsl:choose>
                                <xsl:when test="s:sitemapindex">{{ __('sitemap.file_unit', [], 'en') }}</xsl:when>
                                <xsl:otherwise>{{ __('sitemap.url_unit', [], 'en') }}</xsl:otherwise>
                            </xsl:choose>
                        </span>
                    </header>
                    <xsl:if test="s:sitemapindex">
                        <section class="sitemap-fixed">
                            <h2>{{ __('sitemap.fixed', [], 'en') }}</h2>
                            <ul>
                                @foreach ($fixed as $entry)
                                    <li><a href="{{ $entry['loc'] }}">{{ $sitemap->label($entry['label']) }}</a></li>
                                @endforeach
                            </ul>
                        </section>
                    </xsl:if>
                    <div class="sitemap-search">
                        <input type="search" data-sitemap-search="" autocomplete="off"
                            placeholder="{{ __('sitemap.search', [], 'en') }}" aria-label="{{ __('sitemap.search', [], 'en') }}"/>
                    </div>
                    <div class="sitemap-card">
                        <ul class="sitemap-list">
                            <xsl:for-each select="s:sitemapindex/s:sitemap | s:urlset/s:url">
                                <li class="sitemap-row" data-sitemap-row="">
                                    <xsl:if test="self::s:sitemap">
                                        <xsl:attribute name="class">sitemap-row sitemap-index-row</xsl:attribute>
                                    </xsl:if>
                                    <a href="{s:loc}" dir="ltr"><xsl:value-of select="s:loc"/></a>
                                    <xsl:if test="self::s:sitemap">
                                        <span class="sitemap-label">
                                            <xsl:choose>
                                                <xsl:when test="contains(s:loc, '/sitemap-static.xml')">{{ __('sitemap.fixed', [], 'en') }}</xsl:when>
                                                @foreach ($sources as $key => $definition)
                                                    <xsl:when test="contains(s:loc, '/sitemap-{{ $key }}-') and not(translate(substring-before(substring-after(s:loc, '/sitemap-{{ $key }}-'), '.xml'), '0123456789', ''))">
                                                        {{ $sitemap->label($definition['label']) }}
                                                    </xsl:when>
                                                @endforeach
                                                <xsl:otherwise>{{ __('sitemap.xml', [], 'en') }}</xsl:otherwise>
                                            </xsl:choose>
                                        </span>
                                    </xsl:if>
                                </li>
                            </xsl:for-each>
                        </ul>
                        <p class="sitemap-empty" data-sitemap-empty="" aria-live="polite" hidden="hidden">{{ __('sitemap.empty', [], 'en') }}</p>
                    </div>
                </main>
            </body>
        </html>
    </xsl:template>
</xsl:stylesheet>
