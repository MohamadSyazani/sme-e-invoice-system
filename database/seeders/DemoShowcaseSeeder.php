<?php

namespace Database\Seeders;

use App\Models\ConsolidatedBatch;
use App\Models\Customer;
use App\Models\EinvoiceRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShopExpense;
use App\Models\SupplierProfile;
use App\Models\User;
use App\Models\UserLoginLog;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoShowcaseSeeder extends Seeder
{
    /**
     * Seed rich, realistic, 100% idempotent Workshop II showcase data across all 5 modules.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            [$owner, $cashier1, $cashier2] = $this->seedUsersAndAuditLogs();
            $this->seedSupplierProfile();
            $products = $this->seedProducts();
            $customers = $this->seedCustomers();

            $this->seedOrdersAndLhdnLifecycle($owner, $cashier1, $cashier2, $products, $customers);
            $this->seedShopExpenses($owner);
        });
    }

    /**
     * @return array{0: User, 1: User, 2: User}
     */
    private function seedUsersAndAuditLogs(): array
    {
        $owner = User::firstOrCreate(
            ['username' => 'owner'],
            [
                'name' => 'Shop Owner',
                'password' => Hash::make('password123'),
                'role' => 'OWNER',
                'status' => 'ACTIVE',
            ]
        );

        $cashier1 = User::firstOrCreate(
            ['username' => 'cashier1'],
            [
                'name' => 'Aiman Hakim',
                'password' => Hash::make('password123'),
                'role' => 'CASHIER',
                'status' => 'ACTIVE',
            ]
        );

        $cashier2 = User::firstOrCreate(
            ['username' => 'cashier2'],
            [
                'name' => 'Siti Nurhaliza',
                'password' => Hash::make('password123'),
                'role' => 'CASHIER',
                'status' => 'ACTIVE',
            ]
        );

        $anchorNow = Carbon::now()->startOfHour();
        $logSpecs = [
            [$owner, 14, 9, '192.168.10.10', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0'],
            [$cashier1, 13, 8, '192.168.10.21', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Edge/130.0'],
            [$cashier2, 12, 13, '192.168.10.22', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0'],
            [$owner, 10, 10, '192.168.10.10', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0'],
            [$cashier1, 9, 8, '192.168.10.21', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Edge/130.0'],
            [$cashier2, 7, 9, '192.168.10.22', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0'],
            [$owner, 5, 11, '192.168.10.10', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0'],
            [$cashier1, 4, 8, '192.168.10.21', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Edge/130.0'],
            [$cashier2, 3, 14, '192.168.10.22', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0'],
            [$cashier1, 2, 8, '192.168.10.21', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Edge/130.0'],
            [$owner, 1, 9, '192.168.10.10', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0'],
            [$cashier1, 0, 0, '192.168.10.21', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Edge/130.0'],
        ];

        foreach ($logSpecs as [$user, $daysAgo, $hour, $ip, $ua]) {
            $loginAt = $daysAgo === 0
                ? $anchorNow->copy()->subHours(2)
                : $anchorNow->copy()->subDays($daysAgo)->setTime($hour, 15, 0);

            $exists = UserLoginLog::query()
                ->where('user_id', $user->id)
                ->where('ip_address', $ip)
                ->where('user_agent', $ua)
                ->whereBetween('login_at', [$loginAt->copy()->subMinutes(5), $loginAt->copy()->addMinutes(5)])
                ->exists();

            if (! $exists) {
                UserLoginLog::create([
                    'user_id' => $user->id,
                    'login_at' => $loginAt,
                    'ip_address' => $ip,
                    'user_agent' => $ua,
                ]);
            }
        }

        return [$owner, $cashier1, $cashier2];
    }

    private function seedSupplierProfile(): void
    {
        $attributes = [
            'company_name' => 'Syarikat Hardware Senawang Sdn Bhd',
            'lhdn_tin' => 'C2584910200',
            'brn_ssm' => '202401012345',
            'sst_reg_no' => 'W10-2401-32000123',
            'msic_code' => '47520',
            'business_activity' => 'Retail sale of hardware, paints, plumbing and building materials',
            'address' => 'No. 18, Jalan Perusahaan 2, Senawang Industrial Park',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
            'phone' => '06-6778899',
            'email' => 'billing@senawanghardware.my',
            'default_sst_rate' => 6.00,
            'einvoice_auto_threshold' => 100.00,
            'simulate_validation_error' => false,
            'simulated_error_code' => null,
        ];

        $existing = SupplierProfile::query()->first();
        if ($existing) {
            $existing->update($attributes);

            return;
        }

        SupplierProfile::create($attributes);
    }

    /**
     * @return array<string, Product>
     */
    private function seedProducts(): array
    {
        $specs = [
            // Cement & Building
            [
                'sku' => 'CEM-YTL-50',
                'name' => 'YTL Castle Portland Cement 50kg',
                'category' => 'Cement & Building',
                'description' => 'Standard OPC 50kg bag for structural concrete and masonry.',
                'unit_type' => 'BAG',
                'bulk_unit_type' => 'PALLET',
                'bulk_conversion_rate' => 40,
                'lhdn_class_code' => '022',
                'sst_type' => 'EXEMPT',
                'sst_rate' => 0.00,
                'sst_exemption_reason' => 'Basic construction cement exempt item',
                'supplier_cost_price' => 17.50,
                'retail_selling_price' => 23.00,
                'bulk_selling_price' => 880.00,
                'stock_quantity' => 240,
                'low_stock_threshold' => 40,
                'status' => 'ACTIVE',
            ],
            [
                'sku' => 'CEM-BRK-01',
                'name' => 'Kiln Fired Clay Brick (Red)',
                'category' => 'Cement & Building',
                'description' => 'Standard Malaysian red clay brick for wall partitioning.',
                'unit_type' => 'PIECE',
                'bulk_unit_type' => 'PALLET',
                'bulk_conversion_rate' => 500,
                'lhdn_class_code' => '022',
                'sst_type' => 'NONE',
                'sst_rate' => 0.00,
                'sst_exemption_reason' => null,
                'supplier_cost_price' => 0.42,
                'retail_selling_price' => 0.65,
                'bulk_selling_price' => 295.00,
                'stock_quantity' => 2500,
                'low_stock_threshold' => 500,
                'status' => 'ACTIVE',
            ],
            [
                'sku' => 'CEM-BAR-Y12',
                'name' => 'High Tensile Rebar Steel Y12 (12m)',
                'category' => 'Cement & Building',
                'description' => 'Deformed 12mm steel reinforcement bar 12m length.',
                'unit_type' => 'PIECE',
                'bulk_unit_type' => 'BUNDLE',
                'bulk_conversion_rate' => 20,
                'lhdn_class_code' => '022',
                'sst_type' => 'SALES_TAX',
                'sst_rate' => 6.00,
                'sst_exemption_reason' => null,
                'supplier_cost_price' => 24.00,
                'retail_selling_price' => 32.00,
                'bulk_selling_price' => 610.00,
                'stock_quantity' => 8, // Intentionally below threshold (20) for Low-Stock alert
                'low_stock_threshold' => 20,
                'status' => 'ACTIVE',
            ],

            // Plumbing & PVC
            [
                'sku' => 'PLM-PVC-20',
                'name' => 'SIRIM PVC Pipe Class D 20mm (3m)',
                'category' => 'Plumbing & PVC',
                'description' => 'SIRIM certified UPVC cold water supply pipe.',
                'unit_type' => 'PIECE',
                'bulk_unit_type' => 'BUNDLE',
                'bulk_conversion_rate' => 25,
                'lhdn_class_code' => '020',
                'sst_type' => 'SALES_TAX',
                'sst_rate' => 6.00,
                'sst_exemption_reason' => null,
                'supplier_cost_price' => 6.50,
                'retail_selling_price' => 11.00,
                'bulk_selling_price' => 255.00,
                'stock_quantity' => 120,
                'low_stock_threshold' => 25,
                'status' => 'ACTIVE',
            ],
            [
                'sku' => 'PLM-GLU-500',
                'name' => 'Heavy Duty PVC Solvent Cement 500ml',
                'category' => 'Plumbing & PVC',
                'description' => 'Fast-setting solvent weld adhesive for PVC joints.',
                'unit_type' => 'TIN',
                'bulk_unit_type' => null,
                'bulk_conversion_rate' => null,
                'lhdn_class_code' => '020',
                'sst_type' => 'SALES_TAX',
                'sst_rate' => 6.00,
                'sst_exemption_reason' => null,
                'supplier_cost_price' => 11.00,
                'retail_selling_price' => 16.50,
                'bulk_selling_price' => null,
                'stock_quantity' => 45,
                'low_stock_threshold' => 10,
                'status' => 'ACTIVE',
            ],
            [
                'sku' => 'PLM-TFE-12',
                'name' => 'PTFE Thread Seal Teflon Tape 12mm',
                'category' => 'Plumbing & PVC',
                'description' => 'High-density waterproof thread sealing tape.',
                'unit_type' => 'ROLL',
                'bulk_unit_type' => 'BOX',
                'bulk_conversion_rate' => 20,
                'lhdn_class_code' => '020',
                'sst_type' => 'NONE',
                'sst_rate' => 0.00,
                'sst_exemption_reason' => null,
                'supplier_cost_price' => 1.10,
                'retail_selling_price' => 2.50,
                'bulk_selling_price' => 44.00,
                'stock_quantity' => 160,
                'low_stock_threshold' => 20,
                'status' => 'ACTIVE',
            ],

            // Electrical & Wiring
            [
                'sku' => 'ELC-CBL-25',
                'name' => 'Mega Kabel 2.5mm PVC Twin & Earth (90m)',
                'category' => 'Electrical & Wiring',
                'description' => 'SIRIM approved 2.5mm pure copper power socket wiring coil.',
                'unit_type' => 'ROLL',
                'bulk_unit_type' => null,
                'bulk_conversion_rate' => null,
                'lhdn_class_code' => '022',
                'sst_type' => 'SALES_TAX',
                'sst_rate' => 8.00,
                'sst_exemption_reason' => null,
                'supplier_cost_price' => 135.00,
                'retail_selling_price' => 178.00,
                'bulk_selling_price' => null,
                'stock_quantity' => 28,
                'low_stock_threshold' => 6,
                'status' => 'ACTIVE',
            ],
            [
                'sku' => 'ELC-MCB-20',
                'name' => 'Schneider 20A Single-Pole MCB Breaker',
                'category' => 'Electrical & Wiring',
                'description' => 'Miniature circuit breaker 6kA breaking capacity.',
                'unit_type' => 'PIECE',
                'bulk_unit_type' => 'BOX',
                'bulk_conversion_rate' => 12,
                'lhdn_class_code' => '022',
                'sst_type' => 'SALES_TAX',
                'sst_rate' => 8.00,
                'sst_exemption_reason' => null,
                'supplier_cost_price' => 12.00,
                'retail_selling_price' => 18.00,
                'bulk_selling_price' => 198.00,
                'stock_quantity' => 5, // Intentionally below threshold (12) for Low-Stock alert
                'low_stock_threshold' => 12,
                'status' => 'ACTIVE',
            ],
            [
                'sku' => 'ELC-SWC-13A',
                'name' => '13A 1-Gang Switched Socket Outlet SIRIM',
                'category' => 'Electrical & Wiring',
                'description' => 'Flush mount white polycarbonate 13A switched wall socket.',
                'unit_type' => 'PIECE',
                'bulk_unit_type' => null,
                'bulk_conversion_rate' => null,
                'lhdn_class_code' => '022',
                'sst_type' => 'SALES_TAX',
                'sst_rate' => 6.00,
                'sst_exemption_reason' => null,
                'supplier_cost_price' => 5.50,
                'retail_selling_price' => 9.50,
                'bulk_selling_price' => null,
                'stock_quantity' => 85,
                'low_stock_threshold' => 15,
                'status' => 'ACTIVE',
            ],

            // Paint & Coatings
            [
                'sku' => 'PNT-NIP-5L',
                'name' => 'Nippon Weatherbond Exterior Paint 5L (White)',
                'category' => 'Paint & Coatings',
                'description' => 'UV-resistant exterior masonry emulsion paint.',
                'unit_type' => 'TIN',
                'bulk_unit_type' => null,
                'bulk_conversion_rate' => null,
                'lhdn_class_code' => '022',
                'sst_type' => 'SALES_TAX',
                'sst_rate' => 8.00,
                'sst_exemption_reason' => null,
                'supplier_cost_price' => 118.00,
                'retail_selling_price' => 155.00,
                'bulk_selling_price' => null,
                'stock_quantity' => 34,
                'low_stock_threshold' => 8,
                'status' => 'ACTIVE',
            ],
            [
                'sku' => 'PNT-JOT-5L',
                'name' => 'Jotun Majestic Interior Matt Paint 5L',
                'category' => 'Paint & Coatings',
                'description' => 'Low-VOC washable interior wall finish.',
                'unit_type' => 'TIN',
                'bulk_unit_type' => null,
                'bulk_conversion_rate' => null,
                'lhdn_class_code' => '022',
                'sst_type' => 'SALES_TAX',
                'sst_rate' => 8.00,
                'sst_exemption_reason' => null,
                'supplier_cost_price' => 105.00,
                'retail_selling_price' => 142.00,
                'bulk_selling_price' => null,
                'stock_quantity' => 26,
                'low_stock_threshold' => 6,
                'status' => 'ACTIVE',
            ],
            [
                'sku' => 'PNT-RLR-9',
                'name' => '9-Inch Microfiber Paint Roller & Tray Set',
                'category' => 'Paint & Coatings',
                'description' => 'Complete interior/exterior roller handle and tray kit.',
                'unit_type' => 'SET',
                'bulk_unit_type' => null,
                'bulk_conversion_rate' => null,
                'lhdn_class_code' => '022',
                'sst_type' => 'NONE',
                'sst_rate' => 0.00,
                'sst_exemption_reason' => null,
                'supplier_cost_price' => 9.00,
                'retail_selling_price' => 15.00,
                'bulk_selling_price' => null,
                'stock_quantity' => 42,
                'low_stock_threshold' => 10,
                'status' => 'ACTIVE',
            ],

            // Power & Hand Tools
            [
                'sku' => 'TLS-BSH-DRL',
                'name' => 'Bosch GSB 13 RE Impact Drill Kit',
                'category' => 'Power & Hand Tools',
                'description' => '600W corded rotary hammer drill with masonry bit set.',
                'unit_type' => 'SET',
                'bulk_unit_type' => null,
                'bulk_conversion_rate' => null,
                'lhdn_class_code' => '022',
                'sst_type' => 'SALES_TAX',
                'sst_rate' => 8.00,
                'sst_exemption_reason' => null,
                'supplier_cost_price' => 210.00,
                'retail_selling_price' => 285.00,
                'bulk_selling_price' => null,
                'stock_quantity' => 14,
                'low_stock_threshold' => 4,
                'status' => 'ACTIVE',
            ],
            [
                'sku' => 'TLS-STN-HMR',
                'name' => 'Stanley Fiberglass Claw Hammer 16oz',
                'category' => 'Power & Hand Tools',
                'description' => 'Forged high-carbon steel head with anti-slip grip.',
                'unit_type' => 'PIECE',
                'bulk_unit_type' => null,
                'bulk_conversion_rate' => null,
                'lhdn_class_code' => '022',
                'sst_type' => 'NONE',
                'sst_rate' => 0.00,
                'sst_exemption_reason' => null,
                'supplier_cost_price' => 22.00,
                'retail_selling_price' => 34.00,
                'bulk_selling_price' => null,
                'stock_quantity' => 30,
                'low_stock_threshold' => 6,
                'status' => 'ACTIVE',
            ],
            [
                'sku' => 'TLS-NAL-3IN',
                'name' => 'Common Wire Iron Nails 3-Inch',
                'category' => 'Power & Hand Tools',
                'description' => 'Timber formwork & carpentry steel wire nails.',
                'unit_type' => 'KG',
                'bulk_unit_type' => 'BOX',
                'bulk_conversion_rate' => 25,
                'lhdn_class_code' => '022',
                'sst_type' => 'NONE',
                'sst_rate' => 0.00,
                'sst_exemption_reason' => null,
                'supplier_cost_price' => 4.50,
                'retail_selling_price' => 7.00,
                'bulk_selling_price' => 158.00,
                'stock_quantity' => 150,
                'low_stock_threshold' => 25,
                'status' => 'ACTIVE',
            ],
        ];

        $products = [];
        foreach ($specs as $spec) {
            $products[$spec['sku']] = Product::firstOrCreate(
                ['sku' => $spec['sku']],
                $spec
            );
        }

        return $products;
    }

    /**
     * @return array<string, Customer>
     */
    private function seedCustomers(): array
    {
        $walkIn = Customer::firstOrCreate(
            ['phone' => '000-0000000'],
            [
                'name' => 'Walk-In Customer',
                'email' => null,
                'telegram_chat_id' => null,
                'lhdn_tin' => 'EI00000000010',
                'customer_type' => 'WALK_IN',
                'credit_limit' => 0.00,
                'current_debt' => 0.00,
                'loyalty_points' => 0,
                'status' => 'ACTIVE',
            ]
        );

        $majuJaya = Customer::firstOrCreate(
            ['phone' => '012-6112233'],
            [
                'name' => 'Pembinaan Maju Jaya Sdn Bhd',
                'email' => 'accounts@majujaya.my',
                'telegram_chat_id' => null,
                'lhdn_tin' => 'C2109485760',
                'id_type' => 'BRN',
                'id_value' => '201901023456',
                'sst_reg_no' => 'W10-1901-21000456',
                'address_line' => 'No. 45, Jalan Rasah Kemayan 2',
                'postcode' => '70300',
                'city' => 'Seremban',
                'state_code' => '05',
                'customer_type' => 'CONTRACTOR',
                'credit_limit' => 15000.00,
                'current_debt' => 2450.00,
                'loyalty_points' => 420,
                'status' => 'ACTIVE',
            ]
        );

        $sriSeremban = Customer::firstOrCreate(
            ['phone' => '019-7223344'],
            [
                'name' => 'Kontraktor Sri Seremban Enterprise',
                'email' => 'finance@sriseremban.my',
                'telegram_chat_id' => null,
                'lhdn_tin' => 'C2451098230',
                'id_type' => 'BRN',
                'id_value' => '202103098765',
                'sst_reg_no' => null,
                'address_line' => 'Lot 12, Taman Bukit Chedang',
                'postcode' => '70300',
                'city' => 'Seremban',
                'state_code' => '05',
                'customer_type' => 'CONTRACTOR',
                'credit_limit' => 10000.00,
                'current_debt' => 1120.00,
                'loyalty_points' => 310,
                'status' => 'ACTIVE',
            ]
        );

        $wawasan = Customer::firstOrCreate(
            ['phone' => '016-8334455'],
            [
                'name' => 'Syarikat Elektrik & Paip Wawasan Sdn Bhd',
                'email' => 'billing@wawasanmep.my',
                'telegram_chat_id' => null,
                'lhdn_tin' => 'C2883401920',
                'id_type' => 'BRN',
                'id_value' => '202001055432',
                'sst_reg_no' => 'W10-2001-55000888',
                'address_line' => 'No. 88, Jalan Lavender Heights 4',
                'postcode' => '70400',
                'city' => 'Seremban',
                'state_code' => '05',
                'customer_type' => 'CONTRACTOR',
                'credit_limit' => 12000.00,
                'current_debt' => 0.00,
                'loyalty_points' => 260,
                'status' => 'ACTIVE',
            ]
        );

        $ahSeng = Customer::firstOrCreate(
            ['phone' => '017-5445566'],
            [
                'name' => 'Ah Seng Renovations',
                'email' => 'ahseng.reno@gmail.com',
                'telegram_chat_id' => null,
                'lhdn_tin' => null,
                'id_type' => null,
                'id_value' => null,
                'sst_reg_no' => null,
                'address_line' => 'Jalan Dato Bandar Tunggal',
                'postcode' => '70000',
                'city' => 'Seremban',
                'state_code' => '05',
                'customer_type' => 'WALK_IN',
                'credit_limit' => 0.00,
                'current_debt' => 0.00,
                'loyalty_points' => 90,
                'status' => 'ACTIVE',
            ]
        );

        $razak = Customer::firstOrCreate(
            ['phone' => '013-9556677'],
            [
                'name' => 'Encik Razak Bin Othman',
                'email' => null,
                'telegram_chat_id' => null,
                'lhdn_tin' => null,
                'id_type' => null,
                'id_value' => null,
                'sst_reg_no' => null,
                'address_line' => null,
                'postcode' => null,
                'city' => null,
                'state_code' => null,
                'customer_type' => 'WALK_IN',
                'credit_limit' => 0.00,
                'current_debt' => 0.00,
                'loyalty_points' => 45,
                'status' => 'ACTIVE',
            ]
        );

        return [
            'walk_in' => $walkIn,
            'maju' => $majuJaya,
            'sri' => $sriSeremban,
            'wawasan' => $wawasan,
            'ahseng' => $ahSeng,
            'razak' => $razak,
        ];
    }

    /**
     * @param  array<string, Product>  $products
     * @param  array<string, Customer>  $customers
     */
    private function seedOrdersAndLhdnLifecycle(
        User $owner,
        User $cashier1,
        User $cashier2,
        array $products,
        array $customers
    ): void {
        $baseMonth = Carbon::now()->startOfMonth()->subMonths(5); // Month 0 (e.g. 2026-07)

        // Months 0..4 historical orders across all 5 categories with upward + organic growth curve
        $historicalPlans = [
            // Month 0 (Jul 2026) — 5 VALID orders
            ['key' => 'm0-o1', 'month' => 0, 'day' => 4, 'user' => $cashier1, 'cust' => 'maju', 'delivery' => 'SITE_DELIVERY', 'pay_method' => 'BANK_TRANSFER', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 2, 'items' => [['CEM-YTL-50', 20], ['CEM-BRK-01', 500]]],
            ['key' => 'm0-o2', 'month' => 0, 'day' => 9, 'user' => $cashier2, 'cust' => 'wawasan', 'delivery' => 'COUNTER_PICKUP', 'pay_method' => 'DUITNOW_QR', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 1, 'items' => [['ELC-CBL-25', 2], ['ELC-MCB-20', 6]]],
            ['key' => 'm0-o3', 'month' => 0, 'day' => 15, 'user' => $cashier1, 'cust' => 'sri', 'delivery' => 'SITE_DELIVERY', 'pay_method' => 'CASH', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 1, 'items' => [['PLM-PVC-20', 25], ['PLM-GLU-500', 4], ['PLM-TFE-12', 10]]],
            ['key' => 'm0-o4', 'month' => 0, 'day' => 21, 'user' => $owner, 'cust' => 'maju', 'delivery' => 'COUNTER_PICKUP', 'pay_method' => 'BANK_TRANSFER', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 1, 'items' => [['PNT-NIP-5L', 3], ['PNT-RLR-9', 4]]],
            ['key' => 'm0-o5', 'month' => 0, 'day' => 26, 'user' => $cashier2, 'cust' => 'wawasan', 'delivery' => 'COUNTER_PICKUP', 'pay_method' => 'CASH', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 1, 'items' => [['TLS-BSH-DRL', 1], ['TLS-STN-HMR', 3]]],

            // Month 1 (Aug 2026) — 6 VALID orders
            ['key' => 'm1-o1', 'month' => 1, 'day' => 3, 'user' => $cashier1, 'cust' => 'maju', 'delivery' => 'SITE_DELIVERY', 'pay_method' => 'BANK_TRANSFER', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 1, 'items' => [['CEM-YTL-50', 35], ['CEM-BAR-Y12', 10]]],
            ['key' => 'm1-o2', 'month' => 1, 'day' => 8, 'user' => $cashier2, 'cust' => 'sri', 'delivery' => 'COUNTER_PICKUP', 'pay_method' => 'DUITNOW_QR', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 2, 'items' => [['PNT-NIP-5L', 4], ['PNT-JOT-5L', 3], ['PNT-RLR-9', 6]]],
            ['key' => 'm1-o3', 'month' => 1, 'day' => 12, 'user' => $cashier1, 'cust' => 'wawasan', 'delivery' => 'SITE_DELIVERY', 'pay_method' => 'BANK_TRANSFER', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 1, 'items' => [['ELC-CBL-25', 4], ['ELC-SWC-13A', 20]]],
            ['key' => 'm1-o4', 'month' => 1, 'day' => 18, 'user' => $cashier2, 'cust' => 'maju', 'delivery' => 'COUNTER_PICKUP', 'pay_method' => 'CASH', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 1, 'items' => [['TLS-BSH-DRL', 2], ['TLS-NAL-3IN', 15]]],
            ['key' => 'm1-o5', 'month' => 1, 'day' => 23, 'user' => $owner, 'cust' => 'sri', 'delivery' => 'SITE_DELIVERY', 'pay_method' => 'BANK_TRANSFER', 'pay_status' => 'CREDIT_HUTANG', 'tg' => 1, 'pdf' => 1, 'items' => [['PLM-PVC-20', 30], ['PLM-GLU-500', 6]]],
            ['key' => 'm1-o6', 'month' => 1, 'day' => 28, 'user' => $cashier1, 'cust' => 'wawasan', 'delivery' => 'COUNTER_PICKUP', 'pay_method' => 'DUITNOW_QR', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 1, 'items' => [['ELC-MCB-20', 10], ['ELC-SWC-13A', 12]]],

            // Month 2 (Sep 2026) — 6 VALID orders
            ['key' => 'm2-o1', 'month' => 2, 'day' => 2, 'user' => $cashier1, 'cust' => 'maju', 'delivery' => 'SITE_DELIVERY', 'pay_method' => 'BANK_TRANSFER', 'pay_status' => 'PAID', 'tg' => 2, 'pdf' => 1, 'items' => [['CEM-YTL-50', 40], ['CEM-BRK-01', 1000]]],
            ['key' => 'm2-o2', 'month' => 2, 'day' => 7, 'user' => $cashier2, 'cust' => 'wawasan', 'delivery' => 'COUNTER_PICKUP', 'pay_method' => 'DUITNOW_QR', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 1, 'items' => [['ELC-CBL-25', 5], ['ELC-MCB-20', 8]]],
            ['key' => 'm2-o3', 'month' => 2, 'day' => 14, 'user' => $cashier1, 'cust' => 'sri', 'delivery' => 'SITE_DELIVERY', 'pay_method' => 'BANK_TRANSFER', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 2, 'items' => [['PNT-JOT-5L', 5], ['PNT-NIP-5L', 3]]],
            ['key' => 'm2-o4', 'month' => 2, 'day' => 19, 'user' => $cashier2, 'cust' => 'maju', 'delivery' => 'COUNTER_PICKUP', 'pay_method' => 'CASH', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 1, 'items' => [['PLM-PVC-20', 20], ['PLM-GLU-500', 5], ['PLM-TFE-12', 15]]],
            ['key' => 'm2-o5', 'month' => 2, 'day' => 24, 'user' => $owner, 'cust' => 'wawasan', 'delivery' => 'COUNTER_PICKUP', 'pay_method' => 'BANK_TRANSFER', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 1, 'items' => [['TLS-BSH-DRL', 2], ['TLS-STN-HMR', 5], ['TLS-NAL-3IN', 20]]],
            ['key' => 'm2-o6', 'month' => 2, 'day' => 28, 'user' => $cashier1, 'cust' => 'sri', 'delivery' => 'SITE_DELIVERY', 'pay_method' => 'CASH', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 1, 'items' => [['CEM-BAR-Y12', 15], ['TLS-NAL-3IN', 10]]],

            // Month 3 (Oct 2026) — 5 VALID orders (plus 3 consolidated walk-in orders below)
            ['key' => 'm3-o1', 'month' => 3, 'day' => 3, 'user' => $cashier1, 'cust' => 'maju', 'delivery' => 'SITE_DELIVERY', 'pay_method' => 'BANK_TRANSFER', 'pay_status' => 'PAID', 'tg' => 2, 'pdf' => 2, 'items' => [['CEM-YTL-50', 45], ['CEM-BAR-Y12', 12]]],
            ['key' => 'm3-o2', 'month' => 3, 'day' => 9, 'user' => $cashier2, 'cust' => 'wawasan', 'delivery' => 'COUNTER_PICKUP', 'pay_method' => 'DUITNOW_QR', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 1, 'items' => [['ELC-CBL-25', 6], ['ELC-SWC-13A', 25]]],
            ['key' => 'm3-o3', 'month' => 3, 'day' => 15, 'user' => $owner, 'cust' => 'sri', 'delivery' => 'SITE_DELIVERY', 'pay_method' => 'BANK_TRANSFER', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 1, 'items' => [['PNT-NIP-5L', 6], ['PNT-JOT-5L', 4], ['PNT-RLR-9', 8]]],
            ['key' => 'm3-o4', 'month' => 3, 'day' => 20, 'user' => $cashier1, 'cust' => 'maju', 'delivery' => 'COUNTER_PICKUP', 'pay_method' => 'CASH', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 1, 'items' => [['TLS-BSH-DRL', 3], ['TLS-STN-HMR', 4]]],
            ['key' => 'm3-o5', 'month' => 3, 'day' => 25, 'user' => $cashier2, 'cust' => 'wawasan', 'delivery' => 'SITE_DELIVERY', 'pay_method' => 'BANK_TRANSFER', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 1, 'items' => [['PLM-PVC-20', 40], ['PLM-GLU-500', 8], ['PLM-TFE-12', 20]]],

            // Month 4 (Nov 2026) — 5 VALID orders (plus 4 consolidated walk-in orders & 1 locked 72h order below)
            ['key' => 'm4-o1', 'month' => 4, 'day' => 2, 'user' => $cashier1, 'cust' => 'maju', 'delivery' => 'SITE_DELIVERY', 'pay_method' => 'BANK_TRANSFER', 'pay_status' => 'PAID', 'tg' => 2, 'pdf' => 2, 'items' => [['CEM-YTL-50', 60], ['CEM-BRK-01', 1200]]],
            ['key' => 'm4-o2', 'month' => 4, 'day' => 7, 'user' => $cashier2, 'cust' => 'wawasan', 'delivery' => 'COUNTER_PICKUP', 'pay_method' => 'DUITNOW_QR', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 1, 'items' => [['ELC-CBL-25', 7], ['ELC-MCB-20', 12], ['ELC-SWC-13A', 30]]],
            ['key' => 'm4-o3', 'month' => 4, 'day' => 12, 'user' => $cashier1, 'cust' => 'sri', 'delivery' => 'SITE_DELIVERY', 'pay_method' => 'BANK_TRANSFER', 'pay_status' => 'CREDIT_HUTANG', 'tg' => 1, 'pdf' => 1, 'items' => [['PNT-NIP-5L', 8], ['PNT-JOT-5L', 5], ['PNT-RLR-9', 10]]],
            ['key' => 'm4-o4', 'month' => 4, 'day' => 18, 'user' => $owner, 'cust' => 'maju', 'delivery' => 'COUNTER_PICKUP', 'pay_method' => 'BANK_TRANSFER', 'pay_status' => 'PAID', 'tg' => 2, 'pdf' => 1, 'items' => [['TLS-BSH-DRL', 3], ['TLS-STN-HMR', 6], ['TLS-NAL-3IN', 25]]],
            ['key' => 'm4-o5', 'month' => 4, 'day' => 22, 'user' => $cashier2, 'cust' => 'wawasan', 'delivery' => 'SITE_DELIVERY', 'pay_method' => 'BANK_TRANSFER', 'pay_status' => 'PAID', 'tg' => 1, 'pdf' => 2, 'items' => [['PLM-PVC-20', 45], ['PLM-GLU-500', 10], ['CEM-BAR-Y12', 16]]],
        ];

        foreach ($historicalPlans as $plan) {
            $placedAt = $baseMonth->copy()->addMonths($plan['month'])->setDay($plan['day'])->setTime(10 + ($plan['day'] % 6), 30, 0);

            $this->ensureOrder([
                'seed_key' => $plan['key'],
                'user' => $plan['user'],
                'customer' => $customers[$plan['cust']],
                'delivery_type' => $plan['delivery'],
                'delivery_address' => $plan['delivery'] === 'SITE_DELIVERY' ? 'Tapak Projek Seremban 2 / Site B' : null,
                'payment_method' => $plan['pay_method'],
                'payment_status' => $plan['pay_status'],
                'invoice_type' => 'LHDN_EINVOICE',
                'document_type_code' => '01',
                'lhdn_status' => 'VALID',
                'lhdn_validated_at' => $placedAt->copy()->addMinutes(2),
                'is_paperless' => true,
                'telegram_dispatch_count' => $plan['tg'],
                'pdf_download_count' => $plan['pdf'],
                'created_at' => $placedAt,
            ], $plan['items'], $products);
        }

        // 2 Historical ConsolidatedBatches (Months 3 & 4 => Oct & Nov) with linked CONSOLIDATED walk-in orders
        $batchPlans = [
            [
                'month' => 3,
                'batch_uin' => 'UIN-CONSOL-DEMO-M3',
                'uuid' => $this->deterministicUuid('batch-m3'),
                'orders' => [
                    ['key' => 'm3-con-1', 'day' => 6, 'user' => $cashier1, 'cust' => 'walk_in', 'items' => [['PNT-RLR-9', 2], ['TLS-STN-HMR', 1]]],
                    ['key' => 'm3-con-2', 'day' => 14, 'user' => $cashier2, 'cust' => 'ahseng', 'items' => [['PLM-TFE-12', 6], ['PLM-GLU-500', 2]]],
                    ['key' => 'm3-con-3', 'day' => 23, 'user' => $cashier1, 'cust' => 'razak', 'items' => [['TLS-NAL-3IN', 5], ['ELC-SWC-13A', 3]]],
                ],
            ],
            [
                'month' => 4,
                'batch_uin' => 'UIN-CONSOL-DEMO-M4',
                'uuid' => $this->deterministicUuid('batch-m4'),
                'orders' => [
                    ['key' => 'm4-con-1', 'day' => 5, 'user' => $cashier1, 'cust' => 'walk_in', 'items' => [['CEM-YTL-50', 2], ['TLS-NAL-3IN', 4]]],
                    ['key' => 'm4-con-2', 'day' => 11, 'user' => $cashier2, 'cust' => 'ahseng', 'items' => [['PLM-PVC-20', 4], ['PLM-GLU-500', 1]]],
                    ['key' => 'm4-con-3', 'day' => 19, 'user' => $cashier1, 'cust' => 'razak', 'items' => [['PNT-RLR-9', 3], ['ELC-SWC-13A', 2]]],
                    ['key' => 'm4-con-4', 'day' => 27, 'user' => $cashier2, 'cust' => 'walk_in', 'items' => [['TLS-STN-HMR', 2], ['PLM-TFE-12', 4]]],
                ],
            ],
        ];

        foreach ($batchPlans as $bp) {
            $monthDate = $baseMonth->copy()->addMonths($bp['month']);
            $submittedAt = $monthDate->copy()->endOfMonth()->setTime(17, 30, 0);

            $createdBatchOrders = [];
            foreach ($bp['orders'] as $ordSpec) {
                $placedAt = $monthDate->copy()->setDay($ordSpec['day'])->setTime(14, 15, 0);
                $createdBatchOrders[] = $this->ensureOrder([
                    'seed_key' => $ordSpec['key'],
                    'user' => $ordSpec['user'],
                    'customer' => $customers[$ordSpec['cust']],
                    'delivery_type' => 'COUNTER_PICKUP',
                    'payment_method' => 'CASH',
                    'payment_status' => 'PAID',
                    'invoice_type' => 'STANDARD_RECEIPT',
                    'document_type_code' => '01',
                    'lhdn_status' => 'CONSOLIDATED',
                    'claim_token' => $this->deterministicToken('claim-'.$ordSpec['key']),
                    'is_paperless' => true,
                    'telegram_dispatch_count' => 1,
                    'pdf_download_count' => 1,
                    'created_at' => $placedAt,
                ], $ordSpec['items'], $products);
            }

            $totalSub = round((float) collect($createdBatchOrders)->sum('subtotal'), 2);
            $totalTax = round((float) collect($createdBatchOrders)->sum('tax_amount'), 2);
            $totalGrand = round((float) collect($createdBatchOrders)->sum('total_amount'), 2);

            $batch = ConsolidatedBatch::firstOrCreate(
                ['batch_uin' => $bp['batch_uin']],
                [
                    'batch_period' => $monthDate->format('Y-m'),
                    'lhdn_uuid' => $bp['uuid'],
                    'lhdn_long_id' => 'LONG-CONSOL-'.strtoupper(substr(md5($bp['batch_uin']), 0, 12)),
                    'buyer_tin' => 'EI00000000010',
                    'classification_code' => '004',
                    'receipt_count' => count($createdBatchOrders),
                    'total_subtotal' => $totalSub,
                    'total_tax' => $totalTax,
                    'total_grand' => $totalGrand,
                    'status' => 'VALID',
                    'submitted_by' => $owner->id,
                    'submitted_at' => $submittedAt,
                ]
            );

            foreach ($createdBatchOrders as $batchOrder) {
                if ((int) $batchOrder->consolidated_batch_id !== (int) $batch->id) {
                    $batchOrder->update([
                        'consolidated_batch_id' => $batch->id,
                        'lhdn_uin' => $batch->batch_uin,
                    ]);
                }
            }
        }

        // Current Month & Recent 72h Showcase Lifecycle Orders
        $now = Carbon::now();
        $currentMonthStart = $now->copy()->startOfMonth();
        $twoHoursAgo = $now->copy()->subHours(2);
        $sixDaysAgo = $now->copy()->subDays(6);

        // 1. VALID B2B Invoice validated > 5 days ago (demonstrates 72h cancellation lock!)
        $this->ensureOrder([
            'seed_key' => 'cur-valid-locked-72h',
            'user' => $cashier1,
            'customer' => $customers['maju'],
            'delivery_type' => 'SITE_DELIVERY',
            'delivery_address' => 'Fasa 3 Taman Seri Pagi, Senawang',
            'payment_method' => 'BANK_TRANSFER',
            'payment_status' => 'PAID',
            'invoice_type' => 'LHDN_EINVOICE',
            'document_type_code' => '01',
            'lhdn_status' => 'VALID',
            'lhdn_validated_at' => $sixDaysAgo,
            'is_paperless' => true,
            'telegram_dispatch_count' => 1,
            'pdf_download_count' => 2,
            'created_at' => $sixDaysAgo,
        ], [['CEM-YTL-50', 40], ['CEM-BRK-01', 500]], $products);

        // 2. VALID B2B Site Delivery Parent Invoice in current month (parent for Credit Note 02)
        $parentTs = $currentMonthStart->copy()->addHours(10);
        $parentOrder = $this->ensureOrder([
            'seed_key' => 'cur-valid-parent-cn',
            'user' => $owner,
            'customer' => $customers['sri'],
            'delivery_type' => 'SITE_DELIVERY',
            'delivery_address' => 'Lot 99 Taman Lavender Heights, Seremban',
            'payment_method' => 'BANK_TRANSFER',
            'payment_status' => 'CREDIT_HUTANG',
            'invoice_type' => 'LHDN_EINVOICE',
            'document_type_code' => '01',
            'lhdn_status' => 'VALID',
            'lhdn_validated_at' => $parentTs,
            'is_paperless' => true,
            'telegram_dispatch_count' => 2,
            'pdf_download_count' => 1,
            'created_at' => $parentTs,
        ], [['PNT-NIP-5L', 8], ['PNT-JOT-5L', 4], ['ELC-CBL-25', 4]], $products);

        // 3. Linked Credit Note (02) referencing $parentOrder
        $cnTs = $parentTs->copy()->addHours(4);
        $this->ensureOrder([
            'seed_key' => 'cur-credit-note-02',
            'user' => $owner,
            'customer' => $customers['sri'],
            'delivery_type' => 'COUNTER_PICKUP',
            'payment_method' => 'BANK_TRANSFER',
            'payment_status' => 'CREDIT_HUTANG',
            'invoice_type' => 'LHDN_EINVOICE',
            'document_type_code' => '02',
            'original_order_id' => $parentOrder->id,
            'original_lhdn_uuid' => $parentOrder->lhdn_uuid,
            'adjustment_reason' => 'Returned 2 unopened Nippon Weatherbond 5L tins from site.',
            'lhdn_status' => 'VALID',
            'lhdn_validated_at' => $cnTs,
            'is_paperless' => true,
            'telegram_dispatch_count' => 1,
            'pdf_download_count' => 1,
            'created_at' => $cnTs,
        ], [['PNT-NIP-5L', 2]], $products);

        // 4. VALID B2B Invoice validated today (cancellable within 72h!)
        $this->ensureOrder([
            'seed_key' => 'cur-valid-today-cancellable',
            'user' => $cashier1,
            'customer' => $customers['wawasan'],
            'delivery_type' => 'SITE_DELIVERY',
            'delivery_address' => 'Kompleks Industri Sendayan, Block C',
            'payment_method' => 'DUITNOW_QR',
            'payment_status' => 'PAID',
            'invoice_type' => 'LHDN_EINVOICE',
            'document_type_code' => '01',
            'lhdn_status' => 'VALID',
            'lhdn_validated_at' => $twoHoursAgo,
            'is_paperless' => true,
            'telegram_dispatch_count' => 1,
            'pdf_download_count' => 1,
            'created_at' => $twoHoursAgo,
        ], [['ELC-CBL-25', 5], ['ELC-MCB-20', 8], ['TLS-BSH-DRL', 2]], $products);

        // 5. VALID Invoice from an APPROVED self-service claim
        $approvedClaimTs = $now->copy()->subHours(6);
        $approvedOrder = $this->ensureOrder([
            'seed_key' => 'cur-valid-approved-claim',
            'user' => $cashier2,
            'customer' => $customers['maju'],
            'delivery_type' => 'COUNTER_PICKUP',
            'payment_method' => 'DUITNOW_QR',
            'payment_status' => 'PAID',
            'invoice_type' => 'LHDN_EINVOICE',
            'document_type_code' => '01',
            'lhdn_status' => 'VALID',
            'lhdn_validated_at' => $approvedClaimTs->copy()->addHour(),
            'claim_token' => $this->deterministicToken('claim-approved-01'),
            'is_paperless' => true,
            'telegram_dispatch_count' => 1,
            'pdf_download_count' => 1,
            'created_at' => $approvedClaimTs,
        ], [['CEM-YTL-50', 10], ['PLM-PVC-20', 12]], $products);

        EinvoiceRequest::firstOrCreate(
            ['claim_token' => $approvedOrder->claim_token],
            [
                'order_id' => $approvedOrder->id,
                'buyer_name' => 'Pembinaan Maju Jaya Sdn Bhd',
                'buyer_tin' => 'C2109485760',
                'id_type' => 'BRN',
                'id_value' => '201901023456',
                'buyer_email' => 'accounts@majujaya.my',
                'buyer_phone' => '012-6112233',
                'buyer_address' => 'No. 45, Jalan Rasah Kemayan 2',
                'postcode' => '70300',
                'city' => 'Seremban',
                'state_code' => '05',
                'status' => 'APPROVED',
                'processed_by' => $owner->id,
                'processed_at' => $approvedClaimTs->copy()->addHour(),
            ]
        );

        // 6. INVALID e-Invoice with structured lhdn_errors JSON (ready to demo Resubmit)
        $invalidTs = $now->copy()->subHours(5);
        $this->ensureOrder([
            'seed_key' => 'cur-invalid-resubmit',
            'user' => $cashier1,
            'customer' => $customers['ahseng'],
            'delivery_type' => 'COUNTER_PICKUP',
            'payment_method' => 'CASH',
            'payment_status' => 'PAID',
            'invoice_type' => 'LHDN_EINVOICE',
            'document_type_code' => '01',
            'lhdn_status' => 'INVALID',
            'lhdn_errors' => [
                [
                    'code' => 'ERR_INVALID_BUYER_TIN',
                    'field' => 'buyer.tin',
                    'message' => 'Buyer TIN and BRN/NRIC profile is incomplete for individual LHDN MyInvois clearance.',
                ],
            ],
            'is_paperless' => true,
            'created_at' => $invalidTs,
        ], [['PNT-JOT-5L', 2], ['TLS-STN-HMR', 2]], $products);

        // 7. CANCELLED e-Invoice (excluded from P&L)
        $cancelledTs = $now->copy()->subHours(4);
        $this->ensureOrder([
            'seed_key' => 'cur-cancelled-order',
            'user' => $cashier2,
            'customer' => $customers['maju'],
            'delivery_type' => 'COUNTER_PICKUP',
            'payment_method' => 'CASH',
            'payment_status' => 'PAID',
            'invoice_type' => 'LHDN_EINVOICE',
            'document_type_code' => '01',
            'lhdn_status' => 'CANCELLED',
            'lhdn_validated_at' => $cancelledTs,
            'lhdn_cancelled_at' => $cancelledTs->copy()->addMinutes(40),
            'cancellation_reason' => 'Duplicate counter entry by cashier; re-issued under new cart.',
            'is_paperless' => true,
            'created_at' => $cancelledTs,
        ], [['TLS-BSH-DRL', 1], ['CEM-YTL-50', 5]], $products);

        // 8. DRAFT order (excluded from P&L, ready to submit)
        $draftTs = $now->copy()->subHour();
        $this->ensureOrder([
            'seed_key' => 'cur-draft-order',
            'user' => $cashier1,
            'customer' => $customers['wawasan'],
            'delivery_type' => 'COUNTER_PICKUP',
            'payment_method' => 'BANK_TRANSFER',
            'payment_status' => 'PAID',
            'invoice_type' => 'LHDN_EINVOICE',
            'document_type_code' => '01',
            'lhdn_status' => 'DRAFT',
            'lhdn_uin' => 'DEMO-DRAFT-01',
            'is_paperless' => true,
            'created_at' => $draftTs,
        ], [['ELC-SWC-13A', 10], ['PLM-PVC-20', 8]], $products);

        // 9. 4 PENDING_CONSOLIDATION orders in current month (1 with PENDING EinvoiceRequest + 3 unclaimed for Dec consolidation)
        $pendingSpecs = [
            ['key' => 'cur-pending-claimed', 'hours_ago' => 7, 'user' => $cashier2, 'cust' => 'walk_in', 'items' => [['CEM-YTL-50', 3], ['TLS-NAL-3IN', 5]]],
            ['key' => 'cur-pending-dec-1', 'hours_ago' => 3, 'user' => $cashier1, 'cust' => 'walk_in', 'items' => [['PNT-RLR-9', 2], ['PLM-TFE-12', 4]]],
            ['key' => 'cur-pending-dec-2', 'hours_ago' => 2, 'user' => $cashier2, 'cust' => 'razak', 'items' => [['TLS-STN-HMR', 1], ['ELC-SWC-13A', 4]]],
            ['key' => 'cur-pending-dec-3', 'hours_ago' => 1, 'user' => $cashier1, 'cust' => 'ahseng', 'items' => [['PLM-GLU-500', 2], ['PLM-PVC-20', 4]]],
        ];

        $pendingClaimOrder = null;
        foreach ($pendingSpecs as $idx => $ps) {
            $ts = $now->copy()->subHours($ps['hours_ago']);
            $ord = $this->ensureOrder([
                'seed_key' => $ps['key'],
                'user' => $ps['user'],
                'customer' => $customers[$ps['cust']],
                'delivery_type' => 'COUNTER_PICKUP',
                'payment_method' => 'CASH',
                'payment_status' => 'PAID',
                'invoice_type' => 'STANDARD_RECEIPT',
                'document_type_code' => '01',
                'lhdn_status' => 'PENDING_CONSOLIDATION',
                'claim_token' => $this->deterministicToken('claim-'.$ps['key']),
                'is_paperless' => true,
                'created_at' => $ts,
            ], $ps['items'], $products);

            if ($idx === 0) {
                $pendingClaimOrder = $ord;
            }
        }

        if ($pendingClaimOrder) {
            EinvoiceRequest::firstOrCreate(
                ['claim_token' => $pendingClaimOrder->claim_token],
                [
                    'order_id' => $pendingClaimOrder->id,
                    'buyer_name' => 'Kejuruteraan Bina Nusantara Sdn Bhd',
                    'buyer_tin' => 'C2774512090',
                    'id_type' => 'BRN',
                    'id_value' => '202201044321',
                    'buyer_email' => 'tax@binanusantara.my',
                    'buyer_phone' => '011-22334455',
                    'buyer_address' => 'No. 19, Jalan S2 B16, Seremban 2',
                    'postcode' => '70300',
                    'city' => 'Seremban',
                    'state_code' => '05',
                    'status' => 'PENDING',
                ]
            );
        }
    }

    /**
     * Create an Order + OrderItems idempotently using deterministic UUID / claim_token / UIN markers.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<int, array{0: string, 1: int}>  $lineSpecs
     * @param  array<string, Product>  $products
     */
    private function ensureOrder(array $meta, array $lineSpecs, array $products): Order
    {
        $status = (string) $meta['lhdn_status'];
        $uuid = $meta['lhdn_uuid'] ?? null;
        if ($uuid === null && in_array($status, ['VALID', 'VALIDATED', 'INVALID', 'CANCELLED'], true)) {
            $uuid = $this->deterministicUuid($meta['seed_key']);
        }

        $claimToken = $meta['claim_token'] ?? null;
        $uin = $meta['lhdn_uin'] ?? ($uuid ?? null);

        $existing = null;
        if ($uuid !== null) {
            $existing = Order::query()->where('lhdn_uuid', $uuid)->first();
        } elseif ($claimToken !== null) {
            $existing = Order::query()->where('claim_token', $claimToken)->first();
        } elseif ($uin !== null) {
            $existing = Order::query()->where('lhdn_uin', $uin)->first();
        }

        if ($existing) {
            return $existing;
        }

        $subtotal = 0.0;
        $taxTotal = 0.0;
        $resolvedLines = [];

        foreach ($lineSpecs as [$sku, $qty]) {
            $product = $products[$sku];
            $unitPrice = (float) $product->retail_selling_price;
            $lineSubtotal = round($qty * $unitPrice, 2);
            $sstRate = $product->sst_type === 'SALES_TAX' ? (float) $product->sst_rate : 0.00;
            $lineTax = $sstRate > 0 ? round($lineSubtotal * ($sstRate / 100), 2) : 0.00;

            $subtotal += $lineSubtotal;
            $taxTotal += $lineTax;

            $resolvedLines[] = [
                'product' => $product,
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'sst_rate' => $sstRate,
                'line_tax' => $lineTax,
                'line_subtotal' => $lineSubtotal,
            ];
        }

        $subtotal = round($subtotal, 2);
        $taxTotal = round($taxTotal, 2);
        $totalAmount = round($subtotal + $taxTotal, 2);
        $createdAt = $meta['created_at'];

        $order = Order::create([
            'user_id' => $meta['user']->id,
            'customer_id' => $meta['customer']->id,
            'subtotal' => $subtotal,
            'discount_amount' => 0.00,
            'tax_amount' => $taxTotal,
            'total_amount' => $totalAmount,
            'points_earned' => ($status !== 'CANCELLED' && $status !== 'DRAFT' && ($meta['document_type_code'] ?? '01') === '01' && ($meta['payment_status'] ?? 'PAID') === 'PAID')
                ? (int) floor($subtotal / 10)
                : 0,
            'points_redeemed' => 0,
            'payment_method' => $meta['payment_method'] ?? 'CASH',
            'payment_status' => $meta['payment_status'] ?? 'PAID',
            'delivery_type' => $meta['delivery_type'] ?? 'COUNTER_PICKUP',
            'delivery_address' => $meta['delivery_address'] ?? null,
            'invoice_type' => $meta['invoice_type'] ?? 'STANDARD_RECEIPT',
            'document_type_code' => $meta['document_type_code'] ?? '01',
            'original_order_id' => $meta['original_order_id'] ?? null,
            'original_lhdn_uuid' => $meta['original_lhdn_uuid'] ?? null,
            'adjustment_reason' => $meta['adjustment_reason'] ?? null,
            'lhdn_status' => $status,
            'lhdn_uin' => $uin,
            'lhdn_uuid' => $uuid,
            'lhdn_long_id' => $uuid ? 'LONG-'.strtoupper(substr(md5($uuid), 0, 14)) : null,
            'lhdn_validated_at' => $meta['lhdn_validated_at'] ?? null,
            'lhdn_cancelled_at' => $meta['lhdn_cancelled_at'] ?? null,
            'cancellation_reason' => $meta['cancellation_reason'] ?? null,
            'lhdn_errors' => $meta['lhdn_errors'] ?? null,
            'claim_token' => $claimToken,
            'is_paperless' => (bool) ($meta['is_paperless'] ?? true),
            'telegram_dispatched_at' => ! empty($meta['telegram_dispatch_count']) ? $createdAt : null,
            'telegram_dispatch_count' => (int) ($meta['telegram_dispatch_count'] ?? 0),
            'pdf_download_count' => (int) ($meta['pdf_download_count'] ?? 0),
        ]);

        Order::whereKey($order->id)->update([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        foreach ($resolvedLines as $line) {
            /** @var Product $product */
            $product = $line['product'];
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $line['qty'],
                'unit_sold' => $product->unit_type,
                'recorded_cost_price' => (float) $product->supplier_cost_price,
                'lhdn_class_code' => $product->lhdn_class_code ?: '022',
                'sst_rate' => $line['sst_rate'],
                'tax_amount' => $line['line_tax'],
                'unit_price' => $line['unit_price'],
                'subtotal' => $line['line_subtotal'],
            ]);
        }

        return $order->fresh();
    }

    private function seedShopExpenses(User $owner): void
    {
        $baseMonth = Carbon::now()->startOfMonth()->subMonths(5);
        $today = Carbon::today();

        $monthlyProfiles = [
            0 => ['wages' => 3600.00, 'utilities' => 475.00, 'fuel' => 420.00, 'maint' => null],
            1 => ['wages' => 3600.00, 'utilities' => 510.00, 'fuel' => 480.00, 'maint' => 320.00],
            2 => ['wages' => 3600.00, 'utilities' => 535.00, 'fuel' => 510.00, 'maint' => null],
            3 => ['wages' => 3900.00, 'utilities' => 560.00, 'fuel' => 545.00, 'maint' => 410.00],
            4 => ['wages' => 3900.00, 'utilities' => 590.00, 'fuel' => 620.00, 'maint' => null],
            5 => ['wages' => 3900.00, 'utilities' => 520.00, 'fuel' => 360.00, 'maint' => 280.00],
        ];

        foreach ($monthlyProfiles as $offset => $amounts) {
            $monthStart = $baseMonth->copy()->addMonths($offset);
            $monthTag = $monthStart->format('M Y');

            $rentDate = $this->clampExpenseDate($monthStart->copy()->setDay(1), $today);
            $wagesDate = $this->clampExpenseDate($monthStart->copy()->setDay(2), $today);
            $utilDate = $this->clampExpenseDate($monthStart->copy()->setDay(5), $today);
            $fuelDate = $this->clampExpenseDate($monthStart->copy()->setDay(10), $today);

            $rows = [
                ['category' => 'RENT', 'expense_date' => $rentDate, 'amount' => 2400.00, 'description' => "Senawang Shoplot Rent ({$monthTag})"],
                ['category' => 'WAGES', 'expense_date' => $wagesDate, 'amount' => $amounts['wages'], 'description' => "Cashier & Lorry Crew Payroll ({$monthTag})"],
                ['category' => 'UTILITIES', 'expense_date' => $utilDate, 'amount' => $amounts['utilities'], 'description' => "TNB & SAINS Utilities ({$monthTag})"],
                ['category' => 'TRANSPORT_FUEL', 'expense_date' => $fuelDate, 'amount' => $amounts['fuel'], 'description' => "Petronas Lorry Diesel Fleet ({$monthTag})"],
            ];

            if ($amounts['maint'] !== null) {
                $maintDate = $this->clampExpenseDate($monthStart->copy()->setDay(15), $today);
                $rows[] = [
                    'category' => 'MAINTENANCE',
                    'expense_date' => $maintDate,
                    'amount' => $amounts['maint'],
                    'description' => "Forklift & 3-Ton Lorry Service ({$monthTag})",
                ];
            }

            foreach ($rows as $row) {
                ShopExpense::firstOrCreate(
                    [
                        'category' => $row['category'],
                        'expense_date' => $row['expense_date'],
                        'description' => $row['description'],
                    ],
                    [
                        'recorded_by' => $owner->id,
                        'amount' => $row['amount'],
                    ]
                );
            }
        }
    }

    private function clampExpenseDate(Carbon $candidate, Carbon $today): string
    {
        return ($candidate->greaterThan($today) ? $today : $candidate)->toDateString();
    }

    private function deterministicUuid(string $seed): string
    {
        $hex = md5('sme-einvoice-demo-'.$seed);
        $variant = dechex((hexdec(substr($hex, 16, 2)) & 0x3F) | 0x80);

        return sprintf(
            '%s-%s-4%s-%s%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 13, 3),
            str_pad($variant, 2, '0', STR_PAD_LEFT),
            substr($hex, 18, 2),
            substr($hex, 20, 12)
        );
    }

    private function deterministicToken(string $seed): string
    {
        return substr(hash('sha256', 'sme-einvoice-demo-'.$seed), 0, 48);
    }
}
