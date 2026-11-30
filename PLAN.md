# AI Assistant Builder: Project Plan

## 1. Goal

A Laravel app where a user creates AI assistants powered by Claude. Each assistant has a system prompt and settings (tone, temperature, token limit). The user can save and publish an assistant, test it in a chat window, and connect Claude in Settings.

## 2. Scope

### Done (version 1)

| Feature | What it does | Where |
|---|---|---|
| Assistant list | Shows all assistants with Draft / Published badges | `AssistantController@index`, `assistants/index.blade.php` |
| Assistant editor | Name, system prompt, tone, temperature, token limit, effort, model | `AssistantController`, `assistants/edit.blade.php` |
| Save | Saves the assistant as a draft | `AssistantController@store/update` |
| Publish | Saves, marks as published and stores a snapshot of the config; flags unpublished changes | `Assistant::publish()` |
| Test | Chat widget on the assistant page; replies stream from Claude using the settings on screen | `ChatController`, `public/js/chat.js` |
| Settings: Claude integration | Encrypted API key, default model, Test connection, Disconnect | `SettingsController`, `settings/edit.blade.php` |
| Error handling | Readable messages for a bad key, rate limits, overload, token-limit cut-offs and refusals | `ClaudeService::friendlyError()` |
| Tests | 7 feature tests | `tests/Feature/AssistantTest.php` |

### Known limitation

Temperature is saved but not sent: the current Claude API version rejects `temperature` on every model. Effort (`low` / `medium` / `high`) and the system prompt control the replies instead.

## 3. Architecture

```
Browser (Blade pages + chat.js)
   │  form posts (Save / Publish)        POST /assistants/{id}/chat (streamed text)
   ▼                                      ▼
AssistantController / SettingsController  ChatController
   │                                      │
   ▼                                      ▼
Models: Assistant, Setting (SQLite)      ClaudeService ──► Anthropic PHP SDK ──► Claude API
```

- **Database:** SQLite. Tables `assistants` (config, status, `published_config` snapshot) and `settings` (key/value; API key encrypted with the app key).
- **Claude calls:** `anthropic-ai/sdk`, streaming, `max_tokens` = token limit, `output_config.effort` = effort, system prompt = prompt + name + tone. Server-side refusal fallbacks are on.
- **Frontend:** Blade, plain CSS and JavaScript, no build step.

## 4. Next steps (proposed)

| # | Item | Why | Size |
|---|---|---|---|
| 1 | User login (Laravel Breeze) | Protect assistants and the API key; right now anyone who can open the app can use it | M |
| 2 | Public embed for published assistants | A `<script>` snippet or public URL that serves the **published** snapshot, so Publish has a live use | M |
| 3 | Save test conversations | Review past test chats; keep history across page reloads | S |
| 4 | Usage and cost tracking | Record input/output tokens per chat from the API response | S |
| 5 | Prompt templates | Starter system prompts (support, sales, FAQ) to fill the editor | S |
| 6 | Knowledge files | Upload PDFs/text the assistant can answer from | L |
| 7 | Remove or repurpose Temperature | Avoid a setting that has no effect | S |
| 8 | Deployment | Production `.env`, queue/cache config, hosting (Forge, a VPS, or Docker) | M |

Sizes: S = under a day, M = 1–3 days, L = about a week.

## 5. Running it

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

Then open http://127.0.0.1:8000 → **Settings** → add an Anthropic API key.
