<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('partials.favicon')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title') - MitraKerja</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#E8F0FC] font-sans text-[#0B1A30] antialiased">
    <main class="mx-auto max-w-lg px-4 py-10 sm:py-14">
        <div class="rounded-2xl border border-[#D9E5F7] bg-white p-6 shadow-sm sm:p-8">
            @include('partials.auth-brand')
            <h1 class="mt-6 text-2xl font-semibold">@yield('title')</h1>
            @yield('content')
        </div>
    </main>
    @include('partials.toast')
</body>
</html>
