<?php

declare(strict_types=1);

namespace App\Services\FrontData;

/**
 * Builds per-route SEO metadata, Open Graph tags, and BeautySalon JSON-LD
 * structured data from already-loaded salon identity and location data.
 */
class SeoDataService
{
    /**
     * @param  array<string, mixed>  $identity
     * @param  array<string, mixed>  $location
     * @param  array<string, mixed>  $contactLinks
     * @param  array<string, mixed>  $workingHours
     * @return array{
     *     title: string,
     *     description: string,
     *     canonical_url: string,
     *     robots: string,
     *     site_name: string,
     *     locale: string,
     *     og_type: string,
     *     og_image: string,
     *     og_image_alt: string,
     *     twitter_card: string,
     *     titles_by_view: array<string, string>,
     *     schema: array<string, mixed>
     * }
     */
    public function buildMetadata(
        string $initialView,
        array $identity,
        array $location,
        array $contactLinks,
        array $workingHours,
    ): array {
        $baseUrl = rtrim((string) config('brand.canonical_url', 'https://hairline.sa'), '/');
        if ($baseUrl === '') {
            $baseUrl = 'https://hairline.sa';
        }

        $nameAr = trim((string) ($identity['name_ar'] ?? 'هيرلاين')) ?: 'هيرلاين';
        $nameEn = trim((string) ($identity['name_en'] ?? 'HAIRLINE')) ?: 'HAIRLINE';
        $taglineAr = trim((string) ($identity['tagline_ar'] ?? 'صالون هيرلاين النسائي')) ?: 'صالون هيرلاين النسائي';
        $taglineEn = trim((string) ($identity['tagline_en'] ?? 'BEAUTY SALON')) ?: 'BEAUTY SALON';

        $pages = $this->resolvePagesMetadata($nameAr, $nameEn, $taglineEn);
        $currentPage = $pages[$initialView] ?? $pages['home'];

        $path = $currentPage['path'];
        $canonicalUrl = $path === '/' ? $baseUrl.'/' : $baseUrl.$path;

        $heroSlideImage = $identity['hero_slides'][0]['img'] ?? '/images/salon/reception-desk.jpg';
        $ogImage = $this->resolveAbsoluteUrl($baseUrl, (string) $heroSlideImage);
        $logoUrl = $this->resolveAbsoluteUrl($baseUrl, (string) ($identity['logo_url'] ?? '/images/logo.png'));

        $titlesByView = [];
        foreach ($pages as $view => $pageMeta) {
            $titlesByView[$view] = $pageMeta['title'];
        }

        return [
            'title' => $currentPage['title'],
            'description' => $currentPage['description'],
            'canonical_url' => $canonicalUrl,
            'robots' => $currentPage['robots'],
            'site_name' => "{$nameAr} | {$nameEn}",
            'locale' => 'ar_SA',
            'og_type' => 'website',
            'og_image' => $ogImage,
            'og_image_alt' => "{$nameAr} | {$nameEn} {$taglineEn}",
            'twitter_card' => 'summary_large_image',
            'titles_by_view' => $titlesByView,
            'schema' => $this->buildBeautySalonSchema(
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
                imageUrl: $ogImage,
            ),
        ];
    }

    /**
     * @return array<string, array{path: string, title: string, description: string, robots: string}>
     */
    private function resolvePagesMetadata(string $nameAr, string $nameEn, string $taglineEn): array
    {
        $brandShort = "{$nameAr} للتجميل - {$nameEn}";

        return [
            'home' => [
                'path' => '/',
                'title' => "صالون {$nameAr} للتجميل | صالون نسائي بالرياض - {$nameEn} {$taglineEn}",
                'description' => 'صالون هيرلاين للتجميل (HAIRLINE) صالون تجميل نسائي بالرياض في حي المصيف، وجهتكِ للعناية بالشعر والمعالجات، البروتين، الصبغات، الأظافر، البشرة والمكياج بأيدي خبيرات.',
                'robots' => 'index, follow, max-image-preview:large',
            ],
            'services' => [
                'path' => '/services',
                'title' => "خدمات صالون تجميل نسائي بالرياض والأسعار | {$brandShort}",
                'description' => 'استعرضي قائمة خدمات وأسعار صالون هيرلاين للتجميل بالرياض: قص وصبغ الشعر، معالجات البروتين والكيراتين، الاستشوار، المناكير والباديكير، العناية بالبشرة والمكياج.',
                'robots' => 'index, follow, max-image-preview:large',
            ],
            'booking' => [
                'path' => '/booking',
                'title' => "حجز موعد صالون نسائي بالرياض أونلاين | {$brandShort}",
                'description' => 'احجزي موعدكِ أونلاين في صالون هيرلاين للتجميل بالرياض، صالون نسائي متكامل يتيح لكِ اختيار الخدمة والأخصائية والوقت المناسب مع تأكيد فوري.',
                'robots' => 'index, follow, max-image-preview:large',
            ],
            'specialists' => [
                'path' => '/specialists',
                'title' => "فريق الأخصائيات في صالون {$nameAr} للتجميل بالرياض | {$nameEn}",
                'description' => 'تعرّفي على فريق خبيرات التجميل والشعر والأظافر والبشرة المعتمدات في صالون هيرلاين النسائي بالرياض وتخصصات كل أخصائية.',
                'robots' => 'index, follow, max-image-preview:large',
            ],
            'about' => [
                'path' => '/about',
                'title' => "عن صالون {$nameAr} للتجميل - صالون نسائي بالرياض | {$nameEn}",
                'description' => 'تعرفي على قصة صالون هيرلاين للتجميل بالرياض منذ 2020، صالون تجميل نسائي في حي المصيف مخرج 5، أوقات العمل الرسمية ورؤيتنا في العناية بجمال المرأة.',
                'robots' => 'index, follow, max-image-preview:large',
            ],
            'contact' => [
                'path' => '/contact',
                'title' => "تواصلي مع صالون {$nameAr} بالرياض والموقع | {$nameEn}",
                'description' => 'تواصلي مع صالون هيرلاين للتجميل بالرياض (حي المصيف مخرج 5) عبر الهاتف أو الواتساب، واطلعي على موقع الصالون النسائي على خرائط جوجل وساعات العمل.',
                'robots' => 'index, follow, max-image-preview:large',
            ],
            'privacy' => [
                'path' => '/privacy',
                'title' => "سياسة الخصوصية وسرية البيانات | {$brandShort}",
                'description' => 'سياسة الخصوصية وسرية البيانات في صالون هيرلاين النسائي بالرياض والتزامنا التام بخصوصية العميلات وبيانات الحجوزات.',
                'robots' => 'index, follow, max-image-preview:large',
            ],
            'account' => [
                'path' => '/profile',
                'title' => "حسابي وحجوزاتي | {$nameAr} - {$nameEn}",
                'description' => 'إدارة حسابكِ الشخصي ومتابعة حجوزاتكِ المؤكدة في صالون هيرلاين النسائي بالرياض.',
                'robots' => 'noindex, nofollow',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $identity
     * @param  array<string, mixed>  $location
     * @param  array<string, mixed>  $contactLinks
     * @param  array<string, mixed>  $workingHours
     * @return array<string, mixed>
     */
    private function buildBeautySalonSchema(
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
    ): array {
        $desc1 = trim((string) ($identity['description_line1'] ?? ''));
        $desc2 = trim((string) ($identity['description_line2'] ?? ''));
        $brandDescription = trim("{$desc1} {$desc2}");
        if ($brandDescription === '') {
            $brandDescription = 'وجهتكِ الفاخرة المتكاملة للعناية بالشعر والأظافر والجمال في الرياض.';
        }

        $hoursText = (string) ($workingHours['hours_ar'] ?? '');
        $openDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        if ($hoursText !== '' && ! str_contains($hoursText, 'عدا الأحد')) {
            $openDays[] = 'Sunday';
        }

        $sameAs = array_values(array_filter([
            $contactLinks['instagram'] ?? null,
            $contactLinks['tiktok'] ?? null,
            $contactLinks['snapchat'] ?? null,
        ], static fn (mixed $url): bool => is_string($url) && trim($url) !== ''));

        $city = (string) ($location['city'] ?? 'الرياض');
        $district = (string) ($location['district'] ?? 'حي المصيف');

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'BeautySalon',
            '@id' => "{$baseUrl}/#beauty-salon",
            'name' => "{$nameAr} | {$nameEn} {$taglineEn}",
            'alternateName' => array_values(array_unique([
                $nameAr,
                $nameEn,
                $taglineAr,
                "{$nameAr} للتجميل",
                "صالون {$nameAr} للتجميل",
                "صالون نسائي ب{$city}",
                "صالون تجميل نسائي ب{$city}",
            ])),
            'description' => $brandDescription,
            'url' => "{$baseUrl}/",
            'logo' => $logoUrl,
            'image' => $imageUrl,
            'priceRange' => '$$',
            'areaServed' => [
                ['@type' => 'City', 'name' => $city],
                ['@type' => 'Place', 'name' => "{$district}، {$city}"],
            ],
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

        return $schema;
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
