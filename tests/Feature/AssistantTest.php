<?php

namespace Tests\Feature;

use App\Models\Assistant;
use App\Models\Setting;
use App\Services\ClaudeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssistantTest extends TestCase
{
    use RefreshDatabase;

    private array $payload = [
        'name' => 'Support Bot',
        'system_prompt' => 'You help customers of Acme.',
        'tone' => 'professional',
        'temperature' => 0.4,
        'max_tokens' => 800,
        'effort' => 'low',
        'model' => 'claude-sonnet-5-5',
    ];

    public function test_save_creates_a_draft(): void
    {
        $this->post('/assistants', $this->payload + ['action' => 'save'])->assertRedirect();

        $a = Assistant::firstOrFail();
        $this->assertSame('draft', $a->status);
        $this->assertSame(800, $a->max_tokens);
        $this->assertSame(0.4, $a->temperature);
        $this->assertNull($a->published_config);
    }

    public function test_publish_saves_and_snapshots_config(): void
    {
        $this->post('/assistants', $this->payload + ['action' => 'publish']);

        $a = Assistant::firstOrFail();
        $this->assertSame('published', $a->status);
        $this->assertNotNull($a->published_at);
        $this->assertSame('Support Bot', $a->published_config['name']);
        $this->assertFalse($a->hasUnpublishedChanges());

        $this->put("/assistants/{$a->id}", array_merge($this->payload, ['name' => 'Renamed', 'action' => 'save']));
        $this->assertTrue($a->fresh()->hasUnpublishedChanges());
    }

    public function test_validation_rejects_bad_values(): void
    {
        $this->post('/assistants', array_merge($this->payload, ['max_tokens' => 0, 'tone' => 'angry']))
            ->assertSessionHasErrors(['max_tokens', 'tone']);
    }

    public function test_pages_render(): void
    {
        $a = Assistant::create($this->payload);
        $this->get('/assistants')->assertOk()->assertSee('Support Bot');
        $this->get('/assistants/create')->assertOk()->assertSee('System prompt');
        $this->get("/assistants/{$a->id}/edit")->assertOk()->assertSee('Test')->assertSee('chat-widget', false);
        $this->get('/settings')->assertOk()->assertSee('Claude integration');
    }

    public function test_system_prompt_includes_name_and_tone(): void
    {
        $prompt = (new ClaudeService)->systemPrompt($this->payload);
        $this->assertStringContainsString('Your name is Support Bot.', $prompt);
        $this->assertStringContainsString('You help customers of Acme.', $prompt);
        $this->assertStringContainsString('professional tone', $prompt);
    }

    public function test_chat_without_api_key_streams_a_clear_error(): void
    {
        putenv('ANTHROPIC_API_KEY');
        $a = Assistant::create($this->payload);

        $res = $this->postJson("/assistants/{$a->id}/chat", ['messages' => [['role' => 'user', 'content' => 'Hi']]]);
        $res->assertOk();
        $this->assertStringContainsString('Add your Anthropic API key in Settings', $res->streamedContent());
    }

    public function test_api_key_is_stored_encrypted(): void
    {
        $this->put('/settings', ['anthropic_api_key' => 'sk-ant-test-123456', 'default_model' => 'claude-haiku-5-5', 'action' => 'save'])
            ->assertRedirect('/settings');

        $raw = Setting::where('key', 'anthropic_api_key')->value('value');
        $this->assertNotSame('sk-ant-test-123456', $raw);
        $this->assertSame('sk-ant-test-123456', Setting::get('anthropic_api_key'));
        $this->assertSame('claude-haiku-5-5', ClaudeService::defaultModel());
    }
}
