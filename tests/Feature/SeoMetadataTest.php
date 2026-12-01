<?php

declare(strict_types=1);

use App\Models\Setting;
use App\Services\Cache\HairlineCacheService;

test('public pages render unique title, description, canonical url, and open graph tags', function (
    string $path,
    string $expectedTitle,
    string $expectedDescriptionFragment,
    string $expectedCanonical,
): void {
    $response = $this->get($path);

    $response->assertOk()
        ->assertSee("<title>{$expectedTitle}</title>", false)
        ->assertSee('<meta name="description" content="', false)
        ->assertSee($expectedDescriptionFragment)
        ->assertSee('<meta name="robots" content="index, follow, max-image-preview:large">', false)
        ->assertSee("<link rel=\"canonical\" href=\"{$expectedCanonical}\">", false)
        ->assertSee('<meta property="og:type" content="website">', false)
        ->assertSee('<meta property="og:locale" content="ar_SA">', false)
        ->assertSee("<meta property=\"og:url\" content=\"{$expectedCanonical}\">", false)
        ->assertSee('<meta property="og:image" content="https://hairline.sa/images/salon/reception-desk.jpg">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
})->with([
    'home' => [
        '/',
        'صالون هيرلاين للتجميل | صالون نسائي بالرياض - HAIRLINE BEAUTY SALON',
        'صالون تجميل نسائي بالرياض في حي المصيف',
        'https://hairline.sa/',
    ],
    'services' => [
        '/services',
        'خدمات صالون تجميل نسائي بالرياض والأسعار | هيرلاين للتجميل - HAIRLINE',
        'قائمة خدمات وأسعار صالون هيرلاين للتجميل بالرياض',
        'https://hairline.sa/services',
    ],
    'booking' => [
        '/booking',
        'حجز موعد صالون نسائي بالرياض أونلاين | هيرلاين للتجميل - HAIRLINE',
        'احجزي موعدكِ أونلاين في صالون هيرلاين للتجميل بالرياض',
        'https://hairline.sa/booking',
    ],
    'specialists' => [
        '/specialists',
        'فريق الأخصائيات في صالون هيرلاين للتجميل بالرياض | HAIRLINE',
        'فريق خبيرات التجميل والشعر والأظافر والبشرة المعتمدات',
        'https://hairline.sa/specialists',
    ],
    'about' => [
        '/about',
        'عن صالون هيرلاين للتجميل - صالون نسائي بالرياض | HAIRLINE',
        'قصة صالون هيرلاين للتجميل بالرياض منذ 2020',
        'https://hairline.sa/about',
    ],
    'contact' => [
        '/contact',
        'تواصلي مع صالون هيرلاين بالرياض والموقع | HAIRLINE',
        'تواصلي مع صالون هيرلاين للتجميل بالرياض',
        'https://hairline.sa/contact',
    ],
    'privacy' => [
        '/privacy',
        'سياسة الخصوصية وسرية البيانات | هيرلاين للتجميل - HAIRLINE',
        'سياسة الخصوصية وسرية البيانات في صالون هيرلاين النسائي بالرياض',
        'https://hairline.sa/privacy',
    ],
]);

test('requests on www subdomain emit canonical and og urls pointing to apex hairline.sa domain', function (): void {
    $response = $this->withServerVariables(['HTTP_HOST' => 'www.hairline.sa'])
        ->get('/services');

    $response->assertOk()
        ->assertSee('<link rel="canonical" href="https://hairline.sa/services">', false)
        ->assertSee('<meta property="og:url" content="https://hairline.sa/services">', false);
});

test('account routes emit noindex nofollow robots directive', function (string $path): void {
    $response = $this->get($path);

    $response->assertOk()
        ->assertSee('<title>حسابي وحجوزاتي | هيرلاين - HAIRLINE</title>', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertSee('<link rel="canonical" href="https://hairline.sa/profile">', false);
})->with(['/profile', '/my-bookings', '/bookings']);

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

test('home page renders valid BeautySalon JSON-LD schema with local keywords and escapes embedded tag characters', function (): void {
    Setting::setSetting('description_line1', 'صالون </script> فاخر');
    HairlineCacheService::clearSalonInfo();

    $response = $this->get('/');

    $response->assertOk();

    $html = $response->getContent();
    expect($html)->toMatch('/<script type="application\/ld\+json">(.*?)<\/script>/s');

    preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', (string) $html, $matches);
    expect($matches[1] ?? '')->not->toContain('</script>');

    $schema = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);

    expect($schema['@context'])->toBe('https://schema.org')
        ->and($schema['@type'])->toBe('BeautySalon')
        ->and($schema['@id'])->toBe('https://hairline.sa/#beauty-salon')
        ->and($schema['url'])->toBe('https://hairline.sa/')
        ->and($schema['logo'])->toBe('https://hairline.sa/images/logo.png')
        ->and($schema['telephone'])->toBe('+966548857705')
        ->and($schema['alternateName'])->toContain('هيرلاين للتجميل', 'صالون نسائي بالرياض', 'صالون تجميل نسائي بالرياض')
        ->and($schema['areaServed'][0]['name'])->toBe('الرياض')
        ->and($schema['knowsAbout'])->toContain('صالون تجميل نسائي', 'معالجات الشعر والبروتين')
        ->and($schema['address']['addressCountry'])->toBe('SA')
        ->and($schema['address']['addressLocality'])->toBe('الرياض')
        ->and($schema['openingHoursSpecification'][0]['dayOfWeek'])->not->toContain('Sunday')
        ->and($schema['openingHoursSpecification'][0]['opens'])->toBe('14:00')
        ->and($schema['openingHoursSpecification'][0]['closes'])->toBe('22:00')
        ->and($schema['sameAs'])->toContain('https://www.instagram.com/Hairline.5');
});
