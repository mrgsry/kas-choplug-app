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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AiController extends Controller
{
    public function index(Request $request)
    {
        $profiles = AiSetting::profiles();
        if ($profiles->isEmpty()) {
            AiSetting::current();
            $profiles = AiSetting::profiles();
        }

        $setting = $profiles->firstWhere('id', (int) $request->query('profile'))
            ?? $profiles->firstWhere('is_default', true)
            ?? $profiles->first();

        $conversations = AiConversation::query()
            ->where('user_id', $request->user()->id)
            ->withCount('messages')
            ->latest('updated_at')->latest('id')
            ->limit(30)
            ->get();

        $activeConversation = $request->filled('conversation')
            ? $conversations->firstWhere('id', (int) $request->query('conversation'))
            : null;

        return view('ai.index', [
            'setting' => $setting,
            'profiles' => $profiles,
            'hasKey' => $setting->hasKey(),
            'conversations' => $conversations,
            'activeConversation' => $activeConversation?->load('messages'),
        ]);
    }

    public function storeSettings(StoreAiSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $setting = new AiSetting($this->settingsAttributes($data));
        $setting->api_key = trim((string) $data['api_key']);
        $setting->is_default = ! AiSetting::query()->where('is_default', true)->exists();
        $setting->save();

        return $this->redirectToIndex($setting->id, $request)->with('success', 'Profil AI berhasil ditambahkan.');
    }

    public function updateSettings(StoreAiSettingsRequest $request, AiSetting $profile): RedirectResponse
    {
        $data = $request->validated();
        $profile->fill($this->settingsAttributes($data));
        if (filled($data['api_key'] ?? null)) {
            $profile->api_key = trim($data['api_key']);
        }
        $profile->save();

        return $this->redirectToIndex($profile->id, $request)->with('success', 'Profil AI berhasil disimpan.');
    }

    public function destroySettings(Request $request, AiSetting $profile): RedirectResponse
    {
        if (AiSetting::query()->count() <= 1) {
            return $this->redirectToIndex($profile->id, $request)
                ->withErrors(['profile' => 'Profil AI terakhir tidak bisa dihapus. Minimal harus ada satu profil.']);
        }

        DB::transaction(function () use ($profile) {
            $wasDefault = $profile->isDefault();
            $profile->delete();

            if ($wasDefault) {
                AiSetting::query()->orderBy('id')->first()?->makeDefault();
            }
        });

        return redirect()->route('ai.index', array_filter([
            'profile' => AiSetting::current()->id,
            'conversation' => $request->input('conversation'),
        ]))->with('success', 'Profil AI berhasil dihapus.');
    }

    public function setDefaultSettings(Request $request, AiSetting $profile): RedirectResponse
    {
        $profile->makeDefault();

        return $this->redirectToIndex($profile->id, $request)->with('success', 'Profil "'.$profile->name.'" dijadikan profil default.');
    }

    /** @return array<string, mixed> */
    private function settingsAttributes(array $data): array
    {
        return [
            'name' => trim($data['name']),
            'base_url' => AiClient::normalizeBaseUrl($data['base_url']),
            'model' => filled($data['model'] ?? null) ? trim($data['model']) : null,
            'temperature' => filled($data['temperature'] ?? null) ? (float) $data['temperature'] : (float) config('ai.default_temperature', 0.2),
            'is_enabled' => (bool) $data['is_enabled'],
        ];
    }

    private function redirectToIndex(int $profileId, Request $request): RedirectResponse
    {
        return redirect()->route('ai.index', array_filter([
            'profile' => $profileId,
            'conversation' => $request->input('conversation'),
        ]));
    }

    public function models(Request $request): JsonResponse
    {
        $data = $request->validate([
            'base_url' => ['required', 'url:http,https', 'max:255'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'profile_id' => ['nullable', 'integer', 'exists:ai_settings,id'],
        ]);
        $apiKey = filled($data['api_key'] ?? null)
            ? trim($data['api_key'])
            : (string) (AiSetting::query()->find($data['profile_id'] ?? null)?->api_key ?? AiSetting::current()->api_key);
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
            'message_id' => $result['message_id'],
        ]);
    }

    public function showConversation(Request $request, AiConversation $conversation): JsonResponse
    {
        $this->authorizeConversation($request, $conversation);

        return response()->json([
            'id' => $conversation->id,
            'title' => $conversation->title,
            'messages' => $conversation->messages()->get(['id', 'role', 'content']),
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
