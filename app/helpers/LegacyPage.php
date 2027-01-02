<?php
/**
 * Safely renders the existing HTML templates through the PHP front controller.
 * A base URL is injected for /pages templates so their original relative CSS,
 * JavaScript and navigation links continue to work on clean routes such as
 * /category, /services and /cart.
 */
final class LegacyPage
{
    public static function render(string $directory, string $relativeFile): bool
    {
        $relativeFile = rawurldecode(trim(str_replace('\\', '/', $relativeFile), '/'));
        if ($relativeFile === '' || str_contains($relativeFile, '..') ||
            str_contains($relativeFile, "\0") ||
            !preg_match('/^[a-zA-Z0-9_\/-]+\.html$/', $relativeFile)) {
            http_response_code(400);
            return false;
        }

        if (!in_array($directory, ['pages', 'services'], true)) {
            http_response_code(404);
            return false;
        }

        /* The latest service-detail experience is rendered by PHP so clean
           XAMPP routes, admin-managed pricing and media, SEO metadata and
           responsive markup all have one authoritative implementation. */
        if ($directory === 'services') {
            $serviceRoute = preg_replace('#/index\.html$#i', '', $relativeFile) ?? '';

            /* Preserve old detail links while serving the current grouped,
               filter-based PHP detail pages. */
            if (preg_match('#^flowers/(reception|marriage)-(real|artificial)$#', $serviceRoute, $flowerRoute)) {
                $flowerPackages = [
                    'reception-real' => '103', 'reception-artificial' => '104',
                    'marriage-real' => '113', 'marriage-artificial' => '114',
                ];
                $_GET['group'] = $flowerRoute[1];
                $_GET['pkg'] = $flowerPackages[$flowerRoute[1] . '-' . $flowerRoute[2]];
                $serviceRoute = 'real-flowers';
            }

            if (preg_match('#^car-entry/luxury-cars/bmw/(7-series|3-series|2-series|x3|x1|m4|m2)$#', $serviceRoute, $bmwRoute)) {
                $_GET['pkg'] = $bmwRoute[1];
                $serviceRoute = 'car-entry/luxury-cars/bmw/' .
                    (in_array($bmwRoute[1], ['7-series', '3-series', '2-series'], true) ? 'series' : 'x-m-models');
            }

            if ($serviceRoute === 'photography/photo-package') {
                $serviceRoute = 'photography/pre-wedding/raj-photography';
            } elseif ($serviceRoute === 'photography/photo-video') {
                $serviceRoute = 'photography/reception-marriage/traditional-photo-video';
            }

            $usesPhpDetail = in_array($serviceRoute, [
                'enter-show-down',
                'fake-jewellery',
                'jewellery/gold-style',
                'jewellery/silver-style',
                'jewellery/kundan-style',
                'entertainment-activities',
                'real-flowers',
                'flower-rangoli',
                'car-entry/luxury-cars/bmw/series',
                'car-entry/luxury-cars/bmw/x-m-models',
            ], true) || preg_match(
                '#^plates-decoration/(?:aarti|seer)-plates/(?:9|11|15|21)-plates$#',
                $serviceRoute
            ) || preg_match('#^flower-rangoli/(?:3x3|4x4|5x5|6x6)-feet$#', $serviceRoute)
              || preg_match('#^real-flowers/(?:reception|marriage)$#', $serviceRoute)
              || preg_match('#^make-over/(?:bridal|groom)/(?:silver|gold|platinum|diamond)$#', $serviceRoute)
              || preg_match('#^photography/pre-wedding/(?:raj-photography|photo-ventures|moments-studio|lenscraft-chennai)$#', $serviceRoute)
              || preg_match('#^photography/post-wedding/(?:raj-photography|photo-ventures|moments-studio|lenscraft-chennai)$#', $serviceRoute)
              || preg_match('#^photography/reception-marriage/(?:traditional-photo-video|traditional-candid-photo|traditional-candid-drone|complete-candid-drone)$#', $serviceRoute)
              || preg_match('#^photography/reception-marriage/(?:traditional-photo-video|traditional-candid-photo|traditional-candid-drone|complete-candid-drone)/(?:raj-photography|photo-ventures|moments-studio|lenscraft-chennai)$#', $serviceRoute);

            if ($usesPhpDetail) {
                require VIEWS_PATH . '/public/service_detail.php';
                return true;
            }
        }

        $approvedRoot = realpath(ROOT_PATH . '/' . $directory);
        $resolvedFile = realpath(ROOT_PATH . '/' . $directory . '/' . $relativeFile);
        if ($approvedRoot === false || $resolvedFile === false || !is_file($resolvedFile)) {
            http_response_code(404);
            return false;
        }

        $approvedPrefix = rtrim(str_replace('\\', '/', $approvedRoot), '/') . '/';
        if (!str_starts_with(str_replace('\\', '/', $resolvedFile), $approvedPrefix)) {
            http_response_code(404);
            return false;
        }

        $html = file_get_contents($resolvedFile);
        if ($html === false) {
            http_response_code(500);
            return false;
        }

        /* Canonical and page-specific SEO metadata must reflect the routed
           public URL, not the historical .html file path embedded in older
           templates. This keeps every service independently indexable. */
        $requestPath = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
        if (APP_BASE !== '' && str_starts_with($requestPath, APP_BASE)) {
            $requestPath = substr($requestPath, strlen(APP_BASE)) ?: '/';
        }
        $canonicalUrl = rtrim(APP_URL, '/') . '/' . ltrim($requestPath, '/');
        $canonicalTag = '<link rel="canonical" href="' . Security::e($canonicalUrl) . '"/>';
        if (preg_match('#<link\s+rel=["\']canonical["\'][^>]*>#i', $html)) {
            $html = preg_replace('#<link\s+rel=["\']canonical["\'][^>]*>#i', $canonicalTag, $html, 1) ?? $html;
        } else {
            $html = preg_replace('/<\/head>/i', $canonicalTag . '</head>', $html, 1) ?? $html;
        }

        /* The existing JS-driven category pages keep their design and booking
           behavior. This server-side layer makes each category independently
           crawlable with unique metadata, useful copy and structured data. */
        $categorySeo = null;
        $categorySlug = '';
        if ($directory === 'pages' && $relativeFile === 'services.html') {
            $categorySlug = Security::sanitizeString($_GET['type'] ?? '', 80);
            $categorySeo = CategorySeo::forSlug($categorySlug);
        }
        if (is_array($categorySeo)) {
            $canonicalUrl = rtrim(APP_URL, '/') . CategorySeo::canonicalPath($categorySlug);
            $canonicalTag = '<link rel="canonical" href="' . Security::e($canonicalUrl) . '"/>';
            $html = preg_replace('#<link\s+rel=["\']canonical["\'][^>]*>#i', $canonicalTag, $html, 1) ?? $html;

            $safeTitle = Security::e($categorySeo['title']);
            $safeDescription = Security::e($categorySeo['description']);
            $safeHeading = Security::e($categorySeo['heading']);
            $html = preg_replace('#<title>.*?</title>#is', '<title>' . $safeTitle . '</title>', $html, 1) ?? $html;
            $html = preg_replace('#(<h1\s+class=["\']page-heading["\']\s+id=["\']page-heading["\']>).*?(</h1>)#is', '$1' . $safeHeading . '$2', $html, 1) ?? $html;
            $html = preg_replace('#(<span\s+id=["\']breadcrumb-label["\']>).*?(</span>)#is', '$1' . $safeHeading . '$2', $html, 1) ?? $html;
            if (preg_match('#<meta\s+name=["\']description["\'][^>]*>#i', $html)) {
                $html = preg_replace('#<meta\s+name=["\']description["\'][^>]*>#i', '<meta name="description" content="' . $safeDescription . '"/>', $html, 1) ?? $html;
            } else {
                $html = preg_replace('/<\/head>/i', '<meta name="description" content="' . $safeDescription . '"/></head>', $html, 1) ?? $html;
            }
            $html = preg_replace('#<meta\s+property=["\']og:title["\'][^>]*>#i', '', $html) ?? $html;
            $html = preg_replace('#<meta\s+property=["\']og:description["\'][^>]*>#i', '', $html) ?? $html;
            $ogTags = '<meta property="og:title" content="' . $safeTitle . '"/>'
                . '<meta property="og:description" content="' . $safeDescription . '"/>'
                . '<meta property="og:url" content="' . Security::e($canonicalUrl) . '"/>'
                . '<meta property="og:image" content="' . Security::e(rtrim(PUBLIC_URL, '/') . '/uploads/branding/ellcy-og-2026.jpg') . '"/>'
                . '<meta name="twitter:card" content="summary_large_image"/>'
                . '<script>window.ELLCY_CATEGORY_TYPE=' . json_encode($categorySlug, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>'
                . '<script type="application/ld+json">' . CategorySeo::jsonLd($categorySeo, $canonicalUrl) . '</script>';
            $html = preg_replace('/<\/head>/i', $ogTags . '</head>', $html, 1) ?? $html;
        }

        $seoPages = [
            '/services/music-performers/chenda-melam/' => ['Chenda Melam for Weddings in Chennai | ELLCY', 'Explore traditional Chenda Melam for weddings in Chennai, including morning, evening and full-celebration experiences with skilled percussion ensembles.'],
            '/services/music-performers/band-set/' => ['Wedding Brass Band Experiences in Chennai | ELLCY', 'Compare ELLCY wedding brass band experiences in Chennai, from compact six-member bands to flagship twenty-member ceremonial ensembles.'],
            '/services/dj/' => ['Wedding DJ Services in Chennai | ELLCY', 'Explore ELLCY DJ entertainment and lighting experiences for weddings, receptions and celebrations in Chennai.'],
            '/services/decoration/' => ['Wedding Stage & Venue Décor in Chennai | ELLCY', 'Discover wedding stage décor, venue decoration and lighting experiences for celebrations in Chennai.'],
            '/services/stage-decoration/' => ['Wedding Stage Decoration in Chennai | ELLCY', 'Plan an elegant wedding stage with floral styling, backdrops and venue-ready decoration experiences in Chennai.'],
            '/services/bridal-groom-styling/' => ['Bridal & Groom Make Over in Chennai | ELLCY', 'Discover bridal and groom make over experiences, trial bookings and celebration-ready styling in Chennai.'],
            '/services/food/' => ['Wedding Catering Services in Chennai | ELLCY', 'Explore wedding catering, meal styles and celebration dining options for events in Chennai.'],
        ];
        if (isset($seoPages[$requestPath])) {
            [$seoTitle, $seoDescription] = $seoPages[$requestPath];
            $safeTitle = Security::e($seoTitle);
            $safeDescription = Security::e($seoDescription);
            $html = preg_replace('#<title>.*?</title>#is', '<title>' . $safeTitle . '</title>', $html, 1) ?? $html;
            if (preg_match('#<meta\s+name=["\']description["\'][^>]*>#i', $html)) {
                $html = preg_replace('#<meta\s+name=["\']description["\'][^>]*>#i', '<meta name="description" content="' . $safeDescription . '"/>', $html, 1) ?? $html;
            }
            $ogTags = '<meta property="og:title" content="' . $safeTitle . '"/>'
                . '<meta property="og:description" content="' . $safeDescription . '"/>'
                . '<meta property="og:type" content="website"/>'
                . '<meta property="og:url" content="' . Security::e($canonicalUrl) . '"/>'
                . '<meta property="og:image" content="' . Security::e(rtrim(PUBLIC_URL, '/') . '/uploads/branding/ellcy-og-2026.jpg') . '"/>'
                . '<meta property="og:image:width" content="1200"/>'
                . '<meta property="og:image:height" content="630"/>'
                . '<meta property="og:locale" content="en_IN"/>'
                . '<meta property="og:site_name" content="ELLCY"/>'
                . '<meta name="twitter:card" content="summary_large_image"/>';
            $html = preg_replace('/<\/head>/i', $ogTags . '</head>', $html, 1) ?? $html;

            $serviceNames = [
                '/services/music-performers/chenda-melam/' => 'Traditional Chenda Melam',
                '/services/music-performers/band-set/' => 'Wedding Brass Band',
                '/services/dj/' => 'Wedding DJ Entertainment',
                '/services/decoration/' => 'Wedding Decoration',
                '/services/stage-decoration/' => 'Wedding Stage Decoration',
                '/services/bridal-groom-styling/' => 'Bridal & Groom Make Over',
                '/services/food/' => 'Wedding Catering',
            ];
            $serviceName = $serviceNames[$requestPath];
            $structuredData = [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'Service',
                        '@id' => $canonicalUrl . '#service',
                        'name' => $serviceName,
                        'description' => $seoDescription,
                        'url' => $canonicalUrl,
                        'provider' => [
                            '@type' => 'Organization',
                            '@id' => rtrim(APP_URL, '/') . '/#organization',
                            'name' => 'ELLCY',
                            'url' => APP_URL,
                        ],
                        'areaServed' => ['@type' => 'City', 'name' => 'Chennai'],
                        'serviceType' => $serviceName,
                    ],
                    [
                        '@type' => 'BreadcrumbList',
                        'itemListElement' => [
                            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => rtrim(APP_URL, '/') . '/'],
                            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Services', 'item' => rtrim(APP_URL, '/') . '/services'],
                            ['@type' => 'ListItem', 'position' => 3, 'name' => $serviceName, 'item' => $canonicalUrl],
                        ],
                    ],
                ],
            ];
            $jsonLd = json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
            if (is_string($jsonLd)) {
                $html = preg_replace('/<\/head>/i', '<script type="application/ld+json">' . $jsonLd . '</script></head>', $html, 1) ?? $html;
            }
        }

        if (preg_match('#^/(?:cart|booking|account|login|register|forgot-password|reset-password)(?:/|$)#', $requestPath)) {
            $html = preg_replace('#<meta\s+name=["\']robots["\'][^>]*>#i', '<meta name="robots" content="noindex, nofollow"/>', $html, 1) ?? $html;
        }

        /* Force the latest shared responsive and calculator assets after an
           update; several legacy templates otherwise reuse a stale browser copy. */
        foreach (['style.css', 'brand.css', 'cart.css', 'header2.css', 'category.css', 'category.js', 'data.js', 'auth.js', 'bouncer.css', 'catering-admin-data.js', 'catering-staff-calc.js', 'chenda-melam.css', 'detail-single-media.css', 'media-gallery.css', 'media-gallery.js', 'rfc-shared.css', 'services.css', 'services.js', 'service-desc.css', 'service-desc.js'] as $assetName) {
            $assetPattern = preg_quote($assetName, '/');
            $html = preg_replace_callback(
                '/(?<url>[^"\']*\/' . $assetPattern . ')(?:\?[^"\']*)?/i',
                static fn(array $match): string => $match['url'] . (in_array($assetName, ['data.js','category.js','services.js'], true) ? '?v=motion2' : '?v=20261016.2'),
                $html
            ) ?? $html;
        }
        $html = str_replace(
            ['auth.js?v=20261016.2', '/js/services.js?v=20261016.2', '/css/services.css?v=20261016.2', '/js/media-gallery.js?v=20261016.2', '/js/catering-staff-calc.js?v=20261016.2'],
            ['auth.js?v=20261222.1', '/js/services.js?v=20261204.2', '/css/services.css?v=20261204.2', '/js/media-gallery.js?v=20261204.1', '/js/catering-staff-calc.js?v=20261206.1'],
            $html
        );

        /* Make the planning journal discoverable from every routed legacy
           page while preserving the existing footer structure. */
        if (!str_contains($html, '>Wedding Planning Blog</a>')) {
            $blogLink = '<li><a href="' . Security::e(APP_URL . '/blog') . '">Wedding Planning Blog</a></li>';
            $html = preg_replace(
                '#(<h4>\s*Quick Links\s*</h4>\s*<ul>)#i',
                '$1' . $blogLink,
                $html,
                1
            ) ?? $html;
        }

        /* Font Awesome's JavaScript build transfers and parses more than a
           megabyte before DOMContentLoaded. The CSS build renders the same
           icon markup without blocking page interactivity. */
        $html = preg_replace(
            '#<script\s+src=["\']https://cdnjs\.cloudflare\.com/ajax/libs/font-awesome/6\.5\.0/js/all\.min\.js["\']\s*(?:defer)?\s*></script>#i',
            '<link rel="stylesheet" href="' . Security::e(PUBLIC_URL . '/vendor/fontawesome/css/all.min.css?v=6.5.0') . '"/>',
            $html
        ) ?? $html;

        /* Every service template receives the shared account/header styles.
           Older templates load auth.js but omit cart.css, which leaves the
           injected hamburger visible on desktop and pushes ELLCY to center. */
        if ($directory === 'services' && !preg_match('/\/cart\.css(?:\?[^"\']*)?["\']/i', $html)) {
            $sharedHeaderCss = '<link rel="stylesheet" href="' . Security::e(APP_URL . '/css/cart.css?v=20261014.2') . '"/>';
            $html = preg_replace('/<\/head>/i', $sharedHeaderCss . '</head>', $html, 1) ?? $html;
        }

        /* Replace the historical text-only wordmark on every routed legacy
           page without editing hundreds of archived templates individually. */
        if (!preg_match('/\/brand\.css(?:\?[^"\']*)?["\']/i', $html)) {
            $brandCss = '<link rel="stylesheet" href="' . Security::e(PUBLIC_URL . '/css/brand.css?v=20261222.1') . '"/>';
            $html = preg_replace('/<\/head>/i', $brandCss . '</head>', $html, 1) ?? $html;
        }

        $html = str_replace('brand.css?v=20261016.2', 'brand.css?v=20261222.1', $html);
        if (!preg_match('/favicon\.svg/i', $html)) {
            $favicons = '<link rel="icon" type="image/svg+xml" href="' . Security::e(PUBLIC_URL . '/uploads/branding/favicon.svg?v=20261016.2') . '"/>'
                . '<link rel="alternate icon" type="image/png" sizes="32x32" href="' . Security::e(PUBLIC_URL . '/uploads/branding/favicon-32.png') . '"/>'
                . '<link rel="apple-touch-icon" sizes="180x180" href="' . Security::e(PUBLIC_URL . '/uploads/branding/apple-touch-icon.png') . '"/>';
            $html = preg_replace('/<\/head>/i', $favicons . '</head>', $html, 1) ?? $html;
        }

        /* Apply the same one-media detail rule after each legacy template's
           own stylesheet so older mosaic-specific !important rules cannot
           reintroduce the duplicate images on desktop or tablet. */
        if ($directory === 'services' && !preg_match('/\/detail-single-media\.css(?:\?[^"\']*)?["\']/i', $html)) {
            $singleMediaCss = '<link rel="stylesheet" href="' . Security::e(APP_URL . '/css/detail-single-media.css?v=20260831.1') . '"/>';
            $html = preg_replace('/<\/head>/i', $singleMediaCss . '</head>', $html, 1) ?? $html;
        }


        if ($directory === 'services' && preg_match('#^dancers/(?:male|female|coed)-team/\d+-members/index\.html$#', $relativeFile)) {
            $dancerCss = '<link rel="stylesheet" href="' . Security::e(APP_URL . '/css/dancer-package-filter.css?v=20260908.2') . '"/>';
            $dancerJs = '<script src="' . Security::e(APP_URL . '/js/dancer-package-filter.js?v=20260908.2') . '"></script>';
            $html = preg_replace('/<\/head>/i', $dancerCss . '</head>', $html, 1) ?? $html;
            $html = preg_replace('/<\/body>/i', $dancerJs . '</body>', $html, 1) ?? $html;
        }

        if ($directory === 'pages') {
            $baseHref = Security::e(APP_URL . '/pages/');
            $baseTag = '<base href="' . $baseHref . '"/>';
            $html = preg_replace('/<head(\s[^>]*)?>/i', '$0' . $baseTag, $html, 1) ?? $html;
        }

        /* Apply the shared lead-time rule to every legacy booking or
           service enquiry date field, including decoration pages. */
        if (!preg_match('/booking-date-policy\.js/i', $html)) {
            $datePolicy = '<script src="' . Security::e(PUBLIC_URL . '/js/booking-date-policy.js?v=20261205.1')
                . '" data-lead-days="' . Security::BOOKING_LEAD_DAYS . '"></script>';
            $html = preg_replace('/<\/body>/i', $datePolicy . '</body>', $html, 1) ?? $html;
        }

        if ($directory === 'pages' && $relativeFile === 'cart.html') {
            $shareCss = '<link rel="stylesheet" href="' . Security::e(PUBLIC_URL . '/css/cart-share.css?v=20261204.2') . '"/>';
            $shareScript = '<script src="' . Security::e(PUBLIC_URL . '/js/cart-share.js?v=20261204.2') . '" data-cart-url="' . Security::e(APP_URL . '/cart') . '" defer></script>';
            $html = preg_replace('#</head>#i', $shareCss . '</head>', $html, 1) ?? $html;
            $html = preg_replace('#</body>#i', $shareScript . '</body>', $html, 1) ?? $html;
        }
        if ($directory === 'services' || in_array($relativeFile, ['service-description.html', 'service_details.html'], true)) {
            $actionCss = '<link rel="stylesheet" href="' . Security::e(PUBLIC_URL . '/css/service-actions.css?v=20261206.1') . '"/>';
            $html = preg_replace('#</head>#i', $actionCss . '</head>', $html, 1) ?? $html;
            // Responsive detail copies keep the same classes, but only the
            // primary copy needs a literal H1 in the document.
            $headingCount = 0;
            $html = preg_replace_callback('#<h1\b([^>]*\bclass=["\'][^"\']*(?:sd-title|bnc-title)[^"\']*["\'][^>]*)>(.*?)</h1>#is',
                static function (array $match) use (&$headingCount): string {
                    return ++$headingCount === 1 ? $match[0] : '<div role="heading" aria-level="1"' . $match[1] . '>' . $match[2] . '</div>';
                },
                $html
            ) ?? $html;
        }

        header('Content-Type: text/html; charset=UTF-8');
        $published = [];
        if ($directory === 'services' && (str_contains($html,'tabOverview') || str_contains($html,'dec-overview'))) {
            $published = Catalog::find($serviceRoute);
            if ($published) Catalog::legacy($html,$published['prices']);
        }
        if (SupabaseStore::enabled()) {
            $html=str_replace('</head>','<meta name="ellcy-catalog" content="published"></head>',$html);
            $html=preg_replace('~(js/(?:media-gallery|data|service-desc|catering-admin-data)\.js)(?:\?v=[\w.-]+)?~','$1?v=live3',$html);
        }
        echo str_replace('</body>',Catalog::script($published).'</body>',$html);
        return true;
    }
}
