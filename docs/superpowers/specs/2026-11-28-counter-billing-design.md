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
- Money stored as integer paise; quantities as decimal(12,3) (metres, kg).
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

## Left to the builder

Visual details within the stated look, internal file layout, which Laravel
packages to use where the plan doesn't name one, and exact copy (via
translation files).
