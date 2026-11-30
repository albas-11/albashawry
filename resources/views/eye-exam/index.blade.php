@extends('layouts.focus')

@section('title', $t['page_title'])

@section('content')
    @php
        $defaultLogo = asset('images/logo.png');
        $savedLogo = $globalSettings && $globalSettings->logo ? public_path('images/settings/' . $globalSettings->logo) : null;
        $logoSrc = $savedLogo && file_exists($savedLogo) ? asset('images/settings/' . $globalSettings->logo) : $defaultLogo;
    @endphp

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

    <div class="min-h-screen bg-white text-slate-800" x-data="eyeExam()" x-cloak>

        {{-- Standalone header: logo, title, progress, close --}}
        <header class="sticky top-0 z-30 bg-white border-b border-gray-200">
            <div class="container mx-auto px-4 md:px-6 py-3 md:py-0 md:h-20 flex flex-wrap md:flex-nowrap items-center gap-x-6 gap-y-3">
                <a href="{{ route('home') }}" class="flex-shrink-0">
                    <img src="{{ $logoSrc }}" alt="Logo" class="h-8 md:h-10 w-auto">
                </a>

                <span class="hidden md:block font-bold text-lg text-black whitespace-nowrap">{{ $t['header_title'] }}</span>

                <div class="order-last md:order-none w-full md:flex-1 md:max-w-2xl md:mx-auto" x-show="!done">
                    <div class="relative flex">
                        <div class="absolute top-[7px] h-px w-3/4 bg-gray-300 ltr:left-[12.5%] rtl:right-[12.5%]"></div>
                        <div class="absolute top-[7px] h-px bg-[#2E3192] transition-all duration-300 ltr:left-[12.5%] rtl:right-[12.5%]"
                            :style="'width:' + ((step - 1) * 25) + '%'"></div>

                        <template x-for="(label, i) in steps" :key="i">
                            <div class="relative flex-1 flex flex-col items-center">
                                <span class="w-3.5 h-3.5 rounded-full border-2 transition-colors"
                                    :class="step >= i + 1 ? 'border-[#2E3192] bg-[#2E3192]' : 'border-gray-300 bg-white'"></span>
                                <span class="mt-2 text-[11px] md:text-xs text-center leading-tight"
                                    :class="step >= i + 1 ? 'text-[#2E3192] font-semibold' : 'text-gray-400'"
                                    x-text="label"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <a href="{{ route('home') }}" aria-label="{{ $t['close'] }}"
                    class="ltr:ml-auto rtl:mr-auto md:ml-0 md:mr-0 w-10 h-10 flex items-center justify-center rounded-full hover:bg-gray-100 transition">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round">
                        <path d="M6 6l12 12M18 6L6 18" />
                    </svg>
                </a>
            </div>
        </header>

        <div class="container mx-auto px-4 md:px-6 py-8 md:py-10">

            {{-- STEP 1: exam type --}}
            <section x-show="step === 1 && !done" class="max-w-xl mx-auto space-y-4">
                <button type="button" @click="chooseExam('general')"
                    class="w-full flex items-center gap-4 rounded-2xl border p-5 transition ltr:text-left rtl:text-right"
                    :class="examType === 'general' ? 'border-[#2E3192] ring-1 ring-[#2E3192]' :
                        'border-gray-200 hover:border-gray-400'">
                    <span class="shrink-0 w-11 h-11 rounded-full bg-indigo-50 text-[#2E3192] flex items-center justify-center">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                    </span>
                    <span class="flex-1">
                        <span class="block font-bold text-black">{{ $t['exam_general'] }}</span>
                        <span class="block mt-1 text-sm text-gray-500">{{ $t['exam_general_desc'] }}</span>
                    </span>
                    <svg class="w-4 h-4 text-gray-400 rtl:rotate-180" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2">
                        <path d="M9 18l6-6-6-6" />
                    </svg>
                </button>

                <button type="button" @click="chooseExam('contact_lens')"
                    class="w-full flex items-center gap-4 rounded-2xl border p-5 transition ltr:text-left rtl:text-right"
                    :class="examType === 'contact_lens' ? 'border-[#2E3192] ring-1 ring-[#2E3192]' :
                        'border-gray-200 hover:border-gray-400'">
                    <span class="shrink-0 w-11 h-11 rounded-full bg-indigo-50 text-[#2E3192] flex items-center justify-center">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9" />
                            <circle cx="12" cy="12" r="5" />
                            <path d="M9.5 9.5c.7-.8 1.6-1.2 2.5-1.2" />
                        </svg>
                    </span>
                    <span class="flex-1">
                        <span class="block font-bold text-black">{{ $t['exam_lens'] }}</span>
                        <span class="block mt-1 text-sm text-gray-500">{{ $t['exam_lens_desc'] }}</span>
                    </span>
                    <svg class="w-4 h-4 text-gray-400 rtl:rotate-180" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2">
                        <path d="M9 18l6-6-6-6" />
                    </svg>
                </button>
            </section>

            {{-- STEP 2: branch (list + map, same look as /stores) --}}
            <section x-show="step === 2 && !done" class="grid grid-cols-1 lg:grid-cols-12 gap-10">
                <div class="lg:col-span-4">
                    <input type="search" x-model="search" placeholder="{{ $t['search_branch'] }}"
                        class="w-full bg-gray-100 border-0 border-b border-gray-300 focus:border-[#2E3192] focus:ring-0 text-sm py-3 px-4">

                    <p class="mt-3 mb-3 text-xs text-gray-400"
                        x-text="t.branches_count.replace(':count', filteredStores.length)"></p>

                    <div class="space-y-3 max-h-[420px] overflow-y-auto px-1 py-1">
                        <template x-for="s in filteredStores" :key="s.id">
                            <button type="button" @click="selectStore(s.id)"
                                class="w-full ltr:text-left rtl:text-right border rounded-xl p-4 transition"
                                :class="storeId === s.id ? 'border-[#2E3192] bg-indigo-50/50 ring-1 ring-[#2E3192]' :
                                    'border-gray-200 hover:border-gray-400'">
                                <span class="block font-semibold text-black" x-text="s.name"></span>
                                <span class="block mt-1 text-sm text-gray-500"
                                    x-text="[s.address, s.city].filter(Boolean).join(', ')"></span>
                                <span class="block mt-1 text-xs text-[#2E3192]" dir="ltr" x-text="s.phone"></span>
                            </button>
                        </template>

                        <p class="py-10 text-center text-sm text-gray-400" x-show="!filteredStores.length">
                            {{ $t['no_branches'] }}
                        </p>
                    </div>

                    <div class="flex gap-3 mt-6">
                        <button type="button" @click="step = 1"
                            class="px-6 py-3 rounded-full border border-gray-300 font-semibold hover:border-black transition">
                            {{ $t['back'] }}
                        </button>
                        <button type="button" @click="goDate()" :disabled="!storeId"
                            class="flex-1 py-3 rounded-full bg-[#2E3192] text-white font-semibold transition hover:opacity-90 disabled:opacity-40 disabled:cursor-not-allowed">
                            {{ $t['continue'] }}
                        </button>
                    </div>
                </div>

                <div class="lg:col-span-8 h-[320px] lg:h-[560px]">
                    <div x-ref="map" class="w-full h-full rounded-xl border border-gray-100"></div>
                </div>
            </section>

            {{-- STEP 3: date + time --}}
            <section x-show="step === 3 && !done" class="max-w-xl mx-auto">
                <div class="mb-6 p-4 rounded-xl bg-gray-50 flex items-start justify-between gap-4">
                    <div>
                        <p class="font-semibold text-black" x-text="store ? store.name : ''"></p>
                        <p class="text-sm text-gray-500"
                            x-text="store ? [store.address, store.city].filter(Boolean).join(', ') : ''"></p>
                    </div>
                    <button type="button" class="text-sm text-[#2E3192] underline shrink-0" @click="step = 2">
                        {{ $t['change'] }}
                    </button>
                </div>

                <p class="py-10 text-center text-gray-500" x-show="store && !availableDates.length">
                    {{ $t['no_schedule'] }}
                </p>

                <div x-show="availableDates.length">
                    <h2 class="text-base font-bold mb-4">{{ $t['choose_date'] }}</h2>

                    {{-- Calendar --}}
                    <div class="border border-gray-200 rounded-2xl p-4">
                        <div class="flex items-center justify-between mb-4">
                            <button type="button" @click="shiftMonth(-1)" :disabled="!canPrev"
                                class="w-9 h-9 rounded-full border border-gray-200 flex items-center justify-center disabled:opacity-30 disabled:cursor-not-allowed hover:border-black"
                                aria-label="prev">
                                <svg class="w-4 h-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2">
                                    <path d="M15 18l-6-6 6-6" />
                                </svg>
                            </button>
                            <span class="font-semibold" x-text="monthLabel"></span>
                            <button type="button" @click="shiftMonth(1)" :disabled="!canNext"
                                class="w-9 h-9 rounded-full border border-gray-200 flex items-center justify-center disabled:opacity-30 disabled:cursor-not-allowed hover:border-black"
                                aria-label="next">
                                <svg class="w-4 h-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2">
                                    <path d="M9 18l6-6-6-6" />
                                </svg>
                            </button>
                        </div>

                        <div class="grid grid-cols-7 gap-1 text-center text-xs text-gray-400 mb-2">
                            <template x-for="(w, i) in weekdays" :key="i">
                                <span x-text="w"></span>
                            </template>
                        </div>

                        <div class="grid grid-cols-7 gap-1">
                            <template x-for="(c, i) in cells" :key="i">
                                <div class="aspect-square">
                                    <button type="button" x-show="c" :disabled="!c || !c.enabled"
                                        @click="selectDate(c.iso)" class="w-full h-full rounded-full text-sm transition"
                                        :class="c && date === c.iso ? 'bg-[#2E3192] text-white font-bold' :
                                            (c && c.enabled ? 'hover:bg-indigo-50 text-black font-semibold' :
                                                'text-gray-300 cursor-not-allowed')"
                                        x-text="c ? c.d : ''"></button>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Time slots --}}
                    <h2 class="text-base font-bold mt-8 mb-4">{{ $t['available_times'] }}</h2>

                    <p class="text-sm text-gray-400" x-show="!date">{{ $t['select_day_first'] }}</p>

                    <div class="grid grid-cols-3 gap-2" x-show="date">
                        <template x-for="s in slots" :key="s.t">
                            <button type="button" @click="if (!s.f) time = s.t" :disabled="s.f"
                                class="py-2 rounded-lg border text-sm leading-tight transition" dir="ltr"
                                :class="s.f ? 'border-gray-100 bg-gray-50 text-gray-300 cursor-not-allowed' :
                                    (time === s.t ? 'border-[#2E3192] bg-[#2E3192] text-white' :
                                        'border-gray-200 hover:border-gray-500')">
                                <span class="block" x-text="s.t"></span>
                                <span class="block text-[10px]" x-show="s.f" x-text="t.slot_full"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="flex gap-3 mt-8">
                    <button type="button" @click="step = 2"
                        class="px-6 py-3 rounded-full border border-gray-300 font-semibold hover:border-black transition">
                        {{ $t['back'] }}
                    </button>
                    <button type="button" @click="goDetails()" :disabled="!date || !time"
                        class="flex-1 py-3 rounded-full bg-[#2E3192] text-white font-semibold transition hover:opacity-90 disabled:opacity-40 disabled:cursor-not-allowed">
                        {{ $t['continue'] }}
                    </button>
                </div>
            </section>

            {{-- STEP 4: details --}}
            <section x-show="step === 4 && !done" class="max-w-xl mx-auto">

                <div class="mb-6 pb-4 border-b border-gray-200">
                    <button type="button" class="w-full flex items-center justify-between font-bold"
                        @click="summaryOpen = !summaryOpen">
                        <span>{{ $t['booking_details'] }}</span>
                        <svg class="w-4 h-4 transition-transform" :class="summaryOpen ? 'rotate-180' : ''"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M6 9l6 6 6-6" />
                        </svg>
                    </button>

                    <div class="mt-4 space-y-2 text-sm" x-show="summaryOpen">
                        <p class="font-semibold" x-text="store ? store.name : ''"></p>
                        <p class="text-gray-500"
                            x-text="store ? [store.address, store.city].filter(Boolean).join(', ') : ''"></p>
                        <p x-text="dateLabel"></p>
                        <p dir="ltr" class="ltr:text-left rtl:text-right" x-text="time"></p>
                        <p x-text="examName"></p>
                    </div>
                </div>

                <p class="mb-4 text-sm text-gray-600">{{ $t['fill_form'] }}</p>

                <p class="mb-4 p-3 rounded-lg bg-red-50 text-red-700 text-sm" x-show="banner" x-text="banner"
                    role="alert"></p>

                <form @submit.prevent="submit()" novalidate class="space-y-5">
                    <div>
                        <label class="block text-sm mb-1" for="ee-first">{{ $t['first_name'] }} *</label>
                        <input id="ee-first" type="text" x-model="form.first_name" maxlength="60"
                            autocomplete="given-name"
                            class="w-full bg-gray-100 border-0 rounded-lg py-3 px-4 focus:ring-2 focus:ring-[#2E3192]/30">
                        <p class="mt-1 text-xs text-red-600" x-show="errors.first_name" x-text="errors.first_name"></p>
                    </div>

                    <div>
                        <label class="block text-sm mb-1" for="ee-last">{{ $t['last_name'] }} *</label>
                        <input id="ee-last" type="text" x-model="form.last_name" maxlength="60"
                            autocomplete="family-name"
                            class="w-full bg-gray-100 border-0 rounded-lg py-3 px-4 focus:ring-2 focus:ring-[#2E3192]/30">
                        <p class="mt-1 text-xs text-red-600" x-show="errors.last_name" x-text="errors.last_name"></p>
                    </div>

                    <div>
                        <label class="block text-sm mb-1" for="ee-email">{{ $t['email'] }} *</label>
                        <input id="ee-email" type="email" x-model="form.email" maxlength="120" dir="ltr"
                            autocomplete="email" placeholder="name&#64;email.com"
                            class="w-full bg-gray-100 border-0 rounded-lg py-3 px-4 focus:ring-2 focus:ring-[#2E3192]/30">
                        <p class="mt-1 text-xs text-red-600" x-show="errors.email" x-text="errors.email"></p>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-sm" for="ee-phone">{{ $t['phone'] }} *</label>
                            <span class="relative" x-data="{ tip: false }">
                                <button type="button" class="text-xs text-[#2E3192] underline" @click="tip = !tip"
                                    @click.outside="tip = false">{{ $t['why_phone'] }}</button>
                                <span x-show="tip" x-cloak
                                    class="absolute z-10 top-6 ltr:right-0 rtl:left-0 w-56 p-3 text-xs bg-gray-900 text-white rounded-lg">
                                    {{ $t['why_phone_text'] }}
                                </span>
                            </span>
                        </div>
                        <div class="flex bg-gray-100 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-[#2E3192]/30"
                            dir="ltr">
                            <span class="px-4 flex items-center border-r border-gray-300 text-sm">+966</span>
                            <input id="ee-phone" type="tel" inputmode="numeric" x-model="form.phone"
                                @input="cleanPhone()" maxlength="14" autocomplete="tel-national"
                                placeholder="5XXXXXXXX"
                                class="flex-1 min-w-0 bg-transparent border-0 py-3 px-4 focus:ring-0">
                        </div>
                        <p class="mt-1 text-xs text-red-600" x-show="errors.phone" x-text="errors.phone"></p>
                    </div>

                    <div>
                        <label class="block text-sm mb-1" for="ee-comments">{{ $t['comments'] }}</label>
                        <textarea id="ee-comments" rows="4" maxlength="256" x-model="form.comments"
                            placeholder="{{ $t['comments_ph'] }}"
                            class="w-full bg-gray-100 border-0 rounded-lg py-3 px-4 focus:ring-2 focus:ring-[#2E3192]/30"></textarea>
                        <p class="mt-1 text-xs text-gray-400">
                            <span x-text="256 - form.comments.length"></span> {{ $t['chars_left'] }}
                        </p>
                    </div>

                    <div>
                        <label class="flex items-start gap-3 text-sm">
                            <input type="checkbox" x-model="form.terms"
                                class="mt-1 rounded border-gray-300 text-[#2E3192] focus:ring-[#2E3192]">
                            <span>
                                {{ $t['terms_read'] }}
                                <a href="{{ route('terms') }}" target="_blank" rel="noopener"
                                    class="text-[#2E3192] underline">{{ $t['terms'] }}</a>
                                {{ $t['and'] }}
                                <a href="{{ route('policy') }}" target="_blank" rel="noopener"
                                    class="text-[#2E3192] underline">{{ $t['privacy'] }}</a>.
                            </span>
                        </label>
                        <p class="mt-1 text-xs text-red-600" x-show="errors.terms" x-text="errors.terms"></p>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button type="button" @click="step = 3"
                            class="px-6 py-3 rounded-full border border-gray-300 font-semibold hover:border-black transition">
                            {{ $t['back'] }}
                        </button>
                        <button type="submit" :disabled="saving"
                            class="flex-1 py-3 rounded-full bg-[#2E3192] text-white font-semibold transition hover:opacity-90 disabled:opacity-60">
                            <span x-show="!saving">{{ $t['confirm'] }}</span>
                            <span x-show="saving">{{ $t['sending'] }}</span>
                        </button>
                    </div>
                </form>
            </section>

            {{-- DONE --}}
            <section x-show="done" class="max-w-xl mx-auto text-center py-16">
                <div class="w-16 h-16 mx-auto mb-6 rounded-full bg-green-100 flex items-center justify-center">
                    <svg class="w-8 h-8 text-green-600" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2.5">
                        <path d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <h2 class="text-2xl font-bold text-[#2E3192] mb-3">{{ $t['success_title'] }}</h2>
                <p class="text-gray-600 mb-2">{{ $t['success_text'] }}</p>
                <p class="text-sm text-gray-500 mb-8"
                    x-text="[examName, store ? store.name : '', dateLabel, time].filter(Boolean).join(' - ')"></p>
                <a href="{{ route('home') }}"
                    class="inline-block px-8 py-3 rounded-full bg-[#2E3192] text-white font-semibold hover:opacity-90 transition">
                    {{ $t['back_home'] }}
                </a>
            </section>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDIO7S2040XkDd2WI8xVjwcmmXhGVzT14A"></script>

    <script>
        window.EYE_EXAM = {
            stores: @json($stores),
            t: @json($t),
            locale: @json(app()->getLocale()),
            submitUrl: @json(route('eye-exam.submit')),
            csrf: @json(csrf_token()),
        };

        function eyeExam() {
            const cfg = window.EYE_EXAM;
            const loc = cfg.locale === 'ar' ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB';

            // Kept outside the reactive object: Google Maps objects must not be proxied
            let map = null;
            const markers = {};

            const mapStyle = [{
                    featureType: 'water',
                    elementType: 'geometry',
                    stylers: [{ color: '#e9e9e9' }, { lightness: 17 }]
                },
                {
                    featureType: 'landscape',
                    elementType: 'geometry',
                    stylers: [{ color: '#f5f5f5' }, { lightness: 20 }]
                },
                {
                    featureType: 'road.highway',
                    elementType: 'geometry.fill',
                    stylers: [{ color: '#ffffff' }, { lightness: 17 }]
                }
            ];

            function markerIcon(active) {
                return {
                    path: google.maps.SymbolPath.CIRCLE,
                    fillColor: active ? '#2E3192' : '#2563eb',
                    fillOpacity: 1,
                    strokeColor: '#ffffff',
                    strokeWeight: 2,
                    scale: active ? 11 : 8
                };
            }

            return {
                t: cfg.t,
                stores: cfg.stores,
                step: 1,
                examType: null,
                search: '',
                storeId: null,
                monthStart: null,
                date: null,
                time: null,
                summaryOpen: true,
                form: { first_name: '', last_name: '', email: '', phone: '', comments: '', terms: false },
                errors: {},
                banner: '',
                saving: false,
                done: false,

                init() {
                    this.$nextTick(() => {
                        if (!window.google || !window.google.maps || !this.$refs.map) return;

                        const first = this.stores[0];
                        map = new google.maps.Map(this.$refs.map, {
                            center: {
                                lat: first ? first.latitude : 24.7136,
                                lng: first ? first.longitude : 46.6753
                            },
                            zoom: 6,
                            styles: mapStyle,
                            zoomControl: true,
                            mapTypeControl: false,
                            streetViewControl: false
                        });

                        this.stores.forEach((s) => {
                            if (!s.latitude || !s.longitude) return;
                            const marker = new google.maps.Marker({
                                position: { lat: s.latitude, lng: s.longitude },
                                map: map,
                                title: s.name,
                                icon: markerIcon(false)
                            });
                            marker.addListener('click', () => this.selectStore(s.id));
                            markers[s.id] = marker;
                        });
                    });

                    // The map is hidden until step 2, so it needs a resize when shown
                    this.$watch('step', (v) => {
                        window.scrollTo({ top: 0 });
                        if (v === 2 && map) {
                            setTimeout(() => google.maps.event.trigger(map, 'resize'), 50);
                        }
                    });
                },

                /* ---------- step 1: exam type ---------- */
                get steps() {
                    return [this.t.step_type, this.t.step_branch, this.t.step_datetime, this.t.step_details];
                },

                get examName() {
                    if (this.examType === 'general') return this.t.exam_general;
                    if (this.examType === 'contact_lens') return this.t.exam_lens;
                    return '';
                },

                chooseExam(type) {
                    this.examType = type;
                    this.step = 2;
                },

                /* ---------- step 2: branch ---------- */
                get store() {
                    return this.stores.find((s) => s.id === this.storeId) || null;
                },

                get filteredStores() {
                    const q = this.search.trim().toLowerCase();
                    if (!q) return this.stores;
                    return this.stores.filter((s) => [s.name, s.address, s.city].join(' ').toLowerCase().includes(q));
                },

                selectStore(id) {
                    if (markers[this.storeId]) markers[this.storeId].setIcon(markerIcon(false));
                    this.storeId = id;
                    this.date = null;
                    this.time = null;
                    this.monthStart = null;

                    const s = this.store;
                    if (markers[id]) markers[id].setIcon(markerIcon(true));
                    if (map && s && s.latitude && s.longitude) {
                        map.panTo({ lat: s.latitude, lng: s.longitude });
                        map.setZoom(14);
                    }
                },

                goDate() {
                    if (!this.storeId) return;
                    if (!this.monthStart) {
                        const first = this.availableDates[0];
                        const d = first ? this.parse(first) : new Date();
                        this.monthStart = new Date(d.getFullYear(), d.getMonth(), 1);
                    }
                    this.step = 3;
                },

                /* ---------- step 3: date + time ---------- */
                // days that still have at least one free time
                get availableDates() {
                    if (!this.store) return [];
                    return Object.keys(this.store.days)
                        .filter((d) => this.store.days[d].some((s) => !s.f))
                        .sort();
                },

                get slots() {
                    return this.store && this.date ? (this.store.days[this.date] || []) : [];
                },

                parse(iso) {
                    const [y, m, d] = iso.split('-').map(Number);
                    return new Date(y, m - 1, d);
                },

                iso(d) {
                    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' +
                        String(d.getDate()).padStart(2, '0');
                },

                get monthLabel() {
                    if (!this.monthStart) return '';
                    return new Intl.DateTimeFormat(loc, { month: 'long', year: 'numeric' }).format(this.monthStart);
                },

                get weekdays() {
                    // 2023-01-01 is a Sunday: the week starts on Sunday
                    return [0, 1, 2, 3, 4, 5, 6].map((i) =>
                        new Intl.DateTimeFormat(loc, { weekday: 'short' }).format(new Date(2023, 0, 1 + i)));
                },

                get cells() {
                    if (!this.monthStart) return [];
                    const y = this.monthStart.getFullYear();
                    const m = this.monthStart.getMonth();
                    const lead = new Date(y, m, 1).getDay();
                    const days = new Date(y, m + 1, 0).getDate();
                    const out = [];

                    for (let i = 0; i < lead; i++) out.push(null);
                    for (let d = 1; d <= days; d++) {
                        const iso = this.iso(new Date(y, m, d));
                        out.push({ d, iso, enabled: this.availableDates.includes(iso) });
                    }
                    return out;
                },

                get canPrev() {
                    const first = this.availableDates[0];
                    if (!first || !this.monthStart) return false;
                    const f = this.parse(first);
                    return this.monthStart > new Date(f.getFullYear(), f.getMonth(), 1);
                },

                get canNext() {
                    const last = this.availableDates[this.availableDates.length - 1];
                    if (!last || !this.monthStart) return false;
                    const l = this.parse(last);
                    return this.monthStart < new Date(l.getFullYear(), l.getMonth(), 1);
                },

                shiftMonth(n) {
                    this.monthStart = new Date(this.monthStart.getFullYear(), this.monthStart.getMonth() + n, 1);
                },

                selectDate(iso) {
                    this.date = iso;
                    this.time = null;
                },

                get dateLabel() {
                    if (!this.date) return '';
                    return new Intl.DateTimeFormat(loc, {
                        weekday: 'long',
                        day: 'numeric',
                        month: 'long',
                        year: 'numeric'
                    }).format(this.parse(this.date));
                },

                goDetails() {
                    if (this.date && this.time) this.step = 4;
                },

                /* ---------- step 4: details ---------- */
                cleanPhone() {
                    const ar = '٠١٢٣٤٥٦٧٨٩';
                    let p = this.form.phone.replace(/[٠-٩]/g, (c) => ar.indexOf(c));
                    p = p.replace(/\D+/g, '').replace(/^(00)?(966|0)/, '');
                    this.form.phone = p.slice(0, 9);
                },

                validate() {
                    const f = this.form;
                    const e = {};
                    if (f.first_name.trim().length < 2) e.first_name = this.t.error_required;
                    if (f.last_name.trim().length < 2) e.last_name = this.t.error_required;
                    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.email.trim())) e.email = this.t.error_email;
                    if (!/^5\d{8}$/.test(f.phone)) e.phone = this.t.error_phone;
                    if (!f.terms) e.terms = this.t.error_terms;
                    this.errors = e;
                    return Object.keys(e).length === 0;
                },

                async submit() {
                    if (this.saving) return;
                    this.banner = '';
                    if (!this.validate()) return;

                    this.saving = true;
                    try {
                        const res = await fetch(cfg.submitUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': cfg.csrf
                            },
                            body: JSON.stringify(Object.assign({}, this.form, {
                                exam_type: this.examType,
                                store_id: this.storeId,
                                booking_date: this.date,
                                booking_time: this.time
                            }))
                        });
                        const data = await res.json().catch(() => ({}));

                        if (res.ok) {
                            this.done = true;
                            window.scrollTo({ top: 0 });
                        } else if (data.slot_taken) {
                            // Someone took this slot first: drop it and send the person back
                            (this.store.days[this.date] || []).forEach((s) => {
                                if (s.t === this.time) s.f = true;
                            });
                            this.time = null;
                            this.banner = data.message;
                            this.step = 3;
                        } else if (res.status === 422 && data.errors) {
                            const e = {};
                            Object.keys(data.errors).forEach((k) => { e[k] = data.errors[k][0]; });
                            this.errors = e;
                        } else {
                            this.banner = this.t.error_generic;
                        }
                    } catch (err) {
                        this.banner = this.t.error_generic;
                    }
                    this.saving = false;
                }
            };
        }
    </script>
@endsection