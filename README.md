# SocialFlow AI — Content Studio

A complete PHP application package for AI-assisted social content creation, management, scheduling, and social publishing. Includes an animated responsive SaaS dashboard, session-based registration/login, automatic schema migrations, MySQL auto-creation (when DB credentials have CREATE DATABASE permission), AI provider integrations, image generation, Facebook, Instagram, and LinkedIn OAuth and publishing, and Buffer channel imports, a recurring scheduler, cron workers, and environment-based configuration.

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


## Connect publishing accounts

Set `APP_URL` to the exact public URL of the app, including any subdirectory that serves `index.php`, `oauth.php`, and `media.php`. Set `SESSION_SECURE=true` on HTTPS deployments. Sign in to SocialFlow on the same origin used in the provider callback. Each registered callback must match the configured value exactly, including its query string.

### Facebook Pages and Instagram professional accounts

1. Set `FACEBOOK_APP_ID`, `FACEBOOK_APP_SECRET`, and `FACEBOOK_REDIRECT_URI`. The callback path and query are `/oauth.php?platform=facebook&callback=1`. Use your deployed public base URL or a provider-approved development callback.
2. For Facebook, grant `pages_show_list`, `pages_read_engagement`, and `pages_manage_posts`. Sign in as someone who can create content for the Page.
3. For Instagram, use a Business or Creator account linked to a Facebook Page you manage. Grant `pages_show_list`, `pages_read_engagement`, `instagram_basic`, and `instagram_content_publish`. If you use Facebook Login for Business, set the optional `FACEBOOK_LOGIN_CONFIG_ID` and `INSTAGRAM_LOGIN_CONFIG_ID` to configurations granting the relevant user-token permissions.
4. Test in development with an app-role account. For general users, complete the applicable Meta app review, access and verification requirements, and switch the app to Live mode.
5. Connect Facebook or Instagram separately from **Social Accounts**. Reconnect if Meta's grants change.

Facebook Pages support text and single-image posts. Instagram supports single-image posts. Direct Instagram publishing needs a publicly reachable HTTPS `APP_URL` for media, and PHP GD for converting PNG/WebP images to JPEG. A compatible JPEG can be published without GD.

### LinkedIn

Enable **Sign In with LinkedIn using OpenID Connect** and **Share on LinkedIn** for your app. Set `LINKEDIN_CLIENT_ID`, `LINKEDIN_CLIENT_SECRET`, and `LINKEDIN_REDIRECT_URI`, using `/oauth.php?platform=linkedin&callback=1` under your public base URL. The integration requests `openid profile w_member_social` and publishes text and single-image posts to member profiles. Set `LINKEDIN_API_VERSION` to an active monthly LinkedIn REST version. Reconnect when the member token expires.

### Buffer

Buffer's GraphQL API is available on its Free plan, subject to channel and posting limits. For multi-user deployments, register a confidential Buffer OAuth app and set `BUFFER_CLIENT_ID`, `BUFFER_CLIENT_SECRET`, and `BUFFER_REDIRECT_URI`. Use `/oauth.php?platform=buffer&callback=1` under your public base URL. After connecting channels in Buffer, users can select **Social Accounts → Connect Buffer** to authorize channel discovery and scheduled posting. SocialFlow stores the tokens encrypted and refreshes access as needed.

**Import with Buffer API key** is available for personal workflows. Use a key with account read, post read/write, and media upload permissions. Select either the direct or Buffer destination for an account to avoid posting twice. Buffer manages delivery after submission. SocialFlow checks its delivery status before reporting publication.

### Schedule and run the worker

In the composer, write or generate content, add an image if needed, select your destinations, then choose **Schedule once** or **Recurring schedule**. Open **Post details** in Posts or Schedules to change destinations or timing before the worker takes the job. The same view shows destination errors and partial results.

The local launch scripts run the worker while the development server is open. For a deployment, configure one recurring worker on the web app's environment, with access to the same database, encryption key, and image storage. Run it every minute. On Linux use cron.

```cron
* * * * * /usr/bin/php /absolute/project/path/cron/worker.php run >> /absolute/project/path/storage/logs/cron.log 2>&1
15 3 * * * /usr/bin/php /absolute/project/path/cron/worker.php cleanup
```

On Windows/XAMPP, create a Windows Task Scheduler task that repeats every minute. Set **Program** to `C:\xampp\php\php.exe`, **Arguments** to `"C:\xampp\htdocs\Ad_Generator\cron\worker.php" run`, and **Start in** to `C:\xampp\htdocs\Ad_Generator`. Use an account that can read the app configuration and images and access the database. Check that the task is enabled and its last run result is successful. Run `php cron/worker.php run` to check the worker manually.

The worker dispatches due recurring occurrences, processes queued posts, and records each destination result. After downtime it sends one overdue occurrence per recurring plan and advances to the next future time. If a delivery stops mid-request or the provider's outcome is unclear, check the channel before rescheduling to avoid a duplicate. Buffer may take additional time to confirm delivery.
## Core feature map
- Registration, login/logout, sessions and CSRF tokens
- Automatic database initialization and versioned migration tracking
- Dashboard with real DB metrics and content status chart
- Posts list with status/search filters, details, deletion
- AI creation wizard: topic, brand, audience, objective, language, theme, tone, length, custom instructions, provider selection
- Caption, hashtags, CTA and image prompt generation (OpenAI/Gemini)
- OpenAI image generation, local image storage, secure media endpoint
- One-time and recurring schedules (daily/weekly/monthly), timezone-aware date entry
- Social account management and OAuth for Meta and LinkedIn, plus Buffer channel import
- Meta discovery for Facebook Pages and linked Instagram Professional accounts
- Encrypted OAuth token storage
- Facebook Page text/image publishing
- Instagram image publishing and LinkedIn member text/image publishing
- Notifications
- Settings persistence (timezone, theme, AI provider)
- Cron schedule dispatch and publishing jobs

## API routes
- `auth.register`, `auth.login`, `auth.logout`, `auth.me`
- `dashboard`
- `posts` (GET/POST/PUT/DELETE), `posts.image` (POST)
- `ai.generate`, `ai.image`
- `schedules` (GET/POST), `schedules.pause`, `schedules.resume`
- `social.accounts`, `social.destinations`, `social.disconnect`, `social.buffer`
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
- Live connection and publishing depend on provider app approval, compatible account types, and valid credentials.
- Meta OAuth and destination discovery require correct app settings and granted permissions.
- Direct LinkedIn publishing supports member profiles. Connect LinkedIn Pages via an eligible Buffer channel.
- Instagram only publishes image-based content currently; video/carousels are not supported.
- Analytics metrics are not implemented beyond the dashboard content status chart.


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
