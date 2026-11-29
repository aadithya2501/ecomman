# Final review: Plan 4, desktop layout, pop-ups and DataTables (7624823..ec1097e)

Reviewer: final whole-branch reviewer (one reviewer, no subagents). I reviewed in passes: server (DataTable helper, FormResponse, every controller), views and partials, JS modules, then probes.
Probes: (a) a throwaway Pest file (deleted afterwards) with tampered requests, cross-shop leaks over every table × status × sort column, cashier payload, XSS markers in every table and modal, platform query count, AJAX import; (b) Playwright scripts against the dev server on :8123. The scripts made no DB writes: they used 422 paths, pressed Escape, and mocked success responses with `page.route`. The only session change was the admin's "Enter Thrissur".
Full suite after the probe file was removed: **253 passed (719 assertions)**. `git status` is clean.

## Strengths

- **The DataTable helper is small and does what it should** (`app/Support/DataTables/DataTable.php`). Columns are declared in code, and the browser only sends indexes, so `columns[i][data]` and per-column search are ignored. Sorting and search use only code-defined SQL. LIKE wildcards are escaped with `ESCAPE '!'`. `length` is capped at 100, and bad values fall back to 50. A stable primary-key tie-break stops paging from repeating or skipping rows. At most two order clauses are accepted.
- **Tenancy holds (Focus 1).** I sent every table (units, categories, items, low stock, staff, movements) every status (`''`, `deleted`, `all`, `removed`), sort columns 0–2 and a search for another shop's marker. No foreign row came back. The staff raw join filters `business_user.business_id` and `removed_at` on the same pivot row. A person who is active in shop B but removed in shop A does not show as active in A. `users` has no soft deletes, so there is nothing to miss there. Movements for another shop's item → 404. The platform list → 403 for owners.
- **Cost stays hidden (Focus 2).** A cashier's items JSON, even with `status=all` and a forged `columns[0][data]=cost_price_paise`, contains neither `123.45` nor `12345`. The cashier gets no edit or delete actions and no Add button.
- **XSS:** I put a `"><img src=x onerror=…>` marker in a unit, category, item name and SKU, staff name and email, movement note and shop name. No raw `<img` appeared in any JSON response, rendered page or modal fragment. `@json` in `data-columns` / `data-order` uses Blade's HEX flags. `data-confirm`, `data-title` and `data-empty` are escaped by Blade. The toast, confirm and modal title use jQuery `text`. A mocked server message with `<img onerror>` showed as text.
- **Pop-ups:** each create and edit fragment I fetched with `X-Modal` has `_token` and `_business` and no app shell. `FormData` carries the CSRF token, `_business`, `_method` and the file. `$.ajaxSetup` headers merge, so `X-Business-Id` goes with modal and DataTables requests. A real 422 (duplicate unit code) appeared under the field, the pop-up stayed open, typing cleared the error and Save stayed enabled. A mocked nested 422 placed `shop.name` under `shop[name]` and `owner.email` under `owner[email]`, and put unknown keys in a general error block (Focus 4). The confirm pop-up focuses "Yes", and Enter confirms. The sessionStorage toast survived the item page reload. Focus returns to the opener after Escape.
- **Shortcuts:** `/` focuses search, typing `n` inside the search box does not open a pop-up, `N` opens Add, and Escape closes the pop-up. Escape also closes header dropdowns; both handlers coexist.
- **No-JS posts (Focus 5):** plain POST, PUT, DELETE and restore still redirect with a flash (existing tests plus a probe).
- **Layout:** at 1280×800, Settings scrolls inside `<main>` while the window stays fixed. At 390px, pages scroll normally with no sideways overflow. The serial boxes still work inside the item drawer (3 → 5 boxes as opening stock changes). The import pop-up uploads a file through `FormData`. The exact versions of datatables.net, jquery and jquery-validation are pinned. Every new `__()` string is in `lang/en.json`.

## Issues

### Critical (Must Fix)

None.

### Important (Should Fix)

1. **Every empty table pops a browser `alert()`: "DataTables warning … Requested unknown parameter 'category' for row 0".**
   - File: `resources/views/components/data-table.blade.php:26` (with `resources/js/modules/datatable.js:29`)
   - What: with `deferLoading`, DataTables adopts the server-rendered `<tbody>` rows as data rows. The empty-state row `<td colspan class="dt-empty">` has one cell, so DataTables warns through its default `errMode: 'alert'`.
   - Reproduced on: `/items` in a fresh shop (Thrissur, through admin Enter), `/items?status=deleted`, `/units?status=deleted` and `/categories?status=deleted`. It also fires again when an empty table is reloaded through a filter.
   - Why it matters: "Nothing is low" (Low stock) and "no items yet" (new shop) are normal states, so users will see this on routine visits. The plan's `desktop-check.cjs` cannot catch it, because Playwright dismisses dialogs silently.
   - Fix: remove `td.dt-empty` rows before `new DataTable(...)`, or render the empty row only when there are no rows and strip it in JS, and let DataTables' `emptyTable` text show. Also set `DataTable.ext.errMode = 'none'` and handle the `dt-error` event (a toast) so a 401, 419, 409 or 500 never produces an `alert()`. Add a browser assertion that fails on any dialog.

2. **Tampered DataTables params still cause a 500 (Focus 3).**
   - File: `app/Support/DataTables/DataTable.php:55` and `:97`
   - What: `search[value][]=x` and `order[0][dir][]=x` each produce **500** (an "Array to string conversion" ErrorException from the `(string)` casts). All other tampering I tried (`order=abc`, `order[0]=abc`, `search=abc`, negative or huge `start`, `length=-1`/`abc`/`100000`, `column=-1`/`99`/actions, `draw[]`, `status[]`, `category_id[]`, 50 order entries) returned 200.
   - Why it matters: Review Focus 3 says "never a 500".
   - Fix: `$value = $request->input('search.value'); $search = is_string($value) ? trim($value) : '';` and use the same `is_string` guard for `dir`. Add both cases to `DataTableTest`.

3. **Item page: the serial-numbers card is clipped and cannot be scrolled on desktop.**
   - File: `resources/views/catalogue/items/show.blade.php:11` (`@section('fill')`), `:73-76`, and `catalogue/items/_serials.blade.php:1`
   - What: with `fill`, `<main>` is `overflow:hidden` and the page is a flex column. The serials `x-card` (`overflow-hidden`, shrinkable, holding up to 200 serials) is squeezed to whatever is left above the `min-h-[18rem]` history table.
   - Reproduced: I injected a 120-serial card at 1280×800. It shrank to 100px, showing only the first row of serials. The last serial sat at y=2219 with no scrollbar anywhere, and the window cannot scroll either.
   - Why it matters: an electronics shop with serial-tracked items can no longer read its in-stock serial numbers on desktop. This is a regression from Plan 3. There are no serial items in the dev DB, so the executor's check could not hit it.
   - Fix (either): give the serials card `shrink-0`, with the list in a `max-h-64 overflow-y-auto`; or drop `fill` from the item page, let `<main>` scroll, and give the history table a fixed height.
   - Related: at 1024×640 the item page's main content is already 12px taller than the area and is clipped. It is harmless today, but it shows the page does not fit at small `lg` heights.

4. **Stale tab: table reloads and pop-up GETs silently show another shop's data.**
   - File: `app/Http/Middleware/SetCurrentBusiness.php:61` (`isMethodSafe()` skips the guard)
   - What: in tab A (shop A) the user searches, pages or saves after tab B switched to shop B. The DataTables GET runs against the session's shop B, and B's items, prices and staff render inside a page whose sidebar and header still say shop A. Writes are correctly refused with 409 because the `X-Business-Id` header wins. Before this branch, every list view was a full page load, which re-rendered the header for the right shop.
   - Why it matters: a cashier can read shop B's prices as shop A's. The spec says rows are "always inside the current shop", and the stale-tab guard exists to prevent exactly this mix-up.
   - Fix: refuse any request whose `X-Business-Id` header (sent only by AJAX) does not match, including GET. Leave plain navigations alone: they carry no header. Combine this with the DataTables error handler from issue 1 (a toast saying to reload). For a modal GET, `openUrl`'s `.fail` already falls back to a full-page load, which shows the right shop.

### Minor (Nice to Have)

1. **Lists do not work without JavaScript.**
   - Files: `components/table-toolbar.blade.php:11`, `components/table-filter.blade.php`, `components/data-table.blade.php`
   - What: search, filters and paging are not inside a GET form and have no links. Without JS a list shows only the first 50 rows, and the Deleted or Removed views, which hold the Restore buttons, are reachable only by typing `?status=deleted`. Plan 3 had a GET search form and `->links()` paging. The create, edit and delete URLs themselves still work (Focus 5 passes).
   - Fix: wrap the toolbar in `<form method="GET">` with the search box as `name="q"`, and add `<noscript>` prev/next links. The spec line "every action still works as a normal page" leans this way.
2. **The first page and later draws disagree.**
   - (a) `data-total` passes only `recordsFiltered` (`data-table.blade.php:9`), so a filtered first page never shows "(from N)". Pass `[recordsFiltered, recordsTotal]` to `deferLoading`.
   - (b) An old `?q=` link filters the first page, but the value is not put into the search box or DataTables' search state. The first sort or page click drops it silently: `/items?q=elbow` went to "1–50 of 82" after one header click.
   - (c) Units and categories have no `defaultOrder` (`UnitController.php:91`, `CategoryController.php:79`). The first paint is in id order while the header shows "Name ↑", and the order jumps after the first reload. Add `->defaultOrder('name')`.
3. **Platform list runs about 3 queries per row** (`Platform/BusinessController.php:42-45`).
   - What: `ShopRoles::activeOwnerIds($b)` plus `User::find()` for every row. That was 63 queries for 23 shops, so about 150 for a full page of 50.
   - Why it matters: Plan 3's index batched the user lookup; this branch made it worse.
   - Fix: collect owner ids for the page's businesses in one query, then `User::whereKey(...)`. That needs a hook to render after the page is loaded, for example a `DataTable::beforeRender(fn ($rows) => …)`.
4. **Import with many errors loses information in the pop-up** (`ItemImportController.php:40`, `modal.js:102`).
   - What: the "Nothing was imported. Fix these…" heading and the "…and N more" count are lost (80 errors → 50 shown, no count). The first error ("Row 2") goes under the file input at the bottom, while rows 3–50 sit in a block at the top.
   - Fix: return `{message, errors: {file: [...]}, more: N}` and render the whole list in one block, or keep all messages in the general block for `file`.
5. **Array query strings on the page path cause a 500:** `/items?q[]=x` (`ItemController.php:29-30`; it existed before this branch in a different form) and `/items?status[]=x` (`table-filter.blade.php` casts `(string) request($name)`). Use `$request->string('q')` or an `is_string` guard.
6. **The same URL serves the page and the fragment with no `Vary: X-Modal`** (`Support/Ui/Layout.php`). A back or forward cache hit could show a bare fragment. Add `Vary: X-Modal` when the header is present.
7. **An expired session inside a pop-up renders the whole login page inside the pop-up** (`openUrl` takes `$html` when there is no `[data-modal-content]`). Treat a response without `[data-modal-content]` as a failure: `window.location.href = url`.
8. **The categories "Items" count leaves out deleted items, but delete refusal counts them** (`CategoryController` `withCount('items')` vs `withTrashed()`). A row can show 0 and still be refused with "used by 2 items".
9. **The pop-up has no focus trap,** so Tab walks into the page behind it. Also, `.data('title')` JSON-parses titles: a unit called `123` or `null` gets a numeric or empty title. Use `.attr('data-title')`.
10. **The dropdown opened by "More" → Import is not explicitly closed when the pop-up opens.** It happened to be closed in my run, but nothing in `openUrl` guarantees it. Close dropdowns in `open()`.

## Declined to judge

- Whether the no-JS lists (Minor 1) block merging. The spec's no-JS line can be read as covering only the action URLs, which do work. I graded it Minor and leave the ruling to the executor.
- Serial stock-in and adjust inside a pop-up against a real serial-tracked item: the dev DB has none, and I did not create one, to avoid writes. The JS paths (`initSerialInputs(root)` and the adjust direction sync, both scoped to the form) were read and checked through the item drawer only.
- The shop switcher with a real multi-shop user: no seeded account has two shops. The appearance menu and user menu open and close correctly on the new shell.
- Escape discarding typed input in a pop-up without asking. The spec says "Esc close", so this is a design choice.
- After a delete or restore, the table stays on the current page (`ajax.reload(null, false)`). If the last row of a page goes, that page shows empty. This is standard DataTables behaviour.
- The executor's rulings (deferLoading first page, hand-written helper, the "More" menu, page-only staff Remove panel, reload after item-page saves, re-pointed tests). All are reasonable, and I did not reopen them.

## Recommendations

- Add a `page.on('dialog')` failure and a `pageerror` assertion to `tests/Browser/desktop-check.cjs`. Issue 1 slipped through because Playwright dismisses dialogs silently.
- Add DataTableTest cases for array-valued `search[value]` and `order[i][dir]`, and an item-page layout check with a serial-tracked item.
- Consider one `DataTable::stringParam()` helper so every controller reads `status`, `q` and `category_id` safely.

## Assessment

**Ready to merge?** With fixes

**Reasoning:** The core security properties hold: tenancy, cost hiding, escaping, CSRF and `_business` in pop-ups, and capped and whitelisted queries. Four user-facing defects should be fixed before merge: the alert on every empty table, two remaining 500s on tampered DataTables params (Focus 3), the clipped serial list on the item page, and stale tabs silently loading another shop's rows.
