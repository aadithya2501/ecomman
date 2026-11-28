# Final whole-branch review: Plan 2 (Catalogue & stock)

**Range:** f4ee00a..0cf225a (8 commits, 87 files, +3697/-34). Branch `feat/catalogue-stock`.
**Reviewed against:** the spec ("Constraints" and "Catalogue & stock (Plan 2) decisions"), the plan with its Global Constraints and Review Focus, and the executor's rulings in progress.md.
**Method:** I read every non-test source file, view, migration and route change in the diff, and skimmed the tests. I ran the full suite: **181/181 green**. I also ran throwaway probe tests from the scratchpad. Each was copied into `tests/Feature`, run, and deleted; `git status` is clean. I did the review in one pass and used no subagents.

---

## Review Focus: checked one by one

| # | Focus | Result |
|---|---|---|
| 1 | Indian-style prices | **Holds.** `Money::parse` uses only string and integer math. `"1,250.50"`, `"₹1250"`, `" 99 "`, `"₹ 1,250.50"`, `"1,250.5"` and NBSP grouping all parse correctly. `"12.345"`, `"-5"`, `"abc"`, `".5"`, `"1e3"` and Arabic-Indic digits are rejected through `MoneyRule`, so the user gets a field error, not a 500. The 12-digit cap keeps paise far below bigint. |
| 2 | Fractional quantity in a whole-number unit | **Holds.** `2.5 pcs` is rejected and `2.5 m` is accepted. `3 box` (1 box = 10 pcs) adds exactly 30000 milli. The extra whole-unit check in `StockQuantityInput` also catches alternate-unit inputs that convert to a fraction. **One gap:** the base unit of an item, and a unit's "decimals" flag, can change after stock exists (I1). |
| 3 | Duplicate SKU or barcode | **Holds.** Both `Rule::unique` rules are scoped by `business_id`, the edit ignores the item itself, and the DB has unique indexes per shop. Duplicates inside an import file and against the DB are reported per row. |
| 4 | Price tampering and cost leaks | **Holds.** `SaveItem` builds its attribute list itself; it never mass-assigns validated input. A manager's `sale_price`, `mrp` and `trade_price` are dropped (probe P11 confirmed). Cost appears only under `@can('view-cost')`. Store staff and cashiers never see cost on the index, show, stock-in or low-stock pages (probe P12). There are no JSON endpoints. |
| 5 | One bad row / Excel-saved file | **Partly holds.** All-or-nothing works: one transaction, rolled back on any row error, and row numbers match spreadsheet records. BOM and CRLF are handled. **Gaps:** some common Excel and hand-edited CSV shapes are rejected wrongly or imported wrongly (I2, I3), and 5,000 rows, the stated limit, is very slow (I4). |

---

### Strengths

- **No floats anywhere in money or quantity math.** `Money`, `Quantity`, `GstRate` and `IndianNumber` use regex, string padding and `intdiv`. `toInput()` round-trips form values that the parsers accept back, which was a good catch (ruling, Task 3).
- **Tenant isolation is consistent.** Every `Rule::exists` and `Rule::unique` adds `where('business_id', …)`. Route binding runs after `SetCurrentBusiness` because of `prependToPriorityList` (bootstrap/app.php), and `RouteBindingTest` now checks this with the shop taken from the session only. Import category creation goes through the scoped model. Serial lookups are scoped by both the global scope and `item_id`. Preset seeding and the command use `queryForBusiness` with an explicit `business_id`. A cross-shop `category_id` gives a field error (probe P14).
- **The ledger is sound.** `StockLedger` re-reads the item with `lockForUpdate()` inside a transaction and writes the cached total with the query builder. The movement is immutable: updates and deletes both throw. Callers wrap the ledger call and the serial writes in one outer transaction, and the row lock lasts until the outer commit, so concurrent stock-ins on one item run one after another, serial checks included. `kada:stock-verify` is simple, covers all shops, and is scheduled.
- **Permissions match the spec's table.** Import needs `items.manage` + `prices.edit`, adjustments need `stock.adjust`, settings need `settings.manage`. `view-cost` is defined exactly as the plan says.
- **Views escape all output.** There is no `{!! !!}` in new views. `@json` in `data-old` uses Laravel's HEX flags, so it is safe inside a single-quoted attribute. The `accent_color` mutator closes the style-attribute injection path for every caller.
- **Stale-tab protection.** Every new form, including the unit and category delete forms, carries `@businessField`.
- **Good rulings.** Rejecting unknown header columns, validating inside the transaction (which catches duplicates against rows earlier in the same file), refusing to delete movements, and the `assertOk` added to the vacuous low-stock test all improve on the plan.

---

### Issues

#### Critical (Must Fix)

None.

#### Important (Should Fix)

**I1. An item's base unit, or a unit's "decimals" flag, can change after stock exists. This silently reinterprets the whole ledger.**
- **Where:**
  - `resources/views/catalogue/items/_form.blade.php:36`: the "Sold in" select is shown on edit too.
  - `app/Actions/Catalogue/SaveItem.php:35,43`: the new `unit_id` is accepted on update.
  - `app/Http/Controllers/Catalogue/UnitController.php:61`: `allows_decimal` can be switched off for a unit in use.
- **What:** Probe P3 created an item in `m`, added 2.5 m, then PUT `unit_id = pcs`. The save succeeds, and the item now shows **2.5 pcs**. Every past movement and `balance_after_milli` is now read in pieces, and the reorder level and alternate-unit factor are reinterpreted too. Switching off decimals on `m` while items hold 120.5 m has the same effect. Afterwards no stock form can correct it: whole-number units reject 0.5. A serial-tracked item can also be moved onto a decimal unit.
- **Why it matters:** The spec says "Stock is always held in the base unit". A manager, not only the owner, can quietly corrupt stock quantities. The corruption cannot be fixed from the UI, and Plan 3 billing and the Plan 6 stock value report will rely on these numbers.
- **Fix:**
  - On update, refuse a `unit_id` change once the item has any movement or non-zero stock. Give a field error and disable the select on the edit form.
  - In `UnitController::update`, refuse turning off `allows_decimal` while any item using the unit has a fractional `stock_qty_milli`, `reorder_level_milli` or `alt_unit_factor_milli`.
  - Add tests for both.

**I2. CSV rows with more cells than the header are silently cut down, which imports wrong prices.**
- **Where:** `app/Actions/Catalogue/ImportItems.php:100` (`array_slice($cells, 0, count($header))`).
- **What:** Probe P2 imported `name,unit,gst_rate,sale_price,category` with the row `PVC,m,18,1,250.50,Pipes`. This is a hand-typed or exported file where the Indian-grouped price is not quoted. It imported successfully, with a **sale price of ₹1.00**, a new category named **"250.50"**, and "Pipes" dropped. No error was shown.
  - Duplicate header names behave the same way: `name,unit,gst_rate,name` silently keeps the last column (probe P7).
- **Why it matters:** The review focus asks about mismatched column counts. The spec promises that "every row is checked first". Here a typo becomes a wrong selling price at the counter. Indian comma grouping makes this input likely, not rare.
- **Fix:**
  - If a row has more non-empty cells than the header has columns, give the row error `__('Row :row: …has more columns than the header…')`.
  - Trailing empty cells are fine (see I3).
  - Reject duplicate header columns in `checkHeader`.
  - Add tests.

**I3. Two common Excel "Save as CSV" outputs are not handled.**
- **Where:**
  - `app/Actions/Catalogue/ImportItems.php:91,116-118`: header handling.
  - `app/Actions/Catalogue/ImportItems.php:83-88`: file encoding.
- **Problem (a), trailing empty columns:** Excel often writes trailing commas when cells to the right were ever formatted, giving a header like `name,unit,gst_rate,`. The blank header cell counts as an unknown column, so the whole file is rejected with the message `the header row has columns this import does not know: ` and an empty list (probe P1). The user cannot tell what to fix.
- **Problem (b), legacy encoding:** Excel's default "CSV (Comma delimited)" format writes Windows-1252, not UTF-8. Item names such as "½ inch elbow" or "4×4 box" then contain bytes that are not valid UTF-8. Nothing checks for this, so they are passed to MySQL. With utf8mb4 in strict mode that is a `1366 Incorrect string value` QueryException, so the whole import becomes a 500. On SQLite, which the tests use, the bytes are stored silently as mojibake. I could not run MySQL here; this follows from the code, which never calls `mb_check_encoding`.
- **Why it matters:** The spec says plainly that "Excel 'Save as CSV' works", and the plan's Review Focus 5 is about Excel-saved files.
- **Fix:**
  - (a) Drop header cells that are blank, together with their data cells.
  - (b) If `! mb_check_encoding($content, 'UTF-8')`, either convert with `mb_convert_encoding($content, 'UTF-8', 'Windows-1252')` or return a whole-file error ("Save as CSV UTF-8").
  - Add fixtures for both.

**I4. A 5,000-row import, the stated limit, is close to or over normal request time limits.**
- **Where:**
  - `app/Actions/Catalogue/ImportItems.php:45-58`: the per-row Validator with 2 unique and 2 exists queries, plus `Unit::findOrFail` and `Category::firstOrCreate`.
  - `app/Actions/Catalogue/SaveItem.php:123-131`: `nextSku()` plucks every `ITM-%` SKU on every row, so the total cost grows with the square of the row count.
- **Measured on in-memory SQLite (probes T1, T2, P6):**

  | 5,000 rows with… | Time | Queries |
  |---|---|---|
  | explicit SKUs | 10.1 s | ~20,000 |
  | blank SKUs | 18.2 s | |
  | blank SKUs, categories and opening stock | 23.2 s | |

- **Why it matters:** MySQL over a socket is slower per query than in-memory SQLite. php-fpm's usual `max_execution_time` of 30 s, or a proxy timeout, will probably cut off a full-size import. The user then gets a 500 or a gateway error. Nothing is half-imported, because of the transaction, but the feature fails at its own advertised limit. Lock time on `items` grows with it.
- **Fix:**
  - Work out the next SKU number once per import and count up in memory. `SaveItem` could accept an optional SKU allocator, or the import could pre-assign SKUs.
  - Preload the shop's existing SKUs and barcodes into sets and check them in PHP. Keep the DB unique index as the backstop.
  - Cache category ids per name.
  - Pass the unit model in rather than calling `findOrFail` for every row.
  - Consider `set_time_limit()` for this action.
  - Measure on MySQL before calling it done.

#### Minor (Nice to Have)

**M1. Crafted array or overlong inputs give 500s instead of field errors.**
- **Where:**
  - `SerialRegistry.php:68` casts `(string) $s`.
  - `StockInController.php:30`, `StockAdjustmentController.php:38` and `SaveItemRequest.php:47` validate only `serials` as an array.
  - `ItemController.php:24` does `trim((string) $request->query('q'))`.
  - `stock/adjust.blade.php` calls `in_array(..., old('serials', []), true)`.
- **What:**
  - `serials[0][]=x` gives a 500 (probe P5), and so does `?q[]=x`.
  - A serial longer than 64 characters, the column size, is not validated, so it fails in MySQL strict mode. A scanned barcode or IMEI string with a prefix can be that long.
- **Fix:** Add `'serials.*' => ['nullable', 'string', 'max:64']` and read `q` with `$request->string('q')`.

**M2. An import category longer than 80 characters is not validated.**
- **Where:** `ImportItems.php:154`.
- **What:** `Category::firstOrCreate` runs before row validation, so a long name is a DB error, which means a 500 on MySQL, instead of a row error.

**M3. Import messages.**
- **Where:** `ImportItems.php:128,188-201`.
- **Untranslated keys:** the dynamic keys `SKU ":sku" appears more than once` and `Barcode ":barcode" appears more than once` are missing from `lang/en.json`. `TranslationsTest` only sees literal strings passed to `__()`, so it cannot catch them. This breaks the global copy constraint and will surface when Malayalam arrives.
- **English-only matching:** `friendly()` detects duplicates by looking for the English word "taken".
- **Internal names leak:** row errors show internal attribute names, for example `Row 2: gst_rate: The gst rate bp field must be an integer.` for `18 %` (probe P9). Pass `attributes` to `Validator::make` and a custom `gst_rate_bp.integer` message.

**M4. Two people creating items with blank SKUs at the same moment hit the unique index.**
- **Where:** `SaveItem.php:123`.
- **What:** `nextSku()` reads the highest number without a lock, so both get the same SKU and the second save is a 500. This is rare for item creation. Either retry once on a unique violation or lock per shop.

**M5. The rollback is detected by matching an exception message.**
- **Where:** `ImportItems.php:64-69`.
- **What:** It throws `RuntimeException('rollback')` and compares the message. `QueryException` is also a `RuntimeException`, so this works only because the messages differ. A private `ImportFailed` exception class would be clearer and safer.

**M6. `Quantity::toBase` can overflow.**
- **Where:** `Quantity.php:48-54`.
- **What:** `$milli * $factorMilli` can go past `PHP_INT_MAX`, which turns the result into a float. Today `%` on that float happens to give a non-zero result, so huge inputs are rejected (probes P4, T3), but only by accident. Add an explicit guard: `$factorMilli !== 0 && abs($milli) > intdiv(PHP_INT_MAX, abs($factorMilli))` → throw. A similar bound on the running balance in `StockLedger` would be cheap.

**M7. `TestCase::call()` can make "nothing was saved" assertions pass vacuously.**
- **Where:** `tests/TestCase.php:22`.
- **What:** The method forgets the current shop before every request. If the request stops before `SetCurrentBusiness` runs `set()`, the shop stays empty afterwards. This happens on a stale-tab rejection, a guest redirect, a 404 for an unknown route, or the "access turned off" logout. Any later assertion that goes through the global scope, such as `Item::count() === 0` or `->exists() === false`, then matches nothing and passes whatever the database holds. Existing tests are not affected that I could find; `StaleTabTest` checks `User`, which is not scoped. It is a trap for Plans 3–7.
- **Fix:** Remember the business that was current before the call and restore it after `parent::call()` if none is set. Alternatively, recommend `queryForBusiness` for negative assertions. The change does not hide any failure that exists today.

**M8. The serial count on the item page is wrong above 200 serials.**
- **Where:** `ItemController.php:66` and `_serials.blade.php:4`.
- **What:** The "N in stock" count is computed from a list capped at 200, so it is wrong once an item has more than 200 serials. Count with a separate query.

**M9. A written-off serial can never be received again.**
- **Where:** `SerialRegistry.php:32`.
- **What:** The "Already recorded" check covers every status. So a phone adjusted out as "lost" that turns up later cannot be added back with its own IMEI. This needs a product decision: allow `written_off` → `in_stock` through an "add" adjustment.

**M10. `StockLedger` locks the item through the shop scope.**
- **Where:** `StockLedger.php:33`.
- **What:** This works in requests. Outside a request (queued sync in Plan 5, console tools) it would throw a ModelNotFound. The plan's constraint says code outside requests uses `queryForBusiness`. Consider `Item::queryForBusiness($item->business)` or `withoutGlobalScope` + `where business_id = $item->business_id`.

**M11. Dead check in `SerialRegistry::receive`.**
- **Where:** line 22.
- **What:** `count($clean) !== count($serials)` is always false, because `normalise` maps one to one. Only the `''` check does anything.

---

### Recommendations

- **Tests:** add tests for I1–I3: unit change refused, extra-cells row error, trailing blank header column, Windows-1252 file. Add a MySQL-backed smoke run of a 5,000-row import before Plan 3, since SQLite cannot show the locking, collation or strict-mode behaviour this plan depends on.
- **CSV export:** formula-like cells (`=HYPERLINK(...)`) are stored verbatim. That is fine now, but any later CSV export (Plan 6, GSTR-1, Tally) must neutralise leading `= + - @`.
- **Stock check:** `kada:stock-verify` could also check that each item's latest `balance_after_milli` equals `stock_qty_milli`. That costs little and catches movements written out of order.

### Declined to judge (set aside, for the executor to rule on)

- **Managers can enter or change cost price** (ruling, Task 3). The spec only restricts MRP, sale and trade prices, so I accepted it. The owner should know managers can change the cost figures behind profit reports.
- **Serial uniqueness is per item, not per shop.** An IMEI is globally unique in reality, but the plan's schema is per item. I treated that as a plan decision.
- **An owner's crafted PUT that leaves out price fields clears those prices.** The owner is allowed to change prices, and the real form always sends them.
- **MySQL-only behaviour:** `lockForUpdate`, case-insensitive collation for SKU, barcode and category, and strict-mode string errors. I could not run these here; I3(b) and M1/M2 are reasoned from the code.
- **The visual check in Task 8 Step 5** (light and dark, 1280 and 390 px): not verifiable from this seat.
- **Unknown header columns are rejected** (ruling, Task 7): accepted as reasonable.

### Assessment

**Ready to merge? With fixes**

**Reasoning:** The core design holds. Integer money and quantities, shop-scoped validation, a locked and immutable ledger, and permission-gated prices and cost all match the spec, and the suite is green. However, an item's base unit can be changed under existing stock (I1), and the CSV import still mis-imports or rejects realistic Excel and hand-edited files and is slow at its 5,000-row limit (I2–I4). These should be fixed before billing starts relying on stock and prices.
