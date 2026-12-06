<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AiOrderParserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_direct_ai_order_parser_matches_in_stock_items_and_returns_unavailable_items(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);
        config(['services.groq.api_key' => 'test-groq-key', 'services.http.verify_ssl' => true]);

        $pipe = Product::create([
            'sku' => 'PAR-PVC-01',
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
            'sku' => 'PAR-TAPE-02',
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

        $outOfStock = Product::create([
            'sku' => 'PAR-OOS-03',
            'name' => 'Claw Hammer 16oz',
            'category' => 'Tools',
            'unit_type' => 'PIECE',
            'lhdn_class_code' => '022',
            'supplier_cost_price' => 12.00,
            'retail_selling_price' => 18.00,
            'stock_quantity' => 0,
            'low_stock_threshold' => 5,
            'status' => 'ACTIVE',
        ]);

        $archived = Product::create([
            'sku' => 'PAR-ARC-04',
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
                                'is_project_estimate' => true,
                                'project_summary' => 'Should never leak into response',
                                'items' => [
                                    ['product_id' => $pipe->id, 'qty' => 2, 'sale_mode' => 'BULK'],
                                    ['product_id' => $tape->id, 'qty' => 3, 'sale_mode' => 'BULK'],
                                    ['product_id' => $outOfStock->id, 'qty' => 1, 'sale_mode' => 'BASE'],
                                    ['product_id' => $archived->id, 'qty' => 1, 'sale_mode' => 'BASE'],
                                    ['product_id' => 999999, 'qty' => 1, 'sale_mode' => 'BASE'],
                                ],
                                'unavailable_items' => ['<b>Brass Elbow 20mm</b>'],
                            ]),
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($cashier)
            ->postJson(route('pos.parse.ai'), [
                'raw_text' => '2 bundle paip PVC 20mm, 3 roll tape, 1 tukul, 1 brass elbow 20mm',
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'items' => [
                    ['product_id' => $pipe->id, 'qty' => 2, 'sale_mode' => 'BULK'],
                    // $tape has no bulk_unit_type so BULK is safely normalized to BASE
                    ['product_id' => $tape->id, 'qty' => 3, 'sale_mode' => 'BASE'],
                ],
                'unavailable_items' => [
                    'Brass Elbow 20mm',
                    'Claw Hammer 16oz (out of stock)',
                ],
            ]);

        $payload = $response->json();
        $this->assertCount(2, $payload['items']);
        $this->assertArrayNotHasKey('project_summary', $payload);
        $this->assertArrayNotHasKey('is_project_estimate', $payload);
        $this->assertArrayNotHasKey('detected_intent', $payload);
        $this->assertArrayNotHasKey('mode', $payload);

        Http::assertSent(function (HttpClientRequest $request): bool {
            $data = $request->data();
            $systemPrompt = (string) ($data['messages'][0]['content'] ?? '');

            return ($data['temperature'] ?? null) == 0.0
                && ! str_contains(strtolower($systemPrompt), 'estimator')
                && ! str_contains(strtolower($systemPrompt), 'project_summary');
        });
    }

    public function test_direct_ai_order_parser_sanitizes_upstream_failures_and_unreadable_json(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);
        config(['services.groq.api_key' => 'test-groq-key', 'services.http.verify_ssl' => true]);

        Http::fakeSequence('https://api.groq.com/*')
            ->push([
                'error' => ['message' => 'Internal Groq upstream secret stack trace'],
            ], 500)
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => 'not valid json output',
                    ],
                ]],
            ], 200);

        Log::spy();

        $this->actingAs($cashier)
            ->postJson(route('pos.parse.ai'), [
                'raw_text' => '5 beg simen YTL',
            ])
            ->assertStatus(500)
            ->assertJson([
                'status' => 'error',
                'message' => 'Unable to parse order right now. Please add items manually from the catalog.',
            ])
            ->assertDontSee('Internal Groq upstream secret stack trace');

        Log::shouldHaveReceived('error')->once();

        $this->actingAs($cashier)
            ->postJson(route('pos.parse.ai'), [
                'raw_text' => '5 beg simen YTL',
            ])
            ->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'message' => 'AI returned an unreadable format.',
            ]);
    }
}
