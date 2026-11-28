# Kada

Billing, stock and staff software for small retail shops in India: stationery,
plumbing, electrical and electronics stores. One installation serves many shops.

- **Items and stock:** units, categories, GST rates, prices, stock history, low-stock alerts, CSV import, serial numbers
- **Staff:** Owner, Manager, Cashier and Store staff roles, set per shop
- **Platform admin:** add shops, edit them, open any shop, delete and restore
- **Look:** light, dark and auto modes, five colour palettes, and a brand colour per shop

Counter billing and GST invoices come next. The plan is in `docs/superpowers/specs/`.

---

## Run it on your computer

You need three free tools. Install them once.

| Tool | Version | Windows / Mac | Linux |
|---|---|---|---|
| PHP | 8.3 or newer | [Laravel Herd](https://herd.laravel.com) installs PHP and Composer together | `sudo apt install php8.3-cli php8.3-sqlite3 php8.3-mbstring php8.3-xml php8.3-curl php8.3-intl unzip` |
| Composer | 2.x | included with Herd | [getcomposer.org/download](https://getcomposer.org/download/) |
| Node.js | 20 or newer | [nodejs.org](https://nodejs.org) (LTS) | [nodejs.org](https://nodejs.org) |

Also install **Git** ([git-scm.com](https://git-scm.com)) if you don't have it.

To check they're installed, open a terminal (on Windows, *PowerShell*; on a Mac, *Terminal*) and run:

```bash
php -v
```

```bash
composer -V
```

```bash
node -v
```

Each should print a version number. If one says "not found", install that tool, then close and reopen the terminal.

### 1. Get the code

```bash
git clone https://github.com/aadithya2501/ecomman kada
```

```bash
cd kada
```

### 2. Set it up (one command, takes a few minutes the first time)

```bash
composer run setup
```

This installs the PHP and JavaScript packages, creates the `.env` settings file and
a local SQLite database, loads three demo shops, and builds the CSS and JavaScript.

### 3. Start it

```bash
php artisan serve
```

Open **http://localhost:8000** in your browser. Leave the terminal open while you use it;
press `Ctrl+C` in it to stop.

### 4. Sign in

Every demo account's password is `password`. They exist only on your computer.

| Who | Email | What you'll see |
|---|---|---|
| Platform admin | `admin@kada.test` | All shops: add, edit, open, delete |
| Shop owner | `owner@malabar-pipes-fittings.test` | Everything in a plumbing shop |
| Cashier | `cashier@malabar-pipes-fittings.test` | Limited view: no cost prices, no settings |

The other demo shops are `kochi-stationers` and `thrissur-electronics`. Use the same
pattern (`owner@…test`, `cashier@…test`).

The demo shops start with no items. To load some quickly, go to **Items → Import →
Download template**, then import that file.

---

## Everyday commands

| To… | Run |
|---|---|
| Start the app | `php artisan serve` |
| Start it and rebuild CSS/JS automatically as you edit | `composer run dev` |
| Run the automated tests | `php artisan test` |
| Reset everything to fresh demo data | `php artisan migrate:fresh --seed` |
| Make your own platform admin | `php artisan kada:make-super-admin you@example.com` |
| Rebuild CSS/JS after changing them | `npm run build` |

## If something goes wrong

- **`composer` or `php` not found:** the tool isn't installed, or the terminal was opened before installing. Reopen the terminal.
- **"could not find driver" or SQLite errors:** your PHP is missing the SQLite extension. Herd includes it; on Linux install `php8.3-sqlite3`.
- **The page has no styling:** run `npm run build`.
- **Port 8000 is busy:** run `php artisan serve --port=8080` and open http://localhost:8080.
- **Setup stopped halfway:** run `composer run setup` again. It picks up where it left off.

## Running it on a live server

Use MySQL 8 instead of SQLite. In `.env`, set `DB_CONNECTION=mysql` and fill in
`DB_HOST`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD`. Also set `APP_ENV=production`,
`APP_DEBUG=false` and `APP_URL`. Then run `php artisan migrate --force` and
`php artisan kada:make-super-admin you@example.com`. Demo shops are never created on a
production server.
