<?php

use App\Enums\ChatRole;
use App\Enums\ItemCondition;
use App\Exceptions\AiServiceException;
use App\Models\ChatMessage;
use App\Models\Item;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\WarehouseAiService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('sends warehouse context and history to Gemini API and returns the reply text', function () {
    Http::preventStrayRequests();

    config()->set([
        'ai.provider' => 'gemini',
        'ai.api_key' => 'test-gemini-key',
        'ai.model' => 'gemini-2.5-flash',
        'ai.base_url' => null,
        'ai.history_limit' => 5,
    ]);

    $user = User::factory()->create();
    $warehouse = Warehouse::factory()->for($user)->create(['name' => 'Gudang Fadlan']);
    Item::factory()->for($warehouse)->create([
        'code' => 'LPT-01',
        'name' => 'Laptop ThinkPad',
        'condition' => ItemCondition::Good,
        'entered_at' => '2026-12-01',
    ]);
    Item::factory()->for($warehouse)->majorDamage()->create([
        'code' => 'LPT-02',
        'name' => 'Laptop Cadangan',
        'entered_at' => '2026-12-02',
    ]);

    $otherWarehouse = Warehouse::factory()->create(['name' => 'Gudang Lain']);
    Item::factory()->for($otherWarehouse)->create(['name' => 'Laptop Rahasia User Lain']);

    $history = collect([
        ChatMessage::factory()->for($user)->fromUser()->make(['content' => 'Halo']),
        ChatMessage::factory()->for($user)->fromAssistant()->make(['content' => 'Halo, ada yang bisa dibantu?']),
    ]);

    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => 'Ada 1 laptop dengan kondisi Baik, yaitu Laptop ThinkPad (LPT-01).'],
                        ],
                    ],
                ],
            ],
        ]),
    ]);

    $reply = (new WarehouseAiService)->reply($warehouse, $history, 'Ada berapa laptop yang kondisinya baik?');

    expect($reply)->toBe('Ada 1 laptop dengan kondisi Baik, yaitu Laptop ThinkPad (LPT-01).');

    Http::assertSent(function (Request $request): bool {
        $systemText = (string) data_get($request->data(), 'systemInstruction.parts.0.text');
        $contents = $request->data()['contents'] ?? [];

        return $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent'
            && $request->hasHeader('x-goog-api-key', 'test-gemini-key')
            && str_contains($systemText, 'Perhitungan dan analisis ketersediaan barang')
            && str_contains($systemText, 'Jika benar-benar di luar topik gudang, balas singkat')
            && str_contains($systemText, 'Gudang Fadlan')
            && str_contains($systemText, 'LPT-01')
            && str_contains($systemText, 'Laptop ThinkPad')
            && ! str_contains($systemText, 'Laptop Rahasia User Lain')
            && count($contents) === 3
            && $contents[0]['role'] === 'user'
            && $contents[1]['role'] === 'model'
            && $contents[2]['parts'][0]['text'] === 'Ada berapa laptop yang kondisinya baik?';
    });
});

it('sends OpenAI-compatible requests using configured provider, model, and custom base URL', function () {
    Http::preventStrayRequests();

    config()->set([
        'ai.provider' => 'openai',
        'ai.api_key' => 'test-openai-key',
        'ai.model' => 'gpt-4o-mini',
        'ai.base_url' => 'https://custom.ai.test/v1/',
        'ai.history_limit' => 5,
    ]);

    $warehouse = Warehouse::factory()->create(['name' => 'Gudang Utama']);

    Http::fake([
        'https://custom.ai.test/v1/chat/completions' => Http::response([
            'choices' => [
                [
                    'message' => [
                        'content' => 'Gudang Anda masih kosong.',
                    ],
                ],
            ],
        ]),
    ]);

    $reply = (new WarehouseAiService)->reply($warehouse, collect(), 'Ada barang apa saja?');

    expect($reply)->toBe('Gudang Anda masih kosong.');

    Http::assertSent(function (Request $request): bool {
        $messages = $request->data()['messages'] ?? [];

        return $request->url() === 'https://custom.ai.test/v1/chat/completions'
            && $request->hasHeader('Authorization', 'Bearer test-openai-key')
            && ($request->data()['model'] ?? null) === 'gpt-4o-mini'
            && count($messages) === 2
            && $messages[0]['role'] === 'system'
            && $messages[1]['role'] === 'user'
            && $messages[1]['content'] === 'Ada barang apa saja?';
    });
});

it('sends Claude API requests with normalized conversation history starting from a user turn', function () {
    Http::preventStrayRequests();

    config()->set([
        'ai.provider' => 'claude',
        'ai.api_key' => 'test-claude-key',
        'ai.model' => 'claude-haiku-4-5',
        'ai.base_url' => null,
        'ai.history_limit' => 5,
    ]);

    $user = User::factory()->create();
    $warehouse = Warehouse::factory()->for($user)->create();
    $history = collect([
        ChatMessage::factory()->for($user)->fromAssistant()->make(['content' => 'Balasan lama yang terpotong']),
        ChatMessage::factory()->for($user)->fromUser()->make(['content' => 'Pertanyaan 2']),
        ChatMessage::factory()->for($user)->fromAssistant()->make(['content' => 'Jawaban 2']),
    ]);

    Http::fake([
        'https://api.anthropic.com/v1/messages' => Http::response([
            'content' => [
                ['type' => 'text', 'text' => 'Siap, berikut daftar barangnya.'],
            ],
        ]),
    ]);

    $reply = (new WarehouseAiService)->reply($warehouse, $history, 'Cek kondisi barang');

    expect($reply)->toBe('Siap, berikut daftar barangnya.');

    Http::assertSent(function (Request $request): bool {
        $messages = $request->data()['messages'] ?? [];

        return $request->url() === 'https://api.anthropic.com/v1/messages'
            && $request->hasHeader('x-api-key', 'test-claude-key')
            && $request->hasHeader('anthropic-version', '2023-06-01')
            && ($request->data()['model'] ?? null) === 'claude-haiku-4-5'
            && count($messages) === 3
            && $messages[0]['role'] === 'user'
            && $messages[0]['content'] === 'Pertanyaan 2'
            && $messages[1]['role'] === 'assistant'
            && $messages[2]['content'] === 'Cek kondisi barang';
    });
});

it('limits outgoing history messages to AI_HISTORY_LIMIT', function () {
    Http::preventStrayRequests();

    config()->set([
        'ai.provider' => 'groq',
        'ai.api_key' => 'test-groq-key',
        'ai.model' => 'llama-3.3-70b-versatile',
        'ai.base_url' => null,
        'ai.history_limit' => 5,
    ]);

    $user = User::factory()->create();
    $warehouse = Warehouse::factory()->for($user)->create();
    $history = collect(range(1, 8))->map(fn (int $index): ChatMessage => ChatMessage::factory()
        ->for($user)
        ->make([
            'role' => $index % 2 === 1 ? ChatRole::User : ChatRole::Assistant,
            'content' => 'Pesan '.$index,
        ]));

    Http::fake([
        'https://api.groq.com/openai/v1/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => 'Diterima.']],
            ],
        ]),
    ]);

    (new WarehouseAiService)->reply($warehouse, $history, 'Pesan terbaru');

    Http::assertSent(function (Request $request): bool {
        $messages = $request->data()['messages'] ?? [];
        $contents = array_column($messages, 'content');

        // 1 system + 5 history (Pesan 4..8) + 1 new user message = 7 messages
        return count($messages) === 7
            && $contents[1] === 'Pesan 4'
            && $contents[5] === 'Pesan 8'
            && $contents[6] === 'Pesan terbaru'
            && ! in_array('Pesan 1', $contents, true)
            && ! in_array('Pesan 3', $contents, true);
    });
});

it('throws descriptive exceptions for missing configuration or unsupported providers', function (
    string $provider,
    string $apiKey,
    string $expectedMessage,
) {
    Http::preventStrayRequests();

    config()->set([
        'ai.provider' => $provider,
        'ai.api_key' => $apiKey,
    ]);

    $warehouse = Warehouse::factory()->create();

    expect(fn () => (new WarehouseAiService)->reply($warehouse, collect(), 'Halo'))
        ->toThrow(AiServiceException::class, $expectedMessage);
})->with([
    'missing API key' => ['gemini', '', 'API key AI belum dikonfigurasi di file .env.'],
    'unsupported provider' => ['unknown-llm', 'secret', 'Provider AI tidak dikenali. Gunakan gemini, openai, claude, groq, atau openrouter.'],
]);

it('throws descriptive exceptions when upstream API returns error status or fails to connect', function (
    callable $fakeResponse,
    string $expectedMessage,
) {
    Http::preventStrayRequests();

    config()->set([
        'ai.provider' => 'openai',
        'ai.api_key' => 'test-key',
        'ai.model' => 'gpt-4o-mini',
        'ai.base_url' => null,
    ]);

    $warehouse = Warehouse::factory()->create();

    Http::fake([
        'https://api.openai.com/v1/chat/completions' => $fakeResponse(),
    ]);

    expect(fn () => (new WarehouseAiService)->reply($warehouse, collect(), 'Halo'))
        ->toThrow(AiServiceException::class, $expectedMessage);
})->with([
    'rate limited 429' => [
        fn () => Http::response(['error' => 'rate limited'], 429),
        'Batas penggunaan API AI sedang tercapai. Silakan coba beberapa saat lagi.',
    ],
    'unauthorized 401' => [
        fn () => Http::response(['error' => 'unauthorized'], 401),
        'API key AI tidak valid atau tidak memiliki akses.',
    ],
    'server error 500' => [
        fn () => Http::response(['error' => 'internal error'], 500),
        'Layanan AI gagal memproses permintaan (HTTP 500).',
    ],
    'empty choices payload' => [
        fn () => Http::response(['choices' => []], 200),
        'Layanan AI tidak mengembalikan jawaban.',
    ],
    'connection failure' => [
        fn () => Http::failedConnection(),
        'Tidak dapat terhubung ke layanan AI. Silakan coba lagi.',
    ],
]);
