<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\SupplierProfile;
use App\Models\User;
use App\Services\DnsHostResolver;
use App\Services\InvoicePdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageRetrievalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    private function samplePngBinary(): string
    {
        return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
    }

    public function test_multi_provider_search_fails_over_filters_low_res_uses_user_agent_and_tracks_fallback_query(): void
    {
        Cache::flush();
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);

        config([
            'services.http.verify_ssl' => true,
            'services.http.user_agent' => 'SME-EInvoice-Workshop2/1.0 (UTeM Academic Project)',
            'services.openverse.api_url' => 'https://api.openverse.org/v1/images/',
            'services.pixabay.api_key' => 'test-pixabay-key',
            'services.pexels.api_key' => 'test-pexels-key',
        ]);

        // Cashier is blocked from Owner-only image search
        $this->actingAs($cashier)
            ->postJson(route('products.images.search'), ['name' => 'Hammer'])
            ->assertStatus(403);

        Http::fake([
            'https://api.openverse.org/*' => Http::response(['detail' => 'Service unavailable'], 500),
            'https://pixabay.com/*' => function ($request) {
                $q = (string) ($request->data()['q'] ?? '');
                if (str_contains($q, 'GSB13RE')) {
                    return Http::response(['hits' => []], 200);
                }

                return Http::response([
                    'hits' => [
                        [
                            'id' => 101,
                            'tags' => 'power drill hardware',
                            'webformatURL' => 'https://cdn.pixabay.com/thumb/drill-101.jpg',
                            'largeImageURL' => 'https://cdn.pixabay.com/full/drill-101.jpg',
                            'imageWidth' => 800,
                            'imageHeight' => 600,
                            'pageURL' => 'https://pixabay.com/photos/drill-101/',
                        ],
                        [
                            // Too small (< 300px) -> must be filtered out
                            'id' => 102,
                            'tags' => 'tiny icon',
                            'webformatURL' => 'https://cdn.pixabay.com/thumb/tiny.jpg',
                            'largeImageURL' => 'https://cdn.pixabay.com/full/tiny.jpg',
                            'imageWidth' => 150,
                            'imageHeight' => 150,
                        ],
                        [
                            // Non-HTTPS -> must be filtered out
                            'id' => 103,
                            'tags' => 'insecure photo',
                            'webformatURL' => 'http://cdn.pixabay.com/thumb/http.jpg',
                            'largeImageURL' => 'http://cdn.pixabay.com/full/http.jpg',
                            'imageWidth' => 800,
                            'imageHeight' => 600,
                        ],
                        [
                            // Extreme banner (> 3.5:1 ratio) -> must be filtered out
                            'id' => 104,
                            'tags' => 'banner',
                            'webformatURL' => 'https://cdn.pixabay.com/thumb/banner.jpg',
                            'largeImageURL' => 'https://cdn.pixabay.com/full/banner.jpg',
                            'imageWidth' => 2000,
                            'imageHeight' => 400,
                        ],
                    ],
                ], 200);
            },
            'https://api.pexels.com/*' => function ($request) {
                $q = (string) ($request->data()['query'] ?? '');
                if (str_contains($q, 'GSB13RE')) {
                    return Http::response(['photos' => []], 200);
                }

                return Http::response([
                    'photos' => [
                        [
                            'id' => 201,
                            'alt' => 'Cordless Drill Set',
                            'width' => 1000,
                            'height' => 800,
                            'url' => 'https://www.pexels.com/photo/201/',
                            'src' => [
                                'medium' => 'https://images.pexels.com/photos/201/medium.jpg',
                                'large2x' => 'https://images.pexels.com/photos/201/large.jpg',
                            ],
                        ],
                        [
                            'id' => 202,
                            'alt' => 'Workshop Drill Kit',
                            'width' => 900,
                            'height' => 900,
                            'url' => 'https://www.pexels.com/photo/202/',
                            'src' => [
                                'medium' => 'https://images.pexels.com/photos/202/medium.jpg',
                                'large2x' => 'https://images.pexels.com/photos/202/large.jpg',
                            ],
                        ],
                    ],
                ], 200);
            },
        ]);

        $response = $this->actingAs($owner)
            ->postJson(route('products.images.search'), [
                'name' => 'Impact Drill',
                'brand' => 'Bosch',
                'model_number' => 'GSB13RE',
                'category' => 'Power Tools',
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'used_fallback_query' => true,
                'matched_query' => 'Bosch Impact Drill',
            ]);

        $candidates = $response->json('candidates');
        $this->assertCount(3, $candidates);
        $this->assertSame('pixabay', $candidates[0]['provider']);
        $this->assertSame('pexels', $candidates[1]['provider']);
        $this->assertSame(['pixabay', 'pexels'], $response->json('providers_used'));

        Http::assertSent(function ($request) {
            return $request->header('User-Agent')[0] === 'SME-EInvoice-Workshop2/1.0 (UTeM Academic Project)';
        });
    }

    public function test_image_import_cleans_up_previous_tmp_and_promotes_on_product_store_and_update(): void
    {
        Storage::fake('public');
        $owner = User::factory()->owner()->create();

        $this->mock(DnsHostResolver::class, function ($mock): void {
            $mock->shouldReceive('resolve')->with('images.example.com')->andReturn(['93.184.216.34']);
        });

        $pngBinary = $this->samplePngBinary();

        Http::fake([
            'https://images.example.com/*' => Http::response($pngBinary, 200, [
                'Content-Type' => 'image/png',
            ]),
        ]);

        // First import -> tmp file #1
        $firstImport = $this->actingAs($owner)
            ->postJson(route('products.images.import'), [
                'image_url' => 'https://images.example.com/drill-1.png',
            ])
            ->assertOk()
            ->json();

        $tmpPath1 = $firstImport['tmp_path'];
        $this->assertMatchesRegularExpression('/^products\/tmp\/[a-zA-Z0-9\-_]+\.png$/', $tmpPath1);
        Storage::disk('public')->assertExists($tmpPath1);

        // Second import passing previous_tmp_path -> tmp file #1 deleted (zero orphans!)
        $secondImport = $this->actingAs($owner)
            ->postJson(route('products.images.import'), [
                'image_url' => 'https://images.example.com/drill-2.png',
                'previous_tmp_path' => $tmpPath1,
            ])
            ->assertOk()
            ->json();

        $tmpPath2 = $secondImport['tmp_path'];
        Storage::disk('public')->assertMissing($tmpPath1);
        Storage::disk('public')->assertExists($tmpPath2);

        // Reject traversal retrieved_image_path
        $this->actingAs($owner)
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'name' => 'Evil Traversal Product',
                'sku' => 'TRV-001',
                'category' => 'Tools',
                'unit_type' => 'PIECE',
                'supplier_cost_price' => 10.00,
                'retail_selling_price' => 15.00,
                'stock_quantity' => 10,
                'low_stock_threshold' => 2,
                'lhdn_class_code' => '022',
                'retrieved_image_path' => '../.env',
            ])
            ->assertSessionHasErrors('retrieved_image_path');

        // Store product -> promotes tmpPath2 -> products/{uuid}.png
        $this->actingAs($owner)
            ->post(route('products.store'), [
                'name' => 'Bosch Drill GSB13RE',
                'sku' => 'DRL-001',
                'category' => 'Power Tools',
                'unit_type' => 'SET',
                'supplier_cost_price' => 180.00,
                'retail_selling_price' => 240.00,
                'stock_quantity' => 12,
                'low_stock_threshold' => 3,
                'lhdn_class_code' => '022',
                'sst_type' => 'NONE',
                'retrieved_image_path' => $tmpPath2,
            ])
            ->assertRedirect(route('products.index'));

        $product = Product::where('sku', 'DRL-001')->firstOrFail();
        $firstPermanentPath = (string) $product->image_path;
        $this->assertMatchesRegularExpression('/^products\/[a-zA-Z0-9\-_]+\.png$/', $firstPermanentPath);
        Storage::disk('public')->assertMissing($tmpPath2);
        Storage::disk('public')->assertExists($firstPermanentPath);

        // Update product with new retrieved tmp image -> deletes old permanent image and promotes new one
        $thirdImport = $this->actingAs($owner)
            ->postJson(route('products.images.import'), [
                'image_url' => 'https://images.example.com/drill-3.png',
            ])
            ->assertOk()
            ->json();

        $tmpPath3 = $thirdImport['tmp_path'];

        $this->actingAs($owner)
            ->put(route('products.update', $product->id), [
                'name' => 'Bosch Drill GSB13RE Updated',
                'sku' => 'DRL-001',
                'category' => 'Power Tools',
                'unit_type' => 'SET',
                'supplier_cost_price' => 180.00,
                'retail_selling_price' => 245.00,
                'stock_quantity' => 12,
                'low_stock_threshold' => 3,
                'lhdn_class_code' => '022',
                'sst_type' => 'NONE',
                'retrieved_image_path' => $tmpPath3,
            ])
            ->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertNotSame($firstPermanentPath, $product->image_path);
        Storage::disk('public')->assertMissing($firstPermanentPath);
        Storage::disk('public')->assertMissing($tmpPath3);
        Storage::disk('public')->assertExists((string) $product->image_path);
    }

    public function test_ssrf_and_payload_hardening_blocks_unsafe_urls_private_ips_redirects_oversize_and_non_images(): void
    {
        Storage::fake('public');
        $owner = User::factory()->owner()->create();

        $this->mock(DnsHostResolver::class, function ($mock): void {
            $mock->shouldReceive('resolve')->with('private-v4.test')->andReturn(['10.0.0.15']);
            $mock->shouldReceive('resolve')->with('loopback-v6.test')->andReturn(['::1']);
            $mock->shouldReceive('resolve')->with('mapped-v6.test')->andReturn(['::ffff:127.0.0.1']);
            $mock->shouldReceive('resolve')->with('public-redirect.test')->andReturn(['93.184.216.34']);
            $mock->shouldReceive('resolve')->with('evil-target.test')->andReturn(['169.254.169.254']);
            $mock->shouldReceive('resolve')->with('payload.test')->andReturn(['93.184.216.34']);
        });

        Http::fake([
            'https://public-redirect.test/*' => Http::response('', 302, [
                'Location' => 'https://evil-target.test/latest/meta-data/',
            ]),
            'https://payload.test/too-big.png' => Http::response(str_repeat('A', 5242881), 200, [
                'Content-Type' => 'image/png',
            ]),
            'https://payload.test/fake-image.png' => Http::response('<html><body>Not an image</body></html>', 200, [
                'Content-Type' => 'image/png',
            ]),
        ]);

        $blockedUrls = [
            'http://images.example.com/plain-http.png',
            'https://user:pass@payload.test/auth.png',
            'https://payload.test:8443/port.png',
            'https://localhost/admin.png',
            'https://127.0.0.1/loopback.png',
            'https://[::1]/ipv6-loopback.png',
            'https://[fc00::1]/ula.png',
            'https://[fe80::1]/link-local.png',
            'https://private-v4.test/internal.png',
            'https://loopback-v6.test/internal.png',
            'https://mapped-v6.test/internal.png',
            'https://public-redirect.test/hop.png',
            'https://payload.test/too-big.png',
            'https://payload.test/fake-image.png',
        ];

        foreach ($blockedUrls as $blockedUrl) {
            $this->actingAs($owner)
                ->postJson(route('products.images.import'), [
                    'image_url' => $blockedUrl,
                ])
                ->assertStatus(422);
        }

        $this->assertSame([], Storage::disk('public')->allFiles('products'));
    }

    public function test_manual_upload_continues_working_and_cleans_up_unused_temp_image(): void
    {
        Storage::fake('public');
        $owner = User::factory()->owner()->create();

        $unusedTmp = 'products/tmp/unused-preview-123.png';
        Storage::disk('public')->put($unusedTmp, $this->samplePngBinary());

        $manualFile = UploadedFile::fake()->createWithContent('manual-cement.png', $this->samplePngBinary());

        $this->actingAs($owner)
            ->post(route('products.store'), [
                'name' => 'Manual Upload Hammer',
                'sku' => 'MAN-001',
                'category' => 'Tools',
                'unit_type' => 'PIECE',
                'supplier_cost_price' => 15.00,
                'retail_selling_price' => 25.00,
                'stock_quantity' => 20,
                'low_stock_threshold' => 5,
                'lhdn_class_code' => '022',
                'sst_type' => 'NONE',
                'image' => $manualFile,
                'retrieved_image_path' => $unusedTmp,
            ])
            ->assertRedirect(route('products.index'));

        $product = Product::where('sku', 'MAN-001')->firstOrFail();
        $this->assertNotNull($product->image_path);
        $this->assertStringStartsWith('products/', (string) $product->image_path);
        $this->assertStringNotContainsString('/tmp/', (string) $product->image_path);
        Storage::disk('public')->assertExists((string) $product->image_path);
        Storage::disk('public')->assertMissing($unusedTmp);
    }

    public function test_malaysia_timezone_and_pdf_qr_rendering_are_configured(): void
    {
        $this->assertSame('Asia/Kuala_Lumpur', config('app.timezone'));

        $owner = User::factory()->owner()->create();
        SupplierProfile::create([
            'company_name' => 'Senawang Hardware Sdn Bhd',
            'lhdn_tin' => 'C2584910200',
            'brn_ssm' => '202401012345',
            'msic_code' => '47520',
            'business_activity' => 'Hardware retail',
            'address' => '18 Jalan Perusahaan',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
            'phone' => '06-6778899',
            'email' => 'tax@senawang.my',
            'default_sst_rate' => 0.00,
            'einvoice_auto_threshold' => 100.00,
            'simulate_validation_error' => false,
        ]);

        $order = Order::create([
            'user_id' => $owner->id,
            'subtotal' => 100.00,
            'tax_amount' => 0.00,
            'total_amount' => 100.00,
            'payment_method' => 'CASH',
            'payment_status' => 'PAID',
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'LHDN_EINVOICE',
            'document_type_code' => '01',
            'lhdn_status' => 'VALID',
            'lhdn_uuid' => '550e8400-e29b-41d4-a716-446655440000',
        ]);

        /** @var InvoicePdfService $pdfService */
        $pdfService = app(InvoicePdfService::class);
        $qrUri = $pdfService->qrCodePdfDataUri($order);

        if (extension_loaded('gd') && function_exists('imagepng')) {
            $this->assertStringStartsWith('data:image/png;base64,', $qrUri);
        } else {
            $this->assertStringStartsWith('data:image/svg+xml;base64,', $qrUri);
        }

        $pdfBinary = $pdfService->renderPdfBinary($order);
        $this->assertStringStartsWith('%PDF', $pdfBinary);
    }

    public function test_sku_query_simplification_falls_back_to_core_hardware_phrase_and_cleans_openverse_thumbnails(): void
    {
        Cache::flush();
        $owner = User::factory()->owner()->create();

        config([
            'services.http.verify_ssl' => true,
            'services.openverse.api_url' => 'https://api.openverse.org/v1/images/',
            'services.pixabay.api_key' => '',
            'services.pexels.api_key' => '',
        ]);

        Http::fake([
            'https://api.openverse.org/*' => function ($request) {
                $q = (string) ($request->data()['q'] ?? '');

                if ($q !== 'Cordless Impact Drill') {
                    return Http::response(['results' => []], 200);
                }

                return Http::response([
                    'results' => [
                        [
                            'id' => 'ov-1',
                            'title' => 'Cordless Drill on Workbench',
                            'thumbnail' => 'https://api.openverse.org/v1/images/ov-1/thumb/?format=json',
                            'url' => 'https://upload.wikimedia.org/commons/drill-1.jpg',
                            'width' => 1200,
                            'height' => 900,
                            'source' => 'wikimedia',
                            'foreign_landing_url' => 'https://commons.wikimedia.org/wiki/File:Drill1.jpg',
                            'license' => 'cc-by',
                            'license_version' => '4.0',
                        ],
                        [
                            'id' => 'ov-2',
                            'title' => 'Impact Drill Kit',
                            'thumbnail' => 'https://cdn.openverse.org/thumbs/ov-2.jpg?size=400&format=json',
                            'url' => 'https://upload.wikimedia.org/commons/drill-2.jpg',
                            'width' => 1000,
                            'height' => 800,
                            'source' => 'wikimedia',
                            'license' => 'cc0',
                            'license_version' => '1.0',
                        ],
                        [
                            'id' => 'ov-3',
                            'title' => 'Hammer Drill Empty Thumb',
                            'thumbnail' => '',
                            'url' => 'https://upload.wikimedia.org/commons/drill-3.jpg',
                            'width' => 800,
                            'height' => 600,
                            'source' => 'flickr',
                            'license' => 'by-sa',
                            'license_version' => '2.0',
                        ],
                    ],
                ], 200);
            },
        ]);

        $response = $this->actingAs($owner)
            ->postJson(route('products.images.search'), [
                'name' => 'Bosch GSB 120-LI Cordless Impact Drill',
                'brand' => 'Bosch',
                'category' => 'General Hardware',
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'used_fallback_query' => true,
                'matched_query' => 'Cordless Impact Drill',
            ]);

        $queriesTried = $response->json('queries_tried');
        $this->assertSame([
            'Bosch GSB 120-LI Cordless Impact Drill',
            'Cordless Impact Drill',
        ], $queriesTried);

        // Verify ?format=json & &format=json are stripped from thumbnails and empty thumbnail falls back to full_url
        $candidates = $response->json('candidates');
        $this->assertCount(3, $candidates);
        $this->assertSame('https://api.openverse.org/v1/images/ov-1/thumb/', $candidates[0]['thumbnail_url']);
        $this->assertSame('https://cdn.openverse.org/thumbs/ov-2.jpg?size=400', $candidates[1]['thumbnail_url']);
        $this->assertSame('https://upload.wikimedia.org/commons/drill-3.jpg', $candidates[2]['thumbnail_url']);

        // Confirm empty [] Tier 0 response was NOT cached
        $tier0CacheKey = 'product_image_search:openverse:'.sha1(strtolower('Bosch GSB 120-LI Cordless Impact Drill'));
        $this->assertNull(Cache::get($tier0CacheKey));
    }

    public function test_blank_product_image_makes_zero_outbound_calls_uses_category_svg_and_preserves_existing_image_on_edit(): void
    {
        Cache::flush();
        Storage::fake('public');
        Http::fake();

        $owner = User::factory()->owner()->create();

        // Store with blank image -> zero outbound HTTP requests, image_path = null, category SVG fallback
        $this->actingAs($owner)
            ->post(route('products.store'), [
                'name' => 'Schneider MCB 16A',
                'sku' => 'ELC-016',
                'category' => 'Electrical & Wiring',
                'unit_type' => 'PIECE',
                'supplier_cost_price' => 12.00,
                'retail_selling_price' => 20.00,
                'stock_quantity' => 25,
                'low_stock_threshold' => 5,
                'lhdn_class_code' => '022',
                'sst_type' => 'NONE',
            ])
            ->assertRedirect(route('products.index'));

        Http::assertNothingSent();

        $mcb = Product::where('sku', 'ELC-016')->firstOrFail();
        $this->assertNull($mcb->image_path);
        $this->assertFalse($mcb->hasLocalImage());
        $this->assertStringEndsWith('/images/categories/electrical.svg', $mcb->display_image_url);

        // Category mapping checks across all 6 SVG categories
        $categoryCases = [
            'Cement & Building' => 'cement.svg',
            'Plumbing & PVC' => 'plumbing.svg',
            'Electrical' => 'electrical.svg',
            'Paint & Coatings' => 'paint.svg',
            'Hand Tools' => 'tools.svg',
            'General Hardware' => 'default.svg',
        ];
        foreach ($categoryCases as $cat => $expectedSvg) {
            $sample = new Product(['category' => $cat, 'image_path' => null]);
            $this->assertStringEndsWith('/images/categories/'.$expectedSvg, $sample->display_image_url);
        }

        // Edit a product with an existing local image without uploading/picking -> keeps existing image_path untouched
        $existingPath = 'products/existing-cement.png';
        Storage::disk('public')->put($existingPath, $this->samplePngBinary());

        $cement = Product::create([
            'sku' => 'CEM-KEEP-01',
            'name' => 'YTL Cement 50kg',
            'category' => 'Cement',
            'unit_type' => 'BAG',
            'lhdn_class_code' => '008',
            'supplier_cost_price' => 15.00,
            'retail_selling_price' => 22.00,
            'stock_quantity' => 40,
            'low_stock_threshold' => 10,
            'status' => 'ACTIVE',
            'image_path' => $existingPath,
        ]);

        $this->actingAs($owner)
            ->put(route('products.update', $cement->id), [
                'name' => 'YTL Cement 50kg Revised',
                'sku' => 'CEM-KEEP-01',
                'category' => 'Cement',
                'unit_type' => 'BAG',
                'supplier_cost_price' => 15.00,
                'retail_selling_price' => 23.00,
                'stock_quantity' => 45,
                'low_stock_threshold' => 10,
                'lhdn_class_code' => '008',
                'sst_type' => 'NONE',
            ])
            ->assertRedirect(route('products.index'));

        Http::assertNothingSent();
        $this->assertSame($existingPath, $cement->fresh()->image_path);
        $this->assertTrue($cement->fresh()->hasLocalImage());

        // Fresh git clone scenario: image_path exists in DB, file is missing from disk -> SVG fallback
        $cloned = Product::create([
            'sku' => 'CLN-001',
            'name' => 'Nippon Paint Roller',
            'category' => 'Paint',
            'unit_type' => 'PIECE',
            'lhdn_class_code' => '032',
            'supplier_cost_price' => 8.00,
            'retail_selling_price' => 14.00,
            'stock_quantity' => 15,
            'low_stock_threshold' => 3,
            'status' => 'ACTIVE',
            'image_path' => 'products/missing-after-git-clone.png',
        ]);

        $this->assertFalse($cloned->hasLocalImage());
        $this->assertStringEndsWith('/images/categories/paint.svg', $cloned->display_image_url);

        // Inventory, Edit, and POS pages render fallback SVGs cleanly
        $this->actingAs($owner)->get(route('products.index'))
            ->assertOk()
            ->assertSee('images/categories/electrical.svg')
            ->assertSee('images/categories/paint.svg');

        $this->actingAs($owner)->get(route('products.edit', $cloned->id))
            ->assertOk()
            ->assertSee('images/categories/paint.svg');

        $this->actingAs($owner)->get(route('pos'))
            ->assertOk()
            ->assertSee('images/categories/electrical.svg')
            ->assertSee('images/categories/paint.svg');
    }
}
