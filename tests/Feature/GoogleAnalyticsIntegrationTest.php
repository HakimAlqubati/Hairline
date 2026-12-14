<?php

declare(strict_types=1);

use App\Filament\Resources\Settings\Pages\CreateSetting;
use App\Models\Setting;
use App\Models\User;
use App\Services\Cache\HairlineCacheService;
use Livewire\Livewire;

beforeEach(function (): void {
    config()->set('services.google.analytics_id', null);
    Setting::where('key', 'google_analytics_id')->delete();
    HairlineCacheService::clearSalonInfo();
});

test('public pages do not render google analytics script when no measurement id is configured', function (): void {
    $response = $this->get('/');

    $response->assertOk()
        ->assertDontSee('googletagmanager.com/gtag/js', false)
        ->assertDontSee("gtag('config'", false);
});

test('public pages render google analytics ga4 script from config fallback', function (): void {
    config()->set('services.google.analytics_id', 'G-ENV12345AB');

    $response = $this->get('/services');

    $response->assertOk()
        ->assertSee('<script async src="https://www.googletagmanager.com/gtag/js?id=G-ENV12345AB"></script>', false)
        ->assertSee("gtag('config', 'G-ENV12345AB')", false);
});

test('admin setting overrides config and normalizes ga4 measurement id to uppercase', function (): void {
    config()->set('services.google.analytics_id', 'G-ENV12345AB');
    Setting::setSetting('google_analytics_id', '  g-admin98765  ');

    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('<script async src="https://www.googletagmanager.com/gtag/js?id=G-ADMIN98765"></script>', false)
        ->assertSee("gtag('config', 'G-ADMIN98765')", false)
        ->assertDontSee('G-ENV12345AB', false);
});

test('invalid google analytics measurement id is ignored and never rendered', function (string $invalidId): void {
    Setting::setSetting('google_analytics_id', $invalidId);

    $response = $this->get('/');

    $response->assertOk()
        ->assertDontSee('googletagmanager.com/gtag/js', false)
        ->assertDontSee($invalidId, false);
})->with([
    'legacy ua id' => ['UA-123456-1'],
    'script injection attempt' => ['G-123"><script>alert(1)</script>'],
    'arbitrary text' => ['not-a-ga4-id'],
]);

test('admin can save valid ga4 measurement id and invalid format fails validation in filament settings', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(CreateSetting::class)
        ->fillForm([
            'site_name_ar' => 'هيرلاين',
            'google_analytics_id' => 'invalid-id',
        ])
        ->call('create')
        ->assertHasFormErrors(['google_analytics_id' => 'regex']);

    Livewire::test(CreateSetting::class)
        ->fillForm([
            'site_name_ar' => 'هيرلاين',
            'google_analytics_id' => 'G-HAIRLINE99',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Setting::getSetting('google_analytics_id'))->toBe('G-HAIRLINE99');
});
