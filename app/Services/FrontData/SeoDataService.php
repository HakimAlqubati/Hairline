<?php

declare(strict_types=1);

namespace App\Services\FrontData;

/**
 * Builds per-route SEO metadata, Open Graph tags, and rich linked @graph JSON-LD
 * structured data from already-loaded salon, catalog, and specialist data.
 */
class SeoDataService
{
    /**
     * @param  array<string, mixed>  $identity
     * @param  array<string, mixed>  $location
     * @param  array<string, mixed>  $contactLinks
     * @param  array<string, mixed>  $workingHours
     * @param  array<string, mixed>  $context
     * @return array{
     *     title: string,
     *     description: string,
     *     canonical_url: ?string,
     *     robots: string,
     *     site_name: string,
     *     locale: string,
     *     og_type: string,
     *     og_image: string,
     *     og_image_alt: string,
     *     og_image_width: int,
     *     og_image_height: int,
     *     og_image_type: string,
     *     twitter_card: string,
     *     titles_by_view: array<string, string>,
     *     schema: ?array<string, mixed>
     * }
     */
    public function buildMetadata(
        string $initialView,
        array $identity,
        array $location,
        array $contactLinks,
        array $workingHours,
        array $context = [],
    ): array {
        $baseUrl = rtrim((string) config('brand.canonical_url', 'https://hairline.sa'), '/');
        if ($baseUrl === '') {
            $baseUrl = 'https://hairline.sa';
        }

        $nameAr = trim((string) ($identity['name_ar'] ?? 'هيرلاين')) ?: 'هيرلاين';
        $nameEn = trim((string) ($identity['name_en'] ?? 'HAIRLINE')) ?: 'HAIRLINE';
        $taglineAr = trim((string) ($identity['tagline_ar'] ?? 'صالون هيرلاين النسائي')) ?: 'صالون هيرلاين النسائي';
        $taglineEn = trim((string) ($identity['tagline_en'] ?? 'BEAUTY SALON')) ?: 'BEAUTY SALON';
        $city = trim((string) ($location['city'] ?? 'الرياض')) ?: 'الرياض';

        $pages = $this->resolvePagesMetadata($nameAr, $nameEn, $city);
        $currentPage = $this->resolveCurrentPage($initialView, $pages, $nameAr, $city, $context);

        $isIndexable = ! str_contains($currentPage['robots'], 'noindex');
        $path = $currentPage['path'];
        $canonicalUrl = $isIndexable
            ? ($path === '/' ? $baseUrl.'/' : $baseUrl.$path)
            : null;

        $heroSlideImage = $identity['hero_slides'][0]['img'] ?? '/images/salon/reception-desk.jpg';
        $pageImagePath = (string) ($currentPage['image'] ?? $heroSlideImage);
        $ogImage = $this->resolveAbsoluteUrl($baseUrl, $pageImagePath);
        $ogImageType = str_ends_with(strtolower($ogImage), '.webp')
            ? 'image/webp'
            : (str_ends_with(strtolower($ogImage), '.png') ? 'image/png' : 'image/jpeg');
        $logoUrl = $this->resolveAbsoluteUrl($baseUrl, (string) ($identity['logo_url'] ?? '/images/logo.png'));

        $titlesByView = [];
        foreach ($pages as $view => $pageMeta) {
            $titlesByView[$view] = $pageMeta['title'];
        }

        $schema = $isIndexable && $canonicalUrl !== null
            ? $this->buildStructuredDataGraph(
                initialView: $initialView,
                baseUrl: $baseUrl,
                canonicalUrl: $canonicalUrl,
                currentPage: $currentPage,
                nameAr: $nameAr,
                nameEn: $nameEn,
                taglineAr: $taglineAr,
                taglineEn: $taglineEn,
                identity: $identity,
                location: $location,
                contactLinks: $contactLinks,
                workingHours: $workingHours,
                logoUrl: $logoUrl,
                imageUrl: $ogImage,
                context: $context,
            )
            : null;

        return [
            'title' => $currentPage['title'],
            'description' => $currentPage['description'],
            'canonical_url' => $canonicalUrl,
            'robots' => $currentPage['robots'],
            'site_name' => "{$nameAr} | {$nameEn}",
            'locale' => 'ar_SA',
            'og_type' => $initialView === 'specialist_detail' ? 'profile' : 'website',
            'og_image' => $ogImage,
            'og_image_alt' => $currentPage['image_alt'] ?? "{$nameAr} | {$nameEn} {$taglineEn}",
            'og_image_width' => 1200,
            'og_image_height' => 630,
            'og_image_type' => $ogImageType,
            'twitter_card' => 'summary_large_image',
            'titles_by_view' => $titlesByView,
            'schema' => $schema,
        ];
    }

    /**
     * @return array<string, array{path: string, title: string, description: string, robots: string, breadcrumb_label: string}>
     */
    private function resolvePagesMetadata(string $nameAr, string $nameEn, string $city): array
    {
        $inCity = str_starts_with($city, 'ال') ? "ب{$city}" : "بال{$city}";

        return [
            'home' => [
                'path' => '/',
                'title' => "صالون تجميل نسائي في {$city} | صالون {$nameAr}",
                'description' => "صالون {$nameAr} للتجميل ({$nameEn}) صالون تجميل نسائي في {$city} بحي المصيف مخرج 5 للعناية بالشعر، البروتين، الصبغات، الأظافر، البشرة والمكياج.",
                'robots' => 'index, follow, max-image-preview:large',
                'breadcrumb_label' => 'الرئيسية',
            ],
            'services' => [
                'path' => '/services',
                'title' => "خدمات وأسعار صالون نسائي {$inCity} | {$nameAr}",
                'description' => "استعرضي قائمة خدمات وأسعار صالون {$nameAr} للتجميل في {$city}: قص وصبغ الشعر، معالجات البروتين، الاستشوار، المناكير والباديكير، البشرة والمكياج.",
                'robots' => 'index, follow, max-image-preview:large',
                'breadcrumb_label' => 'الخدمات والأسعار',
            ],
            'booking' => [
                'path' => '/booking',
                'title' => "حجز موعد صالون نسائي {$inCity} أونلاين | {$nameAr}",
                'description' => "احجزي موعدكِ أونلاين في صالون {$nameAr} للتجميل {$inCity}، اختاري الخدمة والأخصائية والوقت المناسب مع تأكيد فوري.",
                'robots' => 'index, follow, max-image-preview:large',
                'breadcrumb_label' => 'حجز موعد',
            ],
            'specialists' => [
                'path' => '/specialists',
                'title' => "أخصائيات التجميل والشعر {$inCity} | صالون {$nameAr}",
                'description' => "تعرّفي على فريق خبيرات التجميل والشعر والأظافر والبشرة المعتمدات في صالون {$nameAr} النسائي {$inCity} وتخصصات كل أخصائية.",
                'robots' => 'index, follow, max-image-preview:large',
                'breadcrumb_label' => 'فريق الأخصائيات',
            ],
            'about' => [
                'path' => '/about',
                'title' => "عن صالون {$nameAr} للتجميل {$inCity} | حي المصيف",
                'description' => "تعرفي على صالون {$nameAr} للتجميل {$inCity} في حي المصيف مخرج 5، أوقات العمل الرسمية ورؤيتنا في العناية بجمال المرأة.",
                'robots' => 'index, follow, max-image-preview:large',
                'breadcrumb_label' => 'عن الصالون',
            ],
            'contact' => [
                'path' => '/contact',
                'title' => "موقع وتواصل صالون {$nameAr} {$inCity} | حي المصيف",
                'description' => "تواصلي مع صالون {$nameAr} النسائي {$inCity} (حي المصيف مخرج 5) عبر الهاتف أو الواتساب واطلعي على الموقع على خرائط جوجل وساعات العمل.",
                'robots' => 'index, follow, max-image-preview:large',
                'breadcrumb_label' => 'تواصلي معنا',
            ],
            'privacy' => [
                'path' => '/privacy',
                'title' => "سياسة الخصوصية | صالون {$nameAr} {$city}",
                'description' => "سياسة الخصوصية وسرية البيانات في صالون {$nameAr} النسائي {$inCity} والتزامنا التام بخصوصية العميلات وبيانات الحجوزات.",
                'robots' => 'index, follow, max-image-preview:large',
                'breadcrumb_label' => 'سياسة الخصوصية',
            ],
            'account' => [
                'path' => '/profile',
                'title' => "حسابي وحجوزاتي | صالون {$nameAr}",
                'description' => "إدارة حسابكِ الشخصي ومتابعة حجوزاتكِ المؤكدة في صالون {$nameAr} النسائي {$inCity}.",
                'robots' => 'noindex, nofollow',
                'breadcrumb_label' => 'حسابي',
            ],
        ];
    }

    /**
     * @param  array<string, array{path: string, title: string, description: string, robots: string, breadcrumb_label: string}>  $pages
     * @param  array<string, mixed>  $context
     * @return array{path: string, title: string, description: string, robots: string, breadcrumb_label: string, image?: string, image_alt?: string}
     */
    private function resolveCurrentPage(
        string $initialView,
        array $pages,
        string $nameAr,
        string $city,
        array $context,
    ): array {
        if ($initialView === 'service_category' && ! empty($context['category'])) {
            /** @var array<string, mixed> $category */
            $category = $context['category'];
            $catName = trim((string) ($category['name'] ?? 'خدمات الصالون'));
            $catSlug = str_replace('_', '-', (string) ($category['slug'] ?? ''));
            $catSubtitle = trim((string) ($category['subtitle'] ?? ''));

            $inCity = str_starts_with($city, 'ال') ? "ب{$city}" : "بال{$city}";
            $description = $catSubtitle !== ''
                ? "{$catName} في صالون {$nameAr} النسائي {$inCity}: {$catSubtitle}"
                : "اطلعي على قائمة وأسعار {$catName} في صالون {$nameAr} للتجميل النسائي {$inCity} حي المصيف.";

            return [
                'path' => "/services/{$catSlug}",
                'title' => "{$catName} في {$city} — الأسعار والحجز | {$nameAr}",
                'description' => mb_substr($description, 0, 160),
                'robots' => 'index, follow, max-image-preview:large',
                'breadcrumb_label' => $catName,
            ];
        }

        if ($initialView === 'specialist_detail' && ! empty($context['specialist'])) {
            /** @var array<string, mixed> $specialist */
            $specialist = $context['specialist'];
            $spNameAr = trim((string) ($specialist['name_ar'] ?? $specialist['name'] ?? 'أخصائية تجميل'));
            $spRole = trim((string) ($specialist['role'] ?? 'أخصائية تجميل'));
            $spBio = trim((string) ($specialist['bio'] ?? ''));
            $spSlug = (string) ($specialist['id'] ?? '');

            $inCity = str_starts_with($city, 'ال') ? "ب{$city}" : "بال{$city}";
            $description = $spBio !== ''
                ? mb_substr($spBio, 0, 155)
                : "{$spNameAr}، {$spRole} في صالون {$nameAr} للتجميل النسائي {$inCity}.";

            $result = [
                'path' => "/specialists/{$spSlug}",
                'title' => "{$spNameAr} — {$spRole} | صالون {$nameAr} {$city}",
                'description' => $description,
                'robots' => 'index, follow, max-image-preview:large',
                'breadcrumb_label' => $spNameAr,
                'image_alt' => "{$spNameAr} - {$spRole}",
            ];

            if (! empty($specialist['has_custom_avatar']) && ! empty($specialist['avatar'])) {
                $result['image'] = (string) $specialist['avatar'];
            }

            return $result;
        }

        return $pages[$initialView] ?? $pages['home'];
    }

    /**
     * @param  array{path: string, title: string, description: string, robots: string, breadcrumb_label: string}  $currentPage
     * @param  array<string, mixed>  $identity
     * @param  array<string, mixed>  $location
     * @param  array<string, mixed>  $contactLinks
     * @param  array<string, mixed>  $workingHours
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function buildStructuredDataGraph(
        string $initialView,
        string $baseUrl,
        string $canonicalUrl,
        array $currentPage,
        string $nameAr,
        string $nameEn,
        string $taglineAr,
        string $taglineEn,
        array $identity,
        array $location,
        array $contactLinks,
        array $workingHours,
        string $logoUrl,
        string $imageUrl,
        array $context,
    ): array {
        $graph = [
            $this->buildBeautySalonNode(
                baseUrl: $baseUrl,
                nameAr: $nameAr,
                nameEn: $nameEn,
                taglineAr: $taglineAr,
                taglineEn: $taglineEn,
                identity: $identity,
                location: $location,
                contactLinks: $contactLinks,
                workingHours: $workingHours,
                logoUrl: $logoUrl,
                imageUrl: $imageUrl,
                context: $context,
            ),
            [
                '@type' => 'WebSite',
                '@id' => "{$baseUrl}/#website",
                'url' => "{$baseUrl}/",
                'name' => "{$nameAr} | {$nameEn}",
                'inLanguage' => 'ar-SA',
                'publisher' => ['@id' => "{$baseUrl}/#beauty-salon"],
            ],
            $this->buildWebPageNode(
                initialView: $initialView,
                baseUrl: $baseUrl,
                canonicalUrl: $canonicalUrl,
                currentPage: $currentPage,
                imageUrl: $imageUrl,
            ),
        ];

        $breadcrumbNode = $this->buildBreadcrumbNode($initialView, $baseUrl, $canonicalUrl, $currentPage);
        if ($breadcrumbNode !== null) {
            $graph[] = $breadcrumbNode;
        }

        if ($initialView === 'service_category' && ! empty($context['category'])) {
            $graph[] = $this->buildServiceCategoryOfferCatalogNode($baseUrl, $canonicalUrl, $context['category']);
        }

        if ($initialView === 'specialist_detail' && ! empty($context['specialist'])) {
            $graph[] = $this->buildSpecialistPersonNode($baseUrl, $canonicalUrl, $context['specialist']);
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
    }

    /**
     * @param  array<string, mixed>  $identity
     * @param  array<string, mixed>  $location
     * @param  array<string, mixed>  $contactLinks
     * @param  array<string, mixed>  $workingHours
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function buildBeautySalonNode(
        string $baseUrl,
        string $nameAr,
        string $nameEn,
        string $taglineAr,
        string $taglineEn,
        array $identity,
        array $location,
        array $contactLinks,
        array $workingHours,
        string $logoUrl,
        string $imageUrl,
        array $context,
    ): array {
        $desc1 = trim((string) ($identity['description_line1'] ?? ''));
        $desc2 = trim((string) ($identity['description_line2'] ?? ''));
        $brandDescription = trim("{$desc1} {$desc2}");
        if ($brandDescription === '') {
            $brandDescription = 'وجهتكِ الفاخرة المتكاملة للعناية بالشعر والأظافر والجمال في الرياض.';
        }

        $openDays = $this->resolveOpenDays($workingHours);

        $sameAs = array_values(array_filter([
            $contactLinks['instagram'] ?? null,
            $contactLinks['tiktok'] ?? null,
            $contactLinks['snapchat'] ?? null,
        ], static fn (mixed $url): bool => is_string($url) && trim($url) !== ''));

        $city = (string) ($location['city'] ?? 'الرياض');
        $district = (string) ($location['district'] ?? 'حي المصيف');

        $images = [$imageUrl];
        foreach ($identity['hero_slides'] ?? [] as $slide) {
            if (! empty($slide['img'])) {
                $images[] = $this->resolveAbsoluteUrl($baseUrl, (string) $slide['img']);
            }
        }
        $images = array_values(array_unique($images));

        $areaServed = [
            ['@type' => 'City', 'name' => $city],
            ['@type' => 'Place', 'name' => "{$district}، {$city}"],
        ];
        foreach ($context['districts'] ?? [] as $districtName) {
            if (is_string($districtName) && trim($districtName) !== '') {
                $areaServed[] = ['@type' => 'Place', 'name' => trim($districtName)];
            }
        }

        $schema = [
            '@type' => 'BeautySalon',
            '@id' => "{$baseUrl}/#beauty-salon",
            'name' => "{$nameAr} | {$nameEn} {$taglineEn}",
            'alternateName' => array_values(array_unique([
                $nameAr,
                $nameEn,
                $taglineAr,
                "صالون {$nameAr}",
                "صالون {$nameAr} للتجميل",
            ])),
            'description' => $brandDescription,
            'url' => "{$baseUrl}/",
            'logo' => $logoUrl,
            'image' => count($images) === 1 ? $images[0] : $images,
            'priceRange' => '$$',
            'areaServed' => $areaServed,
            'knowsAbout' => [
                'صالون تجميل نسائي',
                'قص وصبغ الشعر',
                'معالجات الشعر والبروتين',
                'الاستشوار والتساريح',
                'المناكير والباديكير',
                'العناية بالبشرة والرموش',
                'المكياج',
            ],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => (string) ($location['full_address_ar'] ?? 'الرياض - حي المصيف، مخرج 5، شارع زهير بن أبي سلمى'),
                'addressLocality' => $city,
                'addressRegion' => $city,
                'postalCode' => '12468',
                'addressCountry' => 'SA',
            ],
            'openingHoursSpecification' => [
                [
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => $openDays,
                    'opens' => (string) ($workingHours['hours_from'] ?? '14:00'),
                    'closes' => (string) ($workingHours['hours_to'] ?? '22:00'),
                ],
            ],
            'potentialAction' => [
                '@type' => 'ReserveAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => "{$baseUrl}/booking",
                    'actionPlatform' => [
                        'https://schema.org/DesktopWebPlatform',
                        'https://schema.org/MobileWebPlatform',
                    ],
                ],
                'result' => [
                    '@type' => 'Reservation',
                    'name' => "حجز موعد في صالون {$nameAr}",
                ],
            ],
        ];

        $telephone = $this->formatInternationalPhone(isset($contactLinks['phone']) ? (string) $contactLinks['phone'] : null);
        if ($telephone !== null) {
            $schema['telephone'] = $telephone;
        }

        $email = isset($contactLinks['email']) ? trim((string) $contactLinks['email']) : '';
        if ($email !== '') {
            $schema['email'] = $email;
        }

        $lat = $location['coordinates']['lat'] ?? null;
        $lng = $location['coordinates']['lng'] ?? null;
        if (is_numeric($lat) && is_numeric($lng)) {
            $schema['geo'] = [
                '@type' => 'GeoCoordinates',
                'latitude' => (float) $lat,
                'longitude' => (float) $lng,
            ];
        }

        $mapsUrl = isset($location['google_maps_url']) ? trim((string) $location['google_maps_url']) : '';
        if ($mapsUrl !== '') {
            $schema['hasMap'] = $mapsUrl;
        }

        if ($sameAs !== []) {
            $schema['sameAs'] = $sameAs;
        }

        if (! empty($context['offerCatalog']) && is_array($context['offerCatalog'])) {
            $schema['hasOfferCatalog'] = $this->buildRootOfferCatalog($baseUrl, $nameAr, $context['offerCatalog']);
        }

        return $schema;
    }

    /**
     * @param  array{path: string, title: string, description: string, robots: string, breadcrumb_label: string}  $currentPage
     * @return array<string, mixed>
     */
    private function buildWebPageNode(
        string $initialView,
        string $baseUrl,
        string $canonicalUrl,
        array $currentPage,
        string $imageUrl,
    ): array {
        $pageType = match ($initialView) {
            'about' => 'AboutPage',
            'contact' => 'ContactPage',
            'services', 'service_category', 'specialists' => 'CollectionPage',
            'specialist_detail' => 'ProfilePage',
            default => 'WebPage',
        };

        $node = [
            '@type' => $pageType,
            '@id' => "{$canonicalUrl}#webpage",
            'url' => $canonicalUrl,
            'name' => $currentPage['title'],
            'description' => $currentPage['description'],
            'inLanguage' => 'ar-SA',
            'isPartOf' => ['@id' => "{$baseUrl}/#website"],
            'about' => ['@id' => "{$baseUrl}/#beauty-salon"],
            'primaryImageOfPage' => [
                '@type' => 'ImageObject',
                'url' => $imageUrl,
            ],
        ];

        if ($initialView !== 'home') {
            $node['breadcrumb'] = ['@id' => "{$canonicalUrl}#breadcrumb"];
        }

        return $node;
    }

    /**
     * @param  array{path: string, title: string, description: string, robots: string, breadcrumb_label: string}  $currentPage
     * @return ?array<string, mixed>
     */
    private function buildBreadcrumbNode(
        string $initialView,
        string $baseUrl,
        string $canonicalUrl,
        array $currentPage,
    ): ?array {
        if ($initialView === 'home') {
            return null;
        }

        $items = [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'الرئيسية',
                'item' => "{$baseUrl}/",
            ],
        ];

        if ($initialView === 'service_category') {
            $items[] = [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => 'الخدمات والأسعار',
                'item' => "{$baseUrl}/services",
            ];
            $items[] = [
                '@type' => 'ListItem',
                'position' => 3,
                'name' => $currentPage['breadcrumb_label'],
                'item' => $canonicalUrl,
            ];
        } elseif ($initialView === 'specialist_detail') {
            $items[] = [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => 'فريق الأخصائيات',
                'item' => "{$baseUrl}/specialists",
            ];
            $items[] = [
                '@type' => 'ListItem',
                'position' => 3,
                'name' => $currentPage['breadcrumb_label'],
                'item' => $canonicalUrl,
            ];
        } else {
            $items[] = [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => $currentPage['breadcrumb_label'],
                'item' => $canonicalUrl,
            ];
        }

        return [
            '@type' => 'BreadcrumbList',
            '@id' => "{$canonicalUrl}#breadcrumb",
            'itemListElement' => $items,
        ];
    }

    /**
     * @param  array<int, array{slug: string, name: string, subtitle?: string}>  $categories
     * @return array<string, mixed>
     */
    private function buildRootOfferCatalog(string $baseUrl, string $nameAr, array $categories): array
    {
        $items = [];
        foreach ($categories as $cat) {
            $cleanSlug = str_replace('_', '-', (string) ($cat['slug'] ?? ''));
            $items[] = [
                '@type' => 'OfferCatalog',
                'name' => (string) ($cat['name'] ?? ''),
                'url' => "{$baseUrl}/services/{$cleanSlug}",
            ];
        }

        return [
            '@type' => 'OfferCatalog',
            'name' => "خدمات صالون {$nameAr}",
            'itemListElement' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $category
     * @return array<string, mixed>
     */
    private function buildServiceCategoryOfferCatalogNode(string $baseUrl, string $canonicalUrl, array $category): array
    {
        $offers = [];
        foreach ($category['services'] ?? [] as $service) {
            $serviceNode = [
                '@type' => 'Service',
                'name' => (string) ($service['name'] ?? ''),
                'provider' => ['@id' => "{$baseUrl}/#beauty-salon"],
            ];

            if (! empty($service['description'])) {
                $serviceNode['description'] = (string) $service['description'];
            }

            $offer = [
                '@type' => 'Offer',
                'itemOffered' => $serviceNode,
                'priceCurrency' => 'SAR',
                'availability' => 'https://schema.org/InStock',
            ];

            if (isset($service['base_price']) && is_numeric($service['base_price']) && (float) $service['base_price'] > 0) {
                $offer['price'] = (float) $service['base_price'];
            }

            $offers[] = $offer;
        }

        return [
            '@type' => 'OfferCatalog',
            '@id' => "{$canonicalUrl}#offer-catalog",
            'name' => (string) ($category['name'] ?? ''),
            'url' => $canonicalUrl,
            'itemListElement' => $offers,
        ];
    }

    /**
     * @param  array<string, mixed>  $specialist
     * @return array<string, mixed>
     */
    private function buildSpecialistPersonNode(string $baseUrl, string $canonicalUrl, array $specialist): array
    {
        $node = [
            '@type' => 'Person',
            '@id' => "{$canonicalUrl}#specialist",
            'name' => (string) ($specialist['name_ar'] ?? $specialist['name'] ?? ''),
            'jobTitle' => (string) ($specialist['role'] ?? ''),
            'url' => $canonicalUrl,
            'worksFor' => ['@id' => "{$baseUrl}/#beauty-salon"],
        ];

        if (! empty($specialist['bio'])) {
            $node['description'] = (string) $specialist['bio'];
        }

        if (! empty($specialist['has_custom_avatar']) && ! empty($specialist['avatar'])) {
            $node['image'] = $this->resolveAbsoluteUrl($baseUrl, (string) $specialist['avatar']);
        }

        return $node;
    }

    /**
     * @param  array<string, mixed>  $workingHours
     * @return array<int, string>
     */
    private function resolveOpenDays(array $workingHours): array
    {
        if (! empty($workingHours['open_days']) && is_array($workingHours['open_days'])) {
            return array_values($workingHours['open_days']);
        }

        $hoursText = (string) ($workingHours['hours_ar'] ?? '');
        $openDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        if ($hoursText !== '' && ! str_contains($hoursText, 'الأحد')) {
            $openDays[] = 'Sunday';
        }

        return $openDays;
    }

    private function resolveAbsoluteUrl(string $baseUrl, string $pathOrUrl): string
    {
        $trimmed = trim($pathOrUrl);
        if ($trimmed === '') {
            return "{$baseUrl}/";
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        return $baseUrl.'/'.ltrim($trimmed, '/');
    }

    private function formatInternationalPhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $phone);
        if ($digits === null || $digits === '') {
            return null;
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '05')) {
            return '+966'.substr($digits, 1);
        }

        if (strlen($digits) === 12 && str_starts_with($digits, '966')) {
            return '+'.$digits;
        }

        return trim($phone);
    }
}
