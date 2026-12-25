@props([
    'title' => 'Dashboard',
    'warehouseName' => null,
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
        <header class="border-b border-zinc-200 bg-white">
            <div class="mx-auto flex h-14 max-w-4xl items-center justify-between px-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <a href="{{ route('dashboard') }}" class="text-base font-semibold text-zinc-900">
                        Asisten Gudang
                    </a>
                    @if ($warehouseName)
                        <span class="text-zinc-300">/</span>
                        <span class="text-sm text-zinc-600">{{ $warehouseName }}</span>
                    @endif
                </div>

                <div class="flex items-center gap-4">
                    <span class="hidden text-sm text-zinc-600 sm:inline">
                        {{ auth()->user()->name }}
                    </span>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="cursor-pointer rounded-md border border-zinc-300 bg-white px-3 py-1.5 text-sm font-medium text-zinc-700 transition-colors hover:bg-zinc-50"
                        >
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-8 sm:px-6">
            @if (session('status'))
                <div role="status" class="mb-6 rounded-md border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800">
                    {{ session('status') }}
                </div>
            @endif

            {{ $slot }}
        </main>
    </body>
</html>
