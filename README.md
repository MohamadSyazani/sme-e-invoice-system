# SME E-Invoice System (Group K07)

An AI-assisted Point-of-Sale (POS), Hardware Inventory, Financial Ledger, ESG Analytics, and Local LHDN MyInvois-compliant E-Invoicing web application engineered specifically for Malaysian hardware retail SMEs.

**Course:** BITU 3923 Workshop II (BITS) — Universiti Teknikal Malaysia Melaka (UTeM)  
**Theme:** Track 2 — SME 4.0 & Green Transition  
**Target Completion:** December 2026

---

## System Highlights Across 5 Modules

1. **Module 1 — User Access, Security Hardening, Audit & Supplier E-Invoice Config:**
   - Session auth (`AuthController`) with `ACTIVE`/`INACTIVE` gating, rate-limited login (`throttle:10,1` on `POST /login`), and `failed_login_attempts` logging (`UNKNOWN_USERNAME`, `WRONG_PASSWORD`, `INACTIVE_ACCOUNT`) with a 5-attempt / 60-second login lockout countdown.
   - Forced first-login and Owner-reset password change (`must_change_password` + `EnsurePasswordIsChanged`), mid-session deactivation kickout (`EnsureUserIsActive`), self-service `/profile` page (`ProfileController`), and Owner-gated `OwnerAccess` RBAC.
   - Owner Staff CRUD (`StaffController`) with smart delete (permanent delete when 0 linked `orders` and 0 linked `shop_expenses`; LHDN/financial audit retention block directing the Owner to Deactivate otherwise), dual-tab Security Audit Report (`user_login_logs` and `failed_login_attempts`) with parsed Browser/OS and CSV formula-injection escaping, and Supplier Tax Profile management (`SupplierProfileController`: `TIN`, `BRN`, `SST`, `MSIC 47520`, RM 100 auto-e-invoice threshold, and MyInvois validation simulator toggles).
2. **Module 2 — Hardware Product Inventory, Cashier Catalog & Gemini Vision Scanner:**
   - Dual-pricing (*Cost vs. Retail >= Cost* with +8% floor lock), *Pecah Pukal* bulk-to-base conversion (`pallet` -> `bag`), GRN stock-in restock, low-stock threshold alerts, soft archiving/restoration, and Inventory Valuation & Tax Report (`GET /products/report`).
   - **Cashier Read-Only Product Catalog (`GET /products`):** Selects non-cost columns only, hiding supplier cost, +8% floor/margin columns, and Owner action buttons.
   - **AI Photo Inventory Scanner (`POST /products/scan`):** Upload a hardware photo and Google Gemini Vision (`gemini-2.5-flash`) extracts `name`, `category`, `sku`, and `unit_type`, protected by `throttle:10,1` and an `is_hardware` guardrail that rejects non-hardware images.
   - **3-Tier Product Image Fallback:** Local uploaded/imported image (`storage/app/public/`) -> optional stock-image search/import (Openverse, Pixabay, Pexels) -> category SVG fallback (`public/images/categories/*.svg`).
3. **Module 3 — Customer Tax Directory, Loyalty Rewards & Self-Service Portal:**
   - Default `Walk-In Customer` (`ID=1`, `EI00000000010`), `MalaysianTaxIdValidator` (`TIN`, `BRN`, `NRIC`, `PASSPORT`, `ARMY`), contractor *Hutang* credit limit tracking & repayment, and **Contractor Loyalty Program** (1 point per RM 10 spent; redeem `100 pts = RM 10.00` at POS).
   - **Public Self-Service E-Invoice Portal (`/claim/{token}`):** Walk-in buyers scan their receipt QR/link to submit buyer TIN/BRN/address details for staff approval into an individual validated E-Invoice.
4. **Module 4 — Smart AI POS, Local LHDN MyInvois Simulator & Outbound Telegram PDF:**
   - **POS Smart AI Direct Order Parser (`POST /pos/parse-ai-order`):** Cashiers paste Malay, English, or WhatsApp material/item lists and Groq (`openai/gpt-oss-20b` via `AiOrderParserService`) maps explicit requests into active catalog cart items (`BASE`/`BULK`), displaying matched and unavailable/out-of-stock items in `#aiAssistantResultModal`.
   - **Local MyInvois Simulator (`MyInvoisGatewayInterface` + `MockMyInvoisService`):** 100% self-contained Laravel simulator supporting `DRAFT` -> `VALID`/`INVALID` validation, strict **72-hour cancellation lock**, **Credit (`02`), Debit (`03`), and Refund (`04`) Notes**, **UBL 2.1 JSON/XML export**, inline SVG QR codes (`chillerlan/php-qrcode`), public `/verify/{uuid}` QR page, and unpriced Lorry Delivery Order (DO) toggle.
   - **Outbound-Only Telegram PDF Dispatch (`TelegramDispatchService`):** Sends finalized PDF e-invoices (`sendDocument`) automatically on `POST /pos/checkout` and via manual resend on `POST /orders/{id}/send-telegram`, skipping `DRAFT` and `INVALID` orders.
5. **Module 5 — LHDN-Accurate Financial P&L, Chart.js Analytics & Track 2 Green ESG:**
   - Full Operating Expense CRUD (`ExpenseController` on `shop_expenses`: create, edit, delete) and period-filtered P&L (`FinancialReportService`) excluding `CANCELLED`/`INVALID`/`DRAFT` orders, separating collected SST tax from Net Revenue, and applying Credit/Debit/Refund notes.
   - Interactive **Chart.js 4.4 (MIT CDN)** graphs for **6-Month Revenue vs. COGS vs. OpEx** and **Top-Selling Hardware Categories**, LHDN compliance breakdown & CSV accounting ledger export, Monthly Consolidated E-Invoice Batcher (`EI00000000010` / Class `004` with 7-day deadline banner), and the **Track 2 Paperless & Green ESG Impact** widget (`config/esg.php` + `EsgMetricsService`).

---

## Team & Module Allocation (UTeM Rubric)

| Module | Module Name & Core Scope | Primary Actors | Assigned Member |
| :--- | :--- | :--- | :--- |
| **Module 1** | **User, Auth, Audit & Supplier Config** | Owner & Cashier (Login); Owner Only (Staff, Audit & Supplier Settings) | **Mohamad Syazani Bin Sarman** (`B032410621`) |
| **Module 2** | **Hardware Product, GRN & AI Vision Scanner** | Owner (Full CRUD & Valuation Report); Cashier (POS catalog read-only) | **Nur Farzanah Najwa Binti Sopian** (`B032510633`) |
| **Module 3** | **Customers, Tax Validation, Loyalty & Self-Service Portal** | Cashier & Owner (Directory & Claim Review); Owner (Repay, Archive, Compliance Report) | **Nurul Nabila Huda Binti Mohd Kholaluddin** (`B032510774`) |
| **Module 4** | **AI POS, Local MyInvois Simulator, UBL/QR & Telegram** | Cashier & Owner | **Muhammad Adib Bin Mohd Nazli** (`B032520034`) |
| **Module 5** | **Expenses CRUD, LHDN P&L, Chart.js, Consolidation & Green ESG** | Owner Only | **Muhammad Adib Bin Mohd Nazli** (`B032520034`) |

---

## Technology Stack

- **Backend:** PHP 8.3+, Laravel 13 (`^13.17`, MVC + `app/Contracts/` + `app/Services/`)
- **Frontend:** Laravel Blade, Bootstrap 5.3 & Bootstrap Icons 1.11 (CDN), Chart.js 4.4 (MIT CDN), Vanilla JS
- **Database:** Shared Aiven Cloud MySQL (`database/migrations/` guarded & additive); SQLite `:memory:` for automated PHPUnit tests (`phpunit.xml`)
- **PDF & QR:** `barryvdh/laravel-dompdf` (`^3.1`), `chillerlan/php-qrcode` (`^6.0`)
- **External APIs:** Groq Chat Completions (`openai/gpt-oss-20b`), Google Gemini Vision REST (`gemini-2.5-flash`), Telegram Bot API (outbound `sendDocument`)

---

## Local Setup & Running Locally

### Prerequisites
- PHP 8.3+ (with `pdo_mysql`, `pdo_sqlite`, `gd`, `mbstring`, `openssl`, `curl`, `xml`)
- Composer 2.x
- Node.js 20+ & npm (**optional** — frontend assets load Bootstrap 5.3, Bootstrap Icons 1.11, and Chart.js 4.4 via CDN; only required if compiling custom Vite assets)

### Step 1: Clone & Install Dependencies
```powershell
git clone https://github.com/MohamadSyazani/sme-e-invoice-system.git
cd sme-e-invoice-system
composer install
```
*(Optional — only if building custom Vite assets)*:
```powershell
npm install
npm run build
```

### Step 2: Configure Environment
```powershell
copy .env.example .env
php artisan key:generate
```
Update `.env` with your Aiven Cloud MySQL connection (including SSL CA path if required) and optional API keys:
- `GROQ_API_KEY` (for POS AI direct order parser)
- `GEMINI_API_KEY` (for Inventory Vision photo scanner)
- `TELEGRAM_BOT_TOKEN` & `TELEGRAM_CHAT_ID` (for outbound Telegram PDF e-invoice dispatch)

### Step 3: Verify & Run Additive Migrations, Seeders & Links
```powershell
php artisan migrate:status
php artisan migrate
php artisan db:seed
php artisan storage:link
php artisan optimize:clear
```
> **Shared Database Warning:** Never run `migrate:fresh`, `migrate:reset`, or `db:wipe` against the shared Aiven Cloud MySQL database.

### Step 4: Start the Application
```powershell
php artisan serve
```
Visit `http://127.0.0.1:8000`.

### Step 5: Run Automated Tests & Code Style Check
PHPUnit runs strictly against ephemeral SQLite `:memory:` (configured in `phpunit.xml`, with `TELEGRAM_BOT_TOKEN` and `TELEGRAM_CHAT_ID` muted) so tests never touch Aiven Cloud MySQL:
```powershell
php artisan test
vendor/bin/pint --test
```
