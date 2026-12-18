# CLAUDE.md

Laravel app that scrapes rental listings (El Bolsón / Lago Puelo), processes them with AI, stores them, and sends push notifications (PWA) to subscribers. Admins also get lands and houses for sale and monthly price charts.

## Rules
- Follow `docs/pipeline-de-acciones.md` on every request: it lists, step by step, what to do (read docs, check prod state, test, document, record bugs...). Only steps marked `[x]` are active; the user turns them on and off there. When the user asks for a new way of working, add it as a step.
- Record in `docs/bugs.md` every bug found that showed wrong information or moved the averages, and every decision that turned out wrong (what happened, impact, cause, fix, lesson), even if found by chance.
- Run commands through Sail (`./vendor/bin/sail ...`), except `rentals:analyze` from local (see below).
- Everything in English (code, params, names, comments) except user-facing text, which is in Spanish. Docs in `docs/` are in Spanish.
  - The locale is `es`: Breeze strings written in English (`__('Profile')`) are translated in `lang/es.json`, framework messages (validation, auth, passwords) in `lang/es/*.php`. New user-facing text is written directly in Spanish.
- Clean code:
  - Don't nest ifs or use `else` when avoidable; prefer early returns.
  - For non-trivial if conditions, extract a descriptively named boolean variable and use it in the if.
  - Follow SOLID: one responsibility per class (e.g. scraper, extractor, importer and classifier are separate), extend through interfaces instead of editing existing code (e.g. a new chart is a new `PriceSeries`, a new channel a new notification channel), depend on contracts injected by the container (e.g. `RentalScraper`), keep interfaces small. Don't add abstractions with a single implementation and no real need for one.
- Architecture (concepts from *Software Architecture: The Hard Parts*):
  - Trade-off analysis: there are no best practices, only trade-offs. For a non-obvious design decision (new domain, splitting or merging one, where data lives, sync vs async, a new external dependency), weigh the options and record it as an ADR (Architecture Decision Record) in the "Decisiones de arquitectura (ADR)" section of `docs/architecture.md`: context, decision, alternatives considered and consequences (what we gain and what we give up).
  - Data ownership: every table belongs to exactly one domain, and only that domain's models write to it. Other domains read through the owner's models or queries; Harvesting writes into Rentals, Lands and Houses only through its importers using their models. Analytics (Market) never writes the catalogs and keeps its own table (`price_stats`); `exchange_rates` belongs to Currencies.
  - Fitness functions: the dependency rule is enforced by Pest arch tests in `tests/Arch/DependencyRuleTest.php`. Never weaken a test to make a change pass: fix the dependency, or record an ADR that changes the rule and update the test, `docs/architecture.md` and this file together. A new domain gets its rules there too.
- Keep the docs up to date in the same change as the code. When adding or changing a feature, update this file (only if a rule, command or gotcha changes) and the matching doc:
  - `docs/architecture.md` if a domain, class, flow, filter or command changes.
  - `docs/production.md` if env vars, server requirements, the deploy script or the schedule change. One-off deploy steps (data migrations, backfills) go to its "Próximo deploy" section.
  - `docs/history.md` once something is done in production (move the "Próximo deploy" steps there, with the date).
  - `docs/todo.md`: mark what's done and add what's left.
  - `docs/bugs.md` when a bug or a wrong decision is found or fixed.
  - `docs/business/` for product or pricing decisions.

## Documentation (`docs/`)
- `docs/architecture.md` → domains (what each one solves, subdomains, classes, flows, filters, commands), dependency rule, cross-cutting pieces (PWA updates, locale) and the architecture decisions (ADRs). Read it before adding features.
- `docs/production.md` → how prod is built and operated: current state, server requirements, env vars, deploy script, scheduler, "Próximo deploy" (pending one-off steps), post-deploy checklist, known risks, Forge settings and why, rebuilding the server (Lightsail + Forge runbook), domain change, PHP upgrade.
- `docs/history.md` → what was already done in prod, with dates: server migration (Hetzner → Lightsail), one-off deploys, verifications.
- `docs/todo.md` → pending tasks by category (data quality, testing, security, features, growth, sources, infra, code), each tagged `[urgente]` or `[no urgente]` (no milestones). Gitignored. Read it before proposing features or fixing AI parsing issues.
- `docs/bugs.md` → bugs that showed wrong data or moved the averages, and decisions that turned out wrong: what happened, impact, cause, fix and lesson. Read it before touching the same area.
- `docs/pipeline-de-acciones.md` → the step-by-step checklist followed on every request, with steps the user can turn on (`[x]`) or off (`[ ]`).
- `docs/sources.md` → every agency and portal: which catalogs (rentals, lands, houses) each one feeds, coverage (full or partial), what was checked by hand, and the ones discarded or blocked. Update it whenever a source is added, removed or discarded.
- `docs/business/strategy.md` → business and product decisions (plans, pricing, free vs subscribed, launch stages). Read it before touching subscriptions or access rules, and record new decisions there.
- `README.md` → short intro (what the app does, stack, architecture highlights) and local setup.

## Commands
- Start Sail and update rentals (`rentals:analyze` from local): `./scripts/local-up.sh`
- Everything to test from a phone in one go: `npm run ngrok` (`scripts/dev-ngrok.sh`: Sail up, ngrok + `APP_URL`, `npm run watch`; Ctrl+C switches back to localhost)
- Switch `APP_URL` between localhost and an ngrok tunnel (to test from a phone): `./scripts/switch-url.sh ngrok` / `./scripts/switch-url.sh local`
- Front-end: `npm run dev` only with `APP_URL=http://localhost`; with ngrok use `npm run watch` (rebuilds `public/build`), since the phone can't reach the Vite dev server. If the page loads without styles, a leftover `public/hot` is pointing to a dead dev server: stop `npm run dev` or delete it.
- Tests (Pest): `./vendor/bin/sail test` (or locally: `DB_CONNECTION=sqlite DB_DATABASE=:memory: php vendor/bin/pest`)
- Run scraper from local (no Sail, DB in container): `DB_HOST=127.0.0.1 DB_PORT=3307 php artisan rentals:analyze` (lands: `lands:analyze`, houses: `houses:analyze`)
- Complete detail page data: `DB_HOST=127.0.0.1 DB_PORT=3307 php artisan rentals:fetch-details` (`--missing-titles` for AI titles)
- Reclassify city / neighborhood / property use without AI: `rentals:classify`, `lands:classify`, `houses:classify`
- Recalculate the price charts: `market:snapshot --backfill`
- Take as dollars the sale prices stored in pesos that are too low to be real (one-off, safe to repeat; needs the dollar rates, then `market:snapshot --backfill`): `harvesting:correct-sale-currency`
- Check DB connection: `php artisan db:test`
- Send a test Telegram message to a member (chat linked from the profile): `php artisan telegram:send-test <phone|alias|id> "<message>"`
- Send a test web push to every browser of a member ("Activar notificaciones" tapped in the app): `php artisan push:send-test <phone|alias|id> "<message>"` (reports each browser; expired ones are removed)
- Invite someone (single-use link, they sign up with a passkey or with the alias as username and their own password): `members:invite`, or `/invitar` to the Telegram bot from an admin's linked chat
- Renew a subscription by hand: `subscriptions:extend <phone|alias|id> [--days=]` (members who signed up with a passkey have no phone: use the alias from their profile, e.g. `"Coihue 4821"`)
- If permission errors after using Sail:
  `rm -f bootstrap/cache/*.php && mkdir -p storage/logs && chmod -R 777 storage bootstrap/cache`

## Structure (modular monolith)
- Domains (details in `docs/architecture.md`): Sources, Harvesting, Locations, Currencies, Rentals, Lands, Houses, Market, Subscriptions, Members, Payments (not created yet, comes with the checkout in v1.1).
- Each domain lives in `app/Domains/<Domain>/` using Laravel's folder names inside (`Models`, `Enums`, `Data`, `Support`, `Services`...).
- Framework entry points stay where Laravel expects them: `app/Http`, `app/Console`, `resources/views`, `database/migrations`.
- Actions (use cases, ADR-008): everything the app *does* (a person or the scheduler triggers it and it changes state) is a class in `app/Domains/<Domain>/Actions/`, named verb + noun in domain language (`RegisterMember`, `RedeemMemberInvite`, `HarvestRentals`), with one public `handle()`. The list of `Actions/` folders is the index of what the app does.
  - An action orchestrates: it calls models, queries and services of its domain (and of the domains it may depend on) and holds the business rule of the flow (transaction, order of steps). The heavy lifting stays in `Services`/`Support` (scraping, AI, parsing).
  - It receives typed values or `Data` objects, never a `Request`, the command's input or the Telegram payload; it doesn't write to the console, redirect or render. It doesn't call Groq, Telegram or HTTP directly: it uses a service or contract that wraps them.
  - Commands, controllers and webhooks only translate the input, call the action and turn the result into a response or output. An entry point with logic beyond that is a missing action.
  - An action belongs to one domain and follows the dependency rule. Coordinating two domains that don't depend on each other (e.g. harvesting and then notifying) stays in the entry point until it becomes a domain event.
  - Not an action: plain reads (`Rental::available()`, `Queries/`), CRUD with no rule, or wrapping a single call. No length limit, but if it grows past ~60 lines, move steps to a service.
  - New features come in as actions; old flows are extracted when touched (no big refactor). Each action gets a feature test written as a spec (its name states the rule: `it('gives one account per invite at most')`), and is listed in its domain's section of `docs/architecture.md`.
- Shared external clients (Groq, Telegram, ArgentinaDatos, Puppeteer, HTTP fetch) go to `app/Integrations/`.
- Dependency rule: Locations (shared kernel: `City`, `CityResolver`) and Currencies (shared kernel: `ExchangeRates`, pesos per dollar) depend on nothing; Market and Harvesting may use Currencies; Rentals, Lands and Houses depend only on Locations (never on each other); Harvesting writes into Rentals, Lands and Houses; Subscriptions reads from Rentals; Market reads from Rentals, Lands and Houses. Enforced by `tests/Arch/DependencyRuleTest.php`.
- Harvesting classes are named symmetrically per catalog: `BrowserRentalScraper` / `BrowserLandScraper` / `BrowserHouseScraper`, `…ListingExtractor`, `…Importer`, `…Classifier`.
- Models outside `App\Models` need `#[UseFactory(...)]` (and `$model` in the factory) because Laravel can't guess the factory name.
- Polymorphic models must be registered in `Relation::morphMap()` (`AppServiceProvider::boot()`) so stored types don't depend on class names.

## Gotchas
- `Rental`: `source` is the listing URL, stored decoded (`RentalLink`), not unique (a listing relisted after `relisting_after_days` is a new row); `site_path` is the source listing URL; `content` is the agency title, `title` the AI one (fallback to `content`); `source_path` is unused. Use `Rental::available()` for availability (`active` + no `rented_at`).
- Listing identity and prices (rentals, lands, houses): the importer matches by URL, then by `external_id` (agency id from the link, `listing_id_pattern` in `config/sources.php`) within the same source. The catalog row always has the latest confirmed price: a new price waits in `pending_price*` until the next read agrees, and the scraper doesn't save the snapshot of a source with pending prices so it's re-read. History lives in each domain's `*_price_changes` table (first row on create, then confirmed changes). Market uses the first known price (`firstKnownPrice()`), not the catalog's current one. Only listings active or deactivated less than `harvesting.relisting_after_days` ago (`deactivated_at`) are matched; later it's a new listing. Rules in ADR-003, ADR-004 and ADR-005.
- Sources: `config/sources.php` is the single source of truth for the code (`rental_sites`, `land_sites`, `house_sites`); to add a site, add it there and record it in `docs/sources.md`. A site only goes in the catalogs it usually has listings for (checked by hand). Long listings (30+ items) make the AI return a different subset each run: split big sources by city with `default_city` (like `disalvo_*`). Lands need `land_reasoning_effort` `medium` (with `low` the AI returns an empty list).
- Hidden cities (`config('locations.hidden_cities')`, today Bariloche while its sources are tested): stored and charted in Market, but left out of the listings, city filters and new rental notifications. New user-facing catalog queries must use the `listed()` scope and `City::listed()`. Bariloche is not in the Comarca (`City::isInComarca()`): it never counts in "Toda la Comarca".
- Unknown city (ADR-009): a listing without a city is stored but shown nowhere (listings, filters, notifications, "Toda la Comarca"); one the AI places elsewhere (`City` = `other`, nothing proving otherwise) isn't stored (`CoveredAreaFilter`). The city comes from the texts, then the known value, then `default_city`, then the AI's `City` field. `default_city` is ONLY for sources whose `listing_url` is filtered by city (a fact, not a guess): `ListingCityTest` checks it.
- Sale prices (lands, houses) in pesos worth less than `harvesting.min_sale_price_usd` at the latest stored dollar are taken as dollars (`SalePriceCurrency`, ADR-010): some agencies write "$275.000" meaning U$S.
- City / neighborhood / property use are resolved on import by the `…Classifier`s. To recognize a new one: add it to `City::aliases()` / `City::neighborhoods()` / `PropertyUse::keywords()` and run the `*:classify` commands.
- Admin-only pages (Terrenos, Casas, Análisis): `admin` Gate backed by `ADMIN_PHONES`; `@can('admin')` in views, `can:admin` on routes.
- Market: to add a chart, implement `PriceSeries` and list it in `config/market.php`. After changing what a series measures or the `size_ranges`, run `market:snapshot --backfill` (and add it to "Próximo deploy" in `docs/production.md`).
- Subscriptions: only active subscribers (`Subscriber::active()`) get notifications; without one (admins excepted) the listing is delayed `free_delay_days`. Rules in `docs/business/strategy.md`.
- Push routes are web routes under `auth` (session + CSRF); there are no API routes.
- Passkeys (`laravel/passkeys`, ADR-006): the UI says "con un toque" for the action and "llave de acceso" for the passkey (the name iOS/Android show), never "huella" (sounds like we take it; it never leaves the phone). `users.phone` and `users.password` can be null (passkey-only accounts); never assume a phone. Every member has an anonymous alias in `users.name` (`MemberAlias`, "Coihue 4821"): it names the passkey, is also the username to sign in with a password (the login field takes alias or phone) and identifies the account for support; the app only shows it in the profile (read-only) and on an invite page (ADR-007). Commands find members with `User::findByReference()` (phone, alias or id). Passkeys are bound to the `APP_URL` domain: ones made on localhost or an ngrok URL don't work elsewhere (test on phones with a fixed ngrok domain), and changing the prod domain locks out passkey-only accounts.
- Telegram: local uses its own dev bot, never the prod one (`TechitoBot`). Run `telegram:set-webhook` whenever `APP_URL` changes (`switch-url.sh ngrok` does it).
- PWA: a deploy reaches the installed app on its own (`GET /version`); only manifest changes (name, icon) need a reinstall.

## Laravel conventions
- Follow Laravel defaults before inventing structure; check how the framework itself names things.
- Naming: interfaces without `I` prefix (`RentalScraper`, like `Illuminate\Contracts\...`); no repeated suffixes (`BrowserRentalScraper`, not `ScraperServiceService`); test doubles prefixed `Fake` (like `Http::fake()`).
- Artisan commands: `group:action` (`rentals:analyze`, `rentals:fetch-details`); inject dependencies in `handle()`, not the constructor.
- Prefer framework facades/helpers that can be faked in tests: `Http`, `Process`, `File`, `Storage` (not `Symfony\Process`, `file_get_contents`, `curl`).
- Config over hardcoded values: read `config()` in code, `env()` only inside `config/*.php`. Config defaults must be safe for production.
- Generated files go in `storage/app/...`; non-PHP scripts in `scripts/`; nothing generated in the repo root.
- Routes: no debug/test endpoints outside `app()->isLocal()`.
- Code style: Laravel Pint (`vendor/bin/pint <paths>`), run it on the files you touch.
- Tests: Pest, `RefreshDatabase` is applied to `tests/Feature` in `tests/Pest.php`. Fake external calls (`Http::fake()`, `Process::fake()`).

## Roadmap and prod
- Milestones: v0.9 private MVP → v0.95 fixes → v1.0 public beta (free) → v1.1 paid beta (Mercado Pago) → WhatsApp version.
- Prod: AWS Lightsail instance managed with Laravel Forge, MySQL 8.4, scheduler via `schedule:run` (all in `docs/production.md`).
- Local (Sail, MySQL 8.0) and prod (MySQL 8.4) use the same engine; prod was PostgreSQL until 2026-11, so keep migrations portable.
