@php
    $site = \App\Models\SiteSetting::values();
    $meta = $meta ?? [];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b5a43">
    <link rel="icon" href="{{ $site['favicon'] ? asset('storage/' . $site['favicon']) : asset('favicon.svg') }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <meta property="og:site_name" content="{{ $site['name'] }}">
    <meta property="og:title" content="{{ $meta['title'] ?? $site['name'] }}">
    @if ($description = $meta['description'] ?? __($site['tagline']))
        <meta name="description" content="{{ $description }}">
        <meta property="og:description" content="{{ $description }}">
    @endif
    @if ($meta['image'] ?? null)
        <meta property="og:image" content="{{ $meta['image'] }}">
    @endif
    <script>
        // Set the theme before the first paint so dark mode never flashes white
        if ((localStorage.theme ?? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')) === 'dark')
            document.documentElement.classList.add('dark')
    </script>
    @isset($areaNames)
        <script type="application/json" id="area-names">@json($areaNames)</script>
    @endisset
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>

<body data-site="{{ $site['name'] }}">
    @inertia
</body>

</html>
