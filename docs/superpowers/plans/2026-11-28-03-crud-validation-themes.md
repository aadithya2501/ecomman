# Validation, Deleting and Appearance Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Browser-side jQuery validation on every form, delete/restore (soft deletes) for items, units, categories, staff and shops, platform shop editing, and five colour palettes per person.

**Architecture:** Soft deletes use Laravel's `SoftDeletes`; staff removal is a `removed_at` timestamp on the membership row. Palettes remap Tailwind v4's `--color-zinc-*` variables (and a new `--color-surface` used instead of `bg-white`) under `html[data-palette]`, so every existing class follows the palette. Validation is one jQuery module reading `data-rule-*` attributes the Blade components already know how to print.

**Spec:** `docs/superpowers/specs/2026-11-28-counter-billing-design.md`, section "Validation, deleting and appearance".

## Global Constraints
- All Plan 1 and 2 constraints hold (tenancy trait, `__()` + `lang/en.json`, jQuery only, paise / milli-units).
- jQuery Validation pinned to `jquery-validation@1.21.0`.
- Palette keys exactly: `classic`, `slate`, `sand`, `ocean`, `contrast`; default `classic`; column `users.palette` string(16).
- Stock movements are never deleted (unchanged).
- Restores and deletes are writes: forms carry `@businessField` inside shops.

## Review Focus
1. **Reserved identifiers** — creating an item with the SKU of a deleted item, or a unit with a deleted unit's code, gives a field error that says to restore it, never a 500. (Tasks 2, 3)
2. **Deleted shop** — staff of a deleted shop are logged out on their next request; restoring the shop lets them back in. (Task 4)
3. **Removed staff** — a removed person can't sign in to that shop, isn't counted as an owner, and re-adding restores them with the new role. (Task 4)
4. **Validation never blocks a valid entry** — "1,250.50", "₹1250", "2.5" for metres and a blank optional field pass in the browser exactly as on the server. (Task 5)
5. **Palette without flash** — the server prints `data-palette` on `<html>`; an unknown stored value falls back to `classic`. (Task 1)

### Task 1: Colour palettes
Files: migration `add_palette_to_users_table`; `config/palettes.php` (key → label, preview swatch colours); `resources/css/app.css` (palette variable blocks, `--color-surface`); replace `bg-white` surfaces with `bg-surface` in views; `ThemeController` accepts `palette`; `AppLayoutComposer` shares `$palette`; `resources/views/partials/appearance-menu.blade.php` replaces the theme toggle; `resources/js/modules/theme.js` handles `[data-theme-option]` and `[data-palette-option]`.
Tests (`tests/Feature/AppearanceTest.php`): saves palette `ocean`; rejects `neon` (422); layout prints `data-palette="sand"`; unknown stored value prints `classic`; menu lists all five palette labels; theme still saves as before.

### Task 2: Delete and restore items
Files: migration adds `deleted_at` to items; `Item` uses `SoftDeletes`; routes `items.destroy` DELETE `/items/{item}`, `items.restore` POST `/items/{item}/restore` (`withTrashed()`), both `can:items.manage`; items index `status=deleted` lists `onlyTrashed()` with Restore; item page Delete button with confirm; SKU/barcode unique messages mention deleted items.
Tests (`tests/Feature/Catalogue/DeleteItemsTest.php`): owner deletes → gone from list, low stock and item URL (404), stock history rows kept; appears under Deleted and restores with stock intact; cashier can't delete (403); new item with a deleted item's SKU → `sku` error containing "deleted"; another shop's deleted item can't be restored (404).

### Task 3: Soft-delete units and categories
Files: migrations add `deleted_at`; models use `SoftDeletes`; controllers count usage with `Item::withTrashed()`; `restore` routes (`withTrashed()`); index pages show a "Deleted" section; `ApplyCatalogPreset` and `CreateBusiness` slug check use `withTrashed()`.
Tests: delete → restore round trip; unit used only by a deleted item can't be deleted; new unit with a deleted unit's code → `code` error mentioning restore; presets don't recreate a deleted unit (no 500).

### Task 4: Remove staff, edit and delete shops
Files: migration adds `removed_at` to `business_user` and `deleted_at` to `businesses`; `Business` uses `SoftDeletes`; `Business::users()` and `User::activeBusinesses()` exclude removed memberships; `Business::removedUsers()`; `RemoveStaffMember` / `RestoreStaffMember` actions (last-owner rule shared with `UpdateStaffMember`); `AddStaffMember` restores a removed membership; staff routes `staff.destroy` DELETE, `staff.restore` POST; platform routes `businesses.edit`, `.update`, `.destroy`, `.restore`.
Tests: remove cashier → their next request logs them out, they show under Removed, restore works; last owner can't be removed; re-adding a removed email restores with the new role; super admin edits a shop's name and colour; deleting a shop logs its staff out on next request and hides it from the switcher; restoring brings it back; non-admins get 403.

### Task 5: jQuery validation on every form
Files: `npm i jquery-validation@1.21.0`; `resources/js/modules/validation.js` (custom methods `money`, `quantity` with `data-decimals` or `data-decimals-from`, `hsn`, `gstin`, `hexcolor`, `code`; Tailwind error placement; server error hidden when the field changes); messages from `lang/en.json` via a JSON `<script>` in both layouts; `data-validate` on every form; form components print `data-rule-*` from props; unit `<option>`s carry `data-decimals`.
Tests: Pest checks the markup (`tests/Feature/ValidationMarkupTest.php`: forms carry `data-validate`; price inputs carry `data-rule-money`; quantity inputs carry `data-decimals-from="#unit_id"`; messages JSON present). A Playwright check run during the task confirms in a real browser: empty required fields block submit with messages; `12.345` price and `2.5` pieces flagged; `1,250.50`, `₹1250`, `2.5` metres pass; the server still rejects what the browser would (`curl`-style post).
