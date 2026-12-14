@php
    $seo ??= app(\App\Services\FrontData\SeoDataService::class)->buildMetadata(
        $initialView ?? 'home',
        $salonIdentity ?? [],
        $location ?? [],
        $contactLinks ?? [],
        $workingHours ?? [],
    );
    $activeView = $initialView ?? 'home';
    $googleAnalyticsId ??= app(\App\Services\FrontData\SalonInfoDataService::class)->getGoogleAnalyticsId();
    $servicesCssPath = public_path('css/services-menu.css');
    $servicesCssVersion = file_exists($servicesCssPath) ? (string) filemtime($servicesCssPath) : '1';
    $needsServicesCss = in_array($activeView, ['services', 'service_category'], true);
    $needsGoogleIdentity = in_array($activeView, ['booking', 'account'], true);
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $seo['title'] }}</title>
    <meta name="description" content="{{ $seo['description'] }}">
    <meta name="robots" content="{{ $seo['robots'] }}">
    @if(!empty($seo['canonical_url']))
        <link rel="canonical" href="{{ $seo['canonical_url'] }}">
        <link rel="alternate" hreflang="ar-SA" href="{{ $seo['canonical_url'] }}">
    @endif

    <!-- Open Graph / Social Meta Tags -->
    <meta property="og:type" content="{{ $seo['og_type'] }}">
    <meta property="og:locale" content="{{ $seo['locale'] }}">
    <meta property="og:site_name" content="{{ $seo['site_name'] }}">
    <meta property="og:title" content="{{ $seo['title'] }}">
    <meta property="og:description" content="{{ $seo['description'] }}">
    @if(!empty($seo['canonical_url']))
        <meta property="og:url" content="{{ $seo['canonical_url'] }}">
    @endif
    <meta property="og:image" content="{{ $seo['og_image'] }}">
    <meta property="og:image:alt" content="{{ $seo['og_image_alt'] }}">
    <meta property="og:image:width" content="{{ $seo['og_image_width'] ?? 1200 }}">
    <meta property="og:image:height" content="{{ $seo['og_image_height'] ?? 630 }}">
    <meta property="og:image:type" content="{{ $seo['og_image_type'] ?? 'image/jpeg' }}">

    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="{{ $seo['twitter_card'] }}">
    <meta name="twitter:title" content="{{ $seo['title'] }}">
    <meta name="twitter:description" content="{{ $seo['description'] }}">
    <meta name="twitter:image" content="{{ $seo['og_image'] }}">

    @if(!empty($seo['schema']))
        <!-- Structured Data (Linked @graph JSON-LD) -->
        <script id="hairlineJsonLd" type="application/ld+json">{!! json_encode($seo['schema'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endif

    @if(!empty($googleAnalyticsId))
        <!-- Google Analytics (GA4) -->
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $googleAnalyticsId }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', @js($googleAnalyticsId));
        </script>
    @endif

    <!-- Favicon & Touch Icons -->
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <!-- iOS Safari Fullscreen / Web App Capable Meta Tags & Manifest -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ $salonIdentity['name_ar'] ?? 'هيرلاين' }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="theme-color" content="#211C18">
    <link rel="manifest" href="{{ asset('manifest.json') }}">

    <!-- Frontend Data Bridge (Available synchronously before ES Modules evaluate) -->
    <script>
        window.__HAIRLINE_DATA__ = {
            routes: {
                home: "{{ route('home') }}",
                services: "{{ route('services') }}",
                specialists: "{{ route('specialists') }}",
                booking: "{{ route('booking') }}",
                about: "{{ route('about') }}",
                contact: "{{ route('contact') }}",
                privacy: "{{ route('privacy') }}",
                profile: "{{ route('profile') }}",
                availability: "{{ route('booking.availability') }}",
                sendOtp: "{{ route('booking.send_otp') }}",
                verifyOtp: "{{ route('booking.verify_otp') }}",
                verifyPhone: "{{ route('booking.verify_phone') }}",
                guestConfirm: "{{ route('booking.guest_confirm') }}",
                googleRedirect: "{{ route('booking.google_redirect') }}",
                googleRegister: "{{ route('booking.google_register') }}",
                profileUpdate: "{{ route('profile.update') }}",
                profileLogout: "{{ route('profile.logout') }}",
                suggestions: "{{ route('services.suggestions') }}"
            },
            servicesCssHref: "{{ asset('css/services-menu.css') }}?v={{ $servicesCssVersion }}",
            googleClientId: {!! json_encode(config('services.google.client_id')) !!},
            csrfToken: "{{ csrf_token() }}",
            initialView: "{{ $activeView }}",
            seoTitles: {!! json_encode($seo['titles_by_view'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!},
            heroSlides: {!! json_encode($heroSlides, JSON_UNESCAPED_UNICODE) !!},
            walkInServices: {!! json_encode($walkInServices ?? [], JSON_UNESCAPED_UNICODE) !!},
            specialists: {!! json_encode($specialistsData ?? [], JSON_UNESCAPED_UNICODE) !!},
            bookableCategories: {!! json_encode($bookableCategories ?? [], JSON_UNESCAPED_UNICODE) !!},
            bookingDates: {!! json_encode($bookingDates ?? [], JSON_UNESCAPED_UNICODE) !!},
            customer: {!! json_encode($currentCustomer ?? null, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!},
            bookings: {!! json_encode($initialBookings ?? [], JSON_UNESCAPED_UNICODE) !!},
            salonIdentity: {!! json_encode($salonIdentity, JSON_UNESCAPED_UNICODE) !!},
            workingHours: {!! json_encode($workingHours ?? [], JSON_UNESCAPED_UNICODE) !!},
            location: {!! json_encode($location ?? [], JSON_UNESCAPED_UNICODE) !!},
            contactLinks: {!! json_encode($contactLinks ?? [], JSON_UNESCAPED_UNICODE) !!},
            whatsappUrl: "{{ $contactLinks['whatsapp'] ?? 'https://wa.me/966548857705' }}"
        };
    </script>

    <!-- Compiled Production Assets via Vite (Tailwind CSS v4 & Modular JS) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Google Fonts: Tajawal, Montserrat & Cormorant Garamond -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Montserrat:wght@300;400;500;600;700&family=Tajawal:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">

    @if($needsServicesCss)
        <!-- Official Service Menu Stylesheet (Cache-Busted, Loaded Only on Services Views) -->
        <link id="hairlineServicesCss" rel="stylesheet" href="{{ asset('css/services-menu.css') }}?v={{ $servicesCssVersion }}">
    @endif

    <!-- Font Awesome Icons (Non-blocking preload + stylesheet) -->
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"></noscript>

    @if($needsGoogleIdentity)
        <!-- Google Identity Services (Loaded Only on Auth/Booking Routes) -->
        <script src="https://accounts.google.com/gsi/client" async defer></script>
    @endif

    <!-- Dynamic Brand Theme Tokens Driven by Database / Service Provider -->
    <style>
        :root {
            --color-primary: {{ $brandPrimaryColor }};
            --color-gold: {{ $brandPrimaryColor }};
        }
    </style>
</head>

<body class="{{ $activeView === 'booking' ? 'booking-immersive-mode ' : '' }}min-h-screen site-entered bg-[#F0EBE3] md:bg-[#FAF8F5] flex justify-center md:block selection:bg-sage-dark selection:text-white">

    <!-- Responsive App Canvas (Phone frame on mobile, full-screen website layout on desktop) -->
    <div id="appContainer" class="w-full max-w-[480px] md:max-w-none min-h-screen bg-surface md:bg-transparent relative flex flex-col shadow-2xl md:shadow-none overflow-x-clip pb-28 md:pb-16 transition-all duration-300">

        <!-- 1. TOP HEADER COMPONENT -->
        <x-header :salonIdentity="$salonIdentity" :workingHours="$workingHours" />

        <!-- 2. SINGLE SEMANTIC MAIN VIEW (True SSR Per-Route + Swapped Seamlessly via PJAX) -->
        <main id="pageContent" data-view="{{ $activeView }}" class="flex-1 w-full">
            @if($activeView === 'home')
                <div id="mainHomeView" class="w-full max-w-7xl mx-auto px-4 sm:px-5 lg:px-8 pt-4 md:pt-5 space-y-4 md:space-y-5">
                    <x-service-rows />
                    <x-hero-slider :heroSlides="$heroSlides" />
                </div>
            @elseif($activeView === 'services')
                <x-tabs.services :menuPages="$menuPages ?? []" :scrollspySections="$scrollspySections ?? null" :serviceCategories="$serviceCategories ?? []" :isActive="true" />
            @elseif($activeView === 'service_category')
                <x-pages.service-category :category="$activeCategory ?? []" />
            @elseif($activeView === 'specialists')
                <x-tabs.specialists :specialists="$specialistsData ?? []" :isActive="true" />
            @elseif($activeView === 'specialist_detail')
                <x-pages.specialist-detail :specialist="$activeSpecialist ?? []" :specialists="$specialistsData ?? []" />
            @elseif($activeView === 'booking')
                <x-tabs.booking :bookableCategories="$bookableCategories ?? []" :isActive="true" />
            @elseif($activeView === 'about')
                <x-tabs.about :salonIdentity="$salonIdentity" :stats="$stats" :aboutUs="$aboutUs" :workingHours="$workingHours ?? []" :location="$location ?? []" :contactLinks="$contactLinks ?? []" :isActive="true" />
            @elseif($activeView === 'account')
                <x-tabs.account :isActive="true" />
            @elseif($activeView === 'contact')
                <x-tabs.contact :salonIdentity="$salonIdentity" :workingHours="$workingHours ?? []" :location="$location ?? []" :contactLinks="$contactLinks ?? []" :isActive="true" />
            @elseif($activeView === 'privacy')
                <x-tabs.privacy :salonIdentity="$salonIdentity" :isActive="true" />
            @endif
            @if(in_array($activeView, ['booking', 'services', 'specialists', 'specialist_detail'], true))
                <script id="hairlinePagePayload" type="application/json">{!! json_encode([
                    'walkInServices' => $walkInServices ?? [],
                    'specialists' => $specialistsData ?? [],
                    'bookableCategories' => $bookableCategories ?? [],
                    'bookingDates' => $bookingDates ?? [],
                ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
            @endif
        </main>

        <!-- 4. BOTTOM NAVIGATION BAR -->
        <x-bottom-nav />

        <!-- 5. SIDEBAR DRAWER -->
        <x-sidebar-drawer :salonIdentity="$salonIdentity" />

        <!-- 6. UNIVERSAL BOTTOM SHEET MODAL -->
        <x-bottom-sheet />

        <!-- 7. TOAST NOTIFICATION BANNER -->
        <x-toast />

        <!-- 8. IOS SAFARI FULLSCREEN / PWA MODAL -->
        <x-ios-fullscreen-modal />

        <!-- 9. DESKTOP FLOATING BOOKING CONCIERGE BUTTON -->
        @php
            $isCustomerLoggedIn = !empty($currentCustomer['id'] ?? null);
            $shouldHideDesktopFab = $activeView === 'booking' || ($activeView === 'account' && $isCustomerLoggedIn);
        @endphp
        <div id="desktopFloatingBookingContainer" class="{{ $shouldHideDesktopFab ? 'hidden md:hidden' : 'hidden md:flex' }} fixed bottom-8 left-8 z-40 items-center"{{ $shouldHideDesktopFab ? ' style="display: none;"' : '' }}>
            <button id="desktopFloatingBookingBtn"
                    onclick="toggleDesktopBooking()"
                    aria-label="للحجز"
                    title="للحجز"
                    class="group flex items-center gap-2.5 px-5 py-3 rounded-full bg-primary hover:bg-primary-dark text-white shadow-fab border-2 border-white/80 hover:border-white hover:shadow-2xl active:scale-95 transition-all duration-300 cursor-pointer">
                
                <!-- Glowing Pulse Indicator -->
                <span class="relative flex h-3 w-3">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 bg-white shadow-xs"></span>
                </span>

                <i class="fa-regular fa-calendar-check text-lg text-white group-hover:rotate-12 group-hover:scale-110 transition-transform"></i>
                <span class="text-sm font-black tracking-wide">للحجز</span>
            </button>
        </div>

        <!-- 10. FLOATING WHATSAPP BUTTON (Bottom-Right of Website) -->
        <div id="floatingWhatsappContainer" class="{{ $activeView === 'booking' ? 'hidden ' : '' }}fixed bottom-[88px] right-4 md:bottom-8 md:right-8 z-40">
            <a href="{{ $contactLinks['whatsapp'] ?? 'https://wa.me/966548857705' }}"
               target="_blank"
               rel="noopener noreferrer"
               aria-label="تواصلي معنا عبر واتساب"
               title="تواصلي معنا عبر واتساب"
               class="group relative flex items-center justify-center w-12 h-12 md:w-14 md:h-14 rounded-full bg-[#25D366] hover:bg-[#1EBE5D] text-white shadow-[0_8px_24px_rgba(37,211,102,0.4)] hover:shadow-[0_12px_30px_rgba(37,211,102,0.55)] border-2 border-white/90 hover:scale-105 active:scale-95 transition-all duration-300">
                <span class="absolute inline-flex h-full w-full rounded-full bg-[#25D366] opacity-25 animate-ping pointer-events-none"></span>
                <i class="fa-brands fa-whatsapp text-2xl md:text-[28px] leading-none relative z-10"></i>
            </a>
        </div>

        <!-- 11. FLOATING CONFIRM SERVICE BUTTON (Kept hidden in DOM for backwards compatibility) -->
        <div id="floatingBookingConfirmContainer"
             class="fixed bottom-24 md:bottom-8 right-4 sm:right-6 md:right-8 z-50 hidden opacity-0 translate-y-4 scale-95 pointer-events-none transition-all duration-300 ease-out">
            <button type="button"
                    id="floatingBookingConfirmBtn"
                    onclick="handleFloatingBookingConfirm()"
                    aria-label="تأكيد الحجز والانتقال للخطوة التالية"
                    class="group flex items-center gap-2.5 px-5 py-3.5 rounded-full bg-primary hover:bg-primary-dark text-white shadow-fab border-2 border-white/85 hover:border-white active:scale-95 transition-all duration-300 cursor-pointer">
                <span id="floatingBookingConfirmIconWrapper" class="w-8 h-8 rounded-full bg-white/20 border border-white/40 flex items-center justify-center text-white shrink-0 group-hover:bg-white group-hover:text-primary-dark transition-colors">
                    <i id="floatingBookingConfirmIcon" class="fa-solid fa-arrow-left text-xs"></i>
                </span>
                <div class="text-right pl-1">
                    <span id="floatingBookingConfirmTitle" class="block text-xs sm:text-sm font-black tracking-wide leading-tight">
                        التالي
                    </span>
                    <span id="floatingSelectedServiceText" class="hidden block text-[11px] font-bold text-white/90 truncate max-w-[190px] sm:max-w-[260px]">
                    </span>
                </div>
            </button>
        </div>

        <!-- 12. MOBILE IMMERSIVE BOOKING BOTTOM BAR, EXPANDED SUMMARY SHEET & CLOSE CONFIRM MODAL -->
        <x-booking-mobile-ui />

    </div>

    <!-- ============================================================
         DYNAMIC BOOKING & INTERACTION LOGIC
         ============================================================ -->
</body>
</html>
