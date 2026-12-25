@props([
    'title' => config('app.name', 'Asisten Gudang'),
])

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} - {{ config('app.name', 'Asisten Gudang') }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-zinc-50 font-sans text-zinc-900 antialiased">
        <main class="flex min-h-screen items-center justify-center px-4 py-12">
            <div class="w-full max-w-sm">
                <div class="mb-6 text-center">
                    <a href="{{ route('home') }}" class="text-xl font-semibold tracking-tight text-zinc-900">
                        Asisten Gudang
                    </a>
                </div>

                <div class="rounded-lg border border-zinc-200 bg-white p-6">
                    {{ $slot }}
                </div>
            </div>
        </main>
    </body>
</html>
