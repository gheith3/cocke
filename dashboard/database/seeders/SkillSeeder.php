<?php

namespace Database\Seeders;

use App\Models\Skill;
use App\Models\Stack;
use Illuminate\Database\Seeder;

class SkillSeeder extends Seeder
{
    public function run(): void
    {
        $laravelStackIds = Stack::query()
            ->whereIn('slug', [
                'laravel-dashboard-website',
                'laravel-dashboard-api',
                'laravel-dashboard-website-api',
            ])
            ->pluck('id', 'slug');

        $flutterStackId = Stack::query()->where('slug', 'flutter-app')->value('id');

        $laravelApi      = $laravelStackIds['laravel-dashboard-api']            ?? null;
        $laravelWeb      = $laravelStackIds['laravel-dashboard-website']        ?? null;
        $laravelFull     = $laravelStackIds['laravel-dashboard-website-api']    ?? null;

        $skills = [];

        // ════════════════════════════════════════════════════════════════
        // LARAVEL — Backend / FullStack skills (apply to all Laravel stacks)
        // ════════════════════════════════════════════════════════════════
        foreach (array_filter([$laravelApi, $laravelWeb, $laravelFull]) as $stackId) {
            $skills = array_merge($skills, self::laravelBackendSkills($stackId));
        }
        // Filament / Livewire skills only for stacks that include the dashboard/website layer
        foreach (array_filter([$laravelWeb, $laravelFull]) as $stackId) {
            $skills = array_merge($skills, self::laravelFilamentSkills($stackId));
        }
        foreach (array_filter([$laravelApi, $laravelFull]) as $stackId) {
            $skills = array_merge($skills, self::laravelApiSkills($stackId));
        }

        // ════════════════════════════════════════════════════════════════
        // FLUTTER — Mobile skills
        // ════════════════════════════════════════════════════════════════
        if ($flutterStackId) {
            $skills = array_merge($skills, self::flutterSkills($flutterStackId));
        }

        // ════════════════════════════════════════════════════════════════
        // CROSS-STACK — universal (stack_id=null)
        // ════════════════════════════════════════════════════════════════
        $skills = array_merge($skills, self::universalSkills());

        foreach ($skills as $skill) {
            Skill::firstOrCreate(['slug' => $skill['slug']], $skill);
        }
    }

    // ════════════════════════════════════════════════════════════════════
    // LARAVEL BACKEND (applies to every Laravel stack variant)
    // ════════════════════════════════════════════════════════════════════
    protected static function laravelBackendSkills(string $stackId): array
    {
        return [
            [
                'slug'         => self::stackSlug($stackId, 'laravel-add-new-domain'),
                'name'         => 'Add a New Domain (model + migration + factory + tests)',
                'role'         => 'Backend-Developer',
                'stack_id'     => $stackId,
                'category'     => 'crud',
                'priority'     => 95,
                'when_to_use'  => 'When the project needs a new business entity (e.g. Product, Order, Booking). This is the canonical "add a domain" recipe.',
                'description'  => 'Every Laravel template ships with an example domain (Post/Comment/Tag). Follow this recipe to add a new one cleanly.',
                'tags'         => ['eloquent', 'migration', 'factory', 'feature-test'],
                'instructions' => <<<'MD'
1. Read `docs/use-instructions.md` → "Adding a New Domain" section. Match its conventions exactly.
2. Create migration: `php artisan make:migration create_<plural>_table` — use UUID primary keys, timestamps, soft deletes if entity is user-facing.
3. Create model: `php artisan make:model <Singular> -f` (factory included). Add `HasUuids`, `$fillable`, `casts()`, relationships.
4. Add the model to the Domain folder per the template's convention (likely `app/Models/`).
5. Create a feature test: `php artisan make:test <Singular>Test`. Cover create, update, delete, list, validation, authorization.
6. Seed example data ONLY if the project needs demo content (`database/seeders/<Singular>Seeder.php`).
7. Run `php artisan migrate:fresh --seed` then `php artisan test --filter=<Singular>Test`.
MD,
                'checklist'    => <<<'MD'
- [ ] Migration uses UUIDs (matches template convention)
- [ ] Model has `HasUuids`, `$fillable`, proper `casts()`
- [ ] Relationships defined on both sides (belongsTo + hasMany)
- [ ] Feature test covers happy path + validation + authorization
- [ ] `php artisan test` is green
- [ ] No example Post/Comment/Tag references leak into the new domain
MD,
            ],
            [
                'slug'         => self::stackSlug($stackId, 'laravel-form-request-validation'),
                'name'         => 'Validate input with Form Requests',
                'role'         => 'Backend-Developer',
                'stack_id'     => $stackId,
                'category'     => 'forms',
                'priority'     => 80,
                'when_to_use'  => 'Whenever a controller/Livewire action receives user input. Never validate inline.',
                'tags'         => ['validation', 'security'],
                'instructions' => <<<'MD'
1. `php artisan make:request Store<Singular>Request` (and `Update<Singular>Request`).
2. Define `rules()` — be strict: `required`, `string|max:255`, `exists:table,id`, custom rules where needed.
3. Define `authorize()` — return `Gate::allows(...)` or `$this->user()->can(...)`. Never `return true` blindly.
4. Inject the Request into the controller method instead of `Request $request`.
5. Test the validation: feature test that posts invalid payloads and asserts 422 + error keys.
MD,
                'checklist'    => <<<'MD'
- [ ] `authorize()` returns a real policy check, never `true`
- [ ] All input fields appear in `rules()`
- [ ] Sensitive fields (role, owner_id) are NOT mass-assignable
- [ ] 422 errors return helpful messages
MD,
            ],
            [
                'slug'         => self::stackSlug($stackId, 'laravel-policy-authorization'),
                'name'         => 'Authorize with Policies (RBAC)',
                'role'         => 'Backend-Developer',
                'stack_id'     => $stackId,
                'category'     => 'security',
                'priority'     => 90,
                'when_to_use'  => 'Any time a user can view/edit/delete a record they don\'t universally own.',
                'tags'         => ['policy', 'gate', 'authorization'],
                'instructions' => <<<'MD'
1. `php artisan make:policy <Singular>Policy --model=<Singular>`.
2. Implement `viewAny`, `view`, `create`, `update`, `delete`, `restore`. Default-deny.
3. Register policy in `AuthServiceProvider::$policies`.
4. Use `$this->authorize('update', $model)` in controllers OR `@can` in Blade OR Filament `canEdit()`.
5. Write a policy test: actor without permission gets 403.
MD,
                'checklist'    => <<<'MD'
- [ ] Default response is `false`, not `true`
- [ ] Owner check uses `$user->id === $model->owner_id` (no string compare)
- [ ] Admin override path is explicit, not implicit
- [ ] Tests cover the 403 case
MD,
            ],
            [
                'slug'         => self::stackSlug($stackId, 'laravel-pest-feature-test'),
                'name'         => 'Write a Feature Test (Pest style)',
                'role'         => 'QA-Engineer',
                'stack_id'     => $stackId,
                'category'     => 'testing',
                'priority'     => 85,
                'when_to_use'  => 'After every backend change. Feature tests are the QA gate — no PR without one.',
                'tags'         => ['pest', 'phpunit', 'tdd'],
                'instructions' => <<<'MD'
1. Tests live in `tests/Feature/`. Use Pest if the template uses Pest, PHPUnit otherwise — check `phpunit.xml` / `tests/Pest.php`.
2. Use `RefreshDatabase` trait. Build state with model factories, not raw SQL.
3. Each test asserts ONE behaviour: status code, DB state, broadcast event, mail sent.
4. Use `actingAs($user)` to authenticate. Test both authorized and unauthorized cases.
5. Run: `php artisan test --testsuite=Feature --filter=<Name>`.
MD,
                'checklist'    => <<<'MD'
- [ ] Test name describes the behaviour, not the method
- [ ] Uses factories, not real seeders
- [ ] Asserts BOTH HTTP status AND database state
- [ ] Negative path covered (unauthenticated / unauthorized / invalid input)
MD,
            ],
            [
                'slug'         => self::stackSlug($stackId, 'laravel-n-plus-one-fix'),
                'name'         => 'Detect and fix N+1 queries',
                'role'         => 'Backend-Developer',
                'stack_id'     => $stackId,
                'category'     => 'performance',
                'priority'     => 70,
                'when_to_use'  => 'On any list endpoint or table view that loads >5 records with relationships.',
                'tags'         => ['eloquent', 'performance', 'query-log'],
                'instructions' => <<<'MD'
1. Enable `Model::preventLazyLoading()` in `AppServiceProvider::boot()` for non-production envs.
2. Run the endpoint with `DB::enableQueryLog()` and dump `DB::getQueryLog()` — count duplicates.
3. Add `->with(['relation1', 'relation2.nested'])` to the controller / Filament table query.
4. For Filament tables: override `getEloquentQuery()` with `->with([...])`.
5. Re-run the query log — should drop to a small constant number.
MD,
                'checklist'    => <<<'MD'
- [ ] `preventLazyLoading` is on in dev
- [ ] Query count is constant regardless of result set size
- [ ] Nested relations use dot notation in `with()`
MD,
            ],
        ];
    }

    // ════════════════════════════════════════════════════════════════════
    // LARAVEL — Filament resources (dashboard variants only)
    // ════════════════════════════════════════════════════════════════════
    protected static function laravelFilamentSkills(string $stackId): array
    {
        return [
            [
                'slug'         => self::stackSlug($stackId, 'laravel-filament-resource'),
                'name'         => 'Create a Filament Resource (CRUD admin page)',
                'role'         => 'Backend-Developer',
                'stack_id'     => $stackId,
                'category'     => 'crud',
                'priority'     => 95,
                'when_to_use'  => 'When the admin needs a CRUD page for a model in the Filament dashboard.',
                'tags'         => ['filament', 'admin', 'resource'],
                'instructions' => <<<'MD'
1. `php artisan make:filament-resource <Singular> --generate` — uses model columns to scaffold form + table.
2. Place under `app/Filament/Resources/<Plural>/<Singular>Resource.php` plus `Schemas/`, `Tables/`, `Pages/` subfolders to match the dashboard's own pattern.
3. In `form()`: group fields with `Section::make()`, mark required fields, use `Select`/`Toggle`/`DatePicker` not raw `TextInput` where possible.
4. In `table()`: searchable + sortable on key columns, badge columns for enums (use `formatStateUsing` + `color`).
5. Add `navigationGroup`, `navigationIcon`, `navigationSort`.
6. Add eager loading via `getEloquentQuery()` to avoid N+1.
7. Add a Policy (`<Singular>Policy`) so non-admins can't see the resource.
MD,
                'checklist'    => <<<'MD'
- [ ] Form sections are logical (Identity, Details, Display)
- [ ] Enums use `HasLabel + HasColor` for nice badges
- [ ] Table eager-loads relationships
- [ ] Policy enforces who can view/create/edit/delete
- [ ] NavigationGroup matches existing groups (no orphan group)
MD,
            ],
            [
                'slug'         => self::stackSlug($stackId, 'laravel-filament-enum'),
                'name'         => 'Backed enum with HasLabel + HasColor + HasIcon',
                'role'         => 'Backend-Developer',
                'stack_id'     => $stackId,
                'category'     => 'forms',
                'priority'     => 65,
                'when_to_use'  => 'Whenever you add a status/type/category column. Avoid raw strings.',
                'tags'         => ['enum', 'filament', 'casts'],
                'instructions' => <<<'MD'
1. Create `app/Enums/<Name>.php` as a `enum X: string implements HasLabel, HasColor, HasIcon { ... }`.
2. Add `cases`, `getLabel()`, `getColor()`, `getIcon()`, and a `options(): array` helper.
3. Cast in the model: `'status' => StatusEnum::class`.
4. Use directly in Filament `Select::make()->options(StatusEnum::class)` and `TextColumn::badge()`.
MD,
                'checklist'    => <<<'MD'
- [ ] Cases align with what the dashboard already displays elsewhere
- [ ] Colors match Tailwind palette tokens (no hex)
- [ ] Cast added in model's `casts()` method
MD,
            ],
            [
                'slug'         => self::stackSlug($stackId, 'laravel-livewire-page'),
                'name'         => 'Build a Livewire public page',
                'role'         => 'Frontend-Developer',
                'stack_id'     => $stackId,
                'category'     => 'ui',
                'priority'     => 80,
                'when_to_use'  => 'For pages that need interactivity but should live on the public website (not the admin).',
                'tags'         => ['livewire', 'blade', 'tailwind'],
                'instructions' => <<<'MD'
1. `php artisan make:livewire <Path/Name>` — places under `app/Livewire/` and `resources/views/livewire/`.
2. Use Volt or class-based per the template's existing pattern (check `app/Livewire/`).
3. Properties = state. Methods = actions. Use `#[Computed]` for derived values.
4. Use Tailwind tokens from `tailwind.config.js` — never hardcode hex.
5. Route in `routes/web.php`: `Route::get('/path', \App\Livewire\Name::class)->name('name')`.
6. Test with `Livewire::test(Name::class)->set('field', 'value')->call('action')->assertSee(...)`.
MD,
                'checklist'    => <<<'MD'
- [ ] No business logic in the Blade view — all in component class
- [ ] Mobile-first responsive (test at 375px)
- [ ] Loading + error states handled
- [ ] Livewire test added
MD,
            ],
        ];
    }

    // ════════════════════════════════════════════════════════════════════
    // LARAVEL — JWT REST API (API variants only)
    // ════════════════════════════════════════════════════════════════════
    protected static function laravelApiSkills(string $stackId): array
    {
        return [
            [
                'slug'         => self::stackSlug($stackId, 'laravel-jwt-endpoint'),
                'name'         => 'Add a JWT-authenticated REST endpoint',
                'role'         => 'Backend-Developer',
                'stack_id'     => $stackId,
                'category'     => 'api',
                'priority'     => 95,
                'when_to_use'  => 'Every new mobile/SPA-facing endpoint. The template ships JWT auth — use it, do not roll session auth.',
                'tags'         => ['api', 'jwt', 'rest'],
                'instructions' => <<<'MD'
1. Route in `routes/api.php` under the `auth:api` middleware group. Use resource-style URLs (`/api/v1/<plural>`).
2. Controller in `app/Http/Controllers/Api/V1/<Singular>Controller.php`. Inject Form Request for validation.
3. Use API Resources (`php artisan make:resource <Singular>Resource`) — never return raw models.
4. Use `JsonResource::collection()` for lists, paginate with `->paginate(15)`.
5. Return correct HTTP codes: 201 on create, 204 on delete, 422 on validation, 404 from `findOrFail`.
6. Document in `docs/api.md` or OpenAPI: path, method, request body, response shape.
7. Feature test with `actingAs($user, 'api')->postJson(...)`.
MD,
                'checklist'    => <<<'MD'
- [ ] Versioned URL (`/api/v1/...`)
- [ ] API Resource hides internal fields
- [ ] Pagination metadata returned
- [ ] OpenAPI / `api.md` updated
- [ ] Mobile client (Flutter Dio) tested against staging
MD,
            ],
            [
                'slug'         => self::stackSlug($stackId, 'laravel-api-resource'),
                'name'         => 'Shape API responses with API Resources',
                'role'         => 'Backend-Developer',
                'stack_id'     => $stackId,
                'category'     => 'api',
                'priority'     => 75,
                'when_to_use'  => 'Every API endpoint that returns model data. Never return Eloquent models directly.',
                'tags'         => ['api', 'resource', 'serialization'],
                'instructions' => <<<'MD'
1. `php artisan make:resource <Singular>Resource`.
2. Whitelist the fields to expose in `toArray()`. Hide foreign keys, timestamps unless needed.
3. Use `whenLoaded('relation')` to avoid N+1 in nested resources.
4. For collections: `<Singular>Resource::collection($paginator)` preserves pagination metadata.
5. Set `JsonResource::wrap(null)` in `AppServiceProvider` only if mobile client expects un-wrapped responses.
MD,
                'checklist'    => <<<'MD'
- [ ] No raw model attributes leak (especially `password`, `remember_token`, internal IDs if UUIDs are public)
- [ ] Dates formatted as ISO 8601
- [ ] Nullable fields stay nullable, not coerced to empty string
MD,
            ],
        ];
    }

    // ════════════════════════════════════════════════════════════════════
    // FLUTTER — mobile app skills
    // ════════════════════════════════════════════════════════════════════
    protected static function flutterSkills(string $stackId): array
    {
        return [
            [
                'slug'         => 'flutter-add-screen-with-riverpod',
                'name'         => 'Add a Screen with Riverpod state',
                'role'         => 'Mobile-Developer',
                'stack_id'     => $stackId,
                'category'     => 'ui',
                'priority'     => 95,
                'when_to_use'  => 'Every new screen in the app. Follow this so screens share state mgmt + routing conventions.',
                'tags'         => ['flutter', 'riverpod', 'screen'],
                'instructions' => <<<'MD'
1. Place under `lib/features/<feature>/presentation/screens/<name>_screen.dart`.
2. The widget extends `ConsumerWidget` (stateless) or `ConsumerStatefulWidget` (stateful).
3. State lives in a Riverpod provider (`AsyncNotifierProvider` for async, `NotifierProvider` for sync).
4. Read state with `ref.watch(provider)`; trigger actions with `ref.read(provider.notifier).action()`.
5. Use `AsyncValue.when(data, loading, error)` to render — never assume data is ready.
6. Theme tokens from `Theme.of(context)`, never hardcoded `Color(0xFF...)`.
7. Add the route in GoRouter config (`lib/core/router/app_router.dart`).
8. Widget test: pump the screen, assert loading → data → error states.
MD,
                'checklist'    => <<<'MD'
- [ ] Provider auto-disposed (`@riverpod` codegen recommended)
- [ ] Loading + error + empty states implemented
- [ ] No hardcoded colors / sizes — uses theme + spacing constants
- [ ] Widget test covers all three AsyncValue branches
- [ ] Route added to GoRouter and shows in deep links
MD,
            ],
            [
                'slug'         => 'flutter-dio-api-client',
                'name'         => 'Call the Laravel API with Dio',
                'role'         => 'Mobile-Developer',
                'stack_id'     => $stackId,
                'category'     => 'api',
                'priority'     => 90,
                'when_to_use'  => 'Every backend call. Use the shared Dio instance — never instantiate Dio in widgets.',
                'tags'         => ['flutter', 'dio', 'api', 'jwt'],
                'instructions' => <<<'MD'
1. Use the shared `dioProvider` from `lib/core/network/dio_provider.dart`. It already has the JWT interceptor + base URL.
2. Build a repository: `lib/features/<feature>/data/<feature>_repository.dart`. Inject Dio via Riverpod.
3. Define request/response models with Freezed + json_serializable: `@freezed` class with `fromJson` / `toJson`.
4. Handle errors: wrap calls in `try/catch (DioException e)`; map status codes (401 -> sign out, 422 -> validation, 5xx -> retry).
5. Never call the repo directly from a widget — always via a Riverpod provider (AsyncNotifier).
6. Run `dart run build_runner build --delete-conflicting-outputs` after editing Freezed/JsonSerializable classes.
MD,
                'checklist'    => <<<'MD'
- [ ] No `Dio()` instantiated outside `dioProvider`
- [ ] 401 triggers token refresh OR sign-out (matches AuthInterceptor)
- [ ] Models use Freezed (immutable, equatable, copyWith for free)
- [ ] Unit test mocks Dio with `MockDio` from `mocktail`
MD,
            ],
            [
                'slug'         => 'flutter-design-tokens',
                'name'         => 'Theme + design tokens (Material 3)',
                'role'         => 'UI-UX-Designer',
                'stack_id'     => $stackId,
                'category'     => 'design',
                'priority'     => 90,
                'when_to_use'  => 'When defining the visual identity of the Flutter app. Done ONCE per project, referenced everywhere.',
                'tags'         => ['flutter', 'theme', 'design-tokens'],
                'instructions' => <<<'MD'
1. Edit `lib/core/theme/app_theme.dart` (or whatever the template ships) — do NOT create a parallel `design/` folder.
2. Define `ColorScheme.fromSeed(seedColor: ...)` for both light + dark themes — Material 3 will derive the palette.
3. Set `textTheme` with `GoogleFonts.<font>TextTheme()` if the brand uses a custom font.
4. Tokenize spacing in `lib/core/theme/spacing.dart`: `const space2 = 8.0; const space4 = 16.0; ...` — never use magic numbers in widgets.
5. Tokenize radii similarly in `lib/core/theme/radii.dart`.
6. Take screenshots of key screens (Home, Detail, Form) on iOS + Android simulator, upload via `upload-asset-tool` so the owner can compare.
MD,
                'checklist'    => <<<'MD'
- [ ] Light + dark themes both implemented
- [ ] Brand color shows in primary buttons + active nav state
- [ ] No widget uses `Color(0xFF...)` outside the theme files
- [ ] Spacing + radii tokens used in at least 3 screens
- [ ] Screenshots uploaded to MinIO under `<role-slug>/screenshots/`
MD,
            ],
            [
                'slug'         => 'flutter-go-router-setup',
                'name'         => 'Add a route with GoRouter (deep linkable)',
                'role'         => 'Mobile-Developer',
                'stack_id'     => $stackId,
                'category'     => 'routing',
                'priority'     => 75,
                'when_to_use'  => 'Every new screen that needs navigation, params, or deep links.',
                'tags'         => ['flutter', 'go_router', 'navigation'],
                'instructions' => <<<'MD'
1. Open `lib/core/router/app_router.dart`. Add the route to the existing `GoRouter(routes: [...])` config.
2. Use `GoRoute(path: '/posts/:id', name: 'post-detail', builder: ...)` — naming routes lets you push without string drift.
3. For protected routes, branch in `redirect:` against `ref.read(authProvider)`.
4. Navigate with `context.goNamed('post-detail', pathParameters: {'id': id})` — never `Navigator.push`.
5. Test deep link: `flutter run --route=/posts/abc` — should open the screen directly.
MD,
                'checklist'    => <<<'MD'
- [ ] Route is NAMED (use `name:`)
- [ ] Path uses `:param` not query string for required identifiers
- [ ] Redirect logic handles unauth state
- [ ] Deep link test passes on both iOS + Android
MD,
            ],
            [
                'slug'         => 'flutter-widget-test',
                'name'         => 'Write a widget test',
                'role'         => 'QA-Engineer',
                'stack_id'     => $stackId,
                'category'     => 'testing',
                'priority'     => 80,
                'when_to_use'  => 'After every screen-level change. Widget tests are fast — run them on every save.',
                'tags'         => ['flutter', 'test', 'mocktail'],
                'instructions' => <<<'MD'
1. Tests live in `test/features/<feature>/`. Match the source tree.
2. Wrap the widget under test in `ProviderScope(overrides: [...])` so you can inject mocks.
3. Mock repositories with mocktail (`class MockRepo extends Mock implements Repo {}`). Use `when(() => repo.method()).thenAnswer(...)`.
4. Use `tester.pumpAndSettle()` after async ops — but prefer `tester.pump()` + explicit duration to avoid flakiness.
5. Assert with `find.text`, `find.byType`, `find.byKey` — prefer keys for production-stable selectors.
6. Run: `flutter test test/features/<feature>/<name>_test.dart`.
MD,
                'checklist'    => <<<'MD'
- [ ] Loading + data + error branches all asserted
- [ ] Tap interactions verified (`tester.tap` + `pumpAndSettle`)
- [ ] No real HTTP calls — all repos mocked
- [ ] Test runs in <1s
MD,
            ],
            [
                'slug'         => 'flutter-release-build',
                'name'         => 'Build a release APK + iOS archive',
                'role'         => 'DevOps-Engineer',
                'stack_id'     => $stackId,
                'category'     => 'deployment',
                'priority'     => 70,
                'when_to_use'  => 'When shipping a release to TestFlight / Play internal testing / Firebase App Distribution.',
                'tags'         => ['flutter', 'release', 'codesign'],
                'instructions' => <<<'MD'
1. Bump version in `pubspec.yaml` (`version: 1.2.0+15`) — `+15` is the build number, monotonic.
2. Android: `flutter build appbundle --release` (AAB for Play, APK for sideload). Sign with keystore from CI secret (`KEYSTORE_BASE64`).
3. iOS: `flutter build ipa --release --export-options-plist=ios/ExportOptions.plist`. Requires App Store Connect API key in CI.
4. Upload artifacts to Firebase App Distribution or TestFlight via Fastlane lanes that the template ships.
5. Tag the release: `git tag v1.2.0 && git push --tags`.
6. Emit `deploy` activity event with the build link.
MD,
                'checklist'    => <<<'MD'
- [ ] Version + build number bumped (build number > previous)
- [ ] AAB + IPA signed with the right keys
- [ ] Release notes posted to App Distribution
- [ ] Crashlytics symbol map uploaded
MD,
            ],
        ];
    }

    // ════════════════════════════════════════════════════════════════════
    // UNIVERSAL — stack-agnostic skills every role uses
    // ════════════════════════════════════════════════════════════════════
    protected static function universalSkills(): array
    {
        return [
            [
                'slug'         => 'git-pr-description',
                'name'         => 'Write a great PR description',
                'role'         => null,
                'stack_id'     => null,
                'category'     => 'git',
                'priority'     => 75,
                'when_to_use'  => 'Every PR. The description is the only thing reviewers and future agents will read.',
                'tags'         => ['git', 'pr', 'communication'],
                'instructions' => <<<'MD'
Use the template at `Templates/github-pr-template.md`. Fill in:

- **Summary** (1-3 bullets): what changed and why, business framing.
- **Screenshots / video** for UI changes — upload via `upload-asset-tool`, link.
- **Test plan**: bulleted checklist a reviewer can run.
- **Risk**: what could break. Migration? Breaking API change? Performance?

Open with: `gh pr create --title "<short title>" --body "$(cat <<'EOF'  ...  EOF)"`.
MD,
                'checklist'    => <<<'MD'
- [ ] Title is short (< 70 chars), imperative
- [ ] Summary explains WHY, not just WHAT
- [ ] Screenshots for any UI change
- [ ] Test plan is runnable
- [ ] Linked task ID in body
MD,
            ],
            [
                'slug'         => 'git-feature-branch-flow',
                'name'         => 'Use the feat/* → develop → main flow',
                'role'         => null,
                'stack_id'     => null,
                'category'     => 'git',
                'priority'     => 95,
                'when_to_use'  => 'Every task. Never push directly to main or develop.',
                'tags'         => ['git', 'branching', 'workflow'],
                'instructions' => <<<'MD'
See `Workflows/git-workflow.md` for the canonical flow.

1. `git checkout develop && git pull`
2. `git checkout -b feat/<task-id>-short-name`
3. Commit in small, reviewable chunks.
4. `gh pr create --base develop` — never base on `main`.
5. After merge to develop, staging auto-deploys.
6. For production release: `gh pr create --base main --head develop` with full release notes.
MD,
                'checklist'    => <<<'MD'
- [ ] Branch name starts with `feat/`, `fix/`, `chore/`, `docs/`, or `infra/`
- [ ] Base branch is `develop`, NOT `main`
- [ ] No direct push to `develop` or `main` (PR only)
- [ ] CI green before requesting review
MD,
            ],
            [
                'slug'         => 'workflow-handoff-with-context',
                'name'         => 'Hand off to another role with rich context',
                'role'         => null,
                'stack_id'     => null,
                'category'     => 'workflow',
                'priority'     => 85,
                'when_to_use'  => 'Any time work crosses a role boundary. A bad handoff doubles the next agent\'s work.',
                'tags'         => ['mcp', 'handoff', 'orchestration'],
                'instructions' => <<<'MD'
Call `create-handoff-tool` with:

- `task_id`: the task being passed (its owner_role will be reassigned).
- `to_role`: receiving role. Must match `App\Enums\Role`.
- `context`: 3-5 sentences. What's been done, what's left, where the code lives (branch + paths).
- `expected_deliverable`: a SINGLE sentence the receiving role can verify against.
- `links`: PR URL, design URL, related task IDs.

Then emit a `chat` activity so the dashboard shows the handoff live.
MD,
                'checklist'    => <<<'MD'
- [ ] `context` is concrete (file paths, branch names, not "see above")
- [ ] `expected_deliverable` is testable in one sentence
- [ ] Branch and PR URL included
- [ ] Receiving role exists in `App\Enums\Role`
MD,
            ],
            [
                'slug'         => 'qa-acceptance-criteria-pass',
                'name'         => 'Verify acceptance criteria before completing a task',
                'role'         => 'QA-Engineer',
                'stack_id'     => null,
                'category'     => 'testing',
                'priority'     => 90,
                'when_to_use'  => 'Before calling `complete-task-tool` on any feature task.',
                'tags'         => ['qa', 'acceptance', 'verification'],
                'instructions' => <<<'MD'
1. Pull the project's `acceptance_criteria` from `get-project-tool`.
2. For each criterion, run a manual or automated check. Mark ✅ / ❌ in your review.
3. If any criterion fails, do NOT complete the task — `update-task-status-tool` to `blocked` and handoff back to the implementing role with the failing criteria.
4. If all pass, `create-review-tool` with `verdict=approved` and list of criteria verified.
5. Then the implementing role calls `complete-task-tool`.
MD,
                'checklist'    => <<<'MD'
- [ ] Every acceptance criterion has a ✅ / ❌
- [ ] At least one automated test exists per critical criterion
- [ ] Review logged via `create-review-tool` before completion
MD,
            ],
            [
                'slug'         => 'security-secrets-hygiene',
                'name'         => 'Keep secrets out of the codebase',
                'role'         => null,
                'stack_id'     => null,
                'category'     => 'security',
                'priority'     => 95,
                'when_to_use'  => 'Every commit, every config file, every dotfile.',
                'tags'         => ['security', 'env', 'secrets'],
                'instructions' => <<<'MD'
1. All secrets live in `.env`, never in source. `.env` is gitignored; `.env.example` is committed with placeholder values.
2. Before committing: `git diff --cached | grep -iE "(api_key|secret|password|token|bearer)"` — if anything shows up, abort.
3. For CI: store secrets in GitHub Actions repo secrets (`gh secret set`). Reference as `${{ secrets.NAME }}`.
4. For Laravel: load with `env('FOO')` only inside `config/*.php`. App code reads `config('services.foo')`.
5. For Flutter: use `--dart-define=FOO=bar` at build time or `flutter_dotenv` for runtime.
MD,
                'checklist'    => <<<'MD'
- [ ] `.env` is in `.gitignore`
- [ ] `.env.example` lists every required variable
- [ ] CI uses repo secrets, never inline literals
- [ ] No secret appears in git history (`git log -p | grep ...`)
MD,
            ],
            [
                'slug'         => 'mcp-task-lifecycle',
                'name'         => 'Follow the MCP-first task lifecycle',
                'role'         => null,
                'stack_id'     => null,
                'category'     => 'workflow',
                'priority'     => 100,
                'when_to_use'  => 'EVERY task, every role. This is the non-negotiable spine.',
                'tags'         => ['mcp', 'lifecycle', 'workflow'],
                'instructions' => <<<'MD'
```
create-task-tool         -> pending
update-task-status-tool  -> in_progress     (emit task_started)
(do the work on feat/* branch; open PR with `gh pr create`)
create-review-tool       -> verdict=approved (Tech-Lead / QA / Security as relevant)
complete-task-tool       -> captures summary, deliverables, branch, pr_url, commit_sha
create-handoff-tool      -> only if next role needs to continue
```

Skipping any step causes the Polyglot-style failures: orphan branches, no summaries, empty milestones, untracked decisions.
MD,
                'checklist'    => <<<'MD'
- [ ] Task created BEFORE any code is touched
- [ ] Status set to `in_progress` before commits
- [ ] Review logged before completion
- [ ] `complete-task-tool` used (NEVER `update-task-status-tool` to set status=completed)
- [ ] Handoff created if next role continues
MD,
            ],
            [
                'slug'         => 'design-implement-in-template',
                'name'         => 'Implement design INSIDE the cloned template',
                'role'         => 'UI-UX-Designer',
                'stack_id'     => null,
                'category'     => 'design',
                'priority'     => 95,
                'when_to_use'  => 'Every design task. The #1 mistake designers make in this company is creating parallel HTML/Figma folders.',
                'tags'         => ['design', 'template-first'],
                'instructions' => <<<'MD'
The cloned template IS the codebase. Design = real code, not parallel mockups.

1. List `Projects/<slug>/` to find where design tokens live (Tailwind config, theme.dart, _variables.scss, etc.).
2. Edit those files DIRECTLY — never create `design/`, `wireframes/`, or `mockups/` folders.
3. Reference the owner's screenshots (uploaded to MinIO, URLs in the project intake) — match aesthetic literally.
4. After implementing on a real page, take a screenshot of the rendered page and upload via `upload-asset-tool` under `<role-slug>/screenshots/<page>.png`.
5. PR on `feat/design-system` branch.
MD,
                'checklist'    => <<<'MD'
- [ ] No `design/`, `wireframes/`, `mockups/`, `prototypes/`, `html/` folders created
- [ ] Design tokens edited in the template's actual config file
- [ ] Brand color shows in at least 3 components
- [ ] Page screenshots uploaded to MinIO
MD,
            ],
        ];
    }

    /**
     * Generate a unique slug per stack so the same recipe can attach
     * to multiple Laravel variants without slug collisions.
     */
    protected static function stackSlug(string $stackId, string $base): string
    {
        return $base . '__' . substr(str_replace('-', '', $stackId), 0, 8);
    }
}
