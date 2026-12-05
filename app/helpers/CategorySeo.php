<?php
/** SEO copy and structured content for public service-category pages. */
final class CategorySeo
{
    public static function all(): array
    {
        return [
            'dj' => self::entry(
                'Wedding DJ Services in Chennai | Packages & Prices',
                'Compare wedding DJ services in Chennai, including affordable DJ packages, sound systems and lighting for receptions, sangeet and celebrations.',
                'Wedding DJ Services in Chennai',
            ),
            'decoration' => self::entry(
                'Wedding Decoration Services in Chennai | ELLCY',
                'Explore wedding decoration services in Chennai for marriage stages, receptions, floral backdrops, lighting and venue styling.',
                'Wedding Decoration Services in Chennai',
            ),
            'photography' => self::entry(
                'Wedding Photography in Chennai | Packages & Video',
                'Compare wedding photography packages in Chennai for pre-wedding, post-wedding, reception, marriage, candid video and drone coverage.',
                'Wedding Photography and Videography in Chennai',
            ),
            'food' => self::entry(
                'Wedding Catering Services in Chennai | Menu Packages',
                'Explore wedding catering services in Chennai for breakfast, lunch and dinner with vegetarian, non-vegetarian, buffet and banana-leaf options.',
                'Wedding Catering Services in Chennai',
            ),
            'musical-band' => self::entry(
                'Wedding Music Performers in Chennai | ELLCY',
                'Book traditional wedding music performers in Chennai, including Chenda Melam, brass bands, Melam Set and Nadhaswaram with Thavil.',
                'Traditional Wedding Music Performers in Chennai',
            ),
            'chenda-melam' => self::entry(
                'Chenda Melam in Chennai | Wedding Packages & Prices',
                'Compare Chenda Melam packages in Chennai for wedding welcomes, Muhurtham ceremonies, processions and evening entrances.',
                'Chenda Melam for Weddings in Chennai',
            ),
            'band-set' => self::entry(
                'Wedding Brass Band in Chennai | Packages & Prices',
                'Compare wedding brass band packages in Chennai for marriage processions, baraat, couple entrances and ceremonial welcomes.',
                'Wedding Brass Band Services in Chennai',
            ),
            'bridal-groom-styling' => self::entry(
                'Bridal Makeup & Groom Makeover in Chennai | ELLCY',
                'Compare bridal makeup and groom makeover packages in Chennai with trial booking, styling standards and brochure options.',
                'Bridal and Groom Makeover in Chennai',
            ),
            'catering-boys' => self::entry(
                'Catering Boys & Welcome Girls in Chennai | ELLCY',
                'Book catering staff and welcome girls in Chennai for weddings, receptions, buffet service and guest hospitality.',
                'Catering Staff and Welcome Girls in Chennai',
            ),
            'entertainment-activities' => self::entry(
                'Wedding Entertainment Services in Chennai | ELLCY',
                'Discover wedding entertainment services in Chennai including mascots, 360 camera, photo booths and interactive guest experiences.',
                'Wedding Entertainment Services in Chennai',
            ),
            'snacks-stalls' => self::entry(
                'Live Food & Snacks Stalls in Chennai | ELLCY',
                'Book live food and snacks stalls in Chennai for weddings, receptions and events, including popcorn, chaat and celebration counters.',
                'Live Food and Snacks Stalls in Chennai',
            ),
            'bouncers' => self::entry(
                'Event Security & Bouncers in Chennai | ELLCY',
                'Book professional event bouncers in Chennai for weddings, receptions, celebrity appearances, college events and crowd management.',
                'Event Bouncers and Security in Chennai',
            ),
            'dancers' => self::entry(
                'Wedding Dancers in Chennai | Dance Team Packages',
                'Book male, female and co-ed wedding dancers in Chennai with DJ-inclusive and performance-only package choices.',
                'Wedding Dance Teams in Chennai',
            ),
            'real-flowers' => self::entry(
                'Wedding Flower Decoration in Chennai | ELLCY',
                'Compare real and artificial wedding flower decoration in Chennai for reception stages, marriage rituals and venue styling.',
                'Wedding Flower Decoration in Chennai',
            ),
            'flower-rangoli' => self::entry(
                'Flower Rangoli in Chennai | Wedding Rangoli Packages',
                'Book flower rangoli decoration in Chennai for weddings, entrances and auspicious occasions with 3×3, 4×4, 5×5 and 6×6 designs.',
                'Flower Rangoli Decoration in Chennai',
            ),
            'car-entry' => self::entry(
                'Wedding Car Entry in Chennai | Luxury Car Packages',
                'Explore wedding car entry services in Chennai with luxury BMW Series, X and M model choices for couple arrivals and receptions.',
                'Wedding Car Entry Services in Chennai',
            ),
            'fake-jewellery' => self::entry(
                'Bridal Jewellery Rental in Chennai | ELLCY',
                'Explore bridal imitation jewellery rental in Chennai with gold, silver and Kundan-style options for marriage and reception looks.',
                'Bridal Jewellery Rental in Chennai',
            ),
            'plates-decoration' => self::entry(
                'Aarti & Seer Plate Decoration in Chennai | ELLCY',
                'Book decorated Aarti and Seer plates in Chennai for engagement, wedding and traditional Tamil marriage ceremonies.',
                'Aarti and Seer Plate Decoration in Chennai',
            ),
            'enter-show-down' => self::entry(
                'Wedding Entry Effects in Chennai | ELLCY',
                'Explore wedding entry effects in Chennai for couple entrances, stage moments and receptions, including safe visual celebration options.',
                'Wedding Entry Effects in Chennai',
            ),
        ];
    }

    public static function forSlug(string $slug): ?array
    {
        $slug = strtolower(trim($slug));
        if ($slug === 'music-performers') $slug = 'musical-band';
        if ($slug === 'make-over') $slug = 'bridal-groom-styling';
        return self::all()[$slug] ?? null;
    }

    public static function canonicalPath(string $slug): string
    {
        return '/services/category/' . rawurlencode(strtolower(trim($slug))) . '/';
    }

    public static function jsonLd(array $seo, string $canonicalUrl): string
    {
        $data = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Service', '@id' => $canonicalUrl . '#service',
                    'name' => $seo['heading'], 'description' => $seo['description'],
                    'url' => $canonicalUrl,
                    'provider' => ['@type' => 'Organization', '@id' => rtrim(APP_URL, '/') . '/#organization', 'name' => 'ELLCY'],
                    'areaServed' => ['@type' => 'City', 'name' => 'Chennai'],
                ],
                ['@type' => 'BreadcrumbList', 'itemListElement' => [
                    ['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>rtrim(APP_URL,'/').'/'],
                    ['@type'=>'ListItem','position'=>2,'name'=>'Event Services','item'=>rtrim(APP_URL,'/').'/services'],
                    ['@type'=>'ListItem','position'=>3,'name'=>$seo['heading'],'item'=>$canonicalUrl],
                ]],
            ],
        ];
        return (string)json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    }

    private static function entry(string $title, string $description, string $heading): array
    {
        return compact('title', 'description', 'heading');
    }
}
