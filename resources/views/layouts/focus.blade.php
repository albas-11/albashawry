<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AL Bashawri')</title>

    {{-- ==================== SEO ==================== --}}
    @hasSection('meta_description')
        <meta name="description" content="@yield('meta_description')">
    @endif
    @hasSection('robots')
        <meta name="robots" content="@yield('robots')">
    @else
        {{-- Espaces privés (compte, panier, commande, authentification) : jamais indexés --}}
        @if (robots_directive())
            <meta name="robots" content="{{ robots_directive() }}">
        @endif
    @endif
    {{-- Canonique auto-référente et normalisée, surchargeable par la page --}}
    <link rel="canonical" href="@yield('canonical', canonical_url())">
    @yield('meta')
    {{-- ============================================= --}}

    <link rel="icon"
        href="{{ $globalSettings && $globalSettings->favicon
            ? asset('images/settings/' . $globalSettings->favicon)
            : asset('images/default-favicon.ico') }}"
        type="image/x-icon">
    <link
        href="https://fonts.googleapis.com/css2?family=Cairo:wght@200..1000&family=Dancing+Script:wght@400..700&family=Roboto:ital,wght@0,100..900;1,100..900&family=Winky+Sans:ital,wght@0,300..900;1,300..900&display=swap"
        rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @yield('styles')
    @include('admin.pixels.head')

    <style>
    /* 1. استدعاء خط Cairo بأوزان متعددة */
    @import url('https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap');

    /* 2. تطبيق الخط إجبارياً على كافة النصوص */
    body, h1, h2, h3, h4, h5, h6, p, span, a, li, button, input, select, textarea, div {
        font-family: 'Cairo', sans-serif !important;
    }

    /* 3. تكبير حجم الخط الأساسي للموقع */
    html, body {
        font-size: 16px !important; /* الحجم الطبيعي، يمكنك زيادته لـ 18px إذا أردت خطاً ضخماً */
        line-height: 1.6 !important; /* زيادة المسافة بين الأسطر للقراءة المريحة */
    }

    /* 4. تنسيقات خاصة للعناوين لتكون بارزة */
    h1, h2, h3, h4, h5, h6 {
        font-weight: 700 !important;
        margin-bottom: 10px !important;
    }

    /* 5. تحسين ظهور الروابط والأزرار */
    a, button, .btn {
        font-weight: 600 !important;
        letter-spacing: 0px !important; /* إلغاء التباعد الزائد في الأحرف العربية */
    }
    
    /* 6. تحسين شكل القوائم والنصوص الصغيرة */
    .text-xs {
        font-size: 12px !important; /* تكبير النصوص الصغيرة جداً قليلاً */
    }
    
    .text-sm {
        font-size: 14px !important;
    }
</style>

    <meta name="google-site-verification" content="9mjkfVtsMzfDUE-sFVk2SsBEXh4QAvqEpxYYtLO0s8s">

    <!-- Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-S14MZBFHXQ"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', 'G-S14MZBFHXQ');
</script>

<!-- Google Tag Manager -->
<script>
(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','GTM-TJ28HML5');
</script>
</head>

<body class="font-sans antialiased bg-white">

    <!-- Google Tag Manager (noscript) -->
<noscript>
<iframe src="https://www.googletagmanager.com/ns.html?id=GTM-TJ28HML5"
height="0" width="0" style="display:none;visibility:hidden"></iframe>
</noscript>
<!-- End Google Tag Manager (noscript) -->

    {{-- Focused page: no site header and no footer. The page brings its own header. --}}
    @yield('content')

    @yield('scripts')
    @include('admin.pixels.events')
</body>

</html>