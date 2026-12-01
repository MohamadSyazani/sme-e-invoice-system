<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawCartData = $this->input('cart_data');
        $decodedCart = is_string($rawCartData) ? json_decode($rawCartData, true) : null;

        $merge = [
            'cart_items' => (is_array($decodedCart) && array_is_list($decodedCart)) ? $decodedCart : null,
        ];

        $defaults = [
            'payment_status' => 'PAID',
            'payment_method' => 'CASH',
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'STANDARD_RECEIPT',
            'redeem_points' => 0,
        ];

        foreach ($defaults as $field => $default) {
            if (! $this->has($field)) {
                $merge[$field] = $default;
            }
        }

        $this->merge($merge);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cart_data' => ['required', 'string'],
            'cart_items' => ['required', 'array', 'min:1'],
            'cart_items.*.id' => ['required', 'integer', 'min:1', 'exists:products,id'],
            'cart_items.*.qty' => ['required', 'integer', 'min:1'],
            'cart_items.*.price' => ['required', 'numeric', 'gt:0'],
            'cart_items.*.sale_mode' => ['nullable', 'string', 'in:BASE,BULK'],
            'cart_items.*.mode' => ['nullable', 'string', 'in:BASE,BULK'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'payment_status' => ['required', 'string', 'in:PAID,CREDIT_HUTANG'],
            'payment_method' => ['required', 'string', 'in:CASH,DUITNOW_QR,BANK_TRANSFER,CREDIT_TERM'],
            'delivery_type' => ['required', 'string', 'in:COUNTER_PICKUP,SITE_DELIVERY'],
            'delivery_address' => ['nullable', 'string', 'max:500', 'required_if:delivery_type,SITE_DELIVERY'],
            'invoice_type' => ['required', 'string', 'in:STANDARD_RECEIPT,LHDN_EINVOICE'],
            'save_as_draft' => ['nullable', 'boolean'],
            'redeem_points' => ['nullable', 'integer', 'min:0'],
            'raw_ai_prompt' => ['nullable', 'string', 'max:2000'],
            'telegram_chat_id' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<int, array{id: int, qty: int, price: float, sale_mode: string}>
     */
    public function validatedCartItems(): array
    {
        return collect($this->validated('cart_items'))
            ->map(function (array $item): array {
                $mode = strtoupper((string) ($item['sale_mode'] ?? $item['mode'] ?? 'BASE'));

                return [
                    'id' => (int) $item['id'],
                    'qty' => (int) $item['qty'],
                    'price' => (float) $item['price'],
                    'sale_mode' => $mode === 'BULK' ? 'BULK' : 'BASE',
                ];
            })
            ->values()
            ->all();
    }
}
