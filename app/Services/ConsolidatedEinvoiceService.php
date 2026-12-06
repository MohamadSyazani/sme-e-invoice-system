<?php

namespace App\Services;

use App\Models\ConsolidatedBatch;
use App\Models\Order;
use App\Models\SupplierProfile;
use Carbon\Carbon;
use DomainException;
use DOMDocument;
use DOMElement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ConsolidatedEinvoiceService
{
    /**
     * Return un-invoiced walk-in POS receipts eligible for monthly consolidation in YYYY-MM.
     *
     * @return Collection<int, Order>
     */
    public function getEligibleOrders(string $period): Collection
    {
        return $this->eligibleQuery($period)
            ->with(['customer', 'user'])
            ->orderBy('created_at', 'asc')
            ->get();
    }

    /**
     * Compute the LHDN 7-day monthly consolidation deadline status in Asia/Kuala_Lumpur time.
     *
     * @return array{
     *     period: string,
     *     period_label: string,
     *     deadline_date: string,
     *     deadline_label: string,
     *     status: string,
     *     days_remaining: int,
     *     days_overdue: int,
     *     badge_label: string,
     *     tone: string
     * }
     */
    public function getDeadlineStatus(string $period, ?Carbon $now = null): array
    {
        $this->assertValidPeriod($period);

        $nowMyt = ($now ? $now->copy() : Carbon::now('Asia/Kuala_Lumpur'))
            ->setTimezone('Asia/Kuala_Lumpur');
        $periodStart = Carbon::createFromFormat('Y-m', $period, 'Asia/Kuala_Lumpur')->startOfMonth();
        $deadlineDate = $periodStart->copy()->addMonth()->day(7)->endOfDay();

        $daysDiff = (int) $nowMyt->copy()->startOfDay()->diffInDays($deadlineDate->copy()->startOfDay(), false);

        if ($daysDiff < 0) {
            $overdueDays = abs($daysDiff);
            $status = 'OVERDUE';
            $daysRemaining = 0;
            $daysOverdue = $overdueDays;
            $tone = 'danger';
            $badgeLabel = 'Overdue by '.$overdueDays.($overdueDays === 1 ? ' day' : ' days');
        } elseif ($daysDiff === 0) {
            $status = 'DUE_TODAY';
            $daysRemaining = 0;
            $daysOverdue = 0;
            $tone = 'danger';
            $badgeLabel = 'Due Today (Day 7)';
        } elseif ($daysDiff <= 7) {
            $status = 'DUE_SOON';
            $daysRemaining = $daysDiff;
            $daysOverdue = 0;
            $tone = 'warning';
            $badgeLabel = $daysDiff.($daysDiff === 1 ? ' day' : ' days').' remaining';
        } else {
            $status = 'UPCOMING';
            $daysRemaining = $daysDiff;
            $daysOverdue = 0;
            $tone = 'info';
            $badgeLabel = $daysDiff.' days remaining';
        }

        return [
            'period' => $period,
            'period_label' => $periodStart->format('F Y'),
            'deadline_date' => $deadlineDate->toDateString(),
            'deadline_label' => $deadlineDate->format('d M Y'),
            'status' => $status,
            'days_remaining' => $daysRemaining,
            'days_overdue' => $daysOverdue,
            'badge_label' => $badgeLabel,
            'tone' => $tone,
        ];
    }

    /**
     * Batch all eligible receipts for the target YYYY-MM period into a Consolidated E-Invoice.
     */
    public function createBatch(string $period, int $userId): ConsolidatedBatch
    {
        $this->assertValidPeriod($period);

        return DB::transaction(function () use ($period, $userId): ConsolidatedBatch {
            $orders = $this->eligibleQuery($period)
                ->lockForUpdate()
                ->orderBy('created_at', 'asc')
                ->get();

            if ($orders->isEmpty()) {
                throw new DomainException("No eligible pending walk-in receipts found for {$period}.");
            }

            $totalSubtotal = round((float) $orders->sum(
                fn (Order $o): float => ((float) $o->subtotal) > 0 ? (float) $o->subtotal : (float) $o->total_amount
            ), 2);
            $totalTax = round((float) $orders->sum('tax_amount'), 2);
            $totalGrand = round((float) $orders->sum('total_amount'), 2);

            $uuid = (string) Str::uuid();
            $longId = strtoupper(str_replace('-', '', $uuid)).'-CONSOL';
            $compactPeriod = str_replace('-', '', $period);
            $batchUin = 'UIN-CONSOL-'.$compactPeriod.'-'.strtoupper(Str::random(6));
            $submittedAt = now();

            $batch = ConsolidatedBatch::create([
                'batch_period' => $period,
                'batch_uin' => $batchUin,
                'lhdn_uuid' => $uuid,
                'lhdn_long_id' => $longId,
                'buyer_tin' => MalaysianTaxIdValidator::GENERAL_PUBLIC_TIN,
                'classification_code' => '004',
                'receipt_count' => $orders->count(),
                'total_subtotal' => $totalSubtotal,
                'total_tax' => $totalTax,
                'total_grand' => $totalGrand,
                'status' => 'VALID',
                'submitted_by' => $userId,
                'submitted_at' => $submittedAt,
            ]);

            Order::whereIn('id', $orders->pluck('id')->all())->update([
                'lhdn_status' => 'CONSOLIDATED',
                'lhdn_uin' => $batchUin,
                'lhdn_uuid' => $uuid,
                'lhdn_long_id' => $longId,
                'lhdn_validated_at' => $submittedAt,
                'consolidated_batch_id' => $batch->id,
            ]);

            return $batch->fresh(['orders', 'submitter']);
        });
    }

    /**
     * Export a Monthly Consolidated E-Invoice batch in UBL 2.1 JSON or XML format.
     *
     * @return array<string, mixed>|string
     */
    public function exportBatchUbl(ConsolidatedBatch $batch, string $format = 'json'): array|string
    {
        $batch->loadMissing('orders');
        $supplier = SupplierProfile::current();
        $issuedAt = $batch->submitted_at ?? $batch->created_at ?? now();

        $lines = $batch->orders->values()->map(function (Order $order, int $index) use ($batch): array {
            $lineSubtotal = ((float) $order->subtotal) > 0 ? (float) $order->subtotal : (float) $order->total_amount;
            $lineTax = (float) $order->tax_amount;
            $receiptNo = '#'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);

            return [
                'ID' => [['_' => (string) ($index + 1)]],
                'InvoicedQuantity' => [['_' => 1, 'unitCode' => 'UNIT']],
                'LineExtensionAmount' => [['_' => round($lineSubtotal, 2), 'currencyID' => 'MYR']],
                'TaxTotal' => [[
                    'TaxAmount' => [['_' => round($lineTax, 2), 'currencyID' => 'MYR']],
                ]],
                'Item' => [[
                    'Description' => [['_' => "Consolidated POS Receipt {$receiptNo} ({$batch->batch_period})"]],
                    'CommodityClassification' => [[
                        'ItemClassificationCode' => [['_' => $batch->classification_code ?: '004', 'listID' => 'CLASS']],
                    ]],
                ]],
                'Price' => [[
                    'PriceAmount' => [['_' => round($lineSubtotal, 2), 'currencyID' => 'MYR']],
                ]],
            ];
        })->all();

        $payload = [
            '_D' => 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2',
            '_A' => 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2',
            '_B' => 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2',
            'Invoice' => [[
                'ID' => [['_' => $batch->batch_uin]],
                'UUID' => [['_' => $batch->lhdn_uuid]],
                'LongID' => [['_' => $batch->lhdn_long_id]],
                'IssueDate' => [['_' => $issuedAt->format('Y-m-d')]],
                'IssueTime' => [['_' => $issuedAt->format('H:i:s\Z')]],
                'InvoiceTypeCode' => [['_' => '01', 'listVersionID' => '1.0']],
                'DocumentCurrencyCode' => [['_' => 'MYR']],
                'InvoicePeriod' => [[
                    'Description' => [['_' => $batch->batch_period]],
                ]],
                'AccountingSupplierParty' => [[
                    'Party' => [[
                        'IndustryClassificationCode' => [['_' => $supplier->msic_code, 'name' => $supplier->business_activity]],
                        'PartyIdentification' => [
                            ['ID' => [['_' => $supplier->lhdn_tin, 'schemeID' => 'TIN']]],
                            ['ID' => [['_' => $supplier->brn_ssm, 'schemeID' => 'BRN']]],
                        ],
                        'PartyLegalEntity' => [[
                            'RegistrationName' => [['_' => $supplier->company_name]],
                        ]],
                    ]],
                ]],
                'AccountingCustomerParty' => [[
                    'Party' => [[
                        'PartyIdentification' => [
                            ['ID' => [['_' => $batch->buyer_tin ?: MalaysianTaxIdValidator::GENERAL_PUBLIC_TIN, 'schemeID' => 'TIN']]],
                        ],
                        'PartyLegalEntity' => [[
                            'RegistrationName' => [['_' => 'General Public']],
                        ]],
                    ]],
                ]],
                'TaxTotal' => [[
                    'TaxAmount' => [['_' => round((float) $batch->total_tax, 2), 'currencyID' => 'MYR']],
                ]],
                'LegalMonetaryTotal' => [[
                    'LineExtensionAmount' => [['_' => round((float) $batch->total_subtotal, 2), 'currencyID' => 'MYR']],
                    'TaxExclusiveAmount' => [['_' => round((float) $batch->total_subtotal, 2), 'currencyID' => 'MYR']],
                    'TaxInclusiveAmount' => [['_' => round((float) $batch->total_grand, 2), 'currencyID' => 'MYR']],
                    'PayableAmount' => [['_' => round((float) $batch->total_grand, 2), 'currencyID' => 'MYR']],
                ]],
                'InvoiceLine' => $lines,
            ]],
        ];

        if (strtolower($format) !== 'xml') {
            return $payload;
        }

        return $this->renderBatchXml($payload['Invoice'][0]);
    }

    private function eligibleQuery(string $period): Builder
    {
        $this->assertValidPeriod($period);
        $start = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return Order::query()
            ->where(function (Builder $q): void {
                $q->where('document_type_code', '01')
                    ->orWhereNull('document_type_code');
            })
            ->where('lhdn_status', 'PENDING_CONSOLIDATION')
            ->whereNull('consolidated_batch_id')
            ->whereBetween('created_at', [$start, $end])
            ->whereDoesntHave('einvoiceRequests', function (Builder $q): void {
                $q->whereIn('status', ['PENDING', 'APPROVED']);
            });
    }

    private function assertValidPeriod(string $period): void
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) !== 1) {
            throw new DomainException('Consolidation period must use YYYY-MM format.');
        }
    }

    /**
     * @param  array<string, mixed>  $invoice
     */
    private function renderBatchXml(array $invoice): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $ublNs = 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2';
        $cacNs = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';
        $cbcNs = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';

        $root = $dom->createElementNS($ublNs, 'Invoice');
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cac', $cacNs);
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cbc', $cbcNs);
        $dom->appendChild($root);

        $this->xmlText($dom, $root, $cbcNs, 'cbc:ID', (string) $invoice['ID'][0]['_']);
        $this->xmlText($dom, $root, $cbcNs, 'cbc:UUID', (string) ($invoice['UUID'][0]['_'] ?? ''));
        $this->xmlText($dom, $root, $cbcNs, 'cbc:IssueDate', (string) $invoice['IssueDate'][0]['_']);
        $this->xmlText($dom, $root, $cbcNs, 'cbc:IssueTime', (string) $invoice['IssueTime'][0]['_']);
        $this->xmlText($dom, $root, $cbcNs, 'cbc:InvoiceTypeCode', '01');
        $this->xmlText($dom, $root, $cbcNs, 'cbc:DocumentCurrencyCode', 'MYR');

        $supParty = $dom->createElementNS($cacNs, 'cac:AccountingSupplierParty');
        $root->appendChild($supParty);
        $partyEl = $dom->createElementNS($cacNs, 'cac:Party');
        $supParty->appendChild($partyEl);
        $supData = $invoice['AccountingSupplierParty'][0]['Party'][0];
        $this->xmlText($dom, $partyEl, $cbcNs, 'cbc:IndustryClassificationCode', (string) $supData['IndustryClassificationCode'][0]['_']);
        foreach ($supData['PartyIdentification'] as $ident) {
            $identEl = $dom->createElementNS($cacNs, 'cac:PartyIdentification');
            $partyEl->appendChild($identEl);
            $idEl = $this->xmlText($dom, $identEl, $cbcNs, 'cbc:ID', (string) $ident['ID'][0]['_']);
            $idEl->setAttribute('schemeID', (string) $ident['ID'][0]['schemeID']);
        }
        $legal = $dom->createElementNS($cacNs, 'cac:PartyLegalEntity');
        $partyEl->appendChild($legal);
        $this->xmlText($dom, $legal, $cbcNs, 'cbc:RegistrationName', (string) $supData['PartyLegalEntity'][0]['RegistrationName'][0]['_']);

        $custParty = $dom->createElementNS($cacNs, 'cac:AccountingCustomerParty');
        $root->appendChild($custParty);
        $cParty = $dom->createElementNS($cacNs, 'cac:Party');
        $custParty->appendChild($cParty);
        $cIdent = $dom->createElementNS($cacNs, 'cac:PartyIdentification');
        $cParty->appendChild($cIdent);
        $cTin = $this->xmlText($dom, $cIdent, $cbcNs, 'cbc:ID', (string) $invoice['AccountingCustomerParty'][0]['Party'][0]['PartyIdentification'][0]['ID'][0]['_']);
        $cTin->setAttribute('schemeID', 'TIN');
        $cLegal = $dom->createElementNS($cacNs, 'cac:PartyLegalEntity');
        $cParty->appendChild($cLegal);
        $this->xmlText($dom, $cLegal, $cbcNs, 'cbc:RegistrationName', 'General Public');

        $taxTotal = $dom->createElementNS($cacNs, 'cac:TaxTotal');
        $root->appendChild($taxTotal);
        $taxAmt = $this->xmlText($dom, $taxTotal, $cbcNs, 'cbc:TaxAmount', number_format((float) $invoice['TaxTotal'][0]['TaxAmount'][0]['_'], 2, '.', ''));
        $taxAmt->setAttribute('currencyID', 'MYR');

        $monEl = $dom->createElementNS($cacNs, 'cac:LegalMonetaryTotal');
        $root->appendChild($monEl);
        $monData = $invoice['LegalMonetaryTotal'][0];
        foreach (['LineExtensionAmount', 'TaxExclusiveAmount', 'TaxInclusiveAmount', 'PayableAmount'] as $tag) {
            $el = $this->xmlText($dom, $monEl, $cbcNs, "cbc:{$tag}", number_format((float) $monData[$tag][0]['_'], 2, '.', ''));
            $el->setAttribute('currencyID', 'MYR');
        }

        foreach ($invoice['InvoiceLine'] as $lineData) {
            $lineEl = $dom->createElementNS($cacNs, 'cac:InvoiceLine');
            $root->appendChild($lineEl);
            $this->xmlText($dom, $lineEl, $cbcNs, 'cbc:ID', (string) $lineData['ID'][0]['_']);
            $qtyEl = $this->xmlText($dom, $lineEl, $cbcNs, 'cbc:InvoicedQuantity', (string) $lineData['InvoicedQuantity'][0]['_']);
            $qtyEl->setAttribute('unitCode', 'UNIT');
            $extEl = $this->xmlText($dom, $lineEl, $cbcNs, 'cbc:LineExtensionAmount', number_format((float) $lineData['LineExtensionAmount'][0]['_'], 2, '.', ''));
            $extEl->setAttribute('currencyID', 'MYR');

            $itemEl = $dom->createElementNS($cacNs, 'cac:Item');
            $lineEl->appendChild($itemEl);
            $this->xmlText($dom, $itemEl, $cbcNs, 'cbc:Description', (string) $lineData['Item'][0]['Description'][0]['_']);
            $classEl = $dom->createElementNS($cacNs, 'cac:CommodityClassification');
            $itemEl->appendChild($classEl);
            $codeEl = $this->xmlText($dom, $classEl, $cbcNs, 'cbc:ItemClassificationCode', (string) $lineData['Item'][0]['CommodityClassification'][0]['ItemClassificationCode'][0]['_']);
            $codeEl->setAttribute('listID', 'CLASS');
        }

        return (string) $dom->saveXML();
    }

    private function xmlText(DOMDocument $dom, DOMElement $parent, string $ns, string $name, string $value): DOMElement
    {
        $el = $dom->createElementNS($ns, $name);
        $el->appendChild($dom->createTextNode($value));
        $parent->appendChild($el);

        return $el;
    }
}
