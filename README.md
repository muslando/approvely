# Approvely

A client and content approval platform for agencies. Account managers prepare content and send it to the client for approval; the client approves it or requests a revision with notes on the text. Every step is recorded in the history.

The UI is in Turkish.

## Features

- **Approval workflow:** Draft (Taslak) → In review (Onayda) → Revision requested (Revizyon istendi) → Approved (Onaylandı) → Published (Yayında). Transitions are enforced on the server from a single rule table; an invalid transition gets 422, an unauthorized role gets 403.
- **Two roles, isolated data:** account managers manage every client; a client approver sees only their own company's content and never sees drafts.
- **History:** every status change is stored append-only with who, when, the note and a snapshot of the text at that moment. A new version shows a word-level diff against the previous one.
- **Review screen:** the client selects sentences in the text and leaves numbered notes; the notes go out as a single revision request.
- **Channels:** Instagram, Facebook, LinkedIn, X, TikTok, YouTube, email, blog, banner and video script; each item is previewed in its channel's format.
- **Dashboard:** content awaiting approval, in revision and overdue, average approval time, first-pass approval rate and status breakdown per client.
- **AI:** draft copy from a brief, applying a revision note to the text, and generating a content image. Text suggestions arrive as a diff against the current text; nothing changes until the user applies them.
- List and board views, filters kept in the URL, month/week calendar, activity feed, media gallery. Works on desktop and mobile.

## Architecture

```
Browser ──► Nuxt 4 (SSR) ── /backend/** proxy ──► Laravel 13 API ──► PostgreSQL 17
                                                       └──► AI providers (text, image)
```

The browser only talks to Nuxt; requests reach the API through the Nuxt server. The Sanctum session cookie stays first-party and `HttpOnly`, no token is stored in the browser, and there is no CORS to manage.

```
api/   Laravel API: app/Domain/Approval (workflow), app/Domain/Ai (AI layer), tests/
web/   Nuxt 4 + Nuxt UI front end
```

## Local setup

Requirements: PHP 8.4, Composer, Node 22+, Docker.

```bash
docker compose up -d db                 # PostgreSQL 17 → localhost:54329

cd api
composer install
cp .env.example .env && php artisan key:generate
# set DEMO_PASSWORD in .env (there is no default)
php artisan migrate --seed              # demo accounts and content
php artisan serve --port=8000

cd ../web
cp .env.example .env                    # same DEMO_PASSWORD
npm install
npm run dev                             # http://localhost:3000
```

With `DEMO_PASSWORD` set, the local login screen shows one-click sign-in buttons for each role. To reset the demo data: `php artisan demo:reset`.

AI runs on a fake driver by default, so no keys are needed. For real calls, set in `api/.env`:

| Variable | Purpose |
|---|---|
| `AI_DRIVER=gemini`, `GEMINI_API_KEY` | Text generation |
| `AI_IMAGE_DRIVER=cloudflare`, `CLOUDFLARE_ACCOUNT_ID`, `CLOUDFLARE_API_TOKEN` | Image generation |
| `AI_DAILY_LIMIT` | Daily cap on total AI requests |

## Tests

```bash
cd api && ./vendor/bin/pest             # 179 tests, on PostgreSQL
cd web && npm test                      # Vitest
```

The API tests run against real PostgreSQL rather than SQLite, so CHECK constraints and row locking are actually exercised. Coverage includes each of the five valid transitions and every invalid one, wrong role, another client's content, concurrent and stale requests, the edit lock, data isolation, dashboard counts and AI driver failures. Tests run on every push in GitHub Actions.
