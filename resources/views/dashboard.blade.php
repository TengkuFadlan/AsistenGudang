<x-layouts.app title="Daftar Barang" :warehouse-name="$warehouse->name">
    <div class="mb-6 flex items-center justify-between gap-4">
        <h1 class="text-lg font-semibold text-zinc-900">Daftar Barang</h1>

        <a
            href="{{ route('items.create') }}"
            class="inline-flex items-center rounded-md bg-teal-600 px-3.5 py-2 text-sm font-medium text-white transition-colors hover:bg-teal-700"
        >
            Tambah Barang
        </a>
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
                            <th scope="col" class="px-4 py-3">Nama Barang</th>
                            <th scope="col" class="px-4 py-3">Kondisi</th>
                            <th scope="col" class="px-4 py-3">Tanggal Masuk</th>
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
