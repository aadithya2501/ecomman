# Kada Catalogue & Stock Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Shops can set up units, categories and items (with GST, prices and permission-controlled price editing), keep stock through an auditable ledger (opening stock, stock in, adjustments, serial numbers), see low stock, import items from a spreadsheet, and edit their own shop settings.

**Architecture:** Builds on Plan 1. Every new table is shop-owned (`BelongsToBusiness`). Money is integer paise and quantities are integer milli-units, converted at the edges by two small value helpers, so there's no float math anywhere. Stock changes go through one `StockLedger` service, which locks the item row, writes a movement and updates the cached `stock_qty` in one transaction.

**Tech Stack:** As Plan 1 (Laravel 12, Pest 3, spatie/laravel-permission teams, Tailwind v4, jQuery 3.7.1). No new packages.

**Spec:** `docs/superpowers/specs/2026-11-28-counter-billing-design.md`, sections "Constraints" and "Catalogue & stock (Plan 2) decisions".

## Global Constraints

- All Plan 1 global constraints still hold (`docs/superpowers/plans/2026-11-28-01-foundation.md`), including: every shop-owned model uses `BelongsToBusiness`; all copy through `__()` with entries in `lang/en.json` (enforced by `tests/Unit/TranslationsTest.php`); jQuery only.
- Money: integer **paise** in PHP and DB (`bigint unsigned`, nullable where a price may be unset). Column names end in `_paise`.
- Quantities: integer **milli-units of the base unit** (`bigint`, signed for movements). Column names end in `_milli`. 2.5 m = `2500`.
- GST rate: integer **basis points** in column `gst_rate_bp`. Allowed values from `config('gst.rates_bp')` = `[0, 25, 300, 500, 1800, 4000]`.
- Shop forms include `@businessField`; any new JSON/AJAX write goes through `$.ajax` (which sends `X-Business-Id`).
- Permissions used (all already exist): `items.view`, `items.manage`, `prices.edit`, `stock.view`, `stock.receive`, `stock.adjust`, `purchases.manage`, `reports.profit`, `settings.manage`.
- Gate `view-cost` = user can `purchases.manage` **or** `reports.profit`.
- Stock movement types (string-backed enum `App\Enums\StockMovementType`): `opening`, `stock_in`, `adjustment`. Later plans add cases.
- Adjustment reasons exactly: `damaged`, `lost`, `count_correction`, `other`.
- Serial statuses exactly: `in_stock`, `sold`, `written_off`.
- Shop-owned rows created outside a request (commands, onboarding on platform routes) set `business_id` explicitly and query via `Model::queryForBusiness($business)` (Task 2), never through the global scope.

## Review Focus

1. **Prices typed the Indian way** — `"1,250.50"`, `"₹1250"`, `" 99 "` parse to paise correctly; `"12.345"`, `"-5"`, `"abc"` are rejected with a field error, not a 500. (Test in Task 1.)
2. **Fractional quantity in a whole-number unit** — `2.5 pcs` is rejected; `2.5 m` is accepted; `3 box` of an item with 1 box = 10 pcs adds exactly `30 pcs`. (Tests in Tasks 1 and 4.)
3. **Duplicate SKU or barcode** — a duplicate within the shop gives a field error; the same barcode in another shop is fine. (Test in Task 3.)
4. **Price tampering and cost leaks** — a manager who submits price fields changes nothing; a cashier's item pages never contain the cost price. (Tests in Task 3.)
5. **One bad row in a large CSV, or an Excel-saved file** — nothing is imported and the error names the row; a UTF-8 BOM and CRLF line endings parse fine. (Tests in Task 7.)

---

## File Structure

```
app/Support/Money.php                      T1  parse/format paise
app/Support/Quantity.php                   T1  parse/format milli-units, unit conversion
config/gst.php                             T1  rates_bp + labels
config/units.php                           T2  known unit codes → name, allows_decimal
config/states.php                          T8  GST state codes → names
app/Models/{Unit,Category,Item,StockMovement,ItemSerial}.php   T2–T5
app/Models/Concerns/BelongsToBusiness.php  T2  + queryForBusiness()
app/Actions/Catalogue/ApplyCatalogPreset.php T2
app/Actions/Catalogue/SaveItem.php         T3  create/update with price rules
app/Actions/Catalogue/ImportItems.php      T7
app/Enums/StockMovementType.php            T4
app/Enums/AdjustmentReason.php             T4
app/Support/Stock/StockLedger.php          T4  the only writer of stock
app/Support/Stock/SerialRegistry.php       T5
app/Console/Commands/{ApplyCatalogPresets,VerifyStock}.php  T2, T4
app/Http/Controllers/Catalogue/{UnitController,CategoryController,ItemController,ItemImportController}.php
app/Http/Controllers/Stock/{StockInController,StockAdjustmentController,LowStockController}.php
app/Http/Controllers/SettingsController.php T8
resources/views/catalogue/**, stock/**, settings/edit.blade.php
```

---

### Task 1: Money, quantities and GST rates

**Files:**
- Create: `app/Support/Money.php`, `app/Support/Quantity.php`, `config/gst.php`
- Test: `tests/Unit/MoneyTest.php`, `tests/Unit/QuantityTest.php`

**Interfaces:**
- Produces:
  - `Money::parse(?string $input): ?int`. It returns paise, or `null` for blank input. It strips `₹`, spaces and commas, and accepts at most 2 decimals. It throws `InvalidArgumentException` on negative, non-numeric or more than 2 decimals.
  - `Money::format(?int $paise): string` — Indian grouping, `₹1,23,456.50`; `null` → `'—'`.
  - Validation rule `App\Rules\MoneyRule` (implements `ValidationRule`) wrapping `Money::parse`, message `__('Enter an amount like 1250 or 1,250.50.')`.
  - `Quantity::parse(string $input, bool $allowDecimal): int` returns milli-units. It accepts up to 3 decimals, or 0 decimals when `!$allowDecimal`, and allows a leading `-`. It throws `InvalidArgumentException`.
  - `Quantity::format(int $milli): string` — trims trailing zeros: `2500` → `"2.5"`, `3000` → `"3"`, `-1250` → `"-1.25"`, `1234567000` → `"12,34,567"`.
  - `Quantity::toBase(int $milli, int $factorMilli): int` returns `intdiv($milli * $factorMilli, 1000)` and throws `InvalidArgumentException` if the remainder is non-zero.
  - `config('gst.rates_bp')` = `[0, 25, 300, 500, 1800, 4000]`; `GstRate::label(int $bp): string` → `"18%"`, `"0.25%"` (put it in `app/Support/GstRate.php`).

- [ ] **Step 1: Write the failing tests**

```php
// MoneyTest
it('parses rupees the way people type them', function (string $in, int $paise) {
    expect(Money::parse($in))->toBe($paise);
})->with([['1250', 125000], ['1,250.50', 125050], ['₹1250', 125000], [' 99 ', 9900], ['0.5', 50], ['1,00,000', 10000000]]);
it('treats blank as no price', fn () => expect(Money::parse('  '))->toBeNull()->and(Money::parse(null))->toBeNull());
it('rejects bad amounts', fn (string $in) => Money::parse($in))
    ->with(['12.345', '-5', 'abc', '1.2.3'])->throws(InvalidArgumentException::class);
it('formats with Indian grouping', fn () => expect(Money::format(12345650))->toBe('₹1,23,456.50')
    ->and(Money::format(0))->toBe('₹0.00')->and(Money::format(null))->toBe('—'));

// QuantityTest
it('parses quantities', fn () => expect(Quantity::parse('2.5', true))->toBe(2500)
    ->and(Quantity::parse('3', false))->toBe(3000)->and(Quantity::parse('-1.25', true))->toBe(-1250));
it('rejects decimals for whole-number units', fn () => Quantity::parse('2.5', false))->throws(InvalidArgumentException::class);   // Review Focus 2
it('rejects more than three decimals', fn () => Quantity::parse('1.2345', true))->throws(InvalidArgumentException::class);
it('formats quantities', fn () => expect(Quantity::format(2500))->toBe('2.5')->and(Quantity::format(3000))->toBe('3')
    ->and(Quantity::format(1234567000))->toBe('12,34,567'));
it('converts alternate units exactly', fn () => expect(Quantity::toBase(3000, 10000))->toBe(30000));                            // Review Focus 2
it('labels GST rates', fn () => expect(GstRate::label(1800))->toBe('18%')->and(GstRate::label(25))->toBe('0.25%'));
```

- [ ] **Step 2: Run** `php artisan test --filter='Money|Quantity'` → FAIL (classes missing).
- [ ] **Step 3: Implement** with string and integer arithmetic only, no floats: split on `.`, then pad and cut the fraction. Indian grouping puts the last 3 digits together, then groups of 2.
- [ ] **Step 4: Run** `php artisan test` → PASS.
- [ ] **Step 5: Commit** `git commit -m "feat: money, quantity and GST rate helpers"`

---

### Task 2: Units and categories

**Files:**
- Create: migrations `create_units_table`, `create_categories_table`; `app/Models/Unit.php`, `app/Models/Category.php`, factories; `config/units.php`; `app/Actions/Catalogue/ApplyCatalogPreset.php`; `app/Console/Commands/ApplyCatalogPresets.php`; `app/Http/Controllers/Catalogue/{UnitController,CategoryController}.php`; views `resources/views/catalogue/{units,categories}/index.blade.php`
- Modify: `app/Models/Concerns/BelongsToBusiness.php`, `app/Actions/Businesses/OnboardShop.php`, `routes/web.php`
- Test: `tests/Feature/Catalogue/UnitsAndCategoriesTest.php`, `tests/Feature/Catalogue/ApplyCatalogPresetTest.php`

**Interfaces:**
- Consumes: `CurrentBusiness`, `BusinessType::$defaultUnits/$defaultCategories`, `actingInBusiness()`.
- Produces:
  - `units`: `id, business_id, name string(40), code string(12), allows_decimal bool default false, timestamps`, unique `(business_id, code)`.
  - `categories`: `id, business_id, name string(80), timestamps`, unique `(business_id, name)`.
  - `BelongsToBusiness::queryForBusiness(Business $b): Builder` (static) returns `withoutGlobalScope(BusinessScope::class)->where('business_id', $b->id)`.
  - `config('units')` maps code to `[name, allows_decimal]`: `pcs` Pieces/false, `box` Box/false, `pack` Pack/false, `ream` Ream/false, `dozen` Dozen/false, `set` Set/false, `coil` Coil/false, `m` Metre/true, `ft` Feet/true, `kg` Kilogram/true. An unknown code uses name = code and allows_decimal = false.
  - `ApplyCatalogPreset::handle(Business $b): void` is idempotent and only creates what's missing. `OnboardShop` calls it after `SetupDefaultRoles`.
  - Command `php artisan kada:apply-catalog-presets` runs it for every shop and prints a count.
  - Routes (middleware `auth`, `business`, `can:items.manage`), each with a store, update and destroy action:
    - Units: `units.index` GET `/units`, `units.store` POST, `units.update` PUT `/units/{unit}`, `units.destroy` DELETE.
    - Categories: `categories.index` GET `/categories`, `categories.store` POST, `categories.update` PUT `/categories/{category}`, `categories.destroy` DELETE.
  - Route-model binding goes through the scoped model, so another shop's unit or category returns 404.
  - Deleting a unit or category that an item uses is refused with `__('This is used by :count items. Move them first.')`. Until Task 3 adds items, the check queries `items` only `if (Schema::hasTable('items'))`. Remove that guard in Task 3.

- [ ] **Step 1: Write the failing tests**

```php
// ApplyCatalogPresetTest
it('seeds the preset units and categories once', function () {
    $b = app(CreateBusiness::class)->handle('Malabar Pipes', 'plumbing');
    app(ApplyCatalogPreset::class)->handle($b); app(ApplyCatalogPreset::class)->handle($b);
    expect(Unit::queryForBusiness($b)->pluck('code')->all())->toEqualCanonicalizing(['pcs', 'm', 'ft', 'box', 'set', 'kg'])
        ->and(Unit::queryForBusiness($b)->where('code', 'm')->value('allows_decimal'))->toBeTrue()
        ->and(Category::queryForBusiness($b)->count())->toBe(6);
});
it('runs during onboarding', function () {
    $b = app(OnboardShop::class)->handle(['name' => 'K', 'business_type' => 'stationery'], ['name' => 'O', 'email' => 'o@x.in', 'password' => 'secret123']);
    expect(Unit::queryForBusiness($b)->where('code', 'ream')->exists())->toBeTrue();
});
it('backfills existing shops from the command', function () {
    $b = Business::factory()->create(['business_type' => 'electrical']);
    $this->artisan('kada:apply-catalog-presets')->assertSuccessful();
    expect(Unit::queryForBusiness($b)->where('code', 'coil')->exists())->toBeTrue();
});

// UnitsAndCategoriesTest
it('lets a manager add a unit', function () {
    actingInBusiness('manager');
    $this->post('/units', ['name' => 'Roll', 'code' => 'roll', 'allows_decimal' => '0'])->assertRedirect(route('units.index'));
    expect(Unit::where('code', 'roll')->exists())->toBeTrue();
});
it('rejects a duplicate unit code in the same shop', function () {
    actingInBusiness('manager'); Unit::create(['name' => 'Pieces', 'code' => 'pcs']);
    $this->post('/units', ['name' => 'Pieces again', 'code' => 'pcs'])->assertSessionHasErrors('code');
});
it('blocks cashiers', function () {
    actingInBusiness('cashier');
    $this->get('/units')->assertForbidden();
    $this->get('/categories')->assertForbidden();
});
it('404s on another shop\'s category', function () {
    $other = Business::factory()->create();
    $foreign = Category::queryForBusiness($other)->create(['name' => 'Theirs', 'business_id' => $other->id]);
    actingInBusiness('owner');
    $this->put("/categories/{$foreign->id}", ['name' => 'Mine now'])->assertNotFound();
});
```

- [ ] **Step 2: Run** → FAIL. **Step 3: Implement.** Each page has one list with an inline "Add" form at the top and per-row edit/delete, using the Plan 1 card and button components. Both pages are linked from the Items page header (Task 3), not the sidebar. Unit `code` is lower-cased and must match `/^[a-z][a-z0-9]{0,11}$/`. **Step 4: Run** `php artisan test` → PASS (including `TranslationsTest`, so add new copy to `lang/en.json`).
- [ ] **Step 5: Commit** `git commit -m "feat: units and categories with business-type presets"`

---

### Task 3: Items

**Files:**
- Create: migration `create_items_table`; `app/Models/Item.php`, `database/factories/ItemFactory.php`; `app/Actions/Catalogue/SaveItem.php`; `app/Http/Requests/SaveItemRequest.php`; `app/Http/Controllers/Catalogue/ItemController.php`; views `resources/views/catalogue/items/{index,create,edit,show,_form}.blade.php`
- Modify: `config/navigation.php` (add Items after Dashboard: `items.index`, `heroicon-o-cube`, `items.view`), `app/Providers/AppServiceProvider.php` (Gate `view-cost`), `routes/web.php`, unit/category delete guard (drop the `hasTable` check)
- Test: `tests/Feature/Catalogue/ItemsTest.php`

**Interfaces:**
- Consumes: `Money`, `MoneyRule`, `GstRate`, `Unit`, `Category` (Tasks 1–2).
- Produces:
  - `items` table:
    - Identity and links: `id, business_id, category_id nullable FK, unit_id FK, alt_unit_id nullable FK, alt_unit_factor_milli bigint nullable`.
    - Descriptive fields: `name string(160), sku string(40), barcode string(64) nullable, hsn_code string(8) nullable, gst_rate_bp unsigned int`.
    - Prices: `mrp_paise, sale_price_paise, trade_price_paise, cost_price_paise` (all bigint unsigned nullable).
    - Stock fields: `stock_qty_milli bigint default 0, reorder_level_milli bigint nullable`.
    - Flags: `track_serials bool default false, warranty_months unsigned smallint nullable, is_active bool default true, timestamps`.
    - Constraints: unique `(business_id, sku)` and unique `(business_id, barcode)`.
  - `Item` uses `BelongsToBusiness`. It has `category()`, `unit()`, `altUnit()`, `needsPrice(): bool` (`sale_price_paise === null`) and `isLowStock(): bool` (`reorder_level_milli !== null && stock_qty_milli <= reorder_level_milli`). `stock_qty_milli` is **not fillable**.
  - `SaveItem::handle(array $data, User $by, ?Item $item = null): Item`:
    - It drops `mrp/sale/trade` keys unless `$by->can('prices.edit')`, and drops `cost` unless `$by->can('view-cost')`.
    - It drops `trade_price` unless the shop `hasFeature('trade_price')`, and `warranty_months` unless the shop has `warranty`. `track_serials` is dropped unless the shop has `serial_numbers`; it can only be set at creation (Task 5 relies on this).
    - If `sku` is blank it creates the next `ITM-#####` for the shop.
  - `SaveItemRequest` rules:
    - `name` required max 160; `sku` nullable max 40 `alpha_dash` unique per shop (ignore self); `barcode` nullable max 64 unique per shop (ignore self).
    - `unit_id` and `category_id` exist in the current shop (`Rule::exists(...)->where('business_id', current)`); `hsn_code` nullable `regex:/^(\d{4}|\d{6}|\d{8})$/`; `gst_rate_bp` required `in:config('gst.rates_bp')`.
    - Prices use `MoneyRule`; `reorder_level` uses `Quantity::parse` against the base unit.
    - `alt_unit_id` nullable, different from `unit_id`, and requires `alt_unit_factor` (positive quantity in base units).
  - Routes (middleware `auth`, `business`): `items.index` GET `/items` and `items.show` GET `/items/{item}` (`can:items.view`). Also `items.create`, `items.store`, `items.edit` and `items.update` (`can:items.manage`).
  - Index: search `q` matches name, SKU or barcode, with LIKE wildcards escaped. Filters are `category_id` and `status` (`active`, `inactive`, `needs_price`), with 50 per page.

- [ ] **Step 1: Write the failing tests**

```php
it('creates an item with prices as an owner', function () {
    [, $b] = actingInBusiness('owner'); $unit = Unit::create(['name' => 'Pieces', 'code' => 'pcs']);
    $this->post('/items', ['name' => 'PVC Elbow 1"', 'unit_id' => $unit->id, 'gst_rate_bp' => 1800,
        'sale_price' => '1,250.50', 'cost_price' => '900'])->assertRedirect();
    $item = Item::first();
    expect($item->sale_price_paise)->toBe(125050)->and($item->cost_price_paise)->toBe(90000)
        ->and($item->sku)->toBe('ITM-00001');
});
it('saves a manager\'s new item without prices and flags it', function () {             // Review Focus 4
    actingInBusiness('manager'); $unit = Unit::create(['name' => 'Pieces', 'code' => 'pcs']);
    $this->post('/items', ['name' => 'Tap', 'unit_id' => $unit->id, 'gst_rate_bp' => 1800, 'sale_price' => '1']);
    expect(Item::first()->sale_price_paise)->toBeNull()->and(Item::first()->needsPrice())->toBeTrue();
    $this->get('/items')->assertSee(__('Price needed'));
});
it('ignores price changes from a manager', function () {                                 // Review Focus 4
    [, $b] = actingInBusiness('manager');
    $item = Item::factory()->create(['sale_price_paise' => 5000]);
    $this->put("/items/{$item->id}", ['name' => $item->name, 'unit_id' => $item->unit_id, 'gst_rate_bp' => 1800, 'sale_price' => '1'])->assertRedirect();
    expect($item->fresh()->sale_price_paise)->toBe(5000);
});
it('never shows cost to a cashier', function () {                                         // Review Focus 4
    actingInBusiness('cashier');
    $item = Item::factory()->create(['cost_price_paise' => 77777, 'sale_price_paise' => 99900]);
    $this->get('/items')->assertDontSee('777.77')->assertSee('999.00');
    $this->get("/items/{$item->id}")->assertDontSee('777.77')->assertDontSee(__('Cost price'));
});
it('rejects a duplicate barcode in the same shop but allows it in another', function () { // Review Focus 3
    [, $b] = actingInBusiness('owner');
    $mine = Item::factory()->create(['barcode' => '8901234567890']);
    $this->post('/items', ['name' => 'Dup', 'unit_id' => $mine->unit_id, 'gst_rate_bp' => 1800, 'barcode' => '8901234567890'])
        ->assertSessionHasErrors('barcode');
    $other = Business::factory()->create();
    Item::factory()->forBusiness($other)->create(['barcode' => '8901234567890']);
    expect(Item::queryForBusiness($other)->where('barcode', '8901234567890')->exists())->toBeTrue();
});
it('rejects a GST rate outside the configured slabs', function () {
    actingInBusiness('owner'); $unit = Unit::create(['name' => 'Pieces', 'code' => 'pcs']);
    $this->post('/items', ['name' => 'X', 'unit_id' => $unit->id, 'gst_rate_bp' => 1200])->assertSessionHasErrors('gst_rate_bp');
});
it('rejects a unit from another shop', function () {
    $other = Business::factory()->create();
    $foreignUnit = Unit::queryForBusiness($other)->create(['business_id' => $other->id, 'name' => 'P', 'code' => 'pcs']);
    actingInBusiness('owner');
    $this->post('/items', ['name' => 'X', 'unit_id' => $foreignUnit->id, 'gst_rate_bp' => 1800])->assertSessionHasErrors('unit_id');
});
it('finds items by name, SKU or barcode, treating % literally', function () {
    actingInBusiness('cashier');
    Item::factory()->create(['name' => 'Gel pen blue', 'sku' => 'PEN-1']);
    Item::factory()->create(['name' => '50% off sticker', 'sku' => 'STK-1']);
    $this->get('/items?q=pen-1')->assertSee('Gel pen blue')->assertDontSee('50% off sticker');
    $this->get('/items?q=%25')->assertSee('50% off sticker')->assertDontSee('Gel pen blue');
});
it('404s on another shop\'s item', function () {
    $other = Business::factory()->create(); $foreign = Item::factory()->forBusiness($other)->create();
    actingInBusiness('owner');
    $this->get("/items/{$foreign->id}")->assertNotFound();
});
```

`ItemFactory` creates its unit in the same shop as the item. `forBusiness(Business $b)` sets `business_id` explicitly and builds the unit with `queryForBusiness`. The default uses the current shop.

- [ ] **Step 2: Run** → FAIL. **Step 3: Implement.**
  - The form groups fields into cards: "Basics" (name, category, SKU, barcode), "Tax" (HSN, GST select labelled by `GstRate::label`), "Units" (base, optional alternate + "1 [alt] = [n] [base]"), "Prices" (shown only with `prices.edit`; cost only with `view-cost`; trade only with the feature) and "Stock" (reorder level).
  - Managers without `prices.edit` see a note in place of the price card: "The owner sets prices."
  - The index shows name, SKU, category, stock (Task 4 fills it in) and sale price, with a "Price needed" badge. The header has "Units" and "Categories" buttons (with `items.manage`) and "Add item".
- [ ] **Step 4: Run** `php artisan test` → PASS.
- [ ] **Step 5: Commit** `git commit -m "feat: items with permission-controlled prices"`

---

### Task 4: Stock ledger, opening stock, stock in and adjustments

**Files:**
- Create: `app/Enums/StockMovementType.php`, `app/Enums/AdjustmentReason.php`, migration `create_stock_movements_table`, `app/Models/StockMovement.php`, `app/Support/Stock/StockLedger.php`, `app/Console/Commands/VerifyStock.php`, `app/Http/Controllers/Stock/{StockInController,StockAdjustmentController}.php`, views `resources/views/stock/{in,adjust}.blade.php`, partial `resources/views/catalogue/items/_movements.blade.php`
- Modify: `SaveItem` + item create form (opening stock), `items/show.blade.php` (history, buttons), `items/index.blade.php` (stock column), `routes/web.php`
- Test: `tests/Feature/Stock/StockLedgerTest.php`, `tests/Feature/Stock/StockFormsTest.php`

**Interfaces:**
- Consumes: `Item`, `Quantity` (Task 1, 3).
- Produces:
  - `stock_movements`: `id, business_id, item_id FK, type string(20), quantity_milli bigint (signed), balance_after_milli bigint, reason string(20) nullable, note string(255) nullable, user_id nullable FK, reference_type/reference_id nullable (morphs), created_at` (no `updated_at`; movements are never edited).
  - `StockMovement` uses `BelongsToBusiness` and is immutable: `updating` throws `LogicException`.
  - `StockLedger::record(Item $item, int $quantityMilli, StockMovementType $type, ?AdjustmentReason $reason = null, ?string $note = null, ?Model $reference = null): StockMovement`:
    - It runs inside `DB::transaction`, re-reads the item with `lockForUpdate()`, and adds `$quantityMilli` to `stock_qty_milli` via the query builder (because the column isn't fillable).
    - It writes the movement with `balance_after_milli` and `user_id = auth()->id()`.
    - It throws `InvalidArgumentException` when the quantity is 0, and when the type is `Adjustment` without a reason.
  - Opening stock: `SaveItem` takes an optional `opening_stock` on create only. If it's non-zero, it records an `Opening` movement in the same transaction.
  - Routes, all under `/items/{item}/stock-in` and `/items/{item}/adjust`: `stock.in.create` GET and `stock.in.store` POST (`can:stock.receive`); `stock.adjust.create` GET and `stock.adjust.store` POST (`can:stock.adjust`).
  - Both forms take `quantity` and `unit` (`base` or `alt`), converted with `Quantity::parse` against the chosen unit's `allows_decimal` and then `Quantity::toBase`. Stock in takes a `note`. Adjustments take a `direction` (`add` or `remove`), a `reason` from `AdjustmentReason`, and an optional `note`.
  - `php artisan kada:stock-verify` checks every item across all shops, comparing `stock_qty_milli` with the sum of its movements. It prints each mismatch as `shop #id item #id: cached X, ledger Y` and exits 1 if there are any, 0 otherwise.

- [ ] **Step 1: Write the failing tests**

```php
// StockLedgerTest
it('records a movement and updates the running balance', function () {
    actingInBusiness('owner'); $item = Item::factory()->create();
    app(StockLedger::class)->record($item, 5000, StockMovementType::StockIn);
    $m = app(StockLedger::class)->record($item, -1500, StockMovementType::Adjustment, AdjustmentReason::Damaged);
    expect($item->fresh()->stock_qty_milli)->toBe(3500)->and($m->balance_after_milli)->toBe(3500);
});
it('refuses zero and reasonless adjustments', function () {
    actingInBusiness('owner'); $item = Item::factory()->create();
    expect(fn () => app(StockLedger::class)->record($item, 0, StockMovementType::StockIn))->toThrow(InvalidArgumentException::class)
        ->and(fn () => app(StockLedger::class)->record($item, -1000, StockMovementType::Adjustment))->toThrow(InvalidArgumentException::class);
});
it('allows stock to go negative', function () {
    actingInBusiness('owner'); $item = Item::factory()->create();
    app(StockLedger::class)->record($item, -2000, StockMovementType::Adjustment, AdjustmentReason::CountCorrection);
    expect($item->fresh()->stock_qty_milli)->toBe(-2000);
});
it('never edits a movement', function () {
    actingInBusiness('owner'); $item = Item::factory()->create();
    $m = app(StockLedger::class)->record($item, 1000, StockMovementType::StockIn);
    expect(fn () => $m->update(['quantity_milli' => 5]))->toThrow(LogicException::class);
});
it('verifies cached stock against the ledger', function () {
    actingInBusiness('owner'); $item = Item::factory()->create();
    app(StockLedger::class)->record($item, 1000, StockMovementType::StockIn);
    $this->artisan('kada:stock-verify')->assertExitCode(0);
    DB::table('items')->where('id', $item->id)->update(['stock_qty_milli' => 999]);
    $this->artisan('kada:stock-verify')->expectsOutputToContain("item #{$item->id}")->assertExitCode(1);
});

// StockFormsTest
it('records opening stock when an item is created', function () {
    actingInBusiness('owner'); $unit = Unit::create(['name' => 'Metre', 'code' => 'm', 'allows_decimal' => true]);
    $this->post('/items', ['name' => 'PVC pipe', 'unit_id' => $unit->id, 'gst_rate_bp' => 1800, 'opening_stock' => '120.5']);
    expect(Item::first()->stock_qty_milli)->toBe(120500)
        ->and(StockMovement::first()->type)->toBe(StockMovementType::Opening);
});
it('lets store staff add stock in the alternate unit', function () {                    // Review Focus 2
    actingInBusiness('store_staff');
    $box = Unit::create(['name' => 'Box', 'code' => 'box']);
    $item = Item::factory()->create(['alt_unit_id' => $box->id, 'alt_unit_factor_milli' => 10000]);
    $this->post("/items/{$item->id}/stock-in", ['quantity' => '3', 'unit' => 'alt', 'note' => 'Delivery'])->assertRedirect();
    expect($item->fresh()->stock_qty_milli)->toBe(30000);
});
it('rejects half a piece', function () {                                                 // Review Focus 2
    actingInBusiness('store_staff'); $item = Item::factory()->create();   // factory unit: pcs, whole numbers
    $this->post("/items/{$item->id}/stock-in", ['quantity' => '2.5', 'unit' => 'base'])->assertSessionHasErrors('quantity');
    expect($item->fresh()->stock_qty_milli)->toBe(0);
});
it('requires a reason and stock.adjust to adjust', function () {
    actingInBusiness('store_staff'); $item = Item::factory()->create();
    $this->post("/items/{$item->id}/adjust", ['quantity' => '1', 'unit' => 'base', 'direction' => 'remove', 'reason' => 'damaged'])->assertForbidden();
    actingInBusiness('manager', $item->business);
    $this->post("/items/{$item->id}/adjust", ['quantity' => '1', 'unit' => 'base', 'direction' => 'remove'])->assertSessionHasErrors('reason');
    $this->post("/items/{$item->id}/adjust", ['quantity' => '1', 'unit' => 'base', 'direction' => 'remove', 'reason' => 'damaged'])->assertRedirect();
    expect($item->fresh()->stock_qty_milli)->toBe(-1000);
});
it('shows the stock history on the item page', function () {
    actingInBusiness('owner'); $item = Item::factory()->create();
    app(StockLedger::class)->record($item, 4000, StockMovementType::StockIn, note: 'From Kochi depot');
    $this->get("/items/{$item->id}")->assertSee('From Kochi depot')->assertSee(__('Stock in'));
});
```

`actingInBusiness()` creates a new user each call, so the second call in the adjust test acts as a manager in the same shop. `ItemFactory` defaults to a `pcs` unit with `allows_decimal = false`.

- [ ] **Step 2: Run** → FAIL. **Step 3: Implement.**
  - Item page: a stock figure (red when negative, amber when low), "Stock in" and "Adjust" buttons gated by permission, and a movement history table (date, type label, ± quantity with unit code, balance, who, reason/note), latest first, 25 per page.
  - The stock forms show the item, its current stock, and a unit toggle when an alternate unit exists.
  - Movement type labels: `opening` "Opening stock", `stock_in` "Stock in", `adjustment` "Adjustment".
  - Reason labels: `damaged` "Damaged", `lost` "Lost", `count_correction` "Count correction", `other` "Other".
  - Schedule `kada:stock-verify` daily in `routes/console.php`.
- [ ] **Step 4: Run** `php artisan test` → PASS.
- [ ] **Step 5: Commit** `git commit -m "feat: stock ledger with opening stock, stock in and adjustments"`

---

### Task 5: Serial numbers and warranty

**Files:**
- Create: migration `create_item_serials_table`, `app/Models/ItemSerial.php`, `app/Support/Stock/SerialRegistry.php`
- Modify: `StockInController`, `StockAdjustmentController`, `SaveItem` (opening stock), stock and item views, `resources/js/modules/serial-inputs.js` (new; adds one input row per unit as the quantity changes), `resources/js/app.js`
- Test: `tests/Feature/Stock/SerialNumbersTest.php`

**Interfaces:**
- Consumes: `StockLedger::record`, `Item::$track_serials`, `Business::hasFeature('serial_numbers'|'warranty')`.
- Produces:
  - `item_serials`: `id, business_id, item_id FK, serial string(64), status string(12) default 'in_stock', stock_movement_id nullable FK, timestamps`, unique `(business_id, item_id, serial)`.
  - `SerialRegistry::receive(Item $item, array $serials, StockMovement $movement): void` and `::writeOff(Item $item, array $serials, StockMovement $movement): void`. Both validate before writing and throw `ValidationException` on `serials`:
    - `receive` requires `count === quantity in units`, no blanks, no duplicates in the input, and none that already exist for the item.
    - `writeOff` only accepts serials of this item with status `in_stock`.
  - For a serial-tracked item, stock in, opening stock and adjustments require `serials[]`, and the quantity must be a whole number. Stock in and adjustments use the **base unit only** (the alternate unit is hidden). The ledger movement and serial writes happen in one transaction.
  - Item page: a list of serials with their status when `track_serials` is on. Warranty months are shown when the shop has `warranty`.

- [ ] **Step 1: Write the failing tests**

```php
beforeEach(function () {
    [$this->owner, $this->shop] = actingInBusiness('owner', Business::factory()->create(['settings' => ['features' => ['serial_numbers', 'warranty']]]));
    $this->phone = Item::factory()->create(['track_serials' => true, 'warranty_months' => 12]);
});
it('adds stock with one serial per unit', function () {
    $this->post("/items/{$this->phone->id}/stock-in", ['quantity' => '2', 'unit' => 'base', 'serials' => ['IMEI-1', 'IMEI-2']])->assertRedirect();
    expect($this->phone->fresh()->stock_qty_milli)->toBe(2000)
        ->and(ItemSerial::where('item_id', $this->phone->id)->pluck('serial')->all())->toBe(['IMEI-1', 'IMEI-2']);
});
it('rejects a serial count that does not match the quantity', function () {
    $this->post("/items/{$this->phone->id}/stock-in", ['quantity' => '2', 'unit' => 'base', 'serials' => ['IMEI-1']])->assertSessionHasErrors('serials');
    expect($this->phone->fresh()->stock_qty_milli)->toBe(0)->and(ItemSerial::count())->toBe(0);
});
it('rejects duplicate serials, in the form or already in stock', function () {
    $this->post("/items/{$this->phone->id}/stock-in", ['quantity' => '2', 'unit' => 'base', 'serials' => ['A', 'A']])->assertSessionHasErrors('serials');
    $this->post("/items/{$this->phone->id}/stock-in", ['quantity' => '1', 'unit' => 'base', 'serials' => ['A']]);
    $this->post("/items/{$this->phone->id}/stock-in", ['quantity' => '1', 'unit' => 'base', 'serials' => ['A']])->assertSessionHasErrors('serials');
    expect($this->phone->fresh()->stock_qty_milli)->toBe(1000);
});
it('writes off chosen serials on a removal adjustment', function () {
    $this->post("/items/{$this->phone->id}/stock-in", ['quantity' => '2', 'unit' => 'base', 'serials' => ['A', 'B']]);
    $this->post("/items/{$this->phone->id}/adjust", ['quantity' => '1', 'unit' => 'base', 'direction' => 'remove', 'reason' => 'damaged', 'serials' => ['B']])->assertRedirect();
    expect(ItemSerial::where('serial', 'B')->value('status'))->toBe('written_off')
        ->and($this->phone->fresh()->stock_qty_milli)->toBe(1000);
});
it('ignores track_serials for shops without the feature', function () {
    [, $plain] = actingInBusiness('owner'); $unit = Unit::create(['name' => 'Pieces', 'code' => 'pcs']);
    $this->post('/items', ['name' => 'Tap', 'unit_id' => $unit->id, 'gst_rate_bp' => 1800, 'track_serials' => '1']);
    expect(Item::where('name', 'Tap')->first()->track_serials)->toBeFalse();
});
```

- [ ] **Step 2: Run** → FAIL. **Step 3: Implement.** Serials are trimmed, then upper-cased before comparison and storage. **Step 4: Run** `php artisan test && npm run build` → PASS.
- [ ] **Step 5: Commit** `git commit -m "feat: serial numbers and warranty for electronics shops"`

---

### Task 6: Low stock

**Files:**
- Create: `app/Http/Controllers/Stock/LowStockController.php`, `resources/views/stock/low.blade.php`
- Modify: `config/navigation.php` (add Low stock after Items: `stock.low`, `heroicon-o-exclamation-triangle`, `stock.view`), `app/Http/Controllers/DashboardController.php`, `resources/views/dashboard.blade.php`, `app/Models/Item.php` (`scopeLowStock`)
- Test: `tests/Feature/Stock/LowStockTest.php`

**Interfaces:**
- Consumes: `Item::isLowStock()`, `reorder_level_milli` (Task 3).
- Produces:
  - `Item::scopeLowStock(Builder $q)`: active items where `reorder_level_milli` is not null and `stock_qty_milli <= reorder_level_milli`, ordered by how far below the reorder level they are, worst first.
  - Route `stock.low` GET `/stock/low` (`can:stock.view`). The list shows item, stock, reorder level and a "Stock in" button when the user can `stock.receive`.
  - Dashboard: for users who can `stock.view`, the "Low stock" card shows the real count and links to `stock.low`. The other three cards stay as they are.

- [ ] **Step 1: Write the failing tests**

```php
it('lists items at or below their reorder level', function () {
    actingInBusiness('store_staff');
    $low = Item::factory()->create(['name' => 'Low one', 'reorder_level_milli' => 5000]);
    DB::table('items')->where('id', $low->id)->update(['stock_qty_milli' => 5000]);
    Item::factory()->create(['name' => 'No level set']);
    $fine = Item::factory()->create(['name' => 'Plenty', 'reorder_level_milli' => 1000]);
    DB::table('items')->where('id', $fine->id)->update(['stock_qty_milli' => 9000]);
    $this->get('/stock/low')->assertOk()->assertSee('Low one')->assertDontSee('No level set')->assertDontSee('Plenty');
});
it('counts low stock on the dashboard', function () {
    actingInBusiness('owner');
    Item::factory()->count(2)->create(['reorder_level_milli' => 1000]);   // stock 0 ≤ 1
    $this->get('/')->assertSee(route('stock.low'))->assertSeeInOrder([__('Low stock'), '2']);
});
it('skips inactive items', function () {
    actingInBusiness('owner');
    Item::factory()->create(['name' => 'Discontinued', 'reorder_level_milli' => 1000, 'is_active' => false]);
    $this->get('/stock/low')->assertDontSee('Discontinued');
});
```

- [ ] **Step 2: Run** → FAIL. **Step 3: Implement.** **Step 4: Run** `php artisan test` → PASS. **Step 5: Commit** `git commit -m "feat: low stock list and dashboard count"`

---

### Task 7: Import items from a spreadsheet

**Files:**
- Create: `app/Actions/Catalogue/ImportItems.php`, `app/Http/Controllers/Catalogue/ItemImportController.php`, `resources/views/catalogue/items/import.blade.php`
- Modify: `routes/web.php`, `items/index.blade.php` (Import button)
- Test: `tests/Feature/Catalogue/ImportItemsTest.php`, fixture files under `tests/Fixtures/imports/`

**Interfaces:**
- Consumes: `SaveItem` rules and logic (reuse its validation rules; don't duplicate them), `StockLedger` for opening stock, `Money`, `Quantity`, `ApplyCatalogPreset` units.
- Produces:
  - `ImportItems::handle(string $path, User $by): ImportResult`, where `ImportResult` is a readonly class with `int $created` and `array<int, string> $errors` (keyed by row number, header = row 1).
  - Validation and import:
    - Every row is validated before anything is written. With any errors, nothing is written. Otherwise all rows go in one transaction.
    - Header (exact, case-insensitive, any order): `name,sku,barcode,category,unit,hsn_code,gst_rate,mrp,sale_price,trade_price,cost_price,opening_stock,reorder_level`. `name`, `unit` (a unit **code** in this shop) and `gst_rate` (percent, e.g. `18`, `0.25`) are required; the other columns may be empty or missing.
    - Unknown categories are created. SKUs or barcodes that repeat within the file or already exist give a row error.
    - Limits: 5,000 data rows and a 2 MB file. A UTF-8 BOM is stripped; CRLF and LF are both accepted.
  - Routes (`can:items.manage` **and** `can:prices.edit`): `items.import.create` GET `/items/import`, `items.import.store` POST, and `items.import.template` GET `/items/import/template.csv`, which returns the header plus two example rows (`PVC Elbow 1 inch` and `Gel pen blue`).
  - Error messages, exact:
    - `__('Row :row: :message')`
    - `__('unit ":code" is not set up in this shop')`
    - `__('SKU ":sku" appears more than once')`
    - `__('SKU ":sku" already exists')`
    - `__('the file has more than :max rows')`
    - `__('the header row must include :columns')`

- [ ] **Step 1: Write the failing tests**

```php
beforeEach(function () {
    [$this->owner] = actingInBusiness('owner');
    Unit::create(['name' => 'Pieces', 'code' => 'pcs']);
    Unit::create(['name' => 'Metre', 'code' => 'm', 'allows_decimal' => true]);
});
function csvUpload(string $contents): UploadedFile {
    return UploadedFile::fake()->createWithContent('items.csv', $contents);
}
it('imports items with prices, categories and opening stock', function () {
    $csv = "name,unit,gst_rate,sale_price,category,opening_stock\nPVC pipe,m,18,\"1,250.50\",Pipes,120.5\nElbow,pcs,18,45,Fittings,10\n";
    $this->post('/items/import', ['file' => csvUpload($csv)])->assertRedirect(route('items.index'))
        ->assertSessionHas('status', __(':count items imported.', ['count' => 2]));
    expect(Item::where('name', 'PVC pipe')->first()->stock_qty_milli)->toBe(120500)
        ->and(Item::where('name', 'PVC pipe')->first()->sale_price_paise)->toBe(125050)
        ->and(Category::pluck('name')->sort()->values()->all())->toBe(['Fittings', 'Pipes']);
});
it('imports nothing when one row is bad, and names the row', function () {                // Review Focus 5
    $rows = collect(range(1, 499))->map(fn ($i) => "Item {$i},pcs,18,10")->implode("\n");
    $csv = "name,unit,gst_rate,sale_price\n{$rows}\nBad one,mtr,18,10\n";
    $this->post('/items/import', ['file' => csvUpload($csv)])
        ->assertSessionHasErrors(['file' => __('Row :row: :message', ['row' => 501, 'message' => __('unit ":code" is not set up in this shop', ['code' => 'mtr'])])]);
    expect(Item::count())->toBe(0);
});
it('reads an Excel-saved file with BOM and CRLF', function () {                             // Review Focus 5
    $csv = "\xEF\xBB\xBFName,Unit,GST_Rate\r\nGel pen blue,pcs,18\r\n";
    $this->post('/items/import', ['file' => csvUpload($csv)])->assertRedirect(route('items.index'));
    expect(Item::first()->name)->toBe('Gel pen blue');
});
it('rejects duplicate SKUs in the file', function () {
    $csv = "name,unit,gst_rate,sku\nA,pcs,18,X1\nB,pcs,18,X1\n";
    $this->post('/items/import', ['file' => csvUpload($csv)])->assertSessionHasErrors('file');
    expect(Item::count())->toBe(0);
});
it('rejects a missing required column', function () {
    $this->post('/items/import', ['file' => csvUpload("name,unit\nA,pcs\n")])->assertSessionHasErrors('file');
});
it('is only for people who can set prices', function () {
    actingInBusiness('manager');
    $this->get('/items/import')->assertForbidden();
});
it('serves a template', fn () => $this->get('/items/import/template.csv')->assertOk()
    ->assertHeader('content-type', 'text/csv; charset=UTF-8')->assertSee('name,sku,barcode'));
```

- [ ] **Step 2: Run** → FAIL. **Step 3: Implement.**
  - Read the file with `SplFileObject` / `fgetcsv` and validate each row with the same rules as `SaveItemRequest`, via `Validator::make` per row, collecting the first message per row.
  - The page explains the columns in a table, links the template, and shows up to the first 50 row errors in a list plus a count of the rest.
- [ ] **Step 4: Run** `php artisan test` → PASS. **Step 5: Commit** `git commit -m "feat: import items from CSV"`

---

### Task 8: Shop settings

**Files:**
- Create: `config/states.php`, `app/Http/Controllers/SettingsController.php`, `app/Http/Requests/UpdateSettingsRequest.php`, `resources/views/settings/edit.blade.php`
- Modify: `routes/web.php` (replace the `settings.edit` placeholder), `app/Models/Business.php` (accent colour guard), delete `resources/views/placeholder.blade.php` if nothing else uses it
- Test: `tests/Feature/SettingsTest.php`

**Interfaces:**
- Consumes: `CurrentBusiness`, `Business::hasFeature`, the business-type registry.
- Produces:
  - `config('states')` maps GST state code to name. The codes are `01`–`24`, `26`, `27` and `29`–`38`, plus `97` "Other Territory". `32` is "Kerala".
  - Routes (`can:settings.manage`): `settings.edit` GET `/settings`, `settings.update` PUT `/settings`.
  - Fields: `name` required max 255, `gstin` nullable `regex:/^[0-9]{2}[A-Z0-9]{13}$/` (upper-cased first), `state_code` required `in:` config keys, `phone` nullable max 20, `address` nullable max 500, `accent_color` required `regex:/^#[0-9a-fA-F]{6}$/`, `features` array of `trade_price,serial_numbers,warranty`.
  - The rule tying GSTIN to state: when a GSTIN is given, its first 2 digits must equal `state_code`. Otherwise the error on `gstin` is `__('This GSTIN is for state :gst, but the shop\'s state is :state. Check both.', …)`, showing names from `config('states')`.
  - `Business` model guard: setting `accent_color` to anything other than `#rrggbb` throws `InvalidArgumentException` (an attribute mutator). The value is stored lower-cased.

- [ ] **Step 1: Write the failing tests**

```php
it('updates the shop profile and features', function () {
    [, $b] = actingInBusiness('owner');
    $this->put('/settings', ['name' => 'Malabar Pipes', 'gstin' => '32abcde1234f1z5', 'state_code' => '32', 'accent_color' => '#0F766E',
        'features' => ['trade_price']])->assertRedirect(route('settings.edit'));
    $b->refresh();
    expect($b->gstin)->toBe('32ABCDE1234F1Z5')->and($b->accent_color)->toBe('#0f766e')->and($b->hasFeature('trade_price'))->toBeTrue();
});
it('rejects a GSTIN from a different state', function () {
    actingInBusiness('owner');
    $this->put('/settings', ['name' => 'X', 'gstin' => '29ABCDE1234F1Z5', 'state_code' => '32', 'accent_color' => '#4f46e5'])
        ->assertSessionHasErrors('gstin');
});
it('refuses a bad accent colour even outside the form', function () {
    expect(fn () => Business::factory()->create(['accent_color' => 'red;x:y']))->toThrow(InvalidArgumentException::class);
});
it('is for owners only', function () {
    actingInBusiness('manager');
    $this->get('/settings')->assertForbidden();
});
it('ignores unknown feature keys', function () {
    [, $b] = actingInBusiness('owner');
    $this->put('/settings', ['name' => 'X', 'state_code' => '32', 'accent_color' => '#4f46e5', 'features' => ['free_money']])
        ->assertSessionHasErrors('features.0');
});
```

- [ ] **Step 2: Run** → FAIL. **Step 3: Implement.**
  - The page has three cards: "Shop details" (name, GSTIN, state select, phone, address), "Look" (colour picker with a live preview swatch, set via jQuery on input) and "Features" (three switches, each with a one-line explanation).
  - After saving, flash `__('Settings saved.')`.
- [ ] **Step 4: Run** `php artisan test && npm run build` → PASS.
- [ ] **Step 5: Check visually.** Run `php artisan migrate:fresh --seed`, then `php artisan kada:apply-catalog-presets`. As `owner@malabar-pipes-fittings.test`:
  1. Add an item with an alternate unit.
  2. Add stock in boxes.
  3. Adjust it.
  4. Set a reorder level and see it on Low stock and the dashboard.
  5. Import the template.
  6. Change the brand colour.

  As the cashier, confirm there are no cost figures, no Units, Categories or Import buttons, and no stock buttons. Check pages at 1280px and 390px in light and dark mode.
- [ ] **Step 6: Commit** `git commit -m "feat: shop settings with GSTIN and state check"`

---

## After this plan

Plan 3 (Counter billing) uses: `Item` prices, `gst_rate_bp`, `hsn_code`, units and alternate units, `StockLedger::record` with a new `Sale` movement type and the invoice as `reference`, `SerialRegistry` (add `sell()`), `Business::state_code` (now consistent with GSTIN), and `Item::needsPrice()` (an unpriced item can't be billed).
