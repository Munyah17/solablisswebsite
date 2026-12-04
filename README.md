# Solabliss — Renewable Energy Web Platform

Full webapp for Solabliss, an engineering company specialising in renewable energy consulting, contracting, tendering, sizing, design, installation and upgrades of domestic, commercial and industrial solar systems.

## Stack

- **Backend:** PHP 7.4+ / 8.x with PDO MySQL
- **Auth:** HMAC-signed bearer tokens, bcrypt password hashing, PHP session fallback
- **Frontend:** Vanilla JS + Tailwind (CDN), public site + admin panel + client portal
- **Estimator:** rule-based sizing engine (`estimator.php`) — energy audit → inverter/battery/array sizing → priced BOM with explainable rationale

## Features

### Public
- Services, **personalised solutions** + lead capture (name, phone, email, address, need)
- **Projects page** (`/projects.html`): towns/cities → sites → detail (what client had, needed, installed, cost, date)
- **Energy audit & sizing wizard** → instant engineered estimate with full BOM
- **AI estimator** — natural-language load detection, sizing and pricing
- **WhatsApp sending** via `wa.me`, client portal (own quotes & invoices)
- Visitor analytics tracking (page views + session-tagged hits)

### Admin (`/admin.html`)
- **Dashboard, visitor analytics** (views, uniques, daily chart, top pages/referrers)
- **Lead generation** — captured from lead form, sizing audits and contact form; pipeline statuses, CSV export
- **Newsletter blast** — compose + audience selection, logged with recipient list (plug in SMTP for real delivery)
- **SMS alerts** — single + blast-to-leads; queues until `sms_gateway_url`/`sms_gateway_key` configured in Settings → Integrations
- **Quotations & invoices** — statuses, convert quote→invoice, payments, **printable PDF documents**
- **Job reports** — printable completion report per site (before/need/scope/equipment/commercials + sign-off)
- **Job assessments** — site survey records (roof, shading, phase, findings, recommendation) + printable report
- **Financial & job records** — totals, monthly revenue/job value, pipeline, CSV export
- **Net metering** — import/export kWh readings with net value, CSV export
- **Future Energy** — admin-role-only vision board (energy sharing, community energy banks, micro-grids, energy exports, efficiency) behind a `future_features` flag
- User management, appliance load DB, messages, settings & pricing engine

## Run

Deploy to any PHP/MySQL host (cPanel/Apache recommended), create the MySQL database in cPanel, import `solabliss_import.sql` in phpMyAdmin, then configure `config.php`.

- Public site: `/index.html`
- Admin panel: `/admin.html`
- Client portal: `/portal.html`

**Admin login:** `admin@solablisszimbabwe.co.zw` / `admin123` (change after first login)

## Env / config

- `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` — MySQL credentials in `config.php`
- `JWT_SECRET` — token signing secret (set via environment variable, or auto-generated and stored in `img/uploads/.jwt_secret`)
- `SITE_URL` — public site URL
- `UPLOAD_DIR` — image upload directory

Database schema + seed: `solabliss_import.sql` (import via phpMyAdmin).
