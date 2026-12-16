@php
    $metaTitle = filled($title ?? null) ? $title.' - '.config('app.name', 'SIP-UKM') : config('app.name', 'SIP-UKM');
    $metaDescription = $description ?? 'SIP-UKM adalah portal resmi Sistem Informasi Pengelolaan Unit Kegiatan Mahasiswa (UKM) Politeknik Negeri Banyuwangi.';
    $metaRobots = $robots ?? 'noindex, nofollow';
    $metaCanonical = $canonical ?? null;
    $metaImage = $ogImage ?? asset('images/og-image.png');
    $googleVerification = config('services.google.site_verification');
    $bingVerification = config('services.bing.site_verification');
@endphp

<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ $metaTitle }}
</title>

<meta name="description" content="{{ $metaDescription }}">
<meta name="robots" content="{{ $metaRobots }}">
<meta name="theme-color" content="#0f172a">
@if (filled($metaCanonical))
    <link rel="canonical" href="{{ $metaCanonical }}">
@endif
@if (filled($googleVerification))
    <meta name="google-site-verification" content="{{ $googleVerification }}">
@endif
@if (filled($bingVerification))
    <meta name="msvalidate.01" content="{{ $bingVerification }}">
@endif

<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ config('app.name', 'SIP-UKM') }}">
<meta property="og:locale" content="id_ID">
<meta property="og:title" content="{{ $metaTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
@if (filled($metaCanonical))
    <meta property="og:url" content="{{ $metaCanonical }}">
@endif
<meta property="og:image" content="{{ $metaImage }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Mahasiswa Politeknik Negeri Banyuwangi di lingkungan kampus">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $metaTitle }}">
<meta name="twitter:description" content="{{ $metaDescription }}">
<meta name="twitter:image" content="{{ $metaImage }}">

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@fonts

<script>
    // Terapkan keadaan sidebar sebelum render supaya tidak ada kedipan lebar penuh.
    try {
        if (window.localStorage.getItem('sip.sidebar') === 'collapsed') {
            document.documentElement.setAttribute('data-sidebar', 'collapsed');
        }
    } catch (error) {
        // localStorage bisa diblokir; biarkan sidebar dalam keadaan terbuka.
    }
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
