import { state, salonIdentity, workingHours, location, hydratePageData } from './state.js';
import { showBottomSheet, closeBottomSheet } from './ui-modals.js';
import { renderCustomerProfile, renderMyBookings } from './profile.js';
import {
    syncFloatingConfirmButton,
    toggleMobileBookingSummarySheet,
    closeBookingCloseConfirmModal
} from './booking-wizard.js';
import { syncServicesScrollspy, initServicesScrollspy } from './services-scrollspy.js';
import { initServicesSearch } from './search.js';
import { startHeroSlider } from './hero-slider.js';

const pjaxCache = new Map();
let activeNavigationController = null;

export function updateUrl(path) {
    if (window.history && window.history.pushState && window.location.pathname !== path) {
        window.history.pushState(null, '', path);
    }
}

function resolveRouteForTab(tabName) {
    const routes = window.__HAIRLINE_DATA__?.routes || {};
    const map = {
        home: routes.home || '/',
        services: routes.services || '/services',
        specialists: routes.specialists || '/specialists',
        booking: routes.booking || '/booking',
        about: routes.about || '/about',
        account: routes.profile || '/profile',
        contact: routes.contact || '/contact',
        privacy: routes.privacy || '/privacy',
    };
    return map[tabName] || '/';
}

function ensureServicesStylesheetLoaded() {
    const href = window.__HAIRLINE_DATA__?.servicesCssHref;
    if (!href || document.getElementById('hairlineServicesCss')) return;
    const link = document.createElement('link');
    link.id = 'hairlineServicesCss';
    link.rel = 'stylesheet';
    link.href = href;
    document.head.appendChild(link);
}

function ensureGoogleIdentityLoaded() {
    if (document.querySelector('script[src*="accounts.google.com/gsi/client"]')) return;
    const script = document.createElement('script');
    script.src = 'https://accounts.google.com/gsi/client';
    script.async = true;
    script.defer = true;
    document.head.appendChild(script);
}

function syncHeadMetadata(parsedDoc) {
    if (parsedDoc.title) {
        document.title = parsedDoc.title;
    }

    const syncMeta = (selector, attr) => {
        const next = parsedDoc.head.querySelector(selector);
        const current = document.head.querySelector(selector);
        if (next && current) {
            current.setAttribute(attr, next.getAttribute(attr) || '');
        } else if (next && !current) {
            document.head.appendChild(next.cloneNode(true));
        } else if (!next && current) {
            current.remove();
        }
    };

    syncMeta('meta[name="description"]', 'content');
    syncMeta('meta[name="robots"]', 'content');
    syncMeta('link[rel="canonical"]', 'href');
    syncMeta('link[rel="alternate"][hreflang="ar-SA"]', 'href');
    syncMeta('meta[property="og:title"]', 'content');
    syncMeta('meta[property="og:description"]', 'content');
    syncMeta('meta[property="og:url"]', 'content');
    syncMeta('meta[property="og:image"]', 'content');
    syncMeta('meta[name="twitter:title"]', 'content');
    syncMeta('meta[name="twitter:description"]', 'content');

    const nextLd = parsedDoc.head.querySelector('#hairlineJsonLd');
    const currentLd = document.head.querySelector('#hairlineJsonLd');
    if (nextLd && currentLd) {
        currentLd.textContent = nextLd.textContent;
    } else if (nextLd && !currentLd) {
        document.head.appendChild(nextLd.cloneNode(true));
    } else if (!nextLd && currentLd) {
        currentLd.remove();
    }
}

export function prefetchUrl(url) {
    if (!url || pjaxCache.has(url)) return;
    try {
        const parsed = new URL(url, window.location.origin);
        if (parsed.origin !== window.location.origin) return;
        const key = parsed.pathname + parsed.search;
        if (pjaxCache.has(key)) return;
        fetch(key, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
            credentials: 'same-origin',
        })
            .then(res => (res.ok ? res.text() : null))
            .then(html => {
                if (html) pjaxCache.set(key, html);
            })
            .catch(() => {});
    } catch {
        // ignore invalid URLs
    }
}

function runViewInitializers(viewName) {
    if (viewName === 'home') {
        startHeroSlider();
    } else if (viewName === 'services') {
        initServicesSearch();
        initServicesScrollspy();
        requestAnimationFrame(() => syncServicesScrollspy());
    } else if (viewName === 'account') {
        renderCustomerProfile();
        renderMyBookings();
    } else if (viewName === 'booking') {
        initServicesSearch();
    }
}

export async function navigateToUrl(url, { push = true, onReady = null } = {}) {
    const parsedUrl = new URL(url, window.location.origin);
    if (parsedUrl.origin !== window.location.origin) {
        window.location.href = url;
        return;
    }

    const cacheKey = parsedUrl.pathname + parsedUrl.search;
    const pageContent = document.getElementById('pageContent');
    if (!pageContent) {
        window.location.href = cacheKey;
        return;
    }

    if (activeNavigationController) {
        activeNavigationController.abort();
    }
    activeNavigationController = new AbortController();

    try {
        let html = pjaxCache.get(cacheKey);
        if (!html) {
            const response = await fetch(cacheKey, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                credentials: 'same-origin',
                signal: activeNavigationController.signal,
            });
            if (!response.ok) {
                window.location.href = cacheKey;
                return;
            }
            html = await response.text();
            pjaxCache.set(cacheKey, html);
        }

        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        const nextMain = doc.getElementById('pageContent');
        if (!nextMain) {
            window.location.href = cacheKey;
            return;
        }

        const nextView = nextMain.dataset.view || 'home';
        if (nextView === 'services' || nextView === 'service_category') {
            ensureServicesStylesheetLoaded();
        }
        if (nextView === 'booking' || nextView === 'account') {
            ensureGoogleIdentityLoaded();
        }

        const payloadEl = nextMain.querySelector('#hairlinePagePayload');
        if (payloadEl) {
            try {
                hydratePageData(JSON.parse(payloadEl.textContent || '{}'));
            } catch {
                // ignore malformed payload
            }
        }

        pageContent.dataset.view = nextView;
        pageContent.innerHTML = nextMain.innerHTML;
        syncHeadMetadata(doc);

        if (push && window.location.pathname + window.location.search !== cacheKey) {
            window.history.pushState({ view: nextView }, '', cacheKey);
        }

        state.currentActiveTab = nextView;
        syncNavigationUI(nextView);
        runViewInitializers(nextView);

        if (typeof onReady === 'function') {
            onReady(nextView);
        }

        window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (err) {
        if (err && err.name === 'AbortError') return;
        window.location.href = cacheKey;
    }
}

export function initPjaxNavigation() {
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[data-pjax="true"]');
        if (!link) return;
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || link.target === '_blank') return;
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) return;
        e.preventDefault();
        navigateToUrl(href, { push: true });
    });

    const handlePrefetch = (e) => {
        const link = e.target.closest('a[href]');
        if (!link) return;
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || link.target === '_blank') return;
        if (link.dataset.pjax === 'true' || link.id?.startsWith('nav-') || link.id?.startsWith('desktop-nav-')) {
            prefetchUrl(href);
        }
    };

    document.addEventListener('pointerenter', handlePrefetch, { capture: true, passive: true });
    document.addEventListener('touchstart', handlePrefetch, { capture: true, passive: true });
}

let sidebarCloseTimer = null;
let isSidebarActive = false;

export function toggleSidebar(show) {
    const overlay = document.getElementById('sidebarOverlay');
    const drawer = document.getElementById('sidebarDrawer');
    if (!overlay || !drawer) return;

    if (sidebarCloseTimer) {
        clearTimeout(sidebarCloseTimer);
        sidebarCloseTimer = null;
    }

    if (show) {
        isSidebarActive = true;

        // Prevent body background scroll on mobile/desktop while open
        document.body.classList.add('overflow-hidden');

        // Reveal elements in DOM
        overlay.classList.remove('hidden');
        drawer.classList.remove('hidden');
        drawer.setAttribute('aria-hidden', 'false');

        // Smooth transition trigger without forced layout thrashing
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                overlay.classList.add('is-active');
                drawer.classList.add('sidebar-open');
            });
        });
    } else {
        isSidebarActive = false;

        // Restore body scroll
        document.body.classList.remove('overflow-hidden');

        drawer.setAttribute('aria-hidden', 'true');
        drawer.classList.remove('sidebar-open');
        overlay.classList.remove('is-active');

        // Allow reverse animation (240ms) to complete before hiding from DOM
        sidebarCloseTimer = setTimeout(() => {
            if (!isSidebarActive) {
                overlay.classList.add('hidden');
                drawer.classList.add('hidden');
            }
        }, 260);
    }
}

export function initSidebarListeners() {
    const drawer = document.getElementById('sidebarDrawer');
    if (!drawer || drawer.dataset.sidebarInitialized === 'true') return;
    drawer.dataset.sidebarInitialized = 'true';

    // Keyboard support: Escape closes sidebar
    window.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && isSidebarActive) {
            toggleSidebar(false);
        }
    });

    // Touch gesture: swipe left on drawer to dismiss
    let touchStartX = 0;
    let touchStartY = 0;
    let trackingSwipe = false;

    drawer.addEventListener('touchstart', (e) => {
        if (!e.touches || e.touches.length !== 1) return;
        touchStartX = e.touches[0].clientX;
        touchStartY = e.touches[0].clientY;
        trackingSwipe = true;
    }, { passive: true });

    drawer.addEventListener('touchmove', (e) => {
        if (!trackingSwipe || !e.touches || e.touches.length !== 1) return;
        const currentX = e.touches[0].clientX;
        const currentY = e.touches[0].clientY;
        const diffX = currentX - touchStartX;
        const diffY = currentY - touchStartY;

        // If swiping left (negative diffX) beyond 45px threshold and horizontal movement exceeds vertical
        if (diffX < -45 && Math.abs(diffX) > Math.abs(diffY)) {
            trackingSwipe = false;
            toggleSidebar(false);
        }
    }, { passive: true });

    drawer.addEventListener('touchend', () => {
        trackingSwipe = false;
    }, { passive: true });
}

export function syncNavigationUI(tabName) {
    const activeNavKey = tabName === 'service_category'
        ? 'services'
        : (tabName === 'specialist_detail' ? 'specialists' : tabName);

    syncDesktopFab();
    document.body.classList.toggle('booking-immersive-mode', tabName === 'booking');
    if (tabName !== 'booking') {
        toggleMobileBookingSummarySheet(false);
        closeBookingCloseConfirmModal();
    }

    const whatsappContainer = document.getElementById('floatingWhatsappContainer');
    if (whatsappContainer) {
        whatsappContainer.classList.toggle('hidden', tabName === 'booking');
    }

    syncFloatingConfirmButton();

    // Update bottom nav active state (Mobile)
    const navIds = ['home', 'services', 'about', 'account'];
    navIds.forEach(id => {
        const btn = document.getElementById(`nav-${id}`);
        if (!btn) return;
        const dot = btn.querySelector('.nav-dot');
        if (id === activeNavKey) {
            btn.classList.remove('text-gray-400', 'font-medium');
            btn.classList.add('text-sage-dark', 'font-bold');
            if (dot) dot.classList.replace('bg-transparent', 'bg-gold');
        } else {
            btn.classList.add('text-gray-400', 'font-medium');
            btn.classList.remove('text-sage-dark', 'font-bold');
            if (dot) dot.classList.replace('bg-gold', 'bg-transparent');
        }
    });

    // Update desktop top navbar active state
    const desktopNavIds = ['home', 'about', 'services', 'specialists', 'account'];
    desktopNavIds.forEach(id => {
        const dBtn = document.getElementById(`desktop-nav-${id}`);
        if (!dBtn) return;
        const dIndicator = dBtn.querySelector('.desktop-nav-indicator');
        if (id === activeNavKey) {
            dBtn.classList.add('text-white', 'font-black');
            dBtn.classList.remove('text-white/75', 'font-medium');
            if (dIndicator) {
                dIndicator.classList.remove('opacity-0', 'scale-x-0');
                dIndicator.classList.add('opacity-100', 'scale-x-100');
            }
        } else {
            dBtn.classList.remove('text-white', 'font-black');
            dBtn.classList.add('text-white/75', 'font-medium');
            if (dIndicator) {
                dIndicator.classList.remove('opacity-100', 'scale-x-100');
                dIndicator.classList.add('opacity-0', 'scale-x-0');
            }
        }
    });
}

export function switchTab(tabName, options = {}) {
    const pageContent = document.getElementById('pageContent');
    const currentView = pageContent?.dataset.view || state.currentActiveTab;

    if (currentView !== tabName) {
        const targetUrl = resolveRouteForTab(tabName);
        navigateToUrl(targetUrl, {
            push: options.push !== false,
            onReady: options.onReady || null,
        });
        return;
    }

    state.currentActiveTab = tabName;
    syncNavigationUI(tabName);
    runViewInitializers(tabName);
    if (options.push === true) {
        updateUrl(resolveRouteForTab(tabName));
    }
    if (typeof options.onReady === 'function') {
        options.onReady(tabName);
    }
}

export function syncDesktopFab() {
    const desktopFabContainer = document.getElementById('desktopFloatingBookingContainer');
    if (!desktopFabContainer) return;
    const isCustomerLoggedIn = Boolean(state.currentCustomer && state.currentCustomer.id);
    const hideDesktopFab = state.currentActiveTab === 'booking' || (state.currentActiveTab === 'account' && isCustomerLoggedIn);
    if (hideDesktopFab) {
        desktopFabContainer.classList.add('hidden', 'md:hidden');
        desktopFabContainer.classList.remove('md:flex');
        desktopFabContainer.style.display = 'none';
    } else {
        desktopFabContainer.classList.remove('hidden', 'md:hidden');
        desktopFabContainer.classList.add('hidden', 'md:flex');
        desktopFabContainer.style.display = '';
    }
}

export function openSidebarSection(sectionType) {
    toggleSidebar(false);

    if (sectionType === 'about') {
        closeBottomSheet();
        switchTab('about');
        return;
    }

    if (sectionType === 'services') {
        closeBottomSheet();
        switchTab('services');
        return;
    }

    if (sectionType === 'booking') {
        closeBottomSheet();
        if (typeof window.openBookingFlow === 'function') {
            window.openBookingFlow();
        } else {
            switchTab('booking');
        }
        return;
    }

    if (sectionType === 'specialists') {
        closeBottomSheet();
        switchTab('specialists');
        return;
    }

    if (sectionType === 'contact') {
        closeBottomSheet();
        switchTab('contact');
        return;
    }

    if (sectionType === 'privacy') {
        closeBottomSheet();
        switchTab('privacy');
        return;
    }

    const sheetTitle = document.getElementById('sheetTitle');
    const sheetSubtitle = document.getElementById('sheetSubtitle');
    const sheetBackBtn = document.getElementById('sheetBackBtn');
    const sheetBody = document.getElementById('sheetBody');
    const sheetFooter = document.getElementById('sheetFooter');

    if (sheetBackBtn) sheetBackBtn.classList.add('hidden');
    if (sheetFooter) sheetFooter.classList.add('hidden');

    const brandNameAr = salonIdentity.name_ar || 'هيرلاين';
    const brandNameEn = salonIdentity.name_en || 'HAIRLINE';
    const brandTaglineEn = salonIdentity.tagline_en || 'BEAUTY SALON';
    const hoursText = workingHours.hours_ar || 'من 2:00 م حتى 10:00 م (عدا الأحد)';
    const addressText = location.full_address_ar || 'الرياض - حي المصيف، مخرج 5';
    const mapsUrl = (location.google_maps_url && !location.google_maps_url.includes('24.7677'))
        ? location.google_maps_url
        : 'https://www.google.com/maps?q=%D9%87%D9%8A%D8%B1%D9%84%D8%A7%D9%8A%D9%86,+Ext.5%D8%8C+%D8%B2%D9%87%D9%8A%D8%B1+%D8%A8%D9%86+%D8%A7%D8%A8%D9%8A+%D8%B3%D9%84%D9%85%D9%89%D8%8C+%D8%A7%D9%84%D9%85%D8%B5%D9%8A%D9%81%D8%8C+%D8%A7%D9%84%D8%B1%D9%8A%D8%A7%D8%B6+12468&ftid=0x3e2efda2254ccfcb:0x9b01f2c00151ffe1&entry=gps';

    if (sectionType === 'about') {
        sheetTitle.textContent = "التعريف بالصالون (من نحن)";
        sheetSubtitle.textContent = `${brandNameAr} | ${brandNameEn} ${brandTaglineEn}`;
        sheetBody.innerHTML = `
            <div class="space-y-4 animate-step">
                <div class="relative h-44 rounded-2xl overflow-hidden shadow-xs border border-gray-100">
                    <img src="/images/salon/salon-screen-display.jpg" 
                         alt="صالون هيرلاين" 
                         onerror="this.src='https://images.unsplash.com/photo-1521590832167-7bcbfaa6381f?auto=format&fit=crop&w=900&q=80'"
                         class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-sage-dark/90 to-transparent flex items-end p-4">
                        <span class="text-white font-bold text-sm">الفخامة والعناية المتخصصة بأرقى المعايير</span>
                    </div>
                </div>
                <p class="text-sm text-gray-600 leading-relaxed">
                    تأسس صالون <strong class="text-sage-dark">${brandNameAr}</strong> ليكون الملاذ الأول لكل سيدة تبحث عن التميز في العناية بشعرها وجمالها في حي المصيف بالرياض (مخرج 5). نعتمد في كافة جلساتنا على تشخيص دقيق لطبيعة الشعر وأحدث المعالجات المعتمدة في قائمة خدماتنا الرسمية.
                </p>
                <div class="bg-sage-soft p-4 rounded-2xl border border-sage-light space-y-2">
                    <h4 class="font-extrabold text-xs text-sage-dark flex items-center gap-2">
                        <i class="fa-solid fa-star text-gold"></i>
                        <span>لماذا تختارين هيرلاين؟</span>
                    </h4>
                    <ul class="text-xs text-gray-600 space-y-1.5 pr-4 list-disc">
                        <li>منتجات أصلية 100% آمنة معتمدة من هيئة الغذاء والدواء.</li>
                        <li>فريق أخصائيات معتمدات بخبرات تتجاوز 10 سنوات.</li>
                        <li>أقسام مجهزة بأعلى معايير التعقيم والخصوصية التامة.</li>
                        <li>أسعار واضحة ومعتمدة شاملة ضريبة القيمة المضافة 15%.</li>
                    </ul>
                </div>
            </div>
        `;
    } else if (sectionType === 'contact') {
        sheetTitle.textContent = "للتواصل والاستفسار";
        sheetSubtitle.textContent = "نسعد بخدمتكِ والرد على استفساراتكِ";
        sheetBody.innerHTML = `
            <div class="space-y-3.5 animate-step">
                <div class="p-4 rounded-2xl bg-sage-soft border border-sage-light">
                    <h4 class="font-extrabold text-sm text-sage-dark">أوقات العمل الرسمية</h4>
                    <p class="text-xs text-gray-600 mt-1">${hoursText}</p>
                </div>

                <div class="p-4 rounded-2xl bg-surface border border-gold-soft/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h4 class="font-extrabold text-sm text-sage-dark">التواصل والحجوزات</h4>
                        <p class="text-xs text-gray-500 dir-ltr text-right mt-0.5">0548857705</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="https://wa.me/966548857705" target="_blank" class="flex-1 sm:flex-none px-4 py-2.5 rounded-xl bg-[#25D366] hover:bg-[#1EBE5D] text-white text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-xs shadow-[#25D366]/25">
                            <i class="fa-brands fa-whatsapp text-sm text-white"></i>
                            <span>واتساب</span>
                        </a>
                        <a href="tel:0548857705" class="flex-1 sm:flex-none px-4 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-xs shadow-primary/25">
                            <i class="fa-solid fa-phone text-xs text-white"></i>
                            <span>اتصال</span>
                        </a>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-surface border border-gold-soft/50 space-y-3">
                    <div class="flex items-center gap-3">
                        <div>
                            <h4 class="font-extrabold text-sm text-sage-dark">العنوان</h4>
                            <p class="text-xs text-gray-700 font-medium leading-relaxed mt-0.5">${addressText}</p>
                        </div>
                    </div>

                    <!-- Clickable Map Frame -->
                    <a href="${mapsUrl}" 
                       target="_blank" 
                       rel="noopener noreferrer"
                       title="انقري لفتح الموقع في تطبيق الخرائط"
                       class="relative block w-full h-44 rounded-xl overflow-hidden border border-gold-soft shadow-xs group cursor-pointer">
                        <iframe 
                            src="https://maps.google.com/maps?q=%D9%87%D9%8A%D8%B1%D9%84%D8%A7%D9%8A%D9%86,+Ext.5%D8%8C+%D8%B2%D9%87%D9%8A%D8%B1+%D8%A8%D9%86+%D8%A7%D8%A8%D9%8A+%D8%B3%D9%84%D9%85%D9%89%D8%8C+%D8%A7%D9%84%D9%85%D8%B5%D9%8A%D9%81%D8%8C+%D8%A7%D9%84%D8%B1%D9%8A%D8%A7%D8%B6+12468&ftid=0x3e2efda2254ccfcb:0x9b01f2c00151ffe1&hl=ar&z=16&output=embed"
                            class="w-full h-full border-0 pointer-events-none filter saturate-150 brightness-95" 
                            loading="lazy" 
                            allowfullscreen="" 
                            referrerpolicy="no-referrer-when-downgrade"
                            title="موقع صالون هيرلاين">
                        </iframe>
                        
                        <div class="absolute inset-0 bg-sage-dark/10 group-hover:bg-sage-dark/25 transition-all flex items-end p-2.5">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/95 backdrop-blur-xs text-xs font-bold text-sage-dark group-hover:bg-gold group-hover:text-white transition shadow-sm border border-gray-200/60">
                                <i class="fa-solid fa-location-dot text-gold group-hover:text-white text-xs"></i>
                                <span>فتح في خرائط جوجل (Google Maps)</span>
                                <span class="text-[11px]">↗</span>
                            </span>
                        </div>
                    </a>
                </div>
            </div>
        `;
    } else if (sectionType === 'privacy') {
        sheetTitle.textContent = "سياسة الخصوصية";
        sheetSubtitle.textContent = "التزامنا التام بخصوصيتكِ وسلامة وأمان بياناتكِ";
        sheetBody.innerHTML = `
            <div class="space-y-3.5 animate-step">
                <div class="p-4 rounded-2xl bg-sage-soft border border-sage-light flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-sage-dark text-gold flex items-center justify-center shrink-0 mt-0.5">
                        <i class="fa-solid fa-shield-halved text-base"></i>
                    </div>
                    <div>
                        <h4 class="font-extrabold text-sm text-sage-dark">خصوصية المكان والزيارة</h4>
                        <p class="text-xs text-gray-600 leading-relaxed mt-1">
                            نضمن لكِ بيئة نسائية خاصة ومحمية بالكامل 100%. تم تصميم كافة أقسام صالون هيرلاين وغرف المعالجات لتوفير أقصى درجات الراحة والاستقلالية والسكينة لكافة عميلاتنا.
                        </p>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-surface border border-gold-soft/50 flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-gold-light text-gold-dark flex items-center justify-center shrink-0 mt-0.5">
                        <i class="fa-solid fa-camera-slash text-base"></i>
                    </div>
                    <div>
                        <h4 class="font-extrabold text-sm text-sage-dark">حظر التصوير الصارم</h4>
                        <p class="text-xs text-gray-600 leading-relaxed mt-1">
                            يُمنع منعاً باتاً التقاط الصور أو تسجيل مقاطع الفيديو داخل أروقة وأقسام الصالون احتراماً لخصوصية العميلات. أي توثيق لنتائج الخدمات لا يتم إلا بطلب وموافقة صريحة من العميلة وبما يحفظ هويتها.
                        </p>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-surface border border-gold-soft/50 flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-sage-light text-sage-dark flex items-center justify-center shrink-0 mt-0.5">
                        <i class="fa-solid fa-user-lock text-base"></i>
                    </div>
                    <div>
                        <h4 class="font-extrabold text-sm text-sage-dark">سرية البيانات الشخصية</h4>
                        <p class="text-xs text-gray-600 leading-relaxed mt-1">
                            بياناتكِ المسجلة (الاسم، رقم الجوال، وسجل الحجوزات) مشفرة ومحمية وتُستخدم فقط لتأكيد مواعيدكِ وإرسال تذكيرات الحجز، ولا يتم مشاركتها أو بيعها لأي جهة خارجية إطلاقاً.
                        </p>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-surface border border-gold-soft/50 flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-gold-light text-gold-dark flex items-center justify-center shrink-0 mt-0.5">
                        <i class="fa-solid fa-credit-card text-base"></i>
                    </div>
                    <div>
                        <h4 class="font-extrabold text-sm text-sage-dark">أمان المدفوعات</h4>
                        <p class="text-xs text-gray-600 leading-relaxed mt-1">
                            تتم كافة عمليات الحجز والدفع الإلكتروني عبر بوابات دفع بنكية معتمدة ومشفّرة بمعايير الأمان العالمية، دون تخزين أي بيانات للبطاقات البنكية أو أرقام سرية لدينا.
                        </p>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-gold-light/40 border border-gold-soft/40 flex items-center justify-between text-xs">
                    <span class="text-gray-600 font-medium">لديكِ استفسار حول سياسة الخصوصية؟</span>
                    <button onclick="openSidebarSection('contact')" class="font-bold text-gold-dark hover:underline flex items-center gap-1 cursor-pointer">
                        <span>تواصلي معنا</span>
                        <i class="fa-solid fa-arrow-left text-[10px]"></i>
                    </button>
                </div>
            </div>
        `;
    }

    showBottomSheet();
}

export function updateBookingBadge() {
    const badge = document.getElementById('bookingCountBadge');
    if (badge) {
        badge.textContent = state.confirmedBookings.length;
        badge.classList.toggle('hidden', state.confirmedBookings.length === 0);
    }
    const desktopBadge = document.getElementById('desktopBookingCountBadge');
    if (desktopBadge) {
        desktopBadge.textContent = state.confirmedBookings.length;
        desktopBadge.classList.toggle('hidden', state.confirmedBookings.length === 0);
    }
}

export function toggleDesktopBooking() {
    // Uses openBookingFlow which will be bound on window or imported
    if (typeof window.openBookingFlow === 'function') {
        window.openBookingFlow();
    }
}
