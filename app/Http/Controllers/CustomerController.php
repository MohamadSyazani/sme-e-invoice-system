<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\MalaysianTaxIdValidator;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function __construct(
        private readonly MalaysianTaxIdValidator $taxValidator,
    ) {}

    public function index(Request $request)
    {
        $statusFilter = strtolower((string) $request->query('status', 'active'));
        if (! in_array($statusFilter, ['active', 'archived', 'all'], true)) {
            $statusFilter = 'active';
        }

        $query = Customer::query()
            ->orderBy('current_debt', 'desc')
            ->orderBy('name', 'asc');

        if ($statusFilter === 'active') {
            $query->where('status', 'ACTIVE');
        } elseif ($statusFilter === 'archived') {
            $query->where('status', 'ARCHIVED');
        }

        $customers = $query->get();
        $activeCount = Customer::where('status', 'ACTIVE')->count();
        $archivedCount = Customer::where('status', 'ARCHIVED')->count();
        $stateOptions = MalaysianTaxIdValidator::stateOptions();
        $idTypeOptions = MalaysianTaxIdValidator::idTypeOptions();

        $qrOptions = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'eccLevel' => EccLevel::M,
            'scale' => 6,
            'outputBase64' => true,
            'svgUseFillAttributes' => true,
        ]);
        $qrGenerator = new QRCode($qrOptions);
        $tradePassQrMap = [];
        foreach ($customers as $customer) {
            if ($customer->trade_code !== null) {
                $tradePassQrMap[$customer->id] = (string) $qrGenerator->render($customer->trade_code);
            }
        }

        return view('customers.index', compact(
            'customers',
            'statusFilter',
            'activeCount',
            'archivedCount',
            'stateOptions',
            'idTypeOptions',
            'tradePassQrMap'
        ));
    }

    public function store(Request $request)
    {
        $validated = $this->validateCustomerPayload($request);
        $attributes = $this->buildCustomerAttributes($validated);
        $attributes['current_debt'] = 0.00;
        $attributes['loyalty_points'] = 0;
        $attributes['status'] = 'ACTIVE';

        Customer::create($attributes);

        return redirect()->route('customers.index')->with('success', 'Customer / Contractor account registered.');
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $this->validateCustomerPayload($request, $customer);
        $attributes = $this->buildCustomerAttributes($validated);

        if ($customer->isDefaultWalkIn()) {
            $attributes['customer_type'] = 'WALK_IN';
            $attributes['credit_limit'] = 0.00;
        }

        $customer->update($attributes);

        return redirect()->route('customers.index')->with('success', "Customer '{$customer->name}' updated successfully.");
    }

    public function repayDebt(Request $request, Customer $customer)
    {
        $request->validate([
            'repayment_amount' => 'required|numeric|min:0.01',
        ]);

        $amount = (float) $request->repayment_amount;

        if ($amount > $customer->current_debt) {
            return back()->withErrors(['repayment_amount' => 'Repayment amount cannot exceed current outstanding debt (RM '.number_format((float) $customer->current_debt, 2).').']);
        }

        $customer->decrement('current_debt', $amount);

        return redirect()->route('customers.index')->with('success', 'Hutang payment of RM '.number_format($amount, 2).' recorded for '.$customer->name.'.');
    }

    public function archive(Customer $customer)
    {
        if ($customer->isDefaultWalkIn()) {
            $message = 'The default Walk-In Customer account cannot be archived.';

            return back()->withErrors(['error' => $message])->with('error', $message);
        }

        if ((float) $customer->current_debt > 0) {
            $message = "Cannot archive '{$customer->name}' while RM ".number_format((float) $customer->current_debt, 2).' Hutang debt remains unpaid.';

            return back()->withErrors(['error' => $message])->with('error', $message);
        }

        $customer->update(['status' => 'ARCHIVED']);

        return redirect()->route('customers.index')->with('success', "Customer '{$customer->name}' archived.");
    }

    public function restore(Customer $customer)
    {
        $customer->update(['status' => 'ACTIVE']);

        return redirect()->route('customers.index', ['status' => 'active'])
            ->with('success', "Customer '{$customer->name}' restored.");
    }

    public function report(Request $request)
    {
        $activeCustomers = Customer::where('status', 'ACTIVE')
            ->orderBy('current_debt', 'desc')
            ->orderBy('name', 'asc')
            ->get();

        if ($request->query('export') === 'csv') {
            $filename = 'Customer_Tax_Credit_Loyalty_Report_'.now()->format('Y_m_d_His').'.csv';

            return response()->stream(function () use ($activeCustomers): void {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, [
                    'Customer ID',
                    'Name',
                    'Phone',
                    'Tier',
                    'LHDN TIN',
                    'ID Type',
                    'ID Value',
                    'Tax Ready',
                    'Credit Limit (RM)',
                    'Current Debt (RM)',
                    'Loyalty Points',
                    'Redeemable Value (RM)',
                ]);

                foreach ($activeCustomers as $customer) {
                    $redeemableRm = floor(((int) $customer->loyalty_points) / 100) * 10;
                    fputcsv($handle, [
                        $customer->id,
                        $customer->name,
                        $customer->phone,
                        $customer->customer_type,
                        $customer->lhdn_tin ?? '-',
                        $customer->id_type ?? '-',
                        $customer->id_value ?? '-',
                        $customer->isTaxReady() ? 'YES' : 'NO',
                        number_format((float) $customer->credit_limit, 2, '.', ''),
                        number_format((float) $customer->current_debt, 2, '.', ''),
                        (int) $customer->loyalty_points,
                        number_format($redeemableRm, 2, '.', ''),
                    ]);
                }

                fclose($handle);
            }, 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        $contractors = $activeCustomers->where('customer_type', 'CONTRACTOR');
        $totalCreditLimit = round((float) $contractors->sum('credit_limit'), 2);
        $totalOutstandingHutang = round((float) $contractors->sum('current_debt'), 2);
        $overallUtilizationPct = $totalCreditLimit > 0
            ? round(($totalOutstandingHutang / $totalCreditLimit) * 100, 1)
            : 0.0;

        $highRiskContractors = $contractors
            ->filter(fn (Customer $c): bool => (float) $c->credit_limit > 0 && ((float) $c->current_debt / (float) $c->credit_limit) >= 0.80)
            ->values();

        $totalActiveCustomers = $activeCustomers->count();
        $taxReadyCount = $activeCustomers->filter(fn (Customer $c): bool => $c->isTaxReady())->count();
        $taxIncompleteCount = $totalActiveCustomers - $taxReadyCount;
        $taxReadinessPct = $totalActiveCustomers > 0
            ? round(($taxReadyCount / $totalActiveCustomers) * 100, 1)
            : 0.0;
        $incompleteBuyers = $activeCustomers->reject(fn (Customer $c): bool => $c->isTaxReady())->values();

        $totalLoyaltyPoints = (int) $activeCustomers->sum('loyalty_points');
        $totalLoyaltyLiabilityRm = round((float) $activeCustomers->sum(
            fn (Customer $c): float => floor(((int) $c->loyalty_points) / 100) * 10
        ), 2);
        $topLoyalCustomers = $activeCustomers
            ->where('loyalty_points', '>', 0)
            ->sortByDesc('loyalty_points')
            ->take(10)
            ->values();

        return view('customers.report', compact(
            'totalActiveCustomers',
            'totalCreditLimit',
            'totalOutstandingHutang',
            'overallUtilizationPct',
            'highRiskContractors',
            'taxReadyCount',
            'taxIncompleteCount',
            'taxReadinessPct',
            'incompleteBuyers',
            'totalLoyaltyPoints',
            'totalLoyaltyLiabilityRm',
            'topLoyalCustomers'
        ));
    }

    /**
     * Validate customer identity, credit tier, and Malaysian LHDN tax fields.
     *
     * @return array<string, mixed>
     */
    private function validateCustomerPayload(Request $request, ?Customer $customer = null): array
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'string',
                'max:255',
                $customer ? Rule::unique('customers', 'phone')->ignore($customer->id) : Rule::unique('customers', 'phone'),
            ],
            'email' => ['nullable', 'email', 'max:255'],
            'telegram_chat_id' => ['nullable', 'string', 'max:100'],
            'customer_type' => ['required', 'in:WALK_IN,CONTRACTOR'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'tax_registered' => ['nullable', 'boolean'],
            'lhdn_tin' => ['nullable', 'string', 'max:20'],
            'id_type' => ['nullable', 'in:BRN,NRIC,PASSPORT,ARMY'],
            'id_value' => ['nullable', 'string', 'max:30'],
            'sst_reg_no' => ['nullable', 'string', 'max:35'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'postcode' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:100'],
            'state_code' => ['nullable', 'string', 'max:5'],
        ]);

        $validator->after(function ($v) use ($request): void {
            $tin = $this->taxValidator->normalizeTin($request->input('lhdn_tin'));
            $idType = strtoupper(trim((string) $request->input('id_type', '')));
            $idValue = trim((string) $request->input('id_value', ''));
            $postcode = trim((string) $request->input('postcode', ''));
            $stateCode = trim((string) $request->input('state_code', ''));
            $taxRegistered = $request->boolean('tax_registered');

            if ($taxRegistered && $tin === null) {
                $v->errors()->add('lhdn_tin', 'LHDN TIN is required when marking a buyer as tax-registered.');
            }

            if ($tin !== null) {
                if (! $this->taxValidator->isValidTin($tin)) {
                    $v->errors()->add('lhdn_tin', 'Invalid Malaysian LHDN TIN format (e.g. C2584910200, IG1234567890, or EI00000000010).');
                } elseif ($tin !== MalaysianTaxIdValidator::GENERAL_PUBLIC_TIN) {
                    if ($idType === '') {
                        $v->errors()->add('id_type', 'ID Type (BRN/NRIC/Passport/Army) is required when a buyer LHDN TIN is provided.');
                    }
                    if ($idValue === '') {
                        $v->errors()->add('id_value', 'ID Value (BRN/NRIC/Passport/Army number) is required when a buyer LHDN TIN is provided.');
                    }
                }
            }

            if (($idType !== '' && $idValue === '') || ($idType === '' && $idValue !== '')) {
                $v->errors()->add('id_value', 'Both ID Type and ID Value must be supplied together.');
            } elseif ($idType !== '' && $idValue !== '' && ! $this->taxValidator->isValidIdValue($idType, $idValue)) {
                $v->errors()->add('id_value', "Invalid {$idType} format (BRN and NRIC require 12 digits).");
            }

            if ($postcode !== '' && ! $this->taxValidator->isValidPostcode($postcode)) {
                $v->errors()->add('postcode', 'Malaysian postcode must be exactly 5 digits.');
            }

            if ($stateCode !== '' && ! $this->taxValidator->isValidStateCode($stateCode)) {
                $v->errors()->add('state_code', 'Invalid Malaysian LHDN state code.');
            }
        });

        return $validator->validate();
    }

    /**
     * Normalize validated attributes for Customer persistence.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function buildCustomerAttributes(array $validated): array
    {
        $idType = ! empty($validated['id_type']) ? strtoupper(trim((string) $validated['id_type'])) : null;
        $idValue = $this->taxValidator->normalizeIdValue($idType, $validated['id_value'] ?? null);
        $customerType = $validated['customer_type'];

        return [
            'name' => trim((string) $validated['name']),
            'phone' => trim((string) $validated['phone']),
            'email' => ! empty($validated['email']) ? trim((string) $validated['email']) : null,
            'telegram_chat_id' => ! empty($validated['telegram_chat_id']) ? trim((string) $validated['telegram_chat_id']) : null,
            'lhdn_tin' => $this->taxValidator->normalizeTin($validated['lhdn_tin'] ?? null),
            'id_type' => $idType,
            'id_value' => $idValue,
            'sst_reg_no' => ! empty($validated['sst_reg_no']) ? trim((string) $validated['sst_reg_no']) : null,
            'address_line' => ! empty($validated['address_line']) ? trim((string) $validated['address_line']) : null,
            'postcode' => ! empty($validated['postcode']) ? trim((string) $validated['postcode']) : null,
            'city' => ! empty($validated['city']) ? trim((string) $validated['city']) : null,
            'state_code' => ! empty($validated['state_code']) ? trim((string) $validated['state_code']) : null,
            'customer_type' => $customerType,
            'credit_limit' => $customerType === 'CONTRACTOR' ? round((float) ($validated['credit_limit'] ?? 5000.00), 2) : 0.00,
        ];
    }
}
