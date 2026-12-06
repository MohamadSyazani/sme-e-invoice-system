<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'sku',
        'name',
        'category',
        'description',
        'image_url',
        'unit_type',
        'bulk_unit_type',
        'bulk_conversion_rate',
        'lhdn_class_code',
        'sst_type',
        'sst_rate',
        'sst_exemption_reason',
        'supplier_cost_price',
        'retail_selling_price',
        'bulk_selling_price',
        'stock_quantity',
        'low_stock_threshold',
        'status',
        'image_path',
    ];

    protected function casts(): array
    {
        return [
            'supplier_cost_price' => 'decimal:2',
            'retail_selling_price' => 'decimal:2',
            'bulk_selling_price' => 'decimal:2',
            'sst_rate' => 'decimal:2',
        ];
    }

    public function getFormattedRetailPriceAttribute(): string
    {
        return 'RM '.number_format((float) $this->retail_selling_price, 2);
    }

    public function getMinimumSafePriceAttribute(): float
    {
        return round((float) $this->supplier_cost_price * 1.08, 2);
    }

    public function hasLocalImage(): bool
    {
        $path = trim((string) ($this->image_path ?? ''));

        return $path !== '' && Storage::disk('public')->exists($path);
    }

    public function getCategoryFallbackImageUrlAttribute(): string
    {
        $category = strtolower(trim((string) ($this->category ?? '')));

        $file = match (true) {
            preg_match('/cement|building|steel|sand|brick|mortar|concrete|timber|wood/', $category) === 1 => 'cement.svg',
            preg_match('/plumb|pvc|pipe|valve|tap|sanitary|water/', $category) === 1 => 'plumbing.svg',
            preg_match('/elec|wire|wiring|mcb|cable|switch|light|socket/', $category) === 1 => 'electrical.svg',
            preg_match('/paint|coat|roller|brush|varnish|primer|thinner/', $category) === 1 => 'paint.svg',
            preg_match('/tool|drill|hammer|saw|wrench|spanner|plier|screw|nail|fastener/', $category) === 1 => 'tools.svg',
            default => 'default.svg',
        };

        return asset('images/categories/'.$file);
    }

    public function getDisplayImageUrlAttribute(): string
    {
        if ($this->hasLocalImage()) {
            return Storage::disk('public')->url((string) $this->image_path);
        }

        return $this->category_fallback_image_url;
    }

    /**
     * Curated Malaysian LHDN item classification codes relevant to hardware retail.
     *
     * @return array<string, string>
     */
    public static function lhdnClassOptions(): array
    {
        return [
            '022' => '022 - Others (Standard Hardware / Retail Goods)',
            '004' => '004 - Consolidated e-Invoice',
            '008' => '008 - Construction Materials & Building Supplies',
            '020' => '020 - Hardware, Plumbing & Heating Equipment',
            '031' => '031 - Hand Tools, Power Tools & Machinery',
            '032' => '032 - Paints, Coatings & Industrial Adhesives',
        ];
    }
}
