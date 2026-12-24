{{-- Error pages for visitors who are not signed in (the app layout needs a signed-in user). --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ \App\Support\Locales::direction() }}" class="h-full">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>@yield('title') · JadPro</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    @vite(['resources/css/app.css'])
</head>
<body class="h-full bg-ink-50 font-sans text-ink-800 antialiased">
    @yield('content')
</body>
</html>
