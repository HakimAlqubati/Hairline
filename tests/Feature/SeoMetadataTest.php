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
        'هيرلاين | HAIRLINE BEAUTY SALON - صالون نسائي بالرياض',
        'صالون هيرلاين النسائي الفاخر في الرياض',
        'https://hairline.sa/',
    ],
    'services' => [
        '/services',
        'دليل الخدمات والأسعار | هيرلاين - HAIRLINE',
        'قائمة خدمات وأسعار صالون هيرلاين بالرياض',
        'https://hairline.sa/services',
    ],
    'booking' => [
        '/booking',
        'احجزي موعدكِ أونلاين | هيرلاين - HAIRLINE',
        'احجزي موعدكِ في صالون هيرلاين النسائي بالرياض بسهولة',
        'https://hairline.sa/booking',
    ],
    'specialists' => [
        '/specialists',
        'فريق الأخصائيات والخبيرات | هيرلاين - HAIRLINE',
        'فريق خبيرات التجميل والشعر والأظافر',
        'https://hairline.sa/specialists',
    ],
    'about' => [
        '/about',
        'عن صالون هيرلاين | هيرلاين - HAIRLINE',
        'قصة صالون هيرلاين النسائي بالرياض منذ 2020',
        'https://hairline.sa/about',
    ],
    'contact' => [
        '/contact',
        'تواصلي معنا والموقع | هيرلاين - HAIRLINE',
        'تواصلي مع صالون هيرلاين النسائي بالرياض عبر الهاتف أو الواتساب',
        'https://hairline.sa/contact',
    ],
    'privacy' => [
        '/privacy',
        'سياسة الخصوصية وسرية البيانات | هيرلاين - HAIRLINE',
        'سياسة الخصوصية وسرية البيانات في صالون هيرلاين',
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

test('home page renders valid BeautySalon JSON-LD schema and escapes embedded tag characters', function (): void {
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
        ->and($schema['address']['addressCountry'])->toBe('SA')
        ->and($schema['address']['addressLocality'])->toBe('الرياض')
        ->and($schema['openingHoursSpecification'][0]['dayOfWeek'])->not->toContain('Sunday')
        ->and($schema['openingHoursSpecification'][0]['opens'])->toBe('14:00')
        ->and($schema['openingHoursSpecification'][0]['closes'])->toBe('22:00')
        ->and($schema['sameAs'])->toContain('https://www.instagram.com/Hairline.5');
});
