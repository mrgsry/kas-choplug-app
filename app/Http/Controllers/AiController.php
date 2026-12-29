<?php

namespace App\Http\Controllers;

use App\Http\Requests\AiChatRequest;
use App\Http\Requests\StoreAiSettingsRequest;
use App\Models\AiConversation;
use App\Models\AiSetting;
use App\Services\Ai\AiChatService;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiController extends Controller
{
    public function index(Request $request)
    {
        $setting = AiSetting::current();
        $conversations = AiConversation::query()
            ->where('user_id', $request->user()->id)
            ->latest('updated_at')->latest('id')
            ->limit(30)
            ->get();

        $activeConversation = $request->filled('conversation')
            ? $conversations->firstWhere('id', (int) $request->query('conversation'))
            : null;

        return view('ai.index', [
            'setting' => $setting,
            'hasKey' => filled($setting->api_key),
            'conversations' => $conversations,
            'activeConversation' => $activeConversation?->load('messages'),
        ]);
    }

    public function updateSettings(StoreAiSettingsRequest $request)
    {
        $data = $request->validated();
        $setting = AiSetting::current();
        $setting->fill([
            'base_url' => AiClient::normalizeBaseUrl($data['base_url']),
            'model' => filled($data['model'] ?? null) ? trim($data['model']) : null,
            'temperature' => filled($data['temperature'] ?? null) ? (float) $data['temperature'] : (float) config('ai.default_temperature', 0.2),
            'is_enabled' => (bool) $data['is_enabled'],
        ]);
        if (filled($data['api_key'] ?? null)) {
            $setting->api_key = trim($data['api_key']);
        }
        $setting->save();

        return back()->with('success', 'Pengaturan AI berhasil disimpan.');
    }

    public function models(Request $request): JsonResponse
    {
        $data = $request->validate([
            'base_url' => ['required', 'url:http,https', 'max:255'],
            'api_key' => ['nullable', 'string', 'max:500'],
        ]);
        $apiKey = filled($data['api_key'] ?? null) ? trim($data['api_key']) : (string) AiSetting::current()->api_key;
        if ($apiKey === '') {
            return response()->json(['message' => 'API key belum diisi.'], 422);
        }

        try {
            $models = (new AiClient($data['base_url'], $apiKey))->models();
        } catch (AiException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['models' => $models]);
    }

    public function chat(AiChatRequest $request, AiChatService $service): JsonResponse
    {
        $data = $request->validated();
        $conversation = null;
        if (! empty($data['conversation_id'])) {
            $conversation = AiConversation::query()->findOrFail($data['conversation_id']);
            $this->authorizeConversation($request, $conversation);
        }

        try {
            $result = $service->ask($request->user(), $conversation, trim($data['message']));
        } catch (AiException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'conversation_id' => $result['conversation']->id,
            'reply' => $result['reply'],
        ]);
    }

    public function showConversation(Request $request, AiConversation $conversation): JsonResponse
    {
        $this->authorizeConversation($request, $conversation);

        return response()->json([
            'id' => $conversation->id,
            'title' => $conversation->title,
            'messages' => $conversation->messages()->get(['role', 'content']),
        ]);
    }

    public function destroyConversation(Request $request, AiConversation $conversation)
    {
        $this->authorizeConversation($request, $conversation);
        $conversation->delete();

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return redirect()->route('ai.index')->with('success', 'Percakapan berhasil dihapus.');
    }

    private function authorizeConversation(Request $request, AiConversation $conversation): void
    {
        abort_unless($conversation->user_id === $request->user()->id, 403);
    }
}
