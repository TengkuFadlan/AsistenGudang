<?php

namespace App\Http\Controllers;

use App\Enums\ChatRole;
use App\Exceptions\AiServiceException;
use App\Http\Requests\SendChatMessageRequest;
use App\Services\WarehouseAiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function index(Request $request): View
    {
        $warehouse = $request->user()->getOrCreateWarehouse();

        $messages = $request->user()
            ->chatMessages()
            ->orderBy('id')
            ->get();

        return view('chat.index', [
            'warehouse' => $warehouse,
            'messages' => $messages,
            'isAiConfigured' => filled(config('ai.api_key')),
        ]);
    }

    public function store(SendChatMessageRequest $request, WarehouseAiService $aiService): RedirectResponse
    {
        $user = $request->user();
        $warehouse = $user->getOrCreateWarehouse();
        $messageText = (string) $request->validated('message');

        $historyLimit = max(0, (int) config('ai.history_limit', 5));
        $recentHistory = $historyLimit > 0
            ? $user->chatMessages()->latest('id')->limit($historyLimit)->get()->reverse()->values()
            : collect();

        try {
            $replyText = $aiService->reply($warehouse, $recentHistory, $messageText);
        } catch (AiServiceException $exception) {
            return back()
                ->withInput($request->only('message'))
                ->withErrors(['chat' => $exception->getMessage()]);
        }

        DB::transaction(function () use ($user, $messageText, $replyText): void {
            $user->chatMessages()->create([
                'role' => ChatRole::User,
                'content' => $messageText,
            ]);

            $user->chatMessages()->create([
                'role' => ChatRole::Assistant,
                'content' => $replyText,
            ]);
        });

        return redirect()->route('chat.index');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->chatMessages()->delete();

        return redirect()
            ->route('chat.index')
            ->with('status', 'Riwayat percakapan berhasil dihapus.');
    }
}
