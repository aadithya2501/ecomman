# Final review: feat/crud-validation-themes (409be5f..325f0e2)

Reviewer: whole-branch final review. Read-only: probes went in a throwaway Pest file (deleted afterwards) and Playwright scripts ran in the scratchpad against the dev server on :8123. Nothing was submitted that persists. `git status` is clean.

Method: I read the full review package diff in passes (back end, views, JS/CSS, tests), then read the surrounding code it touches (SetCurrentBusiness, CurrentBusiness, ShopRoles, User, UpdateStaffMember, OnboardShop, SwitchBusinessController, SaveItem, SaveItemRequest, ImportItems, StockLedger, Money, Quantity, UpdateSettingsRequest, StoreStaffRequest, serial-inputs.js, VerifyStock). `php artisan test` gives 222 passed (606 assertions). I wrote probe tests for each soft-delete and membership interaction and ran them. I also used Playwright to run `checkForm()` on every form across 14 shop pages, to try the Review Focus 4 inputs, and to check error placement, the confirm dialogs, the file input and the palettes in light and dark.

## Strengths

- **Tenancy holds under soft deletes.** Restore routes use `->withTrashed()` on the binding, and the BelongsToBusiness scope still applies, so another shop's deleted item returns 404 (tested). Every delete and restore form inside a shop carries `@businessField`.
- **Reserved identifiers on the form paths are right.** `Rule::unique` includes trashed rows. The SKU, barcode, unit code and category name all get messages that say to restore. `CreateBusiness::uniqueSlug` and `ApplyCatalogPreset` use `withTrashed()`, so presets never recreate or collide with something the shop deleted.
- **Usage checks before delete count deleted items too** (`Item::withTrashed()` in UnitController and CategoryController). This keeps the spec's "deleted or not" rule and means a restored item always finds its unit and category.
- **The membership model is clean.** `users()`, `removedUsers()` and `allMembers()` on Business, and `wherePivotNull('removed_at')` on `User::businesses()`, mean `activeBusinesses`, `canAccessBusiness`, the switcher, `ShopRoles::activeOwnerIds`, `withCount('users')` and the `viewingAsAdmin` check all exclude removed people without each needing a change. RemoveStaffMember takes the same row lock as UpdateStaffMember. AddStaffMember restores a removed membership instead of hitting the `(business_id,user_id)` unique index.
- **Deleted shop handling is correct end to end.** `Business::find` excludes trashed shops, so staff fall back to another shop or are logged out. A super admin who was "inside" the shop is sent to the platform list. Restoring the shop brings it back (tested). The orphaned-owner 500 on the platform list is also fixed (`$owners->get($id)`).
- **Palette without flash.** The server prints `data-palette` and whitelists it against `config('palettes')`. Re-pointing the zinc scale plus `--color-surface` is economical: I checked classic, sand, ocean and contrast in light and dark, and they look coherent. Brand accent still applies on top.
- **The validation JS mirrors the PHP closely.** `money` matches `Money::parse` and `quantity` matches `Quantity::parse`, with the unit deciding decimals, including the alternate-unit select on stock forms. `hsn`, `gstin`, `gstin`+state, `hexcolor` and `unitcode` match their server rules. Every Review Focus 4 value passes in a real browser: "1,250.50", "₹1250", "₹ 1,25,000", "2.5" for metres, and blank optional fields. No form on any page starts out invalid when pre-filled. The CSV file input, logout, switcher and appearance controls are not blocked. `data-confirm` correctly runs after validation, and the hidden delete form reached through a `form=` button gets its confirm dialog.
- **The messages JSON is safe.** It uses `JSON_HEX_TAG|AMP|APOS|QUOT`. All new interpolations (`data-confirm`, `data-{key}` option attributes, names in deleted lists) go through `{{ }}`.

## Issues

### Critical (Must Fix)

1. **An auto-numbered SKU collides with a deleted item's SKU: 500 on "Add item" (and on CSV import).**
   - File: `app/Actions/Catalogue/SaveItem.php:131-133` (`nextSku()`)
   - What's wrong: `Item::where('sku', 'like', 'ITM-%')` now excludes soft-deleted items. If the newest auto-numbered item (say ITM-00002) is deleted, the next item saved with a blank SKU is given ITM-00002 again. That hits the `items(business_id, sku)` unique index. Probe result: `Illuminate\Database\UniqueConstraintViolationException`, HTTP 500.
   - Why it matters: this is Review Focus 1 ("reserved identifiers … never a 500") on the default path. The form says "Leave blank to number it automatically", and every later blank-SKU save keeps failing until someone restores the deleted item or types a SKU by hand. CSV import goes through the same `SaveItem` and fails the same way for rows without a SKU. Deleting the most recently added item (a typo, a duplicate) is the most likely delete of all.
   - Fix: `Item::withTrashed()->where(...)` in `nextSku()`. Add a test: create two items with blank SKUs, delete the second, create a third, and assert a fresh SKU with no error.

### Important (Should Fix)

2. **A CSV import whose category name matches a deleted category returns 500.**
   - File: `app/Actions/Catalogue/ImportItems.php:182`
   - What's wrong: `Category::firstOrCreate(['name' => ...])` doesn't see the trashed category, so it tries to insert and hits `categories(business_id, name)`. The resulting `UniqueConstraintViolationException` is a `RuntimeException` whose message isn't `'rollback'`, so `handle()` rethrows it. Probe result: 500.
   - Why it matters: this is one of the named focus areas ("CSV import against deleted categories"). It is quite likely in practice: an owner deletes a preset category, then imports a spreadsheet that still uses the name. The whole import fails with a server error and no row message.
   - Fix: either use `Category::withTrashed()->firstOrCreate(...)` and restore it when found (`if ($c->trashed()) $c->restore();`, which matches "adding again restores"), or turn a trashed match into a row error ("category X was deleted; restore it first"). Add a test.

3. **The platform shop list can show a removed owner as the shop's owner.**
   - File: `app/Http/Controllers/Platform/BusinessController.php:23-25`
   - What's wrong: `ShopRoles::forBusiness($b)->search('owner')` reads `model_has_roles`, and removal keeps the role (by design, so restore brings it back). So the first owner found may be someone who was removed. Probe: owner A and owner B; A is removed. The platform list shows A's email and not B's.
   - Why it matters: Review Focus 3 says a removed person "isn't counted as an owner". The super admin, who uses this list to contact shops, sees a person who no longer has access. The same query also picks inactive owners (that part predates this branch).
   - Fix: pick from `ShopRoles::activeOwnerIds($b)`, falling back to `forBusiness` filtered by `$b->users()` membership. Or filter `forBusiness` keys against the business's non-removed members.

4. **Inline edit errors on Units and Categories appear in the wrong place, pile up and never clear.**
   - File: `resources/js/modules/validation.js:106-110` (`errorPlacement`), with `resources/views/catalogue/categories/index.blade.php` and `resources/views/catalogue/units/index.blade.php` (inputs sit directly inside `<form>` with no wrapper `div`)
   - What's wrong: `$element.closest('fieldset, [data-field], div')` resolves to the whole list card, so the "Please fill this in." `<p>` goes below the last row, not by the field being edited. The element is outside the form, so jQuery Validation's `errorsFor()` (which searches the form) can't find it again. Each re-validation therefore appends a new copy, and fixing the field doesn't remove any of them. Playwright: after two failed attempts there were 4 messages, and after filling the field correctly there were still 4. The inline inputs have no `id`, so every copy also gets `id="name-error"`, colliding with the Add form's `#name` error (duplicate IDs break `aria-describedby`).
   - Why it matters: on the two main catalogue CRUD screens, the page keeps telling the user a field is empty after they have filled it, and doesn't say which row. It doesn't block a valid submit, but it is visibly broken behaviour introduced by this branch.
   - Fix: place the error inside the element's own form when the nearest `div` is outside it: `const $form = $element.closest('form'); const $w = $element.closest('fieldset, [data-field], div'); ($w.length && $.contains($form[0], $w[0]) ? $w : $form).append($error)`. Or wrap the inline inputs in `<div data-field>`, or set `errorLabelContainer` per form. Give the inline inputs unique ids (`name-{{ $category->id }}`).

### Minor (Nice to Have)

5. **The item form accepts a deleted category or alternate unit from a stale tab.** `app/Http/Requests/SaveItemRequest.php:27`: `$inShop` is `Rule::exists(...)->where('business_id', …)` without `whereNull('deleted_at')`. Probe: a category and a box unit are deleted while the form is open, and the item saves with both (302 success). The item then hangs off a deleted category or unit, which breaks the spec's "can't be deleted while any item uses them" invariant. Opening the item's edit page and saving silently drops the alternate unit, because the select no longer lists it. A deleted base unit gives a bare 404 from `Unit::findOrFail` rather than a field error. Fix: add `->whereNull('deleted_at')` to `$inShop`.
6. **The unit decimals lock ignores deleted items.** `app/Http/Controllers/Catalogue/UnitController.php:38`: `Item::where('unit_id', …)` should be `Item::withTrashed()`, the same reasoning as `destroy`. Otherwise an owner can delete the only metre items, turn decimals off for `m`, then restore an item holding 2.5 m in a whole-number unit. It is recoverable by turning decimals back on.
7. **The deleted items list isn't permission-gated on the server.** `app/Http/Controllers/Catalogue/ItemController.php:36`: the "Deleted items" option is hidden behind `@can('items.manage')`, but a cashier can open `/items?status=deleted` (probe: they see deleted items, with Restore buttons that return 403). Gate `'deleted'` on `items.manage` (fall back to the default list).
8. **The browser is stricter than the server on non-ASCII SKUs and email domains.** `validation.js` `sku` uses `/^[A-Za-z0-9_-]+$/`, but the server's `alpha_dash` accepts Unicode letters and digits: "PVC-½" and a Malayalam SKU pass `alpha_dash` but are blocked in the browser. jQuery Validation's built-in `email` rejects IDN domains (e.g. `anu@ഉദാ.in`) that Laravel's `email` accepts. Both are edge cases, but Review Focus 4 asks for "exactly as on the server". Use `/^[\p{L}\p{M}\p{N}_-]+$/u` for the SKU. For email, either relax the check or accept the discrepancy explicitly.
9. **Errors on the stock quantity field land beside the input.** `resources/views/stock/_quantity.blade.php:4`: the nearest `div` is the `flex gap-2` row, so the message squeezes in to the right of the unit chip (screenshot checked). The server-error removal (`closest('div, fieldset')`) misses the `@error` paragraph here for the same reason. The fix from issue 4 covers this if `_quantity` wraps the field in `data-field`.
10. **Red "Delete", "Remove" and "Delete shop" buttons render in grey.** `items/show.blade.php:29`, `staff/edit.blade.php:42`, `platform/businesses/edit.blade.php:27`: `class="text-red-600 dark:text-red-400"` is merged with the secondary variant's `text-zinc-700 dark:text-zinc-200`, and the zinc utility wins in the generated CSS. Screenshots show these destructive buttons in normal text colour. Use `!text-red-600 dark:!text-red-400` or add a `danger` variant.
11. **One `bg-white` surface missed.** `resources/js/modules/serial-inputs.js:31` still uses `bg-white` for the generated serial inputs. In Sand and Ocean they show pure white against the tinted surface. Use `bg-surface`.
12. **jquery-validation is not pinned exactly.** `package.json` has `"jquery-validation": "^1.21.0"`. The lockfile pins 1.21.0, but the constraint says "pinned to jquery-validation@1.21.0". Use `"1.21.0"` (or `npm i -E`).
13. **The "used by N items" message counts items the user can't see or move.** `CategoryController::destroy` and `UnitController::destroy` now count deleted items, but the message still says "Move them first". A user with only deleted items in a category has nothing visible to move. Say "(including deleted items)" or name the Deleted items list.
14. **CSV import messages don't mention deleted rows.** A deleted item's SKU gives `SKU "X" already exists`, and a deleted unit's code gives `unit "x" is not set up in this shop`. Neither says to restore, unlike the form path. Not a 500, so Minor.
15. **Small leftovers.** `@isset($gone->code)` in `categories/index.blade.php` was copied from units and is dead there. `data-validate-hidden` and `[data-field]` are referenced in `validation.js` but no markup uses them yet (issue 4 would give `data-field` a use). `RemoveStaffMember::restore` has no lock or check, which is fine today but asymmetric with `handle`.

## Recommendations

- Add one regression test per 500 above (auto-SKU after delete, import with a deleted category), plus a platform-list test with a removed owner. All three slipped through because the existing tests exercise the explicit-identifier paths only.
- For every `firstOrCreate`, `exists`, `pluck` or `max` lookup over a soft-deleted table that feeds an insert, ask whether the unique index sees trashed rows. Two of the three bugs here are that pattern.
- Consider moving `tests/Browser/validation-check.cjs` cases for inline list forms (units and categories) into the check, since that is where placement broke.

## Declined to judge

- **Whether removing yourself (non-last owner) should be allowed by a crafted request.** The UI hides the button for yourself and the server allows it, and you are logged out on the next request. The spec only forbids removing the last active owner.
- **StockLedger on an item deleted between route binding and the lock.** `firstOrFail()` gives a 404, which is acceptable. No billing flow exists yet to judge selling deleted items.
- **`kada:stock-verify` includes deleted items.** That is arguably correct, since their history is kept. Left as is.
- **Spatie roles kept for removed members.** This is by the executor's Task 4 ruling (restore returns them as they were). I only judged where the kept role leaks, which is issue 3.
- **Whitespace-only required fields pass the browser.** jQuery Validation 1.21 doesn't trim. The server rejects them, so this never blocks a valid entry. It falls outside Review Focus 4.
- **High-contrast palette exact colour choices and WCAG ratios.** I checked visually only. The spec gives no contrast target.

## Assessment

**Ready to merge?** With fixes

**Reasoning:** The architecture is sound: soft deletes, membership filtering through the relations, a palette that follows the server with no flash, and validation that matches the server rules. Review Focus 2, 3, 4 and 5 hold, apart from the owner-email leak. But Review Focus 1's "never a 500" fails on the most common path (blank auto-SKU after deleting the newest item) and on CSV import against a deleted category. The inline list validation also visibly misbehaves. All are small, local fixes.
