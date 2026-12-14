<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\ServiceCategory;
use App\Services\Booking\SpecialistAvailabilityService;
use App\Services\FrontData\AboutUsDataService;
use App\Services\FrontData\CatalogDataService;
use App\Services\FrontData\CatalogMenuDataService;
use App\Services\FrontData\HomeServiceDataService;
use App\Services\FrontData\SalonInfoDataService;
use App\Services\FrontData\SeoDataService;
use App\Services\FrontData\SpecialistsDataService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HairlineController extends Controller
{
    public function __construct(
        private readonly SalonInfoDataService $salonInfo,
        private readonly CatalogDataService $catalog,
        private readonly SpecialistsDataService $specialists,
        private readonly CatalogMenuDataService $catalogMenu,
        private readonly AboutUsDataService $aboutUs,
        private readonly SpecialistAvailabilityService $availabilityService,
        private readonly SeoDataService $seoData,
        private readonly HomeServiceDataService $homeService,
    ) {}

    public function show(string $initialView = 'home'): View
    {
        $shared = $this->buildSharedViewData($initialView);

        $menuPages = $initialView === 'services' ? $this->catalogMenu->getMenuPages() : [];
        $scrollspySections = $initialView === 'services' ? $this->catalogMenu->getScrollspySections($menuPages) : [];

        return view('hairline', array_merge($shared, [
            'aboutUs' => $initialView === 'about' ? $this->aboutUs->getAboutUsContent() : [],
            'walkInServices' => in_array($initialView, ['home', 'services'], true) ? $this->catalog->getWalkInServicesGrouped() : [],
            'bookableCategories' => $initialView === 'booking' ? $this->catalog->getBookableCategoriesWithSpecialists() : [],
            'specialistsData' => in_array($initialView, ['specialists', 'booking'], true) ? $this->specialists->getAllSpecialists() : [],
            'menuPages' => $menuPages,
            'scrollspySections' => $scrollspySections,
            'bookingDates' => $initialView === 'booking' ? $this->availabilityService->getUpcomingDates(7) : [],
            'activeCategory' => null,
            'activeSpecialist' => null,
        ]));
    }

    public function showServiceCategory(string $slug): View|RedirectResponse
    {
        if (str_contains($slug, '_')) {
            return redirect()->route('services.category', ['slug' => str_replace('_', '-', $slug)], 301);
        }

        $dbSlug = str_replace('-', '_', $slug);
        $category = ServiceCategory::query()
            ->where('is_active', true)
            ->where(function ($query) use ($slug, $dbSlug): void {
                $query->where('slug', $slug)->orWhere('slug', $dbSlug);
            })
            ->with([
                'groups' => fn ($q) => $q->orderBy('sort_order'),
                'services' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->with('pricingTiers.hairLength'),
            ])
            ->first();

        if ($category === null) {
            abort(404);
        }

        $servicesList = $category->services->map(function ($service): array {
            $tiers = $service->pricingTiers->map(fn ($tier): array => [
                'length' => $tier->hairLength?->getTranslation('name', 'ar') ?? '',
                'price' => $tier->price !== null ? (float) $tier->price : null,
                'display' => $tier->price_display_override ?: ($tier->price !== null ? ((int) $tier->price).' ر.س' : null),
            ])->all();

            return [
                'id' => $service->id,
                'group_id' => $service->group_id,
                'name' => $service->getTranslation('name', 'ar') ?? '',
                'inclusions' => $service->getTranslation('inclusions', 'ar') ?: '',
                'description' => $service->getTranslation('description', 'ar') ?: '',
                'base_price' => $service->base_price !== null ? (float) $service->base_price : null,
                'price_display' => $service->getTranslation('price_display_override', 'ar')
                    ?: ($service->base_price !== null && (float) $service->base_price > 0 ? ((int) $service->base_price).' ر.س' : null),
                'duration_minutes' => $service->duration_minutes,
                'has_length_pricing' => (bool) $service->has_length_pricing,
                'is_bookable' => (bool) $service->is_bookable,
                'tiers' => $tiers,
            ];
        })->all();

        $groupsList = $category->groups->map(function ($group) use ($servicesList): array {
            return [
                'id' => $group->id,
                'name' => $group->getTranslation('name', 'ar') ?? '',
                'services' => array_values(array_filter(
                    $servicesList,
                    static fn (array $srv): bool => $srv['group_id'] === $group->id,
                )),
            ];
        })->filter(static fn (array $grp): bool => $grp['services'] !== [])->values()->all();

        $ungroupedServices = array_values(array_filter(
            $servicesList,
            static fn (array $srv): bool => $srv['group_id'] === null,
        ));

        $categoryData = [
            'id' => $category->id,
            'slug' => str_replace('_', '-', (string) $category->slug),
            'raw_slug' => (string) $category->slug,
            'name' => $category->getTranslation('name', 'ar') ?? '',
            'name_en' => $category->getTranslation('name', 'en') ?? '',
            'subtitle' => $category->getTranslation('subtitle', 'ar') ?: '',
            'groups' => $groupsList,
            'ungrouped_services' => $ungroupedServices,
            'services' => $servicesList,
        ];

        $shared = $this->buildSharedViewData('service_category', ['category' => $categoryData]);

        return view('hairline', array_merge($shared, [
            'aboutUs' => [],
            'walkInServices' => [],
            'bookableCategories' => [],
            'specialistsData' => [],
            'menuPages' => [],
            'scrollspySections' => [],
            'bookingDates' => [],
            'activeCategory' => $categoryData,
            'activeSpecialist' => null,
        ]));
    }

    public function showSpecialist(string $slug): View
    {
        $allSpecialists = $this->specialists->getAllSpecialists();
        $specialist = $allSpecialists[$slug] ?? null;

        if ($specialist === null) {
            abort(404);
        }

        $shared = $this->buildSharedViewData('specialist_detail', ['specialist' => $specialist]);

        return view('hairline', array_merge($shared, [
            'aboutUs' => [],
            'walkInServices' => [],
            'bookableCategories' => [],
            'specialistsData' => $allSpecialists,
            'menuPages' => [],
            'scrollspySections' => [],
            'bookingDates' => [],
            'activeCategory' => null,
            'activeSpecialist' => $specialist,
        ]));
    }

    /**
     * AJAX endpoint returning up to 10 live service suggestions ranked character-by-character.
     */
    public function searchSuggestions(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        $limit = max(1, min(20, (int) $request->query('limit', 10)));

        $suggestions = $this->catalog->getServiceSuggestions($query, $limit);

        return response()->json([
            'success' => true,
            'query' => $query,
            'count' => count($suggestions),
            'suggestions' => $suggestions,
        ]);
    }

    /**
     * @param  array<string, mixed>  $seoContext
     * @return array<string, mixed>
     */
    private function buildSharedViewData(string $initialView, array $seoContext = []): array
    {
        $identity = $this->salonInfo->getSalonIdentity();
        $contactLinks = $this->salonInfo->getContactLinks();
        $workingHours = $this->salonInfo->getWorkingHours();
        $location = $this->salonInfo->getLocation();

        [$currentCustomer, $initialBookings] = $this->resolveLoggedInCustomer();

        $serviceCategories = ServiceCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['slug', 'name', 'subtitle'])
            ->map(fn (ServiceCategory $cat): array => [
                'slug' => str_replace('_', '-', (string) $cat->slug),
                'raw_slug' => (string) $cat->slug,
                'name' => $cat->getTranslation('name', 'ar') ?? '',
                'subtitle' => $cat->getTranslation('subtitle', 'ar') ?: '',
            ])
            ->all();

        $districts = collect($this->homeService->getAllDistricts())
            ->filter(static fn (array $d): bool => (bool) ($d['is_available'] ?? false))
            ->pluck('name')
            ->filter()
            ->values()
            ->all();

        $seoContext['offerCatalog'] = $serviceCategories;
        $seoContext['districts'] = $districts;

        return [
            'initialView' => $initialView,
            'seo' => $this->seoData->buildMetadata($initialView, $identity, $location, $contactLinks, $workingHours, $seoContext),
            'googleAnalyticsId' => $this->salonInfo->getGoogleAnalyticsId(),
            'salonIdentity' => $identity,
            'heroSlides' => $identity['hero_slides'],
            'stats' => $identity['stats'],
            'contactLinks' => $contactLinks,
            'workingHours' => $workingHours,
            'location' => $location,
            'serviceCategories' => $serviceCategories,
            'currentCustomer' => $currentCustomer,
            'initialBookings' => $initialBookings,
        ];
    }

    /**
     * @return array{0: ?array<string, mixed>, 1: array<int, array<string, mixed>>}
     */
    private function resolveLoggedInCustomer(): array
    {
        $loggedInCustomerId = session('logged_in_customer_id');
        $customerModel = $loggedInCustomerId ? Customer::find($loggedInCustomerId) : null;

        if (! $customerModel) {
            return [null, []];
        }

        $avatar = $customerModel->avatar_url;
        if ($avatar && ! str_starts_with($avatar, 'http://') && ! str_starts_with($avatar, 'https://') && ! str_starts_with($avatar, 'data:')) {
            $avatar = (str_starts_with($avatar, 'images/') || str_starts_with($avatar, '/images/'))
                ? '/'.ltrim($avatar, '/')
                : '/storage/'.ltrim($avatar, '/');
        }

        $currentCustomer = [
            'id' => $customerModel->id,
            'customer_code' => $customerModel->customer_code,
            'name' => $customerModel->name,
            'phone' => $customerModel->phone,
            'email' => $customerModel->email,
            'avatar_url' => $avatar ?: 'https://ui-avatars.com/api/?name='.urlencode($customerModel->name).'&background=211C18&color=C5A373&bold=true',
        ];

        $initialBookings = Booking::with(['customer', 'items.service.category', 'items.specialist'])
            ->where('customer_id', $customerModel->id)
            ->whereIn('status', ['confirmed', 'pending', 'in_progress', 'completed'])
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(function (Booking $booking): array {
                $serviceNames = $booking->items->map(fn ($item) => $item->service?->getTranslation('name', 'ar'))->filter()->unique()->values()->all();
                $specialistNames = $booking->items->map(fn ($item) => $item->specialist?->getTranslation('name', 'ar'))->filter()->unique()->values()->all();
                $firstItem = $booking->items->first();
                $primaryService = $firstItem?->service;

                $startTimeFormatted = '05:30 م';
                if ($booking->overall_start_time) {
                    $parsedTime = Carbon::parse($booking->overall_start_time);
                    $startTimeFormatted = $parsedTime->format('h:i').($parsedTime->format('A') === 'AM' ? ' ص' : ' م');
                }

                return [
                    'id' => $booking->booking_number,
                    'db_id' => $booking->id,
                    'customerName' => $booking->customer?->name ?? '',
                    'customerPhone' => $booking->customer?->phone ?? '',
                    'customerEmail' => $booking->customer?->email,
                    'categoryTitle' => $primaryService?->category?->getTranslation('name', 'ar') ?? '',
                    'serviceName' => ! empty($serviceNames) ? implode(' + ', $serviceNames) : ($primaryService?->getTranslation('name', 'ar') ?? ''),
                    'specialistName' => ! empty($specialistNames) ? implode(' + ', $specialistNames) : ($firstItem?->specialist?->getTranslation('name', 'ar') ?? ''),
                    'date' => $booking->booking_date ? $booking->booking_date->format('Y-m-d') : '',
                    'time' => $startTimeFormatted,
                    'price' => ((int) $booking->total_amount).' ر.س',
                    'guests_count' => $booking->guests_count ?? 1,
                    'customer_notes' => $booking->customer_notes,
                    'items' => $booking->items->map(function ($item): array {
                        $startFormatted = '';
                        if ($item->scheduled_start_time) {
                            $parsed = Carbon::parse($item->scheduled_start_time);
                            $startFormatted = $parsed->format('h:i').($parsed->format('A') === 'AM' ? ' ص' : ' م');
                        }

                        return [
                            'serviceName' => $item->service?->getTranslation('name', 'ar') ?? '',
                            'specialistName' => $item->specialist?->getTranslation('name', 'ar') ?? '',
                            'time' => $startFormatted,
                            'durationMinutes' => $item->duration_minutes,
                        ];
                    })->all(),
                ];
            })
            ->values()
            ->all();

        return [$currentCustomer, $initialBookings];
    }
}
