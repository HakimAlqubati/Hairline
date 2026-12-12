@props([
    'category' => [],
])

@php
    $catName = $category['name'] ?? '';
    $catNameEn = $category['name_en'] ?? '';
    $catSubtitle = $category['subtitle'] ?? '';
    $groups = $category['groups'] ?? [];
    $ungroupedServices = $category['ungrouped_services'] ?? [];
@endphp

<section id="serviceCategoryPageView" class="flex-1 w-full max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-5 pb-12 space-y-5 animate-step">
    <!-- Top Back Button -->
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('services') }}"
           data-pjax="true"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white border border-primary/30 text-sage-dark hover:border-primary hover:text-primary-dark text-xs sm:text-sm font-extrabold shadow-xs transition-all">
            <i class="fa-solid fa-arrow-right text-primary text-xs"></i>
            <span>العودة إلى الخدمات</span>
        </a>
    </div>

    <!-- Category Header (Existing DB Text Only) -->
    <div class="bg-white rounded-3xl p-5 sm:p-7 border border-primary-soft/70 shadow-card text-center space-y-1.5">
        <h1 class="text-2xl sm:text-3xl font-black text-sage-dark tracking-tight">
            {{ $catName }}
        </h1>
        @if($catNameEn !== '')
            <p class="text-xs font-serif font-bold tracking-[0.2em] text-primary uppercase">
                {{ $catNameEn }}
            </p>
        @endif
        @if($catSubtitle !== '')
            <p class="text-xs sm:text-sm text-gray-600 font-medium pt-1">
                {{ $catSubtitle }}
            </p>
        @endif
    </div>

    <!-- Grouped Services (Existing DB Text Only) -->
    @foreach($groups as $group)
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-primary-soft/60 shadow-card space-y-4">
            <h2 class="text-lg sm:text-xl font-black text-sage-dark border-b border-primary-soft/50 pb-2.5">
                {{ $group['name'] }}
            </h2>

            <div class="divide-y divide-primary-soft/40">
                @foreach($group['services'] as $service)
                    <div class="py-3.5 first:pt-1 last:pb-1 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2.5">
                        <div class="space-y-1 min-w-0">
                            <h3 class="text-sm sm:text-base font-extrabold text-sage-dark">
                                {{ $service['name'] }}
                            </h3>
                            @if(!empty($service['inclusions']))
                                <p class="text-xs text-gray-500 font-medium leading-relaxed">
                                    {{ $service['inclusions'] }}
                                </p>
                            @endif
                            @if(!empty($service['description']))
                                <p class="text-xs text-gray-600 leading-relaxed">
                                    {{ $service['description'] }}
                                </p>
                            @endif
                        </div>

                        <div class="shrink-0 flex flex-wrap items-center gap-2 sm:justify-end">
                            @if(!empty($service['tiers']))
                                <div class="flex flex-wrap gap-1.5 justify-end">
                                    @foreach($service['tiers'] as $tier)
                                        @if(!empty($tier['display']))
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-primary-light/60 border border-primary/20 text-[11px] font-bold text-sage-dark">
                                                @if(!empty($tier['length']))
                                                    <span class="text-gray-500">{{ $tier['length'] }}:</span>
                                                @endif
                                                <span class="text-primary-dark font-extrabold">{{ $tier['display'] }}</span>
                                            </span>
                                        @endif
                                    @endforeach
                                </div>
                            @elseif(!empty($service['price_display']))
                                <span class="inline-flex items-center px-3 py-1 rounded-full bg-primary-light/70 border border-primary/25 text-xs sm:text-sm font-black text-primary-dark">
                                    {{ $service['price_display'] }}
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

    @if(!empty($ungroupedServices))
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-primary-soft/60 shadow-card divide-y divide-primary-soft/40">
            @foreach($ungroupedServices as $service)
                <div class="py-3.5 first:pt-1 last:pb-1 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2.5">
                    <div class="space-y-1 min-w-0">
                        <h2 class="text-sm sm:text-base font-extrabold text-sage-dark">
                            {{ $service['name'] }}
                        </h2>
                        @if(!empty($service['inclusions']))
                            <p class="text-xs text-gray-500 font-medium leading-relaxed">
                                {{ $service['inclusions'] }}
                            </p>
                        @endif
                        @if(!empty($service['description']))
                            <p class="text-xs text-gray-600 leading-relaxed">
                                {{ $service['description'] }}
                            </p>
                        @endif
                    </div>

                    @if(!empty($service['price_display']))
                        <span class="shrink-0 inline-flex items-center px-3 py-1 rounded-full bg-primary-light/70 border border-primary/25 text-xs sm:text-sm font-black text-primary-dark">
                            {{ $service['price_display'] }}
                        </span>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</section>
