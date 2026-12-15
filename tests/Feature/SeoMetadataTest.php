<?php

declare(strict_types=1);

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Setting;
use App\Models\Specialist;
use App\Services\Cache\HairlineCacheService;

test('public pages render unique title, description, canonical url, hreflang, and open graph tags without duplicate hidden tabs', function (
    string $path,
    string $expectedTitle,
    string $expectedDescriptionFragment,
    string $expectedCanonical,
    string $expectedViewMarker,
    string $unexpectedViewMarker,
): void {
    $response = $this->get($path);

    $response->assertOk()
        ->assertSee("<title>{$expectedTitle}</title>", false)
        ->assertSee('<meta name="description" content="', false)
        ->assertSee($expectedDescriptionFragment)
        ->assertSee('<meta name="robots" content="index, follow, max-image-preview:large">', false)
        ->assertSee("<link rel=\"canonical\" href=\"{$expectedCanonical}\">", false)
        ->assertSee("<link rel=\"alternate\" hreflang=\"ar-SA\" href=\"{$expectedCanonical}\">", false)
        ->assertSee('<meta property="og:type" content="website">', false)
        ->assertSee('<meta property="og:locale" content="ar_SA">', false)
        ->assertSee("<meta property=\"og:url\" content=\"{$expectedCanonical}\">", false)
        ->assertSee('<meta property="og:image:width" content="1200">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
        ->assertSee($expectedViewMarker, false)
        ->assertDontSee($unexpectedViewMarker, false)
        ->assertDontSee('user-scalable=no', false)
        ->assertDontSee('src=""', false);

    $html = (string) $response->getContent();
    expect(substr_count($html, '<main '))->toBe(1)
        ->and(preg_match_all('/<h1\b/i', $html))->toBe(1);
})->with([
    'home' => [
        '/',
        'صالون تجميل نسائي في الرياض | صالون هيرلاين',
        'صالون تجميل نسائي في الرياض بحي المصيف',
        'https://hairline.sa/',
        'id="mainHomeView"',
        'id="servicesTabView"',
    ],
    'services' => [
        '/services',
        'خدمات وأسعار صالون نسائي بالرياض | هيرلاين',
        'قائمة خدمات وأسعار صالون هيرلاين للتجميل في الرياض',
        'https://hairline.sa/services',
        'id="servicesTabView"',
        'id="mainHomeView"',
    ],
    'booking' => [
        '/booking',
        'حجز موعد صالون نسائي بالرياض أونلاين | هيرلاين',
        'احجزي موعدكِ أونلاين في صالون هيرلاين للتجميل بالرياض',
        'https://hairline.sa/booking',
        'id="bookingTabView"',
        'id="servicesTabView"',
    ],
    'specialists' => [
        '/specialists',
        'أخصائيات التجميل والشعر بالرياض | صالون هيرلاين',
        'فريق خبيرات التجميل والشعر والأظافر والبشرة المعتمدات',
        'https://hairline.sa/specialists',
        'id="specialistsTabView"',
        'id="servicesTabView"',
    ],
    'about' => [
        '/about',
        'عن صالون هيرلاين للتجميل بالرياض | حي المصيف',
        'صالون هيرلاين للتجميل بالرياض في حي المصيف مخرج 5',
        'https://hairline.sa/about',
        'id="aboutTabView"',
        'id="servicesTabView"',
    ],
    'contact' => [
        '/contact',
        'موقع وتواصل صالون هيرلاين بالرياض | حي المصيف',
        'تواصلي مع صالون هيرلاين النسائي بالرياض',
        'https://hairline.sa/contact',
        'id="contactTabView"',
        'id="servicesTabView"',
    ],
    'privacy' => [
        '/privacy',
        'سياسة الخصوصية | صالون هيرلاين الرياض',
        'سياسة الخصوصية وسرية البيانات في صالون هيرلاين النسائي بالرياض',
        'https://hairline.sa/privacy',
        'id="privacyTabView"',
        'id="servicesTabView"',
    ],
]);

test('requests on www subdomain emit canonical and og urls pointing to apex hairline.sa domain', function (): void {
    $response = $this->withServerVariables(['HTTP_HOST' => 'www.hairline.sa'])
        ->get('/services');

    $response->assertOk()
        ->assertSee('<link rel="canonical" href="https://hairline.sa/services">', false)
        ->assertSee('<meta property="og:url" content="https://hairline.sa/services">', false);
});

test('account routes emit noindex nofollow robots meta and X-Robots-Tag header without conflicting canonical', function (string $path): void {
    $response = $this->get($path);

    $response->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<title>حسابي وحجوزاتي | صالون هيرلاين</title>', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertSee('<section id="accountTabView" class=" flex-1', false)
        ->assertDontSee('<section id="accountTabView" class="hidden', false)
        ->assertDontSee('<link rel="canonical"', false)
        ->assertDontSee('application/ld+json', false);
})->with(['/profile', '/my-bookings', '/bookings']);

test('health check route emits X-Robots-Tag noindex header', function (): void {
    $this->get('/up')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

test('home page renders crawlable internal links for all public routes', function (): void {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('href="'.route('services').'"', false)
        ->assertSee('href="'.route('booking').'"', false)
        ->assertSee('href="'.route('specialists').'"', false)
        ->assertSee('href="'.route('about').'"', false)
        ->assertSee('href="'.route('contact').'"', false)
        ->assertSee('href="'.route('privacy').'"', false);
});

test('home page renders valid linked @graph JSON-LD schema with BeautySalon, WebSite, WebPage, ReserveAction, and escapes script tags', function (): void {
    Setting::setSetting('description_line1', 'صالون </script> فاخر');
    HairlineCacheService::clearSalonInfo();

    $response = $this->get('/');

    $response->assertOk();

    $html = (string) $response->getContent();
    expect($html)->toMatch('/<script id="hairlineJsonLd" type="application\/ld\+json">(.*?)<\/script>/s');

    preg_match('/<script id="hairlineJsonLd" type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);
    expect($matches[1] ?? '')->not->toContain('</script>');

    $schema = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
    expect($schema['@context'])->toBe('https://schema.org')
        ->and($schema['@graph'])->toBeArray();

    $nodesByType = collect($schema['@graph'])->keyBy('@type');

    $salon = $nodesByType->get('BeautySalon');
    expect($salon)->not->toBeNull()
        ->and($salon['@id'])->toBe('https://hairline.sa/#beauty-salon')
        ->and($salon['url'])->toBe('https://hairline.sa/')
        ->and($salon['logo'])->toBe('https://hairline.sa/images/logo.png')
        ->and($salon['telephone'])->toBe('+966548857705')
        ->and($salon['email'])->toBe('info@hairline.sa')
        ->and($salon['areaServed'][0]['name'])->toBe('الرياض')
        ->and($salon['knowsAbout'])->toContain('صالون تجميل نسائي', 'معالجات الشعر والبروتين')
        ->and($salon['address']['addressCountry'])->toBe('SA')
        ->and($salon['potentialAction']['@type'])->toBe('ReserveAction')
        ->and($salon['potentialAction']['target']['urlTemplate'])->toBe('https://hairline.sa/booking');

    expect($nodesByType->get('WebSite')['@id'])->toBe('https://hairline.sa/#website');
    expect($nodesByType->get('WebPage')['@id'])->toBe('https://hairline.sa/#webpage');
});

test('service category landing page renders existing database content, back button, BreadcrumbList, and OfferCatalog schema', function (): void {
    $category = ServiceCategory::query()->updateOrCreate(
        ['slug' => 'hair_treatments'],
        [
            'name' => ['ar' => 'معالجات الشعر', 'en' => 'HAIR TREATMENTS'],
            'subtitle' => ['ar' => 'عناية متخصصة للشعر', 'en' => 'Specialized hair care'],
            'sort_order' => 1,
            'is_active' => true,
        ],
    );

    Service::query()->updateOrCreate(
        ['code' => 'SEO-TRT-01'],
        [
            'category_id' => $category->id,
            'name' => ['ar' => 'جلسة بروتين للشعر', 'en' => 'Hair Protein'],
            'base_price' => 450,
            'duration_minutes' => 90,
            'is_active' => true,
            'sort_order' => 0,
        ],
    );

    $this->get('/services/hair_treatments')
        ->assertRedirect('/services/hair-treatments')
        ->assertStatus(301);

    $response = $this->get('/services/hair-treatments');

    $response->assertOk()
        ->assertSee('معالجات الشعر')
        ->assertSee('جلسة بروتين للشعر')
        ->assertSee('العودة إلى الخدمات')
        ->assertSee('href="'.route('services').'"', false)
        ->assertSee('<link rel="canonical" href="https://hairline.sa/services/hair-treatments">', false);

    preg_match('/<script id="hairlineJsonLd" type="application\/ld\+json">(.*?)<\/script>/s', (string) $response->getContent(), $matches);
    $schema = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
    $nodesByType = collect($schema['@graph'])->keyBy('@type');

    expect($nodesByType->get('BreadcrumbList'))->not->toBeNull();
    $offerPrices = collect($nodesByType->get('OfferCatalog')['itemListElement'])->pluck('price')->all();
    expect($offerPrices)->toContain(450);

    $this->get('/services/non-existent-category')->assertNotFound();
});

test('specialist detail page renders exact modal content, back button, and Person schema', function (): void {
    Specialist::query()->create([
        'slug' => 'sara-hair',
        'name' => ['ar' => 'سارة', 'en' => 'Sara'],
        'role' => ['ar' => 'خبيرة معالجات الشعر', 'en' => 'Hair Treatment Expert'],
        'experience' => ['ar' => '8 سنوات خبرة', 'en' => '8 Years'],
        'bio' => ['ar' => 'متخصصة في المعالجات والصبغات الاحترافية.', 'en' => 'Specialist in treatments.'],
        'avatar_url' => 'images/specialists/sara.webp',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    HairlineCacheService::clearSpecialists();

    $response = $this->get('/specialists/sara-hair');

    $response->assertOk()
        ->assertSee('سارة')
        ->assertSee('خبيرة معالجات الشعر')
        ->assertSee('متخصصة في المعالجات والصبغات الاحترافية.')
        ->assertSee('العودة إلى الأخصائيات')
        ->assertSee('href="'.route('specialists').'"', false)
        ->assertSee('src="/images/specialists/sara.webp"', false)
        ->assertSee('<link rel="canonical" href="https://hairline.sa/specialists/sara-hair">', false);

    preg_match('/<script id="hairlineJsonLd" type="application\/ld\+json">(.*?)<\/script>/s', (string) $response->getContent(), $matches);
    $schema = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
    $nodesByType = collect($schema['@graph'])->keyBy('@type');

    expect($nodesByType->get('Person')['name'])->toBe('سارة')
        ->and($nodesByType->get('Person')['worksFor']['@id'])->toBe('https://hairline.sa/#beauty-salon')
        ->and($nodesByType->get('BreadcrumbList'))->not->toBeNull();

    $this->get('/specialists/unknown-specialist')->assertNotFound();
});

test('booking page includes mobile booking bottom summary bar and floating confirm container', function (): void {
    $this->get('/booking')
        ->assertOk()
        ->assertSee('id="mobileBookingBottomBar"', false)
        ->assertSee('id="mobileBookingSummarySheet"', false)
        ->assertSee('id="floatingBookingConfirmContainer"', false);
});

test('dynamic sitemap.xml includes public pages, service categories, and specialists with valid XML', function (): void {
    ServiceCategory::query()->updateOrCreate(
        ['slug' => 'hair_care'],
        [
            'name' => ['ar' => 'العناية بالشعر', 'en' => 'Hair Care'],
            'sort_order' => 1,
            'is_active' => true,
        ],
    );

    Specialist::query()->updateOrCreate(
        ['slug' => 'noura'],
        [
            'name' => ['ar' => 'نورة', 'en' => 'Noura'],
            'role' => ['ar' => 'أخصائية تجميل', 'en' => 'Beauty Specialist'],
            'experience' => ['ar' => '5 سنوات', 'en' => '5 Years'],
            'sort_order' => 1,
            'is_active' => true,
        ],
    );

    HairlineCacheService::clearAll();

    $response = $this->get('/sitemap.xml');

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>https://hairline.sa/</loc>', false)
        ->assertSee('<loc>https://hairline.sa/services</loc>', false)
        ->assertSee('<loc>https://hairline.sa/services/hair-care</loc>', false)
        ->assertSee('<loc>https://hairline.sa/specialists/noura</loc>', false)
        ->assertDontSee('<changefreq>', false)
        ->assertDontSee('<priority>', false);
});
