<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiProjectEstimatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_pos_ai_project_estimator_returns_sanitized_bundle_and_keeps_direct_mode_compatible(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);
        config(['services.groq.api_key' => 'test-groq-key', 'services.http.verify_ssl' => true]);

        $pipe = Product::create([
            'sku' => 'EST-PVC-01',
            'name' => 'PVC Pipe 20mm 3m',
            'category' => 'Plumbing',
            'unit_type' => 'PIECE',
            'bulk_unit_type' => 'BUNDLE',
            'bulk_conversion_rate' => 10,
            'lhdn_class_code' => '022',
            'supplier_cost_price' => 6.00,
            'retail_selling_price' => 10.00,
            'bulk_selling_price' => 92.00,
            'stock_quantity' => 50,
            'low_stock_threshold' => 5,
            'status' => 'ACTIVE',
        ]);

        $tape = Product::create([
            'sku' => 'EST-TAPE-02',
            'name' => 'PTFE Thread Seal Tape',
            'category' => 'Plumbing',
            'unit_type' => 'ROLL',
            'lhdn_class_code' => '022',
            'supplier_cost_price' => 1.00,
            'retail_selling_price' => 2.50,
            'stock_quantity' => 80,
            'low_stock_threshold' => 10,
            'status' => 'ACTIVE',
        ]);

        $archived = Product::create([
            'sku' => 'EST-ARC-03',
            'name' => 'Discontinued Valve',
            'category' => 'Plumbing',
            'unit_type' => 'PIECE',
            'lhdn_class_code' => '022',
            'supplier_cost_price' => 8.00,
            'retail_selling_price' => 12.00,
            'stock_quantity' => 5,
            'low_stock_threshold' => 2,
            'status' => 'ARCHIVED',
        ]);

        Http::fake([
            'https://api.groq.com/*' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode([
                                'status' => 'success',
                                'project_summary' => 'Sink leak repair bundle.<script>alert(1)</script>',
                                'items' => [
                                    ['product_id' => $pipe->id, 'qty' => 2, 'sale_mode' => 'BASE'],
                                    ['product_id' => $tape->id, 'qty' => 3, 'sale_mode' => 'BULK'],
                                    ['product_id' => $archived->id, 'qty' => 1, 'sale_mode' => 'BASE'],
                                    ['product_id' => 999999, 'qty' => 1, 'sale_mode' => 'BASE'],
                                ],
                                'unmatched' => ['<b>Brass Elbow 20mm</b>'],
                            ]),
                        ],
                    ],
                ],
            ], 200),
        ]);

        // Estimator mode returns sanitized project_summary + catalog-filtered items
        $estimatorResponse = $this->actingAs($cashier)
            ->postJson(route('pos.parse.ai'), [
                'raw_text' => 'Customer wants to fix a leaking PVC pipe under sink',
                'mode' => 'estimator',
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'mode' => 'estimator',
                'project_summary' => 'Sink leak repair bundle.alert(1)',
                'items' => [
                    ['product_id' => $pipe->id, 'qty' => 2, 'sale_mode' => 'BASE'],
                    // $tape has no bulk_unit_type so BULK is safely normalized to BASE
                    ['product_id' => $tape->id, 'qty' => 3, 'sale_mode' => 'BASE'],
                ],
                'unmatched' => ['Brass Elbow 20mm'],
            ]);

        $this->assertCount(2, $estimatorResponse->json('items'));
        $this->assertStringNotContainsString('<script>', (string) $estimatorResponse->json('project_summary'));

        // Explicit direct mode keeps backward compatibility
        $this->actingAs($cashier)
            ->postJson(route('pos.parse.ai'), [
                'raw_text' => '2 PVC Pipe 20mm',
                'mode' => 'direct',
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'mode' => 'direct',
                'detected_intent' => 'direct',
            ]);

        // Invalid mode returns 422
        $this->actingAs($cashier)
            ->postJson(route('pos.parse.ai'), [
                'raw_text' => '2 PVC Pipe',
                'mode' => 'invalid_mode',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('mode');
    }

    public function test_pos_smart_ai_auto_mode_detects_direct_and_estimator_intents(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);
        config(['services.groq.api_key' => 'test-groq-key', 'services.http.verify_ssl' => true]);

        $pipe = Product::create([
            'sku' => 'AUTO-PVC-01',
            'name' => 'PVC Pipe 20mm 3m',
            'category' => 'Plumbing',
            'unit_type' => 'PIECE',
            'lhdn_class_code' => '022',
            'supplier_cost_price' => 6.00,
            'retail_selling_price' => 10.00,
            'stock_quantity' => 40,
            'low_stock_threshold' => 5,
            'status' => 'ACTIVE',
        ]);

        Http::fakeSequence('https://api.groq.com/*')
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'status' => 'success',
                            'detected_intent' => 'direct',
                            'items' => [
                                ['product_id' => $pipe->id, 'qty' => 4, 'sale_mode' => 'BASE'],
                            ],
                            'unmatched' => ['Simen Putih'],
                        ]),
                    ],
                ]],
            ], 200)
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'status' => 'success',
                            'detected_intent' => 'estimator',
                            'project_summary' => 'Sink repair materials.<img src=x onerror=alert(1)>',
                            'items' => [
                                ['product_id' => $pipe->id, 'qty' => 2, 'sale_mode' => 'BASE'],
                            ],
                            'unmatched' => ['<b>Solvent Glue</b>'],
                        ]),
                    ],
                ]],
            ], 200);

        // Omitting mode defaults to 'auto' and resolves direct intent cleanly
        $directAuto = $this->actingAs($cashier)
            ->postJson(route('pos.parse.ai'), [
                'raw_text' => '4 paip PVC dan simen putih',
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'mode' => 'auto',
                'detected_intent' => 'direct',
                'items' => [
                    ['product_id' => $pipe->id, 'qty' => 4, 'sale_mode' => 'BASE'],
                ],
                'unmatched' => ['Simen Putih'],
            ]);

        $this->assertArrayNotHasKey('project_summary', $directAuto->json());

        // Explicit mode='auto' detects estimator intent and sanitizes summary & unmatched items
        $estimatorAuto = $this->actingAs($cashier)
            ->postJson(route('pos.parse.ai'), [
                'raw_text' => 'Baiki paip sinki bocor',
                'mode' => 'auto',
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'mode' => 'auto',
                'detected_intent' => 'estimator',
                'project_summary' => 'Sink repair materials.',
                'items' => [
                    ['product_id' => $pipe->id, 'qty' => 2, 'sale_mode' => 'BASE'],
                ],
                'unmatched' => ['Solvent Glue'],
            ]);

        $this->assertStringNotContainsString('<img', (string) $estimatorAuto->json('project_summary'));
    }
}
