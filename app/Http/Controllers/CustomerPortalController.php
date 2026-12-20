<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\SupplierProfile;
use App\Services\LoyaltyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CustomerPortalController extends Controller
{
    /**
     * Publicly readable product columns only (strictly excludes supplier_cost_price).
     *
     * @var array<int, string>
     */
    private const PUBLIC_PRODUCT_COLUMNS = [
        'id',
        'sku',
        'name',
        'category',
        'description',
        'unit_type',
        'bulk_unit_type',
        'bulk_conversion_rate',
        'retail_selling_price',
        'bulk_selling_price',
        'stock_quantity',
        'low_stock_threshold',
        'status',
        'image_path',
    ];

    public function __construct(
        private readonly LoyaltyService $loyaltyService,
    ) {}

    /**
     * Display the public Eco-Shop style Customer Portal before Staff Login.
     */
    public function index(): View
    {
        $supplier = SupplierProfile::current();
        $products = $this->loadPublicProducts();

        $bulkPromos = $products
            ->map(fn (Product $product): ?array => $this->buildBulkPromoData($product))
            ->filter()
            ->sortByDesc('savings_rm')
            ->values();

        $categories = $products
            ->pluck('category')
            ->filter(fn (?string $cat): bool => is_string($cat) && trim($cat) !== '')
            ->unique()
            ->sort()
            ->values();

        return view('portal.index', [
            'supplier' => $supplier,
            'stateName' => $this->resolveStateName($supplier),
            'products' => $products,
            'bulkPromos' => $bulkPromos,
            'categories' => $categories,
            'pointsPerBlock' => LoyaltyService::POINTS_PER_BLOCK,
            'rmPerBlock' => LoyaltyService::RM_PER_BLOCK,
        ]);
    }

    /**
     * Display the public About Us page (official business info, story, services, trust proof & CTA).
     */
    public function about(): View
    {
        $supplier = SupplierProfile::current();
        $stateName = $this->resolveStateName($supplier);

        $activeProductsCount = Schema::hasTable('products')
            ? Product::query()->where('status', 'ACTIVE')->count()
            : 0;

        $registeredCustomersCount = Schema::hasTable('customers')
            ? Customer::query()
                ->where(function ($query): void {
                    $query->whereNull('status')
                        ->orWhere('status', 'ACTIVE');
                })
                ->where('customer_type', '!=', 'WALK_IN')
                ->count()
            : 0;

        $completedOrdersCount = Schema::hasTable('orders')
            ? Order::query()
                ->whereNotIn('lhdn_status', ['CANCELLED', 'INVALID', 'DRAFT'])
                ->count()
            : 0;

        return view('portal.about', [
            'supplier' => $supplier,
            'stateName' => $stateName,
            'trustStats' => [
                'active_products' => $activeProductsCount,
                'registered_customers' => $registeredCustomersCount,
                'completed_orders' => $completedOrdersCount,
            ],
            'pointsPerBlock' => LoyaltyService::POINTS_PER_BLOCK,
            'rmPerBlock' => LoyaltyService::RM_PER_BLOCK,
        ]);
    }

    /**
     * Privacy-protected loyalty points lookup requiring both registered phone and trade code (e.g. CON-001).
     */
    public function checkPoints(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'trade_code' => ['required', 'string', 'max:20'],
        ]);

        $normalisedPhone = $this->normalisePhone((string) $validated['phone']);
        $rawCode = strtoupper(trim((string) $validated['trade_code']));

        $customerId = $this->parseTradeCodeId($rawCode);
        $customer = null;

        if ($customerId !== null && $normalisedPhone !== '' && Schema::hasTable('customers')) {
            $candidate = Customer::query()
                ->where('id', $customerId)
                ->where(function ($query): void {
                    $query->whereNull('status')
                        ->orWhere('status', 'ACTIVE');
                })
                ->first([
                    'id',
                    'name',
                    'phone',
                    'lhdn_tin',
                    'customer_type',
                    'loyalty_points',
                    'status',
                ]);

            if (
                $candidate
                && ! $candidate->isDefaultWalkIn()
                && $this->normalisePhone((string) $candidate->phone) === $normalisedPhone
            ) {
                $customer = $candidate;
            }
        }

        if (! $customer) {
            $message = 'No matching Phone Number and Trade Code found. Please check your Digital Trade Pass or ask at the counter.';

            if ($request->expectsJson()) {
                return response()->json([
                    'found' => false,
                    'message' => $message,
                ], 404);
            }

            return redirect()
                ->route('portal.home', ['#sec-member'])
                ->withInput($request->only('phone', 'trade_code'))
                ->with('loyalty_error', $message);
        }

        $points = max(0, (int) $customer->loyalty_points);
        $pointsPerBlock = LoyaltyService::POINTS_PER_BLOCK;
        $rmPerBlock = LoyaltyService::RM_PER_BLOCK;

        $redeemableBlocks = (int) floor($points / $pointsPerBlock);
        $redeemableRm = round($redeemableBlocks * $rmPerBlock, 2);
        $remainderPoints = $points % $pointsPerBlock;
        $pointsToNextBlock = $pointsPerBlock - $remainderPoints;

        $payload = [
            'found' => true,
            'customer_name' => (string) $customer->name,
            'trade_code' => $customer->trade_code,
            'tier_label' => $points >= 300 ? 'GOLD CONTRACTOR MEMBER' : 'CONTRACTOR MEMBER',
            'loyalty_points' => $points,
            'redeemable_blocks' => $redeemableBlocks,
            'redeemable_rm' => number_format($redeemableRm, 2, '.', ''),
            'remainder_points' => $remainderPoints,
            'points_to_next_block' => $pointsToNextBlock,
            'spend_to_next_block_rm' => $pointsToNextBlock * 10,
        ];

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return redirect()
            ->route('portal.home', ['#sec-member'])
            ->withInput($request->only('phone', 'trade_code'))
            ->with('loyalty_result', $payload);
    }

    /**
     * @return Collection<int, Product>
     */
    private function loadPublicProducts(): Collection
    {
        if (! Schema::hasTable('products')) {
            return collect();
        }

        return Product::query()
            ->select(self::PUBLIC_PRODUCT_COLUMNS)
            ->where('status', 'ACTIVE')
            ->orderByDesc('stock_quantity')
            ->orderBy('name')
            ->get();
    }

    /**
     * Compute automatic bulk-purchase savings from existing retail and bulk prices (zero DB changes).
     *
     * @return array<string, mixed>|null
     */
    private function buildBulkPromoData(Product $product): ?array
    {
        $conversionRate = (int) ($product->bulk_conversion_rate ?? 0);
        $retailPrice = (float) ($product->retail_selling_price ?? 0);
        $bulkPrice = (float) ($product->bulk_selling_price ?? 0);

        if (empty($product->bulk_unit_type) || $conversionRate <= 1 || $retailPrice <= 0 || $bulkPrice <= 0) {
            return null;
        }

        $regularBulkTotal = round($retailPrice * $conversionRate, 2);
        $savingsRm = round($regularBulkTotal - $bulkPrice, 2);

        if ($savingsRm <= 0) {
            return null;
        }

        $savingsPct = (int) round(($savingsRm / $regularBulkTotal) * 100);
        $bulkPoints = $this->loyaltyService->calculateEarnedPoints($bulkPrice);

        return [
            'product' => $product,
            'regular_bulk_total' => $regularBulkTotal,
            'bulk_price' => $bulkPrice,
            'savings_rm' => $savingsRm,
            'savings_pct' => $savingsPct,
            'bulk_points' => $bulkPoints,
        ];
    }

    private function resolveStateName(SupplierProfile $supplier): string
    {
        $stateOptions = SupplierProfile::stateOptions();
        $stateLabel = $stateOptions[(string) $supplier->state_code] ?? 'Malaysia';

        return str_contains($stateLabel, ' - ')
            ? trim((string) explode(' - ', $stateLabel, 2)[1])
            : $stateLabel;
    }

    private function parseTradeCodeId(string $rawCode): ?int
    {
        if (preg_match('/^CON-0*(\d+)$/', $rawCode, $matches) === 1) {
            $id = (int) $matches[1];

            return $id > 0 ? $id : null;
        }

        return null;
    }

    private function normalisePhone(string $phone): string
    {
        return (string) preg_replace('/\D+/', '', $phone);
    }
}
