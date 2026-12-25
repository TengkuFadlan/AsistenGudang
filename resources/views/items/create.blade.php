<x-layouts.app title="Tambah Barang" :warehouse-name="$warehouse->name">
    <div class="mb-6">
        <a href="{{ route('dashboard') }}" class="text-sm text-zinc-600 hover:text-zinc-900">
            &larr; Kembali ke daftar barang
        </a>
        <h1 class="mt-2 text-lg font-semibold text-zinc-900">Tambah Barang</h1>
    </div>

    <div class="rounded-lg border border-zinc-200 bg-white p-6">
        <form method="POST" action="{{ route('items.store') }}" enctype="multipart/form-data" class="flex flex-col gap-5">
            @csrf

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <label for="name" class="text-sm font-medium text-zinc-700">Nama Barang</label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        placeholder="Contoh: Rak Besi 4 Susun"
                        class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 placeholder-zinc-400 focus:border-teal-600 focus:outline-none"
                    >
                    @error('name')
                        <p class="text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="code" class="text-sm font-medium text-zinc-700">Kode Barang</label>
                    <input
                        id="code"
                        type="text"
                        name="code"
                        value="{{ old('code') }}"
                        required
                        placeholder="Contoh: BRG-001"
                        class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 font-mono text-sm text-zinc-900 placeholder-zinc-400 focus:border-teal-600 focus:outline-none"
                    >
                    @error('code')
                        <p class="text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <label for="condition" class="text-sm font-medium text-zinc-700">Kondisi Barang</label>
                    <select
                        id="condition"
                        name="condition"
                        required
                        class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 focus:border-teal-600 focus:outline-none"
                    >
                        @foreach ($conditions as $conditionOption)
                            <option
                                value="{{ $conditionOption->value }}"
                                @selected(old('condition', 'good') === $conditionOption->value)
                            >
                                {{ $conditionOption->label() }}
                            </option>
                        @endforeach
                    </select>
                    @error('condition')
                        <p class="text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="entered_at" class="text-sm font-medium text-zinc-700">Tanggal Masuk Gudang</label>
                    <input
                        id="entered_at"
                        type="date"
                        name="entered_at"
                        value="{{ old('entered_at', now()->toDateString()) }}"
                        required
                        class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 focus:border-teal-600 focus:outline-none"
                    >
                    @error('entered_at')
                        <p class="text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="description" class="text-sm font-medium text-zinc-700">Deskripsi Barang</label>
                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    placeholder="Catatan lokasi rak, spesifikasi, atau keterangan kondisi"
                    class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 placeholder-zinc-400 focus:border-teal-600 focus:outline-none"
                >{{ old('description') }}</textarea>
                @error('description')
                    <p class="text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="images" class="text-sm font-medium text-zinc-700">Foto Barang</label>
                <input
                    id="images"
                    type="file"
                    name="images[]"
                    multiple
                    accept="image/jpeg,image/png,image/webp"
                    class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-700 file:mr-3 file:cursor-pointer file:rounded file:border-0 file:bg-zinc-100 file:px-3 file:py-1 file:text-xs file:font-medium file:text-zinc-700 hover:file:bg-zinc-200"
                >
                <p class="text-xs text-zinc-500">JPG, PNG, atau WEBP (maks. 4MB per foto).</p>
                @error('images')
                    <p class="text-xs text-red-600">{{ $message }}</p>
                @enderror
                @foreach ($errors->get('images.*') as $imageErrors)
                    @foreach ($imageErrors as $imageError)
                        <p class="text-xs text-red-600">{{ $imageError }}</p>
                    @endforeach
                @endforeach
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-zinc-200 pt-4">
                <a
                    href="{{ route('dashboard') }}"
                    class="rounded-md border border-zinc-300 bg-white px-4 py-2 text-sm font-medium text-zinc-700 transition-colors hover:bg-zinc-50"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="cursor-pointer rounded-md bg-teal-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-teal-700"
                >
                    Simpan Barang
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
