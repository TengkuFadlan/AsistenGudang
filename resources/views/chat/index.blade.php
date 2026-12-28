@php
    use App\Enums\ChatRole;
@endphp

<x-layouts.app title="Tanya Asisten Gudang" :warehouse-name="$warehouse->name">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <a href="{{ route('dashboard') }}" class="text-sm text-zinc-600 hover:text-zinc-900">
                &larr; Kembali ke daftar barang
            </a>
            <h1 class="mt-2 text-lg font-semibold text-zinc-900">Tanya Asisten Gudang</h1>
        </div>

        @if ($messages->isNotEmpty())
            <form
                method="POST"
                action="{{ route('chat.destroy') }}"
                onsubmit="return confirm('Hapus semua riwayat percakapan?');"
            >
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    class="cursor-pointer rounded-md border border-zinc-300 bg-white px-3.5 py-1.5 text-sm font-medium text-zinc-700 transition-colors hover:bg-zinc-50"
                >
                    Hapus Riwayat
                </button>
            </form>
        @endif
    </div>

    @if (! $isAiConfigured)
        <div role="alert" class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            API key AI belum diatur di file .env.
        </div>
    @endif

    @error('chat')
        <div role="alert" class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $message }}
        </div>
    @enderror

    <div class="flex flex-col overflow-hidden rounded-lg border border-zinc-200 bg-white">
        <div id="chat-messages" class="flex h-[460px] flex-col gap-4 overflow-y-auto p-5">
            @if ($messages->isEmpty())
                <div class="flex h-full items-center justify-center text-center text-sm text-zinc-500">
                    Tanyakan tentang daftar, jumlah, atau kondisi barang di gudang Anda.
                </div>
            @else
                @foreach ($messages as $chatMessage)
                    @if ($chatMessage->role === ChatRole::User)
                        <div class="flex flex-col items-end gap-1">
                            <span class="text-xs text-zinc-500">Anda</span>
                            <div class="max-w-[85%] rounded-lg bg-teal-600 px-4 py-2.5 text-sm whitespace-pre-line text-white">{{ trim($chatMessage->content) }}</div>
                        </div>
                    @else
                        <div class="flex flex-col items-start gap-1">
                            <span class="text-xs text-zinc-500">Asisten Gudang</span>
                            <div class="max-w-[85%] rounded-lg border border-zinc-200 bg-zinc-50 px-4 py-2.5 text-sm whitespace-pre-line text-zinc-900">{{ trim($chatMessage->content) }}</div>
                        </div>
                    @endif
                @endforeach
            @endif
        </div>

        <form
            id="chat-form"
            method="POST"
            action="{{ route('chat.store') }}"
            class="border-t border-zinc-200 bg-white p-4"
        >
            @csrf

            <div class="flex items-center gap-3">
                <label for="message" class="sr-only">Pesan</label>
                <input
                    id="message"
                    type="text"
                    name="message"
                    value="{{ old('message') }}"
                    required
                    maxlength="1000"
                    autocomplete="off"
                    placeholder="Contoh: Ada berapa laptop yang kondisinya baik?"
                    class="w-full rounded-md border border-zinc-300 bg-white px-3.5 py-2 text-sm text-zinc-900 placeholder-zinc-400 focus:border-teal-600 focus:outline-none"
                >
                <button
                    id="chat-submit"
                    type="submit"
                    class="min-w-24 shrink-0 cursor-pointer rounded-md bg-teal-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    Kirim
                </button>
            </div>

            @error('message')
                <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </form>
    </div>

    <script>
        const chatContainer = document.getElementById('chat-messages');
        if (chatContainer) {
            chatContainer.scrollTop = chatContainer.scrollHeight;
        }

        const chatForm = document.getElementById('chat-form');
        const chatSubmit = document.getElementById('chat-submit');
        if (chatForm && chatSubmit) {
            chatForm.addEventListener('submit', function () {
                chatSubmit.disabled = true;
                chatSubmit.textContent = 'Mengirim...';
            });
        }
    </script>
</x-layouts.app>
