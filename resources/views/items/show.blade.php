@php
    use Illuminate\Support\Facades\Storage;
@endphp

<x-layouts.app :title="$item->name" :warehouse-name="$warehouse->name">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <a href="{{ route('dashboard') }}" class="text-sm text-zinc-600 hover:text-zinc-900">
                &larr; Kembali ke daftar barang
            </a>
            <h1 class="mt-2 text-lg font-semibold text-zinc-900">{{ $item->name }}</h1>
        </div>

        <div class="flex items-center gap-2">
            <a
                href="{{ route('items.edit', $item) }}"
                class="rounded-md border border-zinc-300 bg-white px-3.5 py-1.5 text-sm font-medium text-zinc-700 transition-colors hover:bg-zinc-50"
            >
                Edit
            </a>

            <form
                method="POST"
                action="{{ route('items.destroy', $item) }}"
                onsubmit="return confirm('Hapus barang ini dari gudang?');"
            >
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    class="cursor-pointer rounded-md border border-red-200 bg-red-50 px-3.5 py-1.5 text-sm font-medium text-red-700 transition-colors hover:bg-red-100"
                >
                    Hapus
                </button>
            </form>
        </div>
    </div>

    <div class="flex flex-col gap-6">
        <div class="rounded-lg border border-zinc-200 bg-white">
            <dl class="divide-y divide-zinc-200">
                <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-4">
                    <dt class="text-sm font-medium text-zinc-500">Nama Barang</dt>
                    <dd class="text-sm text-zinc-900 sm:col-span-2">{{ $item->name }}</dd>
                </div>

                <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-4">
                    <dt class="text-sm font-medium text-zinc-500">Kode Barang</dt>
                    <dd class="font-mono text-sm text-zinc-900 sm:col-span-2">{{ $item->code }}</dd>
                </div>

                <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-4">
                    <dt class="text-sm font-medium text-zinc-500">Status Kondisi</dt>
                    <dd class="text-sm sm:col-span-2">
                        <x-condition-status :condition="$item->condition" />
                    </dd>
                </div>

                <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-4">
                    <dt class="text-sm font-medium text-zinc-500">Tanggal Masuk Gudang</dt>
                    <dd class="text-sm text-zinc-900 sm:col-span-2">
                        {{ $item->entered_at->translatedFormat('d M Y') }}
                    </dd>
                </div>

                <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-4">
                    <dt class="text-sm font-medium text-zinc-500">Ditambahkan ke Website</dt>
                    <dd class="text-sm text-zinc-900 sm:col-span-2">
                        {{ $item->created_at->translatedFormat('d M Y, H:i') }}
                    </dd>
                </div>

                <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-4">
                    <dt class="text-sm font-medium text-zinc-500">Deskripsi</dt>
                    <dd class="whitespace-pre-line text-sm text-zinc-900 sm:col-span-2">{{ $item->description ?: '-' }}</dd>
                </div>
            </dl>
        </div>

        <div class="rounded-lg border border-zinc-200 bg-white p-6">
            <h2 class="mb-4 text-sm font-semibold text-zinc-900">Foto Barang</h2>

            @if ($item->images->isEmpty())
                <p class="text-sm text-zinc-500">Belum ada foto.</p>
            @else
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3">
                    @foreach ($item->images as $image)
                        <a
                            href="{{ Storage::disk('public')->url($image->image_path) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="block aspect-4/3 w-full overflow-hidden rounded-md border border-zinc-200 bg-zinc-100"
                        >
                            <img
                                src="{{ Storage::disk('public')->url($image->image_path) }}"
                                alt="Foto {{ $item->name }}"
                                width="400"
                                height="300"
                                class="h-full w-full object-cover"
                            >
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
