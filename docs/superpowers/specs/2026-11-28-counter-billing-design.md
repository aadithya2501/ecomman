# Kada — Counter Billing & Stock Software for Indian Retail Shops

*Working name "Kada" (Malayalam for "shop"); rename freely.*

## Intent

A ready-to-use, subscription software product sold to small and mid-sized retail
shops in Kerala (then the rest of India): stationery, plumbing, electrical,
hardware and electronics stores. A new shop signs up, picks its business type,
and is billing at the counter the same day. The owner sells it to many shops,
so onboarding a new shop and switching between shops (demos, support) must be
fast.

## Goals

- Counter billing (POS) that is fast with a keyboard, with thousands of items,
  many without barcodes.
- Stock: items, units, purchases from suppliers, low-stock alerts.
- Staff with role-based permissions per shop.
- GST-compliant invoices.
- Credit customers (khata/udhaar) with balances.
- Owner can see sales and stock from their phone.
- Billing keeps working when internet drops, and syncs when it returns.
- Premium-looking admin panel with light/dark theme switching.
- One codebase serves every shop (multi-tenant); a business-type preset
  configures each shop.

## Non-goals (for now)

- Online orders / online storefront. **Planned later**; the item and stock data
  must not need a rebuild to support it.
- Accounting (ledgers, balance sheets); export to Tally is a later add-on.
- Native mobile apps.
- Multiple branches per shop (data model keeps it possible; no UI in v1).

## Anti-goals (failure even if it works)

- One shop ever seeing another shop's data.
- A cashier able to see profit, change prices or delete bills.
- Billing blocked because the internet is down.
- Gaps or duplicates in invoice numbers.
- Generic, cheap-looking UI.

## Constraints

- Stack (owner's decision): **Laravel, jQuery, MySQL, Tailwind CSS**.
- Runs in a browser on the counter PC (web app). Mobile-friendly for owners.
- Language: English first; Malayalam UI later (all copy goes through Laravel
  translation helpers from day one).
- Money stored as integer paise; quantities as integer **thousandths of the base unit**
  ("milli-units": 2.5 m = 2500), shown with up to 3 decimals. Integers avoid float
  rounding in PHP, which has no bcmath here. *(Amended 2026-11-28; was decimal(12,3).)*
- GST rates are data per item, not hard-coded (slabs have changed before).
  Intra-state sale → CGST + SGST; inter-state → IGST, decided by the shop's
  state code vs the customer's (Kerala = 32).
- Invoice numbers sequential per financial year (April–March), e.g.
  `INV/2026-27/0001`. Each counter device gets its own series so offline
  bills can be numbered without the server.

## Approaches considered

1. **Web app with offline billing fallback — chosen.** Nothing to install,
   instant updates, owner phone access, easy subscription sales, online
   orders can be added on the same data. Cost: offline billing needs extra
   work (browser-side storage + sync).
2. Windows desktop app (Tally/Marg style). Fully offline and fast, but
   per-shop installs, painful updates, piracy, no phone access, and online
   orders are hard to bolt on.
3. Android app (Vyapar style). Cheap hardware, but slow for keyboard billing
   with thousands of items at a busy counter; better as an owner companion.

## Decisions

**Tenancy.** Single MySQL database; every shop-owned table has `business_id`,
enforced by a model trait with a global scope. A user can belong to several
businesses (pivot) and switches between them from the top bar. A platform
super-admin can enter any business (demo/support) and onboard a new shop in a
couple of minutes.

**Business-type presets.** A config registry defines each type: stationery,
plumbing, electrical, electronics, general. A preset sets default units,
categories, and feature flags (e.g. `serial_numbers` for electronics,
`trade_price` for plumbing/electrical). Applied when the business is created;
the shop can change settings after.

**Roles (per business).**

| Role | Can do |
|---|---|
| Owner | Everything, incl. profit reports, price changes, deleting bills, staff |
| Manager | Purchases, stock edits, reports without profit; no staff management |
| Cashier | Create bills and take payments; discount up to a limit; nothing else |
| Store staff | Receive stock, view stock; no billing |

Permissions are fine-grained strings; roles are default bundles a shop owner
can't break (a business always has at least one active owner).

**Look and feel.** Sidebar + top bar admin layout, Inter font, generous
spacing, soft shadows, rounded cards. Light / dark / system theme per user,
applied before first paint (no flash). Each business can set an accent colour,
so a demo of one shop looks branded and switching shops is visually obvious.

## Roadmap (one implementation plan each)

1. **Foundation** — app scaffold, businesses + type presets, tenancy, login,
   roles & permissions, business switcher, admin panel shell with themes,
   staff management, platform admin onboarding.
2. **Catalogue & stock** — units (incl. alternate units: box ↔ piece),
   categories, items (SKU, barcode, HSN, GST rate, MRP, retail and trade
   price, cost), serial numbers, opening stock, stock movements ledger,
   low-stock alerts, CSV import.
3. **Counter billing** — POS screen (keyboard-first search, quantity, unit,
   price tier, discount within role limit), payments (cash, UPI, card,
   credit, split), GST tax calculation, invoice numbering, A4 + 80mm thermal
   print, returns / credit notes.
4. **Customers, credit & suppliers** — customer khata balances, receive
   payments, statements; suppliers, purchase entries updating stock and cost.
5. **Offline billing** — service worker, cached catalogue in IndexedDB,
   device-series invoice numbers, sync queue with conflict handling.
6. **Reports & owner phone view** — sales, GST summary (GSTR-1 ready
   export), stock value, profit (owner only), mobile dashboard.
7. **Subscriptions** — plans (Free / Starter / Growth / Pro in INR), plan
   limits, trial, Razorpay billing.

Later: online orders, Malayalam UI, Tally export, multi-branch.

## Catalogue & stock (Plan 2) decisions

*Added 2026-11-28. Items marked (call) were decided by Claude; correct them freely.*

- **Units** belong to a shop, each with a short code (`pcs`, `m`, `box`) and whether
  it allows decimals (metre, feet, kg: yes; pieces, box, set: no). Seeded from
  the business-type preset; existing shops are backfilled.
- **Categories** are a flat list per shop (no sub-categories). (call)
- **Items:** name, SKU (auto `ITM-00001` when left blank), optional barcode,
  HSN code (4, 6 or 8 digits), GST rate, MRP, sale (retail) price, trade price
  (only when the shop has `trade_price`), cost price, reorder level, active flag.
  SKU and barcode are unique within a shop, not across shops.
- **One alternate unit per item** with a conversion, e.g. 1 box = 10 pcs. Stock is
  always held in the base unit. (call)
- **GST rates offered:** 0%, 0.25%, 3%, 5%, 18%, 40% — the slabs after the
  September 2025 GST reform — kept in config so they can change without code.
  Stored as basis points (18% = 1800).
- **Who sees and changes prices:** only `prices.edit` (Owner) sets or changes MRP,
  sale and trade prices. Managers can create items, but those items are
  saved without prices and flagged "Price needed" until the owner sets them;
  price fields a manager submits are ignored. Cost price is visible to anyone
  with `purchases.manage` or `reports.profit` (Manager, Owner) and never to
  cashiers or store staff. (call)
- **Stock is a ledger.** Every change is a movement (opening, stock in,
  adjustment; sales and purchases arrive in later plans) recording quantity,
  balance after, who and why. The item keeps a running `stock_qty` updated in
  the same transaction under a row lock; a command verifies the two agree.
- **Negative stock is allowed** and shown in red: blocking a sale at a busy
  counter because the purchase wasn't entered yet is worse. (call)
- **Stock in** (store staff and up) adds stock with a note, until supplier
  purchases arrive in Plan 4. **Adjustments** (Manager, Owner) need a reason:
  damaged, lost, count correction, other.
- **Serial numbers** (shops with `serial_numbers`): an item can be marked
  serial-tracked; every unit added must come with a unique serial, and removing
  stock means choosing which serials. Warranty months per item when the shop
  has `warranty`.
- **Low stock:** stock at or below the reorder level. A Low stock page, and a
  real count on the dashboard card.
- **Spreadsheet import:** CSV (Excel "Save as CSV" works), up to 5,000 rows.
  Every row is checked first; if any row is wrong nothing is imported and the
  errors list row numbers. Creates new items only.
- **Shop settings page** (Owner): name, GSTIN, state, phone, address, brand
  colour, and feature switches. A GSTIN's first two digits must match the
  shop's state code, because GST billing depends on it.

## Validation, deleting and appearance (added 2026-11-28)

*Asked for by the owner: "proper validations (jQuery), CRUD operations, soft
deletes, and theme colours beyond dark and light". The owner said to go ahead
without further questions; the details below are Claude's calls.*

- **Browser validation:** every form is checked in the browser with the jQuery
  Validation plugin before it is sent: required fields, lengths, emails, and
  shop-specific formats (Indian prices, quantities with or without decimals
  depending on the unit, HSN, GSTIN, colour). Messages come from
  `lang/en.json`. The server keeps all its checks and stays the authority.
- **Soft deletes:** items, units, categories and shops (platform admin) are
  soft-deleted and can be restored from a "Deleted" view. Their SKU, barcode,
  unit code, category name or shop slug stays reserved while deleted, so
  restoring never clashes. Units and categories can't be deleted while any
  item (deleted or not) uses them. Stock history is never deleted.
- **Staff:** owners can remove someone from the shop (kept as "removed",
  restorable) as well as switch them off. The last active owner can't be
  removed. Adding a removed person again restores them.
- **Platform admin** can edit a shop's details (name, GSTIN, state, phone,
  address, colour, features).
- **Appearance:** besides light / dark / match device, each person picks a
  colour palette for backgrounds and text: Classic (neutral grey), Slate
  (cool), Sand (warm), Ocean (blue-tinted) and High contrast (stronger text
  and borders). Each works in light and dark. Saved per person, applied by
  the server before the page paints. The shop's brand colour still applies on top.

## Desktop-app layout, pop-ups and DataTables (added 2026-11-28)

*Asked for by the owner: "make the CRUD operations add/edit/delete all in
modals and load tables in DataTables… make the pages feel like a desktop app,
avoid scrolling if you can". The owner approved the design below.*

- **App shell:** on screens `lg` and up the window never scrolls. Sidebar and
  top bar are fixed; the page area fills the rest; long pages scroll inside
  that area; list pages fill it with a table whose header row and footer stay
  put while only the rows scroll. Phones keep normal page scrolling.
- **DataTables (jquery `datatables.net` 2.1.8):** items, low stock, staff,
  units, categories, platform shops and stock history. Rows come from the
  server 50 at a time (search, sort, paging, filters done in SQL, always inside
  the current shop). Cells are rendered and escaped on the server, so
  permission rules (no cost for cashiers) stay on the server.
- **Pop-ups:** add / edit / delete / restore / stock in / adjust / import open
  over the page and save without a reload, then refresh the table in place and
  show a toast. Validation errors appear inside the pop-up. The item form opens
  as a wide panel from the right; everything else is a centred pop-up. Deletes
  confirm in a small pop-up. Every action still works as a normal page when
  JavaScript is off (same URLs).
- **Keyboard:** `/` search, `N` add, `Esc` close, `Enter` save.
- Item detail and Settings stay pages.

## Left to the builder

Visual details within the stated look, internal file layout, which Laravel
packages to use where the plan doesn't name one, and exact copy (via
translation files).
