<?php

namespace Tests\Feature;

use App\Models\AiConversation;
use App\Models\AiSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
    }

    /** @return array<string, string> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Profil Utama',
            'base_url' => 'https://ai.example.test/v1',
            'api_key' => 'sk-profil-satu',
            'model' => 'model-satu',
            'temperature' => '0.2',
            'is_enabled' => '1',
        ], $overrides);
    }

    private function createProfile(User $user, array $overrides = []): AiSetting
    {
        $payload = $this->payload($overrides);
        $this->actingAs($user)->post(route('ai.profiles.store'), $payload)->assertSessionHasNoErrors();

        return AiSetting::query()->where('name', $payload['name'])->firstOrFail();
    }

    public function test_guest_cannot_access_profile_routes(): void
    {
        $profile = AiSetting::create([
            'name' => 'Profil Lama',
            'base_url' => 'https://ai.example.test/v1',
            'api_key' => 'sk-lama',
            'model' => 'model-lama',
            'is_enabled' => true,
        ]);

        $this->post(route('ai.profiles.store'), $this->payload())->assertRedirect(route('login'));
        $this->put(route('ai.profiles.update', $profile), $this->payload())->assertRedirect(route('login'));
        $this->post(route('ai.profiles.default', $profile))->assertRedirect(route('login'));
        $this->delete(route('ai.profiles.destroy', $profile))->assertRedirect(route('login'));
        $this->assertDatabaseCount('ai_settings', 1);
        $this->assertSame('Profil Lama', $profile->fresh()->name);
    }

    public function test_first_profile_becomes_default_and_second_profile_is_not_default(): void
    {
        $user = User::factory()->create();

        $first = $this->createProfile($user);
        $this->assertTrue($first->is_default);
        $this->assertSame('sk-profil-satu', $first->api_key);
        $this->assertSame($first->id, AiSetting::current()->id);

        $stored = (string) DB::table('ai_settings')->where('id', $first->id)->value('api_key');
        $this->assertNotSame('', $stored);
        $this->assertStringNotContainsString('sk-profil-satu', $stored);

        $second = $this->createProfile($user, ['name' => 'Profil Cadangan', 'api_key' => 'sk-profil-dua']);
        $this->assertFalse($second->is_default);
        $this->assertSame($first->id, AiSetting::current()->id);
        $this->assertSame(1, AiSetting::query()->where('is_default', true)->count());
    }

    public function test_update_keeps_stored_key_when_blank_and_validates_name_and_key(): void
    {
        $user = User::factory()->create();
        $first = $this->createProfile($user);
        $second = $this->createProfile($user, ['name' => 'Profil Cadangan', 'api_key' => 'sk-profil-dua']);

        $this->put(route('ai.profiles.update', $first), [
            'name' => 'Profil Utama',
            'base_url' => 'https://ai.example.test/v1/chat/completions',
            'api_key' => '',
            'model' => 'model-baru',
            'temperature' => '0.4',
            'is_enabled' => '0',
        ])->assertSessionHasNoErrors();

        $first->refresh();
        $this->assertSame('https://ai.example.test/v1', $first->base_url);
        $this->assertSame('sk-profil-satu', $first->api_key);
        $this->assertSame('model-baru', $first->model);
        $this->assertFalse($first->is_enabled);

        $this->put(route('ai.profiles.update', $second), $this->payload(['name' => 'Profil Utama', 'api_key' => '']))
            ->assertSessionHasErrors('name');
        $this->assertSame('Profil Cadangan', $second->fresh()->name);

        $this->post(route('ai.profiles.store'), $this->payload(['name' => 'Profil Ketiga', 'api_key' => '']))
            ->assertSessionHasErrors('api_key');
        $this->post(route('ai.profiles.store'), $this->payload(['name' => 'Profil Keempat', 'base_url' => 'ftp://example.com']))
            ->assertSessionHasErrors('base_url');
        $this->assertDatabaseCount('ai_settings', 2);

        $keyless = AiSetting::create([
            'name' => 'Profil Tanpa Key',
            'base_url' => 'https://ai.example.test/v1',
            'model' => 'model-x',
            'is_enabled' => true,
        ]);
        $this->put(route('ai.profiles.update', $keyless), $this->payload(['name' => 'Profil Tanpa Key', 'api_key' => '']))
            ->assertSessionHasErrors('api_key');
    }
    public function test_set_default_profile_is_used_for_chat(): void
    {
        $user = User::factory()->create();
        $first = $this->createProfile($user);
        $second = $this->createProfile($user, [
            'name' => 'Profil Cadangan',
            'api_key' => 'sk-profil-dua',
            'model' => 'model-dua',
        ]);

        $this->post(route('ai.profiles.default', $second))->assertSessionHasNoErrors();

        $this->assertTrue($second->fresh()->is_default);
        $this->assertFalse($first->fresh()->is_default);
        $this->assertSame(1, AiSetting::query()->where('is_default', true)->count());
        $this->assertSame($second->id, AiSetting::current()->id);

        Http::fake([
            'https://ai.example.test/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['role' => 'assistant', 'content' => 'Jawaban profil dua']]],
            ]),
        ]);

        $this->postJson(route('ai.chat'), ['message' => 'Halo'])
            ->assertOk()
            ->assertJsonPath('reply', 'Jawaban profil dua');

        Http::assertSent(fn ($request) => $request->url() === 'https://ai.example.test/v1/chat/completions'
            && $request->hasHeader('Authorization', 'Bearer sk-profil-dua')
            && ($request->data()['model'] ?? null) === 'model-dua');
    }

    public function test_deleting_profiles_promotes_default_and_protects_last_profile(): void
    {
        $user = User::factory()->create();
        $first = $this->createProfile($user);
        $second = $this->createProfile($user, ['name' => 'Profil Cadangan', 'api_key' => 'sk-profil-dua']);

        $this->delete(route('ai.profiles.destroy', $first))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('ai_settings', ['id' => $first->id]);
        $this->assertTrue($second->fresh()->is_default);
        $this->assertSame($second->id, AiSetting::current()->id);

        $third = $this->createProfile($user, ['name' => 'Profil Ketiga', 'api_key' => 'sk-profil-tiga']);
        $this->assertFalse($third->is_default);
        $this->delete(route('ai.profiles.destroy', $third))->assertSessionHasNoErrors();
        $this->assertTrue($second->fresh()->is_default);
        $this->assertDatabaseCount('ai_settings', 1);

        $this->delete(route('ai.profiles.destroy', $second))->assertSessionHasErrors('profile');
        $this->assertDatabaseCount('ai_settings', 1);
        $this->assertSame($second->id, AiSetting::current()->id);
    }

    public function test_models_load_uses_selected_profile_key(): void
    {
        $user = User::factory()->create();
        $this->createProfile($user);
        $second = $this->createProfile($user, ['name' => 'Profil Cadangan', 'api_key' => 'sk-profil-dua']);

        Http::fake([
            'https://ai.example.test/v1/models' => Http::response(['data' => [['id' => 'model-b'], ['id' => 'model-a']]]),
        ]);

        $this->postJson(route('ai.models'), [
            'base_url' => 'https://ai.example.test/v1',
            'api_key' => '',
            'profile_id' => $second->id,
        ])->assertOk()->assertExactJson(['models' => ['model-a', 'model-b']]);

        Http::assertSent(fn ($request) => $request->url() === 'https://ai.example.test/v1/models'
            && $request->hasHeader('Authorization', 'Bearer sk-profil-dua'));

        $this->postJson(route('ai.models'), ['base_url' => 'https://ai.example.test/v1', 'profile_id' => 9999])
            ->assertStatus(422)
            ->assertJsonValidationErrors('profile_id');
    }
    public function test_page_renders_three_columns_profiles_and_history_without_exposing_api_key(): void
    {
        $user = User::factory()->create();
        $this->createProfile($user);
        $second = $this->createProfile($user, ['name' => 'Profil Cadangan', 'api_key' => 'sk-profil-dua']);

        $conversation = AiConversation::create(['user_id' => $user->id, 'title' => 'Tanya tunggakan']);
        $conversation->messages()->create(['role' => 'user', 'content' => 'Siapa yang belum bayar?']);
        $conversation->messages()->create(['role' => 'assistant', 'content' => 'Belum ada yang menunggak.']);
        $conversation->touch();

        $response = $this->actingAs($user)->get(route('ai.index', [
            'profile' => $second->id,
            'conversation' => $conversation->id,
        ]));

        $response->assertOk()
            ->assertSee('id="ai-settings-col"', false)
            ->assertSee('id="ai-chat-col"', false)
            ->assertSee('id="ai-history-col"', false)
            ->assertSee('id="ai-settings-body"', false)
            ->assertSee('id="ai-history-body"', false)
            ->assertSee('id="ai-history-list"', false)
            ->assertSee('data-bs-toggle="collapse"', false)
            ->assertSee('id="ai-new-conversation"', false)
            ->assertSee('data-conversation-id="'.$conversation->id.'"', false)
            ->assertSee('Tanya tunggakan')
            ->assertSee('2 pesan')
            ->assertSee('Profil Utama')
            ->assertSee('Profil Cadangan')
            ->assertSee('value="Profil Cadangan"', false)
            ->assertSee('Belum ada yang menunggak.')
            ->assertDontSee('id="ai-conversation-select"', false)
            ->assertDontSee('sk-profil-satu')
            ->assertDontSee('sk-profil-dua');

        $html = (string) $response->getContent();
        $this->assertMatchesRegularExpression('/<input[^>]+id="api_key"[^>]*>/', $html);
        preg_match('/<input[^>]+id="api_key"[^>]*>/', $html, $match);
        $this->assertStringNotContainsString('value=', $match[0]);
        $this->assertMatchesRegularExpression('/<select[^>]+id="model"[^>]*>/', $html);
        $this->assertStringContainsString('<option value="model-satu" selected>model-satu</option>', $html);
        $this->assertStringNotContainsString('ai-model-options', $html);
    }


}
