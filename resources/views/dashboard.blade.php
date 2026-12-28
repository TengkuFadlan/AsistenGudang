@php
    $nextDirection = fn (string $column, string $default): string => $sort === $column
        ? ($direction === 'asc' ? 'desc' : 'asc')
        : $default;

    $sortIndicator = fn (string $column): string => $sort === $column
        ? ($direction === 'asc' ? '↑' : '↓')
        : '';
@endphp

<x-layouts.app title="Daftar Barang" :warehouse-name="$warehouse->name">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-lg font-semibold text-zinc-900">Daftar Barang</h1>

        <div class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-2">
                <label for="sort-items" class="text-sm text-zinc-600">Urutkan</label>
                <select
                    id="sort-items"
                    aria-label="Urutkan barang"
                    onchange="window.location.href = this.value"
                    class="rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-700 focus:border-teal-600 focus:outline-none"
                >
                    <option value="{{ route('dashboard') }}" @selected($sort === null)>
                        Terbaru ditambahkan
                    </option>
                    <option value="{{ route('dashboard', ['sort' => 'name', 'direction' => 'asc']) }}" @selected($sort === 'name' && $direction === 'asc')>
                        Nama (A - Z)
                    </option>
                    <option value="{{ route('dashboard', ['sort' => 'name', 'direction' => 'desc']) }}" @selected($sort === 'name' && $direction === 'desc')>
                        Nama (Z - A)
                    </option>
                    <option value="{{ route('dashboard', ['sort' => 'entered_at', 'direction' => 'desc']) }}" @selected($sort === 'entered_at' && $direction === 'desc')>
                        Tanggal Masuk (Terbaru)
                    </option>
                    <option value="{{ route('dashboard', ['sort' => 'entered_at', 'direction' => 'asc']) }}" @selected($sort === 'entered_at' && $direction === 'asc')>
                        Tanggal Masuk (Terlama)
                    </option>
                    <option value="{{ route('dashboard', ['sort' => 'condition', 'direction' => 'asc']) }}" @selected($sort === 'condition' && $direction === 'asc')>
                        Kondisi (Baik ke Rusak Total)
                    </option>
                    <option value="{{ route('dashboard', ['sort' => 'condition', 'direction' => 'desc']) }}" @selected($sort === 'condition' && $direction === 'desc')>
                        Kondisi (Rusak Total ke Baik)
                    </option>
                </select>
            </div>

            <a
                href="{{ route('chat.index') }}"
                class="inline-flex items-center rounded-md border border-zinc-300 bg-white px-3.5 py-2 text-sm font-medium text-zinc-700 transition-colors hover:bg-zinc-50"
            >
                Tanya Asisten Gudang
            </a>

            <a
                href="{{ route('items.create') }}"
                class="inline-flex items-center rounded-md bg-teal-600 px-3.5 py-2 text-sm font-medium text-white transition-colors hover:bg-teal-700"
            >
                Tambah Barang
            </a>
        </div>
    </div>

    <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white">
        @if ($items->isEmpty())
            <div class="px-6 py-12 text-center text-sm text-zinc-500">
                Belum ada barang di gudang.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-zinc-200 bg-zinc-50 text-xs font-medium uppercase tracking-wide text-zinc-500">
                            <th scope="col" class="px-4 py-3">Kode</th>
                            <th scope="col" class="px-4 py-3">
                                <a
                                    href="{{ route('dashboard', ['sort' => 'name', 'direction' => $nextDirection('name', 'asc')]) }}"
                                    class="inline-flex items-center gap-1 transition-colors hover:text-zinc-900"
                                >
                                    <span>Nama Barang</span>
                                    <span class="inline-block w-3 text-zinc-900">{{ $sortIndicator('name') }}</span>
                                </a>
                            </th>
                            <th scope="col" class="px-4 py-3">
                                <a
                                    href="{{ route('dashboard', ['sort' => 'condition', 'direction' => $nextDirection('condition', 'asc')]) }}"
                                    class="inline-flex items-center gap-1 transition-colors hover:text-zinc-900"
                                >
                                    <span>Kondisi</span>
                                    <span class="inline-block w-3 text-zinc-900">{{ $sortIndicator('condition') }}</span>
                                </a>
                            </th>
                            <th scope="col" class="px-4 py-3">
                                <a
                                    href="{{ route('dashboard', ['sort' => 'entered_at', 'direction' => $nextDirection('entered_at', 'desc')]) }}"
                                    class="inline-flex items-center gap-1 transition-colors hover:text-zinc-900"
                                >
                                    <span>Tanggal Masuk</span>
                                    <span class="inline-block w-3 text-zinc-900">{{ $sortIndicator('entered_at') }}</span>
                                </a>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200">
                        @foreach ($items as $item)
                            <tr
                                data-href="{{ route('items.show', $item) }}"
                                onclick="if (!event.target.closest('a')) { window.location.href = this.dataset.href; }"
                                class="cursor-pointer transition-colors hover:bg-zinc-50"
                            >
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-sm text-zinc-600">
                                    {{ $item->code }}
                                </td>
                                <td class="px-4 py-3.5 text-sm font-medium text-zinc-900">
                                    <a href="{{ route('items.show', $item) }}" class="block focus:underline focus:outline-none">
                                        {{ $item->name }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-sm">
                                    <x-condition-status :condition="$item->condition" />
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-sm text-zinc-600">
                                    {{ $item->entered_at->translatedFormat('d M Y') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if ($items->hasPages())
        <div class="mt-4">
            {{ $items->links() }}
        </div>
    @endif
</x-layouts.app>
