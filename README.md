# AI Assistant Builder

A Laravel app for building AI assistants that are powered by Claude.

- **Assistants**: give each assistant a name, a system prompt, a tone, a token limit, an effort level and a model.
- **Save / Publish**: **Save** keeps a draft. **Publish** saves the assistant, marks it as published and stores a snapshot of its configuration. The list shows when a published assistant has unpublished changes.
- **Test**: opens a chat widget on the assistant page. Replies stream in from Claude and follow the system prompt and the settings currently on screen, so you can try changes before saving them.
- **Settings → Claude integration**: save your Anthropic API key (stored encrypted), pick the default model, and test the connection.

## Requirements

- PHP 8.3+ with the `sqlite3` extension
- Composer

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

Open http://127.0.0.1:8000, go to **Settings**, and add an Anthropic API key from https://platform.claude.com/settings/keys.

You can also set `ANTHROPIC_API_KEY` in `.env` instead; a key saved in Settings takes priority.

## How settings map to Claude

| Setting | Sent to Claude as |
|---|---|
| System prompt, name and tone | The `system` prompt (the name and a tone instruction are added to your prompt) |
| Token limit | `max_tokens` |
| Effort | `output_config.effort` (`low`, `medium` or `high`) |
| Model | `model` (Claude Opus 5.5 by default, or Sonnet 5.5 / Haiku 5.5) |
| Temperature | **Not sent.** The current Claude API version rejects `temperature` on every model. The value is saved with the assistant, but Effort and the system prompt are what shape replies. |

Chat requests use the Anthropic PHP SDK (`anthropic-ai/sdk`) with streaming. They also turn on server-side refusal fallbacks (`fallbacks: "default"`): if the chosen model declines a request, the API retries it on a substitute model.

## Standalone version (no PHP needed)

`standalone/index.html` is a single-file version of the same app. Open it in a browser: assistants and settings are saved in that browser's local storage, and the Test chat calls Claude directly from the page with the Anthropic JavaScript SDK. Because the API key is stored in the browser, use it only on your own computer; the Laravel app is the version to put on a server.

## Code map

- `app/Services/ClaudeService.php`: builds the system prompt, streams replies and maps API errors to readable messages
- `app/Http/Controllers/AssistantController.php`: create, edit, save, publish and delete assistants
- `app/Http/Controllers/ChatController.php`: streaming chat endpoint used by the Test widget
- `app/Http/Controllers/SettingsController.php`: Claude integration settings
- `resources/views/`: Blade pages; `public/js/chat.js` and `public/css/app.css` are the widget and the styles (no build step)

## Tests

```bash
php artisan test
```
