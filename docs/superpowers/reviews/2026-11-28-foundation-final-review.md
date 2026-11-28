# Final whole-branch review: feat/foundation (b12c216..b6f89b3)

Reviewer: final whole-branch reviewer (single pass, no subagents).
Scope: the project-written code (app/, routes/, project config files, 2026_* migrations, seeders, BusinessFactory, resources/views|js|css, bootstrap/app.php, tests/). I read the files directly in the repo. The stock skeleton, composer.lock and package-lock.json were skimmed only.

Verification run:
- `php artisan test`: **63 passed (180 assertions)**.
- `npm run build`: exits 0. Its output goes to `public/build`, which is gitignored, so the working tree is still clean.
- I ran throwaway probe tests from the scratchpad, outside the repo. They covered the HTTP-level role switch for a user who is cashier in A and owner in B, role isolation across teams in `assignRoleIn`, the super-admin fallback, attaching an existing account, and the platform list when an owner-role row is orphaned. Results are quoted below where they matter.

---

### Strengths

- **The tenancy primitive denies by default.** `BusinessScope` matches no rows when there is no current shop (`app/Models/Scopes/BusinessScope.php:17-19`). `BelongsToBusiness` throws `NoCurrentBusiness` rather than writing an untenanted row (`app/Models/Concerns/BelongsToBusiness.php:18-22`). `CurrentBusiness` is bound `scoped` (`app/Providers/AppServiceProvider.php:20`).
- **Review Focus 1 (cross-shop by ID) holds.** `StaffController::member()` resolves through `$business->users()->findOrFail()` (`app/Http/Controllers/StaffController.php:65-68`), and the routes carry `whereNumber`. Both GET edit and PUT update are tested to 404, and the test also checks that the stranger's pivot is unchanged.
- **Review Focus 2 (stale permissions) holds, within the request and over HTTP.** `CurrentBusiness::set()` sets the spatie team id and unsets `roles`/`permissions` on the authenticated user (`app/Support/Tenancy/CurrentBusiness.php:40-44`). Probe: a user who is cashier in A and owner in B gets `403` on `/staff` with session A and `200` with session B. With the real sorted stack, `can:` runs after `business`. `assignRoleIn` (`app/Models/User.php:63-74`) restores the previous team id in `finally`. Probe: changing the role in A leaves the role in B untouched, because spatie's team-scoped `roles()` relation scopes the detach.
- **Review Focus 3 (last owner) holds for sequential requests.** Both demotion and deactivation are covered and tested, including "step down when another owner remains". The one gap is concurrency; see Important 1.
- **Review Focus 4 (deactivated mid-session) holds.** `SetCurrentBusiness` re-checks access on every shop request, falls back to another active shop, and otherwise logs out, invalidates the session and regenerates the token (`app/Http/Middleware/SetCurrentBusiness.php:27-38`). A remember-me cookie cannot bring the user back, because logout cycles the remember token.
- **Review Focus 5 (theme flash) holds.** The server prints `class="dark"` for `dark`. For `system`, an inline `<head>` script runs before `@vite`, wrapped in try/catch. `light` gets neither. localStorage is only written (inside try/catch) and never read (`resources/views/layouts/app.blade.php:2-14`, `resources/js/modules/theme.js:95-101`). All three branches are tested.
- **Mass assignment.** `is_super_admin` is not fillable, and the console command and seeder use `forceFill`. The platform store passes only validated nested keys, and `CreateBusiness`/`OnboardShop` whitelist the optional attributes again.
- **XSS and CSS injection.** There are no `{!! !!}` in any view. `accent_color` is regex-validated where it is written (`app/Http/Controllers/Platform/BusinessController.php:46`), per the Task 5 ruling, and Blade escaping stops it breaking out of the `style` attribute.
- **Auth.** The throttle key is `lower(email)|ip`, the session is regenerated on login and invalidated on logout, and every state-changing route is a CSRF-protected POST/PUT/PATCH. The jQuery `$.ajaxSetup` sends `X-CSRF-TOKEN`.
- **Copy.** Every user-facing string in views and controllers goes through `__()`. I grepped for bare text nodes, attributes and flash messages and found none untranslated.
- **Onboarding.** `OnboardShop` runs inside `DB::transaction`, and its rollback is tested.

---

### Issues

#### Critical (Must Fix)

None.

#### Important (Should Fix)

**1. The last-owner rule has a race: two concurrent changes can leave a shop with zero active owners.**
- File: `app/Actions/Staff/UpdateStaffMember.php:16-24`
- What's wrong: the check reads the active owner ids with plain SELECTs inside the transaction, then writes. Under InnoDB REPEATABLE READ those are non-locking snapshot reads. Take a shop with two owners, X and Y. X demotes or deactivates Y while Y demotes or deactivates X, or both "step down" at once. Each transaction sees `{X, Y}`, computes one remaining owner, and passes. They write different rows (`business_user` and `model_has_roles` for X versus Y), so neither blocks the other. Both commit, and the shop has no active owner.
- Why it matters: the spec states the invariant: "roles are default bundles a shop owner can't break (a business always has at least one active owner)". Once it is broken, nobody in the shop can manage staff, and only a platform admin can repair it.
- Fix: serialise staff changes per shop. As the first statement in the transaction, take a row lock on the business, e.g. `Business::whereKey($business->id)->lockForUpdate()->first();`. Alternatively lock the shop's `business_user` rows with `lockForUpdate()` before counting. SQLite tests cannot reproduce the race, so a code comment explaining the lock is worth adding.

**2. Requests from a stale tab run in whichever shop the session holds now, not the shop the page was rendered for.**
- Files: `app/Http/Middleware/SetCurrentBusiness.php:48-52`, `app/Http/Controllers/SwitchBusinessController.php:18`, `app/Http/Controllers/Platform/BusinessController.php:63`; for example `app/Http/Controllers/StaffController.php:51-54`.
- What's wrong: the shop comes only from `session('business_id')`, which every tab shares. Concrete case: an owner of shops A and B has person P on both staffs. They open P's edit page in tab 1 (shop A), switch to B in tab 2, then press Save in tab 1. `PUT /staff/P` resolves P inside **B** and changes P's role or status in B, which the owner never looked at. If P is not in B, the result is a confusing 404.
- Why it matters: the spec says switching shops is routine ("demos, support"). A platform admin working several shops in tabs is the expected support workflow. In Plan 3 the same mechanism would post a bill, payment or stock entry into the wrong shop, which is the spec's first anti-goal in practice. It is cheap to fix now and expensive after the POS lands. This is a plan-level design gap, not an executor slip: the plan defines the session key as the only tenant source.
- Fix (small): stamp the current shop id into every page, as a hidden `_business` field next to `@csrf` (a Blade directive or component) and as a `<meta>` that `$.ajaxSetup` sends as a header. On non-GET requests, `SetCurrentBusiness` compares it with the resolved shop. On mismatch it redirects back with a flash like "You switched shops in another tab. Nothing was saved." Add a test for the two-tab case.

**3. `BelongsToBusiness` trusts a caller-supplied `business_id` and does not guard updates.**
- File: `app/Models/Concerns/BelongsToBusiness.php:18-22`
- What's wrong: `creating` fills `business_id` only when it is null. A value that is already set is kept, even when a current shop exists and the value differs. Nothing stops `business_id` changing on `updating`. The test fixture uses `$guarded = []` (`tests/Fixtures/TestNote.php:16`), which is the pattern a later model is likely to copy. With that pattern, `Item::create($request->all())` or `$item->update($request->all())` lets a request plant or move a row into another shop.
- Why it matters: the spec says tenancy is "enforced by a model trait with a global scope", and every model in Plans 2-7 depends on this trait. No shop-owned model exists yet, so nothing is exploitable today. The fix is trivial now and touches every model later. This matches the plan's interface wording ("fills business_id … if none and unset"), so it is also a plan-level gap.
- Fix: in `creating`, when a current shop exists and `business_id` is set to a different value, throw. An explicit id stays allowed when no current shop is set, for platform and console code. Add an `updating` hook that refuses `isDirty('business_id')`. Add `business_id` to `$guarded` by convention, or document it in the trait docblock. Add two tests: mismatched create throws, and moving a row throws.

**4. `lang/en.json` does not exist.**
- File: missing `lang/en.json`. The repo has no `lang/` directory at all.
- What's wrong: the plan's global constraint reads verbatim: "Every user-facing string goes through `__()`; English copy lives in `lang/en.json`." The spec says exact copy is changed "via translation files". The `__()` half is done well; the catalogue half is missing. Today `__()` falls back to the key, so nothing breaks at runtime. I found no ruling that waives this.
- Why it matters: without the catalogue there is no inventory of strings for the Malayalam translation the spec plans, and copy can't be edited without editing code. It is a deliverable named in the binding constraints.
- Fix: run `php artisan lang:publish`, or just create `lang/`. Then generate `lang/en.json` from every `__()`/`trans_choice()` key in `app/`, `resources/views/` and the config labels used with `__()` (navigation, business type labels, role labels and descriptions). A test that fails when a `__()` key is missing from `en.json` would keep it honest.

#### Minor (Nice to Have)

1. **DemoSeeder blocks only production (residual risk of the ruling).** `database/seeders/DemoSeeder.php:113`. I weighed the Task 7 ruling and accept staging demos. The residual risk is that `DatabaseSeeder` always calls `DemoSeeder`. Running `migrate --seed` or `db:seed` on any environment not named exactly `production` (`prod`, `live`, a forgotten `staging`) therefore creates `admin@kada.test` / `password` as a **platform super admin**, with access to every shop on that database. Suggestion: keep demo shops for staging, but create the super admin only in `local`/`testing`, or only when an explicit env flag such as `KADA_DEMO_ADMIN=true` is set.
2. **The spatie team id lives in a singleton and is never reset between queued jobs or Octane requests.** `app/Support/Tenancy/CurrentBusiness.php:40-44`, `app/Providers/AppServiceProvider.php:20`. `CurrentBusiness` is scoped and is flushed between jobs, but `PermissionRegistrar`'s team id is not. A later job that checks `can()` without calling `CurrentBusiness::set()` would evaluate the previous job's shop. There is no leak today, because there are no jobs and PHP-FPM gives each request a fresh process. Before Plan 5's sync queue, reset it with `Queue::before(fn () => setPermissionsTeamId(null))` (and the Octane `RequestReceived` equivalent).
3. **Adding staff by email reveals and attaches any existing account.** `app/Actions/Staff/AddStaffMember.php:27-41`, `app/Http/Controllers/StaffController.php:37`. Any shop owner can find out whether an email has an account: the password field is required only for new emails, and the success flash and staff list show the account's real name. Probe: an owner attached the platform admin's email and the list showed the admin's name. Attaching existing accounts is plan-mandated; consider showing the name the owner typed until the person signs in, and keeping super admins out of shop attach.
4. **Platform shop list: one query per shop, and a 500 on an orphaned owner role.** `app/Http/Controllers/Platform/BusinessController.php:21-28`. `ShopRoles::forBusiness` runs once per shop. `$owners[$id]?->email` throws "Undefined array key" when a `model_has_roles` row points at a deleted user. Probe: 500. The `business_user` FK cascades on user delete, but spatie's `model_has_roles` has no FK. Use one grouped query for owners and `$owners->get($id)?->email`. The list also shows the first owner even if deactivated, and has no pagination.
5. **Deactivated in the current shop: the user is moved to another shop without being told.** `app/Http/Middleware/SetCurrentBusiness.php:55`. This is allowed by Review Focus 4. A flash ("Your access to :old was turned off. You're now in :new.") would stop a cashier wondering why the shop changed.
6. **Platform form validation messages show raw nested keys** ("The owner.email field is required."). `app/Http/Controllers/Platform/BusinessController.php:41-53`. Pass `attributes` (via `__()`) to `validate()`.
7. **A GSTIN's state prefix is not checked against `state_code`.** `app/Http/Controllers/Platform/BusinessController.php:44`. A Karnataka GSTIN (`29…`) is accepted, but `state_code` stays `32`, and Plan 3 will split intra-state from inter-state GST on `state_code`. Either derive `state_code` from the GSTIN when one is given, or reject a mismatch.
8. **Two dependency ranges are wider than the constraints.** `composer.json:9` allows `"php": "^8.2"`, but the constraint is 8.3. Set `^8.3`, and optionally `config.platform.php`. `package.json` allows `"jquery": "^3.7.1"`, but the constraint is jQuery 3.7.1. The lockfile pins it, but an exact `3.7.1` states the intent.
9. **Concurrent duplicate inserts surface as 500s.** Double-submitting Add staff for the same person hits the `business_user` unique index or `users.email` (`app/Actions/Staff/AddStaffMember.php:38-41`). Two onboardings of the same shop name race on `slug` (`app/Actions/Businesses/CreateBusiness.php:32`). Catch `UniqueConstraintViolationException` and turn it into the existing validation message.
10. **The theme PATCH failure is ignored.** `resources/js/modules/theme.js:115`. After the session expires (419), the UI shows the new theme but the server keeps the old one, so it reverts on the next load. Revert or warn in `.fail()`.
11. **`UpdateStaffMember` does not check that the user belongs to the shop.** `app/Actions/Staff/UpdateStaffMember.php:23-24`. The controller guarantees membership today. Called directly with a non-member, `assignRoleIn` would give that user a role in the shop with no pivot row. Add a cheap `abort_unless`/exception for defence in depth.
12. **`accent_color` is validated only in the one controller that writes it.** `app/Models/Business.php:15-17` (fillable). The Plan 2 Settings page will write it too. A model-level guard (a mutator or cast that rejects anything but `#rrggbb`) would make the Task 5 ruling hold wherever it is written.
13. **The DemoSeeder is not idempotent.** `database/seeders/DemoSeeder.php:122-135`. A second run creates `…-2` shops and re-attaches the same owners. The owner email is derived from `Str::slug(name)`, but the cashier email comes from `$business->slug`, so on a re-run they diverge. Skip a shop whose slug already exists.
14. **Test gaps** (the behaviour itself is correct):
    - Review Focus 2 is tested only at the action level. Add the HTTP version: cashier in A and owner in B gets `/staff` → 403 in A and 200 in B. My probe passes.
    - No test that an inactive owner does not count toward the last-owner rule.
    - No test for "deactivated in the session shop, still active in another shop → moved, not logged out". The existing fallback test uses a shop the user never belonged to.

---

### Declined to judge

- The stock Laravel skeleton, `composer.lock`, `package-lock.json` and spatie's published permission migration. For the migration I checked only the team columns and the unique index.
- How the UI looks, and the 390px / 1280px layouts. I did not open a browser, so I can't confirm the "premium look", the absence of horizontal scroll, or the absence of a theme flash beyond the server markup.
- Password reset, email verification, profile and password change: not in Plan 1.
- Switching a business's `is_active` on or off, and deleting businesses or users: no UI in this plan. I commented only where the existing code mishandles the resulting data (Minor 4).
- Rate-limit strategy beyond the plan's email|ip key, for example credential spraying across many emails from one IP.
- The Asia/Kolkata timezone, axios removal and platform sidebar rulings: accepted as made.

---

### Recommendations

- Fix Important 1-3 together. All three are small and touch the tenancy and role core that every later plan builds on. Add the two-tab test, the trait mismatch and move tests, and a comment for the owner lock.
- Treat `business` as the default middleware for every shop route in later plans. The `auth`-only group (`/me/theme`, `/business/switch`, `/logout`) is correct as it stands, but a feature route added there would skip the deactivation check.
- When Plan 2 adds permissions, re-run `SetupDefaultRoles` for existing shops. It is idempotent, and `owner => '*'` only covers permissions that exist when it runs.

### Assessment

**Ready to merge? With fixes.**

**Reasoning:** All five Review Focus items work as specified and are tested, the code is clean and well-scoped, and the suite and build pass. Before Plan 2, the last-owner rule needs a lock, session-only tenancy needs a guard against stale tabs, the tenancy trait needs to reject foreign or changed `business_id`, and the `lang/en.json` constraint is unmet.
