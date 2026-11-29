# SocialFlow AI — Content Studio

A complete PHP application package for AI-assisted social content creation, management, scheduling, and social publishing. Includes an animated responsive SaaS dashboard, session-based registration/login, automatic schema migrations, MySQL auto-creation (when DB credentials have CREATE DATABASE permission), AI provider integrations, image generation, Facebook/Instagram OAuth and publishing foundations, LinkedIn OAuth connection, a recurring scheduler, cron workers, and environment-based configuration.

## Quick start (Windows)
1. Install PHP 8.2+ and enable `pdo_mysql`, `curl`, and `openssl`.
2. Extract this ZIP to a local project folder.
3. Run `setup.bat` once to create `.env` and secure application/encryption keys.
4. Edit `.env`: set database host/user/password and optionally AI/social credentials. For MySQL, the configured DB user must be allowed to create the database (or create the database manually).
5. Run `run-local.bat`.
6. Visit `http://localhost:8080` and register your workspace account.

## Quick start (Linux/macOS)
```bash
./setup.sh
# Edit .env and configure DB credentials
./run-local.sh
```

The app runs on `http://localhost:8080`. Point your web-server document root at the `public/` directory for deployment; never expose the project root.


## Environment and database
`.env.example` lists every credential and configuration setting. All AI keys, social app credentials, database credentials, app secrets, and encryption keys are loaded server-side from `.env`. Do not commit `.env`.


### MySQL (recommended)
- `DB_DRIVER=mysql`
- Configure `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`
- The bootstrap attempts to create the configured database if it is missing and the database user has permission. Schema/table migration is automatic.

### SQLite (optional local/dev mode)
- Set `DB_DRIVER=sqlite`
- Set `DB_PATH=storage/socialflow.sqlite`
- PHP must have `pdo_sqlite` enabled.

The app automatically creates migration tracking and tables on boot. It records applied schema versions and never drops tables as part of normal initialization.


## AI providers
Configure one or both:
- **OpenAI text**: `OPENAI_API_KEY`, `OPENAI_TEXT_MODEL` (default `gpt-4.1-mini`)
- **Gemini text**: `GEMINI_API_KEY`, `GEMINI_TEXT_MODEL` (default `gemini-2.5-flash`)
- **OpenAI images**: `OPENAI_API_KEY`, `OPENAI_IMAGE_MODEL` (default `gpt-image-1`)

The create-post wizard lets you generate, edit, and regenerate text. Image generation is a separate optional request. Provider credentials are never sent to the browser.


## Social integrations — configure before live use

### Facebook Pages and Instagram Professional
1. Create a Meta developer app and configure Facebook Login.
2. Set the callback URI to the exact value in `FACEBOOK_REDIRECT_URI` (the sample uses `http://localhost:8080/oauth.php?platform=facebook&callback=1`).
3. Configure required permissions, including page listing/management and Instagram professional publishing permissions, as applicable. App review/business verification may be required.
4. Set `FACEBOOK_APP_ID`, `FACEBOOK_APP_SECRET`, `FACEBOOK_REDIRECT_URI`, and `FACEBOOK_GRAPH_VERSION`.
5. Connect via Social Accounts. Page destinations are discovered when permitted; Instagram professional accounts are discovered from linked pages.

Facebook Page text and image publishing are implemented in the publishing worker. Instagram image publishing is implemented using the Graph API container/publish flow. Instagram publishing requires a public image URL, an `APP_URL` reachable by Meta, professional-account eligibility, and the necessary permissions. Localhost is not publicly reachable for this use.


### LinkedIn
1. Create a LinkedIn developer app and request the publishing product/permissions you need.
2. Set the callback URI to `LINKEDIN_REDIRECT_URI`.
3. Configure `LINKEDIN_CLIENT_ID`, `LINKEDIN_CLIENT_SECRET`, and `LINKEDIN_REDIRECT_URI`.

LinkedIn OAuth authorization and profile discovery foundations are implemented. **LinkedIn publishing is not yet implemented in this package.** Publishing is permission-dependent and requires additional platform-specific authoring/media APIs.


## Background workers (cron)
Cron is required for scheduled and recurring jobs. From the project root, configure:

```cron
* * * * * php /absolute/project/path/cron/worker.php dispatch >> /absolute/project/path/storage/logs/cron.log 2>&1
* * * * * php /absolute/project/path/cron/worker.php generate >> /absolute/project/path/storage/logs/cron.log 2>&1
* * * * * php /absolute/project/path/cron/worker.php publish >> /absolute/project/path/storage/logs/cron.log 2>&1
15 3 * * * php /absolute/project/path/cron/worker.php cleanup >> /absolute/project/path/storage/logs/cron.log 2>&1
```

- `dispatch`: create due recurring schedule occurrences and queue publication.
- `generate`: worker entrypoint (composer currently generates text through the API; this worker is reserved for queued generation and prints an idle note until async generation jobs are enqueued).
- `publish`: attempt Facebook Page or Instagram Professional publishing where supported. Unsupported destinations are marked failed and a notification is created; the system never reports fake success.
- `cleanup`: purge old OAuth state and older job log records.

Run workers manually to smoke-check the CLI environment: `php cron/worker.php dispatch`.


## Core feature map
- Registration, login/logout, sessions and CSRF tokens
- Automatic database initialization and versioned migration tracking
- Dashboard with real DB metrics and content status chart
- Posts list with status/search filters, details, deletion
- AI creation wizard: topic, brand, audience, objective, language, theme, tone, length, custom instructions, provider selection
- Caption, hashtags, CTA and image prompt generation (OpenAI/Gemini)
- OpenAI image generation, local image storage, secure media endpoint
- One-time and recurring schedules (daily/weekly/monthly), timezone-aware date entry
- Social account management and OAuth foundations for Facebook and LinkedIn
- Meta discovery for Facebook Pages and linked Instagram Professional accounts
- Encrypted OAuth token storage
- Facebook Page text/image publishing
- Instagram image publishing
- Notifications
- Settings persistence (timezone, theme, AI provider)
- Cron schedule dispatch and publishing jobs

## API routes
- `auth.register`, `auth.login`, `auth.logout`, `auth.me`
- `dashboard`
- `posts` (GET/POST/PUT/DELETE)
- `ai.generate`, `ai.image`
- `schedules` (GET/POST), `schedules.pause`, `schedules.resume`
- `social.accounts`, `social.destinations`, `social.disconnect`
- `settings` (GET/PUT)
- `notifications`, `notifications.read`

All API calls return a consistent JSON envelope and protected endpoints require authentication.


## Security and production deployment checklist
- Use HTTPS; set `SESSION_SECURE=true`.
- Rotate secrets before production.
- Use a dedicated DB account and restrict its privileges after initialization.
- Ensure `APP_URL` is the public HTTPS origin for Instagram media fetch.
- Keep project code and storage outside public webroot except `public/`.
- Configure backups, log rotation, filesystem permissions, and monitoring.
- Apply provider app review and social platform permissions.
- Audit publishing worker retries and the external API's rate limits.

## Known limitations / external dependencies
- This workspace does not include your live API credentials or social app approvals; live connections cannot be verified here.
- Meta OAuth and destination discovery require correct app settings and granted permissions.
- LinkedIn publishing is not implemented yet.
- Instagram only publishes image-based content currently; video/carousels are not supported.
- Analytics metrics are not implemented beyond the dashboard content status chart.
- This execution environment does not have PDO database drivers installed, so live database migration/runtime testing was not possible here. PHP syntax and frontend JavaScript syntax checks were run successfully.

## Image generation provider failover

SocialFlow attempts image generation providers in priority order and stops on the first successful image. By default: **Cloudflare Workers AI → OpenAI → Gemini**. If a provider fails because of credentials, expired access, quota, subscription, or a service/model error, the next provider is tried automatically. If every provider fails, the UI displays the provider failure summary and offers **Try again**.

Configure these in `.env` (restart the PHP server after changing environment values):

```env
CLOUDFLARE_ACCOUNT_ID=your_cloudflare_account_id
CLOUDFLARE_API_TOKEN=token_with_workers_ai_permissions
CLOUDFLARE_IMAGE_MODEL=@cf/black-forest-labs/flux-1-schnell
IMAGE_PROVIDER_PRIORITY=cloudflare,openai,gemini
OPENAI_API_KEY=your_openai_key
OPENAI_IMAGE_MODEL=gpt-image-1
GEMINI_API_KEY=your_gemini_key
GEMINI_IMAGE_MODEL=gemini-2.5-flash-image
```

Users may customize the comma-separated provider order under **Settings → AI provider defaults → Image generation provider order**. The setting is saved per user and overrides `IMAGE_PROVIDER_PRIORITY`. Any provider omitted from the user order is appended in the default provider sequence so a missing/failed provider can still be used as fallback. The available names are `cloudflare`, `openai`, and `gemini`.

Cloudflare Workers AI is called through the Cloudflare REST endpoint using the account ID and API token. The default model is FLUX.1 Schnell. Ensure the token is permitted to run Workers AI models. OpenAI uses the Images API. Gemini uses the image-capable `gemini-2.5-flash-image` model.

**Note:** The app can test provider availability only by actually attempting a generation request; there is no separate reliable preflight that proves an API key, subscription, quota, or model will work. This fallback process is sequential (one provider at a time), which avoids paying for multiple successful generations for the same prompt.
