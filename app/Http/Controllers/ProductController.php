<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\FinancialReportService;
use App\Services\GeminiVisionService;
use App\Services\ProductImageDownloaderService;
use App\Services\ProductImageRetrieverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class ProductController extends Controller
{
    /**
     * Columns a Cashier may read in the catalog (excludes supplier_cost_price).
     *
     * @var array<int, string>
     */
    private const CASHIER_COLUMNS = [
        'id',
        'sku',
        'name',
        'category',
        'unit_type',
        'bulk_unit_type',
        'bulk_conversion_rate',
        'retail_selling_price',
        'bulk_selling_price',
        'stock_quantity',
        'low_stock_threshold',
        'lhdn_class_code',
        'sst_type',
        'sst_rate',
        'status',
        'image_path',
    ];

    public function __construct(
        private readonly GeminiVisionService $geminiVision,
        private readonly ProductImageRetrieverService $imageRetriever,
        private readonly ProductImageDownloaderService $imageDownloader,
        private readonly FinancialReportService $financialReport,
    ) {}

    public function index(Request $request)
    {
        $isOwner = $request->user() && $request->user()->role === 'OWNER';

        $statusFilter = strtolower((string) $request->query('status', 'active'));
        if (! in_array($statusFilter, ['active', 'archived', 'all'], true)) {
            $statusFilter = 'active';
        }

        if (! $isOwner) {
            $statusFilter = 'active';
        }

        $query = Product::query()->orderBy('stock_quantity', 'asc');
        if (! $isOwner) {
            $query->select(self::CASHIER_COLUMNS)->where('status', 'ACTIVE');
        } elseif ($statusFilter === 'active') {
            $query->where('status', 'ACTIVE');
        } elseif ($statusFilter === 'archived') {
            $query->where('status', 'ARCHIVED');
        }

        $products = $query->get();
        $activeCount = Product::where('status', 'ACTIVE')->count();
        $archivedCount = $isOwner ? Product::where('status', 'ARCHIVED')->count() : 0;

        return view('products.index', compact('products', 'statusFilter', 'activeCount', 'archivedCount', 'isOwner'));
    }

    public function archive(Product $product)
    {
        $product->update(['status' => 'ARCHIVED']);

        return redirect()->route('products.index')->with('success', 'Product archived.');
    }

    public function restore(Product $product)
    {
        $product->update(['status' => 'ACTIVE']);

        return redirect()->route('products.index', ['status' => 'active'])
            ->with('success', "Product '{$product->name}' restored to active inventory.");
    }

    public function create()
    {
        $lhdnClassOptions = Product::lhdnClassOptions();

        return view('products.create', compact('lhdnClassOptions'));
    }

    public function edit(Product $product)
    {
        $lhdnClassOptions = Product::lhdnClassOptions();

        return view('products.edit', compact('product', 'lhdnClassOptions'));
    }

    public function scan(Request $request)
    {
        $request->validate([
            'hardware_image' => 'required|image|max:4096',
        ]);

        $result = $this->geminiVision->scanHardwareImage($request->file('hardware_image'));

        if ($result['status'] === 'success') {
            return back()
                ->with('ai_data', $result['data'] ?? [])
                ->with('success', 'Image scanned successfully!');
        }

        return back()->with('error', $result['message'] ?? 'Unable to scan hardware image.');
    }

    public function searchImages(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model_number' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
        ]);

        $result = $this->imageRetriever->retrieve(
            (string) $validated['name'],
            $validated['brand'] ?? null,
            $validated['model_number'] ?? null,
            $validated['category'] ?? null
        );

        return response()->json([
            'status' => 'success',
            ...$result,
        ]);
    }

    public function importImage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'image_url' => ['required', 'url', 'max:2048'],
            'previous_tmp_path' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $tmpPath = $this->imageDownloader->downloadToTemp((string) $validated['image_url']);
            $this->imageDownloader->deleteTemp($validated['previous_tmp_path'] ?? null);

            return response()->json([
                'status' => 'success',
                'tmp_path' => $tmpPath,
                'preview_url' => Storage::disk('public')->url($tmpPath),
            ]);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function store(Request $request)
    {
        $validated = $this->validateProduct($request);
        $sst = $this->normalizeSstAttributes($validated);
        $imagePath = $this->resolveProductImagePath($request);

        Product::create([
            'name' => $validated['name'],
            'sku' => $validated['sku'],
            'category' => $validated['category'],
            'unit_type' => $validated['unit_type'],
            'bulk_unit_type' => $request->filled('bulk_unit_type') ? strtoupper((string) $validated['bulk_unit_type']) : null,
            'bulk_conversion_rate' => $validated['bulk_conversion_rate'] ?? null,
            'supplier_cost_price' => $validated['supplier_cost_price'],
            'retail_selling_price' => $validated['retail_selling_price'],
            'bulk_selling_price' => $validated['bulk_selling_price'] ?? null,
            'stock_quantity' => $validated['stock_quantity'],
            'low_stock_threshold' => $validated['low_stock_threshold'],
            'lhdn_class_code' => $validated['lhdn_class_code'],
            'sst_type' => $sst['sst_type'],
            'sst_rate' => $sst['sst_rate'],
            'sst_exemption_reason' => $sst['sst_exemption_reason'],
            'description' => $validated['description'] ?? null,
            'image_path' => $imagePath,
            'status' => 'ACTIVE',
        ]);

        return redirect()->route('products.index')->with('success', 'Product added with SME unit & margin protection rules.');
    }

    public function update(Request $request, Product $product)
    {
        $validated = $this->validateProduct($request, $product);
        $sst = $this->normalizeSstAttributes($validated);

        $imagePath = $this->resolveProductImagePath($request, $product->image_path);

        $product->update([
            'name' => $validated['name'],
            'sku' => $validated['sku'],
            'category' => $validated['category'],
            'unit_type' => $validated['unit_type'],
            'bulk_unit_type' => $request->filled('bulk_unit_type') ? strtoupper((string) $validated['bulk_unit_type']) : null,
            'bulk_conversion_rate' => $validated['bulk_conversion_rate'] ?? null,
            'supplier_cost_price' => $validated['supplier_cost_price'],
            'retail_selling_price' => $validated['retail_selling_price'],
            'bulk_selling_price' => $validated['bulk_selling_price'] ?? null,
            'stock_quantity' => $validated['stock_quantity'],
            'low_stock_threshold' => $validated['low_stock_threshold'],
            'lhdn_class_code' => $validated['lhdn_class_code'],
            'sst_type' => $sst['sst_type'],
            'sst_rate' => $sst['sst_rate'],
            'sst_exemption_reason' => $sst['sst_exemption_reason'],
            'description' => $validated['description'] ?? null,
            'image_path' => $imagePath,
        ]);

        return redirect()->route('products.index')->with('success', "Product '{$product->name}' updated successfully.");
    }

    public function restock(Request $request, Product $product)
    {
        $request->validate([
            'added_quantity' => 'required|integer|min:1',
            'new_supplier_cost' => 'required|numeric|min:0.01',
            'auto_adjust_retail' => 'nullable|boolean',
        ]);

        $oldCost = (float) $product->supplier_cost_price;
        $newCost = (float) $request->new_supplier_cost;
        $currentRetail = (float) $product->retail_selling_price;
        $addedQty = (int) $request->added_quantity;

        $newMarginPercent = (($currentRetail - $newCost) / $newCost) * 100;
        $warningMessage = null;

        if ($newCost > $oldCost && $newMarginPercent < 15) {
            $recommendedRetail = round($newCost * 1.20, 2);

            if ($request->boolean('auto_adjust_retail')) {
                $currentRetail = $recommendedRetail;
                $warningMessage = 'Supplier cost rose from RM '.number_format($oldCost, 2).' to RM '.number_format($newCost, 2).'. Retail price was automatically bumped to RM '.number_format($recommendedRetail, 2).' to protect a 20% margin.';
            } else {
                $warningMessage = 'MARGIN ALERT: Supplier cost rose to RM '.number_format($newCost, 2).'! Your current retail price (RM '.number_format($currentRetail, 2).') leaves only a '.round($newMarginPercent, 1).'% margin. Recommended new retail price: RM '.number_format($recommendedRetail, 2).'.';
            }
        }

        $product->update([
            'stock_quantity' => $product->stock_quantity + $addedQty,
            'supplier_cost_price' => $newCost,
            'retail_selling_price' => $currentRetail,
        ]);

        $redirect = redirect()->route('products.index')
            ->with('success', "GRN Restock Complete: +{$addedQty} {$product->unit_type} added to {$product->name}.");

        if ($warningMessage) {
            $redirect->with('margin_warning', $warningMessage);
        }

        return $redirect;
    }

    public function report(Request $request)
    {
        $activeProducts = Product::where('status', 'ACTIVE')
            ->orderBy('name', 'asc')
            ->get();

        if ($request->query('export') === 'csv') {
            $filename = 'Inventory_Valuation_Tax_Report_'.now()->format('Y_m_d_His').'.csv';

            return response()->stream(function () use ($activeProducts): void {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, [
                    'SKU',
                    'Product Name',
                    'Category',
                    'Base Unit',
                    'LHDN Class Code',
                    'SST Type',
                    'SST Rate (%)',
                    'Stock Qty',
                    'Supplier Cost (RM)',
                    'Retail Price (RM)',
                    'Cost Valuation (RM)',
                    'Retail Valuation (RM)',
                    'Potential Margin (RM)',
                ]);

                foreach ($activeProducts as $product) {
                    $costVal = round($product->stock_quantity * (float) $product->supplier_cost_price, 2);
                    $retailVal = round($product->stock_quantity * (float) $product->retail_selling_price, 2);

                    fputcsv($handle, [
                        $product->sku,
                        $product->name,
                        $product->category,
                        $product->unit_type,
                        $product->lhdn_class_code ?? '022',
                        $product->sst_type ?? 'NONE',
                        number_format((float) ($product->sst_rate ?? 0), 2, '.', ''),
                        $product->stock_quantity,
                        number_format((float) $product->supplier_cost_price, 2, '.', ''),
                        number_format((float) $product->retail_selling_price, 2, '.', ''),
                        number_format($costVal, 2, '.', ''),
                        number_format($retailVal, 2, '.', ''),
                        number_format($retailVal - $costVal, 2, '.', ''),
                    ]);
                }

                fclose($handle);
            }, 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        $totalCostValuation = round((float) $activeProducts->sum(
            fn (Product $p): float => $p->stock_quantity * (float) $p->supplier_cost_price
        ), 2);

        $totalRetailValuation = round((float) $activeProducts->sum(
            fn (Product $p): float => $p->stock_quantity * (float) $p->retail_selling_price
        ), 2);

        $potentialGrossMargin = round($totalRetailValuation - $totalCostValuation, 2);

        $lowStockItems = $activeProducts
            ->filter(fn (Product $p): bool => $p->stock_quantity <= $p->low_stock_threshold)
            ->map(function (Product $p): array {
                $targetStock = max(1, $p->low_stock_threshold * 2);
                $reorderQty = max(1, $targetStock - $p->stock_quantity);
                $reorderCost = round($reorderQty * (float) $p->supplier_cost_price, 2);

                return [
                    'product' => $p,
                    'reorder_qty' => $reorderQty,
                    'reorder_cost' => $reorderCost,
                ];
            })
            ->values();

        $lowStockReorderCost = round((float) $lowStockItems->sum('reorder_cost'), 2);

        $taxBreakdown = $activeProducts
            ->groupBy(function (Product $p): string {
                $class = $p->lhdn_class_code ?: '022';
                $sstType = $p->sst_type ?: 'NONE';
                $sstRate = number_format((float) ($p->sst_rate ?? 0), 2, '.', '');

                return "{$class}|{$sstType}|{$sstRate}";
            })
            ->map(function ($group): array {
                /** @var Product $sample */
                $sample = $group->first();

                return [
                    'lhdn_class_code' => $sample->lhdn_class_code ?: '022',
                    'sst_type' => $sample->sst_type ?: 'NONE',
                    'sst_rate' => (float) ($sample->sst_rate ?? 0),
                    'sku_count' => $group->count(),
                    'total_units' => (int) $group->sum('stock_quantity'),
                    'cost_value' => round((float) $group->sum(fn (Product $p): float => $p->stock_quantity * (float) $p->supplier_cost_price), 2),
                    'retail_value' => round((float) $group->sum(fn (Product $p): float => $p->stock_quantity * (float) $p->retail_selling_price), 2),
                ];
            })
            ->sortBy('lhdn_class_code')
            ->values();

        $categoryPerformance = $this->financialReport->categoryMarginBreakdown();

        return view('products.report', [
            'activeSkuCount' => $activeProducts->count(),
            'totalCostValuation' => $totalCostValuation,
            'totalRetailValuation' => $totalRetailValuation,
            'potentialGrossMargin' => $potentialGrossMargin,
            'lowStockItems' => $lowStockItems,
            'lowStockReorderCost' => $lowStockReorderCost,
            'taxBreakdown' => $taxBreakdown,
            'categoryPerformance' => $categoryPerformance,
        ]);
    }

    /**
     * Validate create/update payload with retail >= cost and SST rules.
     *
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
                'required',
                'string',
                'max:50',
                $product ? Rule::unique('products', 'sku')->ignore($product->id) : Rule::unique('products', 'sku'),
            ],
            'category' => ['required', 'string', 'max:100'],
            'unit_type' => ['required', 'in:PIECE,BAG,KG,METER,BOX,TIN,ROLL,SET'],
            'bulk_unit_type' => ['nullable', 'string', 'max:20'],
            'bulk_conversion_rate' => ['nullable', 'integer', 'min:2'],
            'supplier_cost_price' => ['required', 'numeric', 'min:0'],
            'retail_selling_price' => ['required', 'numeric', 'min:0', 'gte:supplier_cost_price'],
            'bulk_selling_price' => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'low_stock_threshold' => ['required', 'integer', 'min:1'],
            'lhdn_class_code' => ['required', 'string', 'max:10'],
            'sst_type' => ['nullable', 'in:NONE,SALES_TAX,EXEMPT'],
            'sst_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'sst_exemption_reason' => ['nullable', 'string', 'max:255', 'required_if:sst_type,EXEMPT'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'retrieved_image_path' => ['nullable', 'string', 'max:255'],
        ]);
    }

    /**
     * Resolve 3-tier product image waterfall:
     * 1) Manual file upload -> 2) Manual API picker temp image -> 3) Keep existing path (or null for category SVG fallback).
     */
    private function resolveProductImagePath(Request $request, ?string $existingImagePath = null): ?string
    {
        $retrievedPath = trim((string) $request->input('retrieved_image_path', ''));

        if ($request->hasFile('image')) {
            if ($existingImagePath && Storage::disk('public')->exists($existingImagePath)) {
                Storage::disk('public')->delete($existingImagePath);
            }
            $this->imageDownloader->deleteTemp($retrievedPath);

            return $request->file('image')->store('products', 'public');
        }

        if ($retrievedPath !== '') {
            if (! $this->imageDownloader->isValidTempPath($retrievedPath) || ! Storage::disk('public')->exists($retrievedPath)) {
                throw ValidationException::withMessages([
                    'retrieved_image_path' => 'Selected retrieved product image is invalid or expired. Please search again.',
                ]);
            }

            if ($existingImagePath && Storage::disk('public')->exists($existingImagePath)) {
                Storage::disk('public')->delete($existingImagePath);
            }

            return $this->imageDownloader->promoteToPermanent($retrievedPath);
        }

        return $existingImagePath;
    }

    /**
     * Normalize SST fields so NONE/EXEMPT always persist a 0.00 tax rate.
     *
     * @param  array<string, mixed>  $validated
     * @return array{sst_type: string, sst_rate: float, sst_exemption_reason: ?string}
     */
    private function normalizeSstAttributes(array $validated): array
    {
        $sstType = $validated['sst_type'] ?? 'NONE';
        $sstRate = $sstType === 'SALES_TAX'
            ? round((float) ($validated['sst_rate'] ?? 0), 2)
            : 0.00;
        $exemptionReason = $sstType === 'EXEMPT'
            ? trim((string) ($validated['sst_exemption_reason'] ?? ''))
            : null;

        return [
            'sst_type' => $sstType,
            'sst_rate' => $sstRate,
            'sst_exemption_reason' => $exemptionReason !== '' ? $exemptionReason : null,
        ];
    }
}
