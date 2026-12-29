<?php

namespace Tests\Feature;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AiSetting;
use App\Models\User;
use App\Services\Ai\AiPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiPdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
    }

    private function configureAi(): void
    {
        AiSetting::current()->fill([
            'base_url' => 'https://ai.example.test/v1',
            'api_key' => 'sk-test-key',
            'model' => 'test-model',
            'temperature' => 0.2,
            'is_enabled' => true,
        ])->save();
    }

    private function makeMessage(User $user, string $role, string $content, string $title = 'Ringkasan Kas Juni'): AiMessage
    {
        $conversation = AiConversation::create(['user_id' => $user->id, 'title' => $title]);

        return $conversation->messages()->create(['role' => $role, 'content' => $content]);
    }

    public function test_guest_cannot_download_message_pdf(): void
    {
        $message = $this->makeMessage(User::factory()->create(), 'assistant', 'Saldo kas Rp 1.000.000.');

        $this->get(route('ai.messages.pdf', $message))->assertRedirect(route('login'));
    }

    public function test_owner_downloads_assistant_message_as_pdf(): void
    {
        $user = User::factory()->create();
        $message = $this->makeMessage($user, 'assistant', "### Ringkasan\n\nSaldo kas **Rp 1.000.000**.");

        $response = $this->actingAs($user)->get(route('ai.messages.pdf', $message));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString('ringkasan-kas-juni-'.$message->id.'.pdf', $disposition);
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_other_user_is_forbidden_and_user_message_is_not_downloadable(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $assistantMessage = $this->makeMessage($owner, 'assistant', 'Jawaban asisten.');
        $userMessage = $this->makeMessage($owner, 'user', 'Pertanyaan admin.');

        $this->actingAs($intruder)->get(route('ai.messages.pdf', $assistantMessage))->assertForbidden();
        $this->actingAs($owner)->get(route('ai.messages.pdf', $userMessage))->assertNotFound();
    }

    public function test_markdown_is_converted_safely_and_tables_are_supported(): void
    {
        $html = app(AiPdfService::class)->html(
            "### Tunggakan\n\nTotal **Rp 500.000**.\n\n"
            ."| Nama | Tunggakan |\n|---|---|\n| Budi | Rp 250.000 |\n\n"
            ."<script>alert('xss')</script>\n\n[jahat](javascript:alert(1))"
        );

        $this->assertStringContainsString('<strong>Rp 500.000</strong>', $html);
        $this->assertStringContainsString('<table>', $html);
        $this->assertStringContainsString('<td>Budi</td>', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:alert', $html);
    }

    public function test_chat_response_and_history_expose_message_ids_for_pdf_button(): void
    {
        $this->configureAi();
        Http::fake([
            'https://ai.example.test/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['role' => 'assistant', 'content' => 'Saldo kas **Rp 1.000.000**.']]],
            ]),
        ]);

        $user = User::factory()->create();

        $chat = $this->actingAs($user)
            ->postJson(route('ai.chat'), ['message' => 'Berapa saldo kas sekarang?'])
            ->assertOk()
            ->assertJsonStructure(['conversation_id', 'reply', 'message_id']);

        $messageId = (int) $chat->json('message_id');
        $conversationId = (int) $chat->json('conversation_id');
        $this->assertGreaterThan(0, $messageId);

        $this->getJson(route('ai.conversations.show', $conversationId))
            ->assertOk()
            ->assertJsonPath('messages.1.id', $messageId)
            ->assertJsonPath('messages.1.role', 'assistant');

        $this->get(route('ai.messages.pdf', $messageId))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get(route('ai.index', ['conversation' => $conversationId]))
            ->assertOk()
            ->assertSee('ai-bubble__download', false)
            ->assertSee('"id":'.$messageId, false);
    }
}
