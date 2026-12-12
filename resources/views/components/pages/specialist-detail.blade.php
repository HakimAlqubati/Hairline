@props([
    'specialist' => [],
    'specialists' => [],
])

@php
    $specialistsList = array_values($specialists);
    $currentId = $specialist['id'] ?? '';
    $hasCustomAvatar = !empty($specialist['has_custom_avatar']) && !empty($specialist['avatar']);
@endphp

<section id="specialistDetailPageView" class="flex-1 w-full max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-5 pb-12 space-y-5 animate-step">
    <!-- Top Back Button -->
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('specialists') }}"
           data-pjax="true"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white border border-primary/30 text-sage-dark hover:border-primary hover:text-primary-dark text-xs sm:text-sm font-extrabold shadow-xs transition-all">
            <i class="fa-solid fa-arrow-right text-primary text-xs"></i>
            <span>العودة إلى الأخصائيات</span>
        </a>
    </div>

    <!-- Exact Modal Showcase Card Rendered as Dedicated SSR Page -->
    <article class="w-full bg-white rounded-[2rem] border border-primary/30 shadow-2xl overflow-hidden flex flex-col md:flex-row">
        <!-- RIGHT SIDE (on Desktop) / TOP (on Mobile): Enlarged Portrait Showcase -->
        <div class="relative w-full md:w-5/12 lg:w-[46%] h-[310px] sm:h-[360px] md:h-auto md:min-h-[480px] bg-gradient-to-b from-[#FAF8F5] via-[#F6EFE2] to-[#E6D5B8]/65 pt-10 px-6 flex items-end justify-center overflow-hidden shrink-0 border-b md:border-b-0 md:border-l border-primary-soft/60">
            <!-- Studio Arch Backdrop -->
            <div class="absolute inset-x-7 top-10 bottom-0 rounded-t-[180px] bg-white/85 border border-primary/25 shadow-inner pointer-events-none"></div>

            @if($hasCustomAvatar)
                <img src="{{ $specialist['avatar'] }}"
                     alt="{{ $specialist['name'] ?? '' }}"
                     width="460"
                     height="460"
                     fetchpriority="high"
                     class="relative z-10 w-full h-full max-h-[285px] sm:max-h-[330px] md:max-h-[430px] object-contain object-bottom drop-shadow-xl" />
            @else
                <div class="relative z-10 my-auto pb-6 flex flex-col items-center justify-center">
                    <div class="w-36 h-36 sm:w-44 sm:h-44 rounded-full bg-white border-4 border-primary/30 shadow-2xl flex items-center justify-center">
                        <span class="text-5xl sm:text-6xl font-black font-serif text-primary tracking-widest select-none">
                            {{ $specialist['initials'] ?? 'HL' }}
                        </span>
                    </div>
                </div>
            @endif

            <!-- Bottom Gradient Floor -->
            <div class="absolute inset-x-0 bottom-0 h-10 bg-gradient-to-t from-primary-soft/40 to-transparent pointer-events-none"></div>
        </div>

        <!-- LEFT SIDE (on Desktop) / BOTTOM (on Mobile): Full Specialist Details (Exact Modal Content) -->
        <div class="w-full md:w-7/12 lg:w-[54%] p-5 sm:p-7 md:p-8 flex flex-col justify-between space-y-5 text-right bg-white">
            <div class="space-y-4">
                <!-- Experience Badge -->
                @if(!empty($specialist['experience']))
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-primary-light text-primary-dark border border-primary/35 text-xs font-extrabold">
                            <i class="fa-solid fa-medal text-primary"></i>
                            <span>{{ $specialist['experience'] }}</span>
                        </span>
                    </div>
                @endif

                <!-- Specialist Full Name & Role -->
                <div>
                    <h1 class="text-2xl sm:text-3xl font-black text-sage-dark leading-tight">
                        {{ $specialist['name'] ?? '' }}
                    </h1>
                    @if(!empty($specialist['role']))
                        <p class="text-sm sm:text-base font-extrabold text-primary-dark mt-1.5 leading-relaxed">
                            {{ $specialist['role'] }}
                        </p>
                    @endif
                </div>

                <!-- Bio Section: Plain Text Without Box or Borders -->
                @if(!empty($specialist['bio']))
                    <div class="space-y-1.5 pt-1">
                        <h2 class="text-xs font-extrabold text-sage-dark flex items-center gap-1.5">
                            <i class="fa-solid fa-sparkles text-primary text-xs"></i>
                            <span>نبذة عن الخبرة والمهارات</span>
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-600 leading-relaxed font-medium">
                            {{ $specialist['bio'] }}
                        </p>
                    </div>
                @endif
            </div>

            <!-- Footer: Quick Specialist Avatar Thumbnails Switcher (Crawlable Internal Links) -->
            @if(!empty($specialistsList))
                <div class="pt-4 border-t border-primary-soft/50">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold text-gray-500">التنقل السريع بين الأخصائيات:</span>
                        <div class="flex items-center gap-2 flex-wrap justify-end">
                            @foreach($specialistsList as $thumbSp)
                                <a href="{{ route('specialists.show', $thumbSp['id']) }}"
                                   data-pjax="true"
                                   title="{{ $thumbSp['name'] }}"
                                   class="w-9 h-9 rounded-full overflow-hidden border-2 {{ ($thumbSp['id'] ?? '') === $currentId ? 'border-primary ring-2 ring-primary/30' : 'border-primary-soft hover:border-primary' }} transition-all duration-200 bg-white shrink-0 flex items-center justify-center">
                                    @if(!empty($thumbSp['has_custom_avatar']))
                                        <img src="{{ $thumbSp['avatar'] }}"
                                             alt="{{ $thumbSp['name'] }}"
                                             width="36"
                                             height="36"
                                             loading="lazy"
                                             decoding="async"
                                             class="w-full h-full object-cover object-top" />
                                    @else
                                        <span class="w-full h-full bg-white text-primary font-black font-serif text-xs flex items-center justify-center select-none">
                                            {{ $thumbSp['initials'] ?? 'HL' }}
                                        </span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </article>
</section>
