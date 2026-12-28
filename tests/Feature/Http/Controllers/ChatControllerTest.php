<?php

use App\Enums\ChatRole;
use App\Enums\ItemCondition;
use App\Models\ChatMessage;
use App\Models\Item;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

describe('chat page', function () {
    it('redirects unauthenticated guests to the login page', function () {
        $response = $this->get(route('chat.index'));

        $response->assertRedirect(route('login'));
    });

    it('shows the Tanya Asisten Gudang button on the dashboard', function () {
        $user = User::factory()->create();
        Warehouse::factory()->for($user)->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSeeText('Tanya Asisten Gudang')
            ->assertSee('href="'.route('chat.index').'"', false);
    });

    it('renders only the authenticated user chat history and escapes HTML content', function () {
        config()->set('ai.api_key', 'test-key');

        $user = User::factory()->create();
        Warehouse::factory()->for($user)->create(['name' => 'Gudang Fadlan']);
        ChatMessage::factory()->for($user)->fromUser()->create([
            'content' => "Cek <script>alert('user')</script>",
        ]);
        ChatMessage::factory()->for($user)->fromAssistant()->create([
            'content' => "Balasan <script>alert('ai')</script>",
        ]);

        $otherUser = User::factory()->create();
        ChatMessage::factory()->for($otherUser)->fromUser()->create([
            'content' => 'Pesan rahasia user lain',
        ]);

        $response = $this->actingAs($user)->get(route('chat.index'));

        $response->assertOk()
            ->assertSeeText('Tanya Asisten Gudang')
            ->assertSee('>Cek &lt;script&gt;', false)
            ->assertSee('>Balasan &lt;script&gt;', false)
            ->assertDontSeeText('Pesan rahasia user lain')
            ->assertDontSee('border-l-', false);

        expect($response->getContent())
            ->toContain('&lt;script&gt;')
            ->not->toContain("<script>alert('user')</script>")
            ->not->toContain("<script>alert('ai')</script>");
    });
});

describe('sending chat messages', function () {
    it('sends the message with at most 5 previous chat records and stores both user and assistant replies', function () {
        Http::preventStrayRequests();

        config()->set([
            'ai.provider' => 'openai',
            'ai.api_key' => 'test-key',
            'ai.model' => 'gpt-4o-mini',
            'ai.base_url' => null,
            'ai.history_limit' => 5,
        ]);

        $user = User::factory()->create();
        $warehouse = Warehouse::factory()->for($user)->create(['name' => 'Gudang Fadlan']);
        Item::factory()->for($warehouse)->create([
            'code' => 'LPT-001',
            'name' => 'Laptop Asus',
            'condition' => ItemCondition::Good,
        ]);

        foreach (range(1, 7) as $index) {
            ChatMessage::factory()->for($user)->create([
                'role' => $index % 2 === 1 ? ChatRole::User : ChatRole::Assistant,
                'content' => 'Riwayat '.$index,
            ]);
        }

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'Ada 1 Laptop Asus dengan kondisi Baik.']],
                ],
            ]),
        ]);

        $response = $this->actingAs($user)->post(route('chat.store'), [
            'message' => 'Ada berapa laptop yang kondisinya baik?',
        ]);

        $response->assertRedirect(route('chat.index'));

        $this->assertDatabaseHas('chat_messages', [
            'user_id' => $user->id,
            'role' => ChatRole::User->value,
            'content' => 'Ada berapa laptop yang kondisinya baik?',
        ]);
        $this->assertDatabaseHas('chat_messages', [
            'user_id' => $user->id,
            'role' => ChatRole::Assistant->value,
            'content' => 'Ada 1 Laptop Asus dengan kondisi Baik.',
        ]);

        Http::assertSent(function (Request $request): bool {
            $messages = $request->data()['messages'] ?? [];
            $contents = array_column($messages, 'content');

            return count($messages) === 7
                && str_contains((string) $contents[0], 'Laptop Asus')
                && $contents[1] === 'Riwayat 3'
                && $contents[5] === 'Riwayat 7'
                && $contents[6] === 'Ada berapa laptop yang kondisinya baik?';
        });
    });

    it('rejects empty messages without calling the AI API or saving records', function () {
        Http::preventStrayRequests();

        $user = User::factory()->create();
        Warehouse::factory()->for($user)->create();

        $response = $this->actingAs($user)
            ->from(route('chat.index'))
            ->post(route('chat.store'), [
                'message' => '   ',
            ]);

        $response->assertRedirect(route('chat.index'))
            ->assertSessionHasErrors([
                'message' => 'Pesan wajib diisi.',
            ]);
        $this->assertDatabaseCount('chat_messages', 0);
        Http::assertNothingSent();
    });

    it('redirects back with an error and does not save messages when the AI API fails', function () {
        Http::preventStrayRequests();

        config()->set([
            'ai.provider' => 'openai',
            'ai.api_key' => 'test-key',
            'ai.model' => 'gpt-4o-mini',
            'ai.base_url' => null,
        ]);

        $user = User::factory()->create();
        Warehouse::factory()->for($user)->create();

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([], 429),
        ]);

        $response = $this->actingAs($user)
            ->from(route('chat.index'))
            ->post(route('chat.store'), [
                'message' => 'Cek stok',
            ]);

        $response->assertRedirect(route('chat.index'))
            ->assertSessionHasErrors([
                'chat' => 'Batas penggunaan API AI sedang tercapai. Silakan coba beberapa saat lagi.',
            ]);
        $this->assertDatabaseCount('chat_messages', 0);
    });

    it('rate limits chat submissions after 10 requests per minute', function () {
        Http::preventStrayRequests();

        config()->set([
            'ai.provider' => 'openai',
            'ai.api_key' => 'test-key',
            'ai.model' => 'gpt-4o-mini',
            'ai.base_url' => null,
        ]);

        $user = User::factory()->create();
        Warehouse::factory()->for($user)->create();

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'Oke.']],
                ],
            ]),
        ]);

        foreach (range(1, 10) as $attempt) {
            $this->actingAs($user)->post(route('chat.store'), [
                'message' => 'Halo '.$attempt,
            ]);
        }

        $response = $this->actingAs($user)->post(route('chat.store'), [
            'message' => 'Halo ke-11',
        ]);

        $response->assertTooManyRequests();
    });
});

describe('clearing chat history', function () {
    it('deletes only the authenticated user chat history', function () {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $userMessage = ChatMessage::factory()->for($user)->fromUser()->create();
        $otherMessage = ChatMessage::factory()->for($otherUser)->fromUser()->create();

        $response = $this->actingAs($user)->delete(route('chat.destroy'));

        $response->assertRedirect(route('chat.index'))
            ->assertSessionHas('status', 'Riwayat percakapan berhasil dihapus.');
        $this->assertModelMissing($userMessage);
        $this->assertModelExists($otherMessage);
    });
});
