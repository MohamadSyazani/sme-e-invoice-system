# SME E-Invoice System (Group K07)

An AI-powered Point-of-Sale (POS), Hardware Inventory, Financial Ledger, ESG Analytics, and Local LHDN MyInvois-compliant E-Invoicing web application engineered specifically for Malaysian hardware retail SMEs.

**Course:** BITU 3923 Workshop II (BITS) — Universiti Teknikal Malaysia Melaka (UTeM)  
**Theme:** Track 2 — SME 4.0 & Green Transition  
**Target Completion:** November 16, 2026

---

## System Highlights Across 5 Modules

1. **Module 1 — User Access, Audit & Supplier E-Invoice Config:**
   - Session auth with `ACTIVE`/`INACTIVE` gating, rate-limited login (`throttle:10,1`), automated `user_login_logs` IP/timestamp audit trail, and Owner-gated `OwnerAccess` RBAC.
   - Owner Staff CRUD (with safe soft-deactivation), Security Audit CSV/HTML report, and Supplier Tax Profile management (`TIN`, `BRN`, `SST`, `MSIC 47520`, RM 100 auto-e-invoice threshold, and MyInvois validation simulator toggles).
2. **Module 2 — Hardware Product Inventory & Gemini Vision Scanner:**
   - Dual-pricing (*Cost vs. Retail >= Cost*), *Pecah Pukal* bulk-to-base conversion (`pallet` -> `bag`), GRN stock-in with auto-repricing, low-stock threshold alerts, soft archiving/restoration, and Inventory Valuation & Tax Report.
   - **AI Photo Inventory Scanner:** Upload a hardware photo and Google Gemini Vision (`gemini-2.5-flash`) extracts `name`, `category`, `sku`, and `unit_type`.
3. **Module 3 — Customer Tax Directory, Loyalty Rewards & Self-Service Portal:**
   - Default `Walk-In Customer` (`ID=1`, `EI00000000010`), `MalaysianTaxIdValidator` (`TIN`, `BRN`, `NRIC`, `PASSPORT`, `ARMY`), contractor *Hutang* credit limit tracking, and **Contractor Loyalty Program** (1 point per RM 10 spent; redeem `100 pts = RM 10.00` at POS).
   - **Public Self-Service E-Invoice Portal (`/claim/{token}`):** Walk-in buyers scan their receipt QR/link to submit buyer TIN/BRN/address details for staff approval into an individual validated E-Invoice.
4. **Module 4 — Conversational AI POS & Local LHDN MyInvois Simulator:**
   - **Direct Order Parser & AI Project Estimator (`POST /pos/parse-ai-order`):** Cashiers paste contractor WhatsApp/Telegram messages in BM/EN or switch to **AI Project Estimator** mode to describe a repair/renovation job and receive a catalog-matched bill of materials (`project_summary` + bundle items via Groq `openai/gpt-oss-20b`).
   - **Local MyInvois Simulator (`MyInvoisGatewayInterface` + `MockMyInvoisService`):** 100% self-contained Laravel simulator supporting `DRAFT` -> `VALID`/`INVALID` validation, strict **72-hour cancellation lock**, **Credit (`02`), Debit (`03`), and Refund (`04`) Notes**, **UBL 2.1 JSON/XML export**, inline SVG QR codes (`chillerlan/php-qrcode`), public `/verify/{uuid}` QR page, Lorry Delivery Order (unpriced DO) toggle, and instant PDF dispatch via Telegram.
5. **Module 5 — LHDN-Accurate Financial P&L, Chart.js Analytics & Track 2 Green ESG:**
   - Full Operating Expense CRUD (`ExpenseController`: create, edit, delete) and period-filtered P&L (`FinancialReportService`) excluding `CANCELLED`/`INVALID`/`DRAFT` orders, separating collected SST tax from Net Revenue, and applying Credit/Debit/Refund notes.
   - Interactive **Chart.js 4.4 (MIT CDN)** graphs for **6-Month Revenue vs. COGS vs. OpEx** and **Top-Selling Hardware Categories**, Groq Predictive Restock Insights, Monthly Consolidated E-Invoice Batcher (`EI00000000010` / Class `004`), and the **Track 2 Paperless & Green ESG Impact** widget (`config/esg.php` + `EsgMetricsService`).

---

## Team & Module Allocation (UTeM Rubric)

| Module | Module Name & Core Scope | Primary Actors | Assigned Member |
| :--- | :--- | :--- | :--- |
| **Module 1** | **User, Auth, Audit & Supplier Config** | Owner & Cashier (Login); Owner Only (Staff, Audit & Supplier Settings) | **Mohamad Syazani Bin Sarman** (`B032410621`) |
| **Module 2** | **Hardware Product, GRN & AI Vision Scanner** | Owner (Full CRUD & Valuation Report); Cashier (POS catalog read-only) | **Nur Farzanah Najwa Binti Sopian** (`B032510633`) |
| **Module 3** | **Customers, Tax Validation, Loyalty & Self-Service Portal** | Cashier & Owner (Directory & Claim Review); Owner (Repay, Archive, Compliance Report) | **Nurul Nabila Huda Binti Mohd Kholaluddin** (`B032510774`) |
| **Module 4** | **AI POS, Estimator, Local MyInvois Simulator, UBL/QR & Telegram** | Cashier & Owner | **Muhammad Adib Bin Mohd Nazli** (`B032520034`) |
| **Module 5** | **Expenses CRUD, LHDN P&L, Chart.js, Consolidation & Green ESG** | Owner Only | **Muhammad Adib Bin Mohd Nazli** (`B032520034`) |

---

## Technology Stack

- **Backend:** PHP 8.3+, Laravel 13 (`^13.17`, MVC + `app/Contracts/` + `app/Services/`)
- **Frontend:** Laravel Blade, Bootstrap 5.3 & Bootstrap Icons 1.11 (CDN), Chart.js 4.4 (MIT CDN), Vanilla JS
- **Database:** Shared Aiven Cloud MySQL (`database/migrations/` guarded & additive); SQLite `:memory:` for automated PHPUnit tests (`phpunit.xml`)
- **PDF & QR:** `barryvdh/laravel-dompdf` (`^3.1`), `chillerlan/php-qrcode` (`^6.0`)
- **External APIs:** Groq Chat Completions (`openai/gpt-oss-20b`), Google Gemini Vision REST (`gemini-2.5-flash`), Telegram Bot API (`sendDocument`)

---

## Local Setup & Running Locally

### Prerequisites
- PHP 8.3+ (with `pdo_mysql`, `pdo_sqlite`, `gd`, `mbstring`, `openssl`, `curl`, `xml`)
- Composer 2.x
- Node.js 20+ & npm (optional for Vite asset bundling)

### Step 1: Clone & Install Dependencies
```powershell
git clone <YOUR_GITHUB_REPOSITORY_URL>
cd sme-invoice
composer install
npm install
npm run build
```

### Step 2: Configure Environment
```powershell
copy .env.example .env
php artisan key:generate
```
Update `.env` with your Aiven Cloud MySQL connection (including SSL CA path if required) and optional API keys:
- `GROQ_API_KEY` (for POS AI parser, Estimator mode & Dashboard insights)
- `GEMINI_API_KEY` (for Inventory Vision photo scanner)
- `TELEGRAM_BOT_TOKEN` & `TELEGRAM_CHAT_ID` (for Telegram PDF e-invoice dispatch)

### Step 3: Verify & Run Additive Migrations + Seeders
```powershell
php artisan migrate:status
php artisan migrate
php artisan db:seed
```
> **Shared Database Warning:** Never run `migrate:fresh`, `migrate:reset`, or `db:wipe` against the shared Aiven Cloud MySQL database.

### Step 4: Start the Application
```powershell
php artisan serve
```
Visit `http://127.0.0.1:8000`.

### Step 5: Run Automated Tests & Code Style Check
PHPUnit runs strictly against ephemeral SQLite `:memory:` (configured in `phpunit.xml`) so tests never touch Aiven Cloud MySQL:
```powershell
php artisan test
vendor/bin/pint --test
```
