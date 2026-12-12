/**
 * Shared Application State & Data Bridge
 * Connects Laravel Blade payload (window.__HAIRLINE_DATA__) to ES Modules.
 */

const rawData = window.__HAIRLINE_DATA__ || {};

export const routes = rawData.routes || {};
export const csrfToken = rawData.csrfToken || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
export const heroSlides = Array.isArray(rawData.heroSlides) ? rawData.heroSlides : [];
export const walkInServicesData = rawData.walkInServices || [];
export const specialistsData = rawData.specialists || {};
export const bookableCategories = Array.isArray(rawData.bookableCategories) ? rawData.bookableCategories : [];
export const bookingDates = Array.isArray(rawData.bookingDates) ? rawData.bookingDates : [];
export const salonIdentity = rawData.salonIdentity || {};
export const workingHours = rawData.workingHours || {};
export const location = rawData.location || {};

export const SAUDI_PHONE_REGEX = /^(?:\+966|00966|966|0)?5[0-9]{8}$/;

export const defaultBookingDateObj = bookingDates[1] || bookingDates[0] || { display_label: "غداً - السبت", date_iso: "" };

export const state = {
    currentSlideIndex: 0,
    slideInterval: null,
    currentActiveTab: rawData.initialView || 'home',
    floatingConfirmHideTimeout: null,
    availabilityAbortController: null,
    currentSpecialistModalIndex: 0,
    isSpecialistModalClosing: false,
    serviceSuggestionsAbortController: null,
    serviceSuggestionsDebounceTimer: null,
    selectedSuggestionIndex: -1,
    currentCustomer: rawData.customer || null,
    confirmedBookings: Array.isArray(rawData.bookings) ? [...rawData.bookings] : [],
    bookingState: {
        step: 1, // 1: Services, 2: Specialist & Time, 3: Confirmation
        selectedCategory: null,
        selectedSubService: null,
        selectedSubServices: [],
        selectedSpecialist: null,
        selectedSpecialistsByService: {},
        selectedDate: defaultBookingDateObj.display_label,
        selectedDateIso: defaultBookingDateObj.date_iso,
        selectedTime: null,
        selectedTimesBySpecialist: {},
        selectedTimesByService: {},
        currentServiceIndex: 0,
        activeSpecialistId: null,
        availability: {
            loading: false,
            is_day_off: false,
            shift_label: "",
            slots: []
        },
        verifiedPhone: "",
        phoneChecked: false,
        confirmedCustomerName: "",
        confirmedCustomerEmail: "",
        guestsCount: 1,
        customerNotes: ""
    }
};

export const specialistsListArray = Object.values(specialistsData);

/**
 * Hydrates shared exported arrays/objects in-place after a seamless PJAX page swap.
 */
export function hydratePageData(payload) {
    if (!payload || typeof payload !== 'object') return;

    if (Array.isArray(payload.walkInServices) && payload.walkInServices.length > 0) {
        if (Array.isArray(walkInServicesData)) {
            walkInServicesData.splice(0, walkInServicesData.length, ...payload.walkInServices);
        }
    }

    if (payload.specialists && typeof payload.specialists === 'object' && Object.keys(payload.specialists).length > 0) {
        Object.keys(specialistsData).forEach(k => delete specialistsData[k]);
        Object.assign(specialistsData, payload.specialists);
        specialistsListArray.splice(0, specialistsListArray.length, ...Object.values(specialistsData));
    }

    if (Array.isArray(payload.bookableCategories) && payload.bookableCategories.length > 0) {
        bookableCategories.splice(0, bookableCategories.length, ...payload.bookableCategories);
    }

    if (Array.isArray(payload.bookingDates) && payload.bookingDates.length > 0) {
        bookingDates.splice(0, bookingDates.length, ...payload.bookingDates);
        const nextDefaultDate = bookingDates[1] || bookingDates[0];
        if (nextDefaultDate && !state.bookingState.selectedDateIso) {
            state.bookingState.selectedDate = nextDefaultDate.display_label;
            state.bookingState.selectedDateIso = nextDefaultDate.date_iso;
        }
    }
}

export const unifiedSearchConfig = {
    services: {
        inputId: 'serviceSearch',
        clearBtnId: 'clearSearchBtn',
        submitBtnId: 'submitSearchBtn',
        statusId: 'servicesSearchStatus',
        countId: 'servicesSearchCount',
        queryTextId: 'servicesSearchQuery',
        emptyStateId: 'servicesSearchEmptyState',
        emptyQueryId: 'servicesEmptyQueryText',
        resultsContainerId: 'servicesSearchResultsContainer',
        resultsListId: 'servicesSearchResultsList',
        pagesContainerId: 'pagesContainer'
    },
    booking: {
        inputId: 'bookingServiceSearch',
        clearBtnId: 'bookingClearSearchBtn',
        submitBtnId: 'bookingSubmitSearchBtn',
        statusId: 'bookingSearchStatus',
        countId: 'bookingSearchCount',
        queryTextId: 'bookingSearchQuery',
        emptyStateId: 'bookingSearchEmptyState',
        emptyQueryId: 'bookingEmptyQueryText'
    }
};
