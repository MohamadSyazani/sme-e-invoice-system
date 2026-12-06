<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SupplierProfile;
use DOMDocument;
use DOMElement;

class UblBuilderService
{
    /**
     * Build LHDN MyInvois-structured UBL 2.1 JSON payload.
     *
     * @return array<string, mixed>
     */
    public function toJson(Order $order, SupplierProfile $supplier): array
    {
        $order->loadMissing(['customer', 'items.product']);

        $invoiceNo = 'INV-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);
        $issueTimestamp = $order->created_at ?? now();
        $subtotal = ((float) $order->subtotal) > 0 ? (float) $order->subtotal : (float) $order->total_amount;
        $discount = (float) $order->discount_amount;
        $taxAmount = (float) $order->tax_amount;
        $grandTotal = (float) $order->total_amount;
        $taxExclusive = round(max(0, $subtotal - $discount), 2);

        $customer = $order->customer;
        $buyerName = $customer ? $customer->name : 'Walk-in Customer';
        $buyerTin = $customer && $customer->lhdn_tin ? strtoupper($customer->lhdn_tin) : MalaysianTaxIdValidator::GENERAL_PUBLIC_TIN;
        $buyerIdType = $customer && $customer->id_type ? $customer->id_type : 'NRIC';
        $buyerIdValue = $customer && $customer->id_value ? $customer->id_value : 'NA';
        $buyerAddress = $customer && $customer->address_line ? $customer->address_line : 'Counter Walk-In';
        $buyerPostcode = $customer && $customer->postcode ? $customer->postcode : $supplier->postcode;
        $buyerCity = $customer && $customer->city ? $customer->city : $supplier->city;
        $buyerState = $customer && $customer->state_code ? $customer->state_code : $supplier->state_code;

        $lines = $order->items->values()->map(function ($item, int $index): array {
            $lineSubtotal = (float) $item->subtotal;
            $lineTax = (float) $item->tax_amount;
            $sstRate = (float) $item->sst_rate;
            $classCode = $item->lhdn_class_code ?: ($item->product?->lhdn_class_code ?: '022');
            $taxCategoryId = $sstRate > 0 ? '01' : '06';

            return [
                'ID' => [['_' => (string) ($index + 1)]],
                'InvoicedQuantity' => [['_' => (int) $item->quantity, 'unitCode' => $item->unit_sold ?: 'PIECE']],
                'LineExtensionAmount' => [['_' => round($lineSubtotal, 2), 'currencyID' => 'MYR']],
                'TaxTotal' => [[
                    'TaxAmount' => [['_' => round($lineTax, 2), 'currencyID' => 'MYR']],
                    'TaxSubtotal' => [[
                        'TaxableAmount' => [['_' => round($lineSubtotal, 2), 'currencyID' => 'MYR']],
                        'TaxAmount' => [['_' => round($lineTax, 2), 'currencyID' => 'MYR']],
                        'Percent' => [['_' => round($sstRate, 2)]],
                        'TaxCategory' => [[
                            'ID' => [['_' => $taxCategoryId]],
                            'TaxScheme' => [['ID' => [['_' => 'OTH', 'schemeID' => 'UN/ECE 5153', 'schemeAgencyID' => '6']]]],
                        ]],
                    ]],
                ]],
                'Item' => [[
                    'Description' => [['_' => $item->product->name ?? 'Hardware Item']],
                    'CommodityClassification' => [[
                        'ItemClassificationCode' => [['_' => $classCode, 'listID' => 'CLASS']],
                    ]],
                ]],
                'Price' => [[
                    'PriceAmount' => [['_' => round((float) $item->unit_price, 2), 'currencyID' => 'MYR']],
                ]],
            ];
        })->all();

        $invoicePayload = [
            'ID' => [['_' => $invoiceNo]],
            'UUID' => [['_' => $order->lhdn_uuid]],
            'LongID' => [['_' => $order->lhdn_long_id]],
            'IssueDate' => [['_' => $issueTimestamp->format('Y-m-d')]],
            'IssueTime' => [['_' => $issueTimestamp->format('H:i:s\Z')]],
            'InvoiceTypeCode' => [['_' => $order->document_type_code ?: '01', 'listVersionID' => '1.0']],
            'DocumentCurrencyCode' => [['_' => 'MYR']],
        ];

        if (! empty($order->original_lhdn_uuid)) {
            $originalNo = $order->original_order_id
                ? 'INV-'.str_pad((string) $order->original_order_id, 6, '0', STR_PAD_LEFT)
                : 'INV-ORIG';
            $invoicePayload['BillingReference'] = [[
                'InvoiceDocumentReference' => [[
                    'ID' => [['_' => $originalNo]],
                    'UUID' => [['_' => $order->original_lhdn_uuid]],
                ]],
            ]];
        }

        return [
            '_D' => 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2',
            '_A' => 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2',
            '_B' => 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2',
            'Invoice' => [array_merge($invoicePayload, [
                'AccountingSupplierParty' => [[
                    'Party' => [[
                        'IndustryClassificationCode' => [['_' => $supplier->msic_code, 'name' => $supplier->business_activity]],
                        'PartyIdentification' => [
                            ['ID' => [['_' => $supplier->lhdn_tin, 'schemeID' => 'TIN']]],
                            ['ID' => [['_' => $supplier->brn_ssm, 'schemeID' => 'BRN']]],
                            ['ID' => [['_' => $supplier->sst_reg_no ?: 'NA', 'schemeID' => 'SST']]],
                        ],
                        'PostalAddress' => [[
                            'CityName' => [['_' => $supplier->city]],
                            'PostalZone' => [['_' => $supplier->postcode]],
                            'CountrySubentityCode' => [['_' => $supplier->state_code]],
                            'AddressLine' => [['Line' => [['_' => $supplier->address]]]],
                            'Country' => [['IdentificationCode' => [['_' => 'MYS']]]],
                        ]],
                        'PartyLegalEntity' => [[
                            'RegistrationName' => [['_' => $supplier->company_name]],
                        ]],
                        'Contact' => [[
                            'Telephone' => [['_' => $supplier->phone]],
                            'ElectronicMail' => [['_' => $supplier->email]],
                        ]],
                    ]],
                ]],
                'AccountingCustomerParty' => [[
                    'Party' => [[
                        'PartyIdentification' => [
                            ['ID' => [['_' => $buyerTin, 'schemeID' => 'TIN']]],
                            ['ID' => [['_' => $buyerIdValue, 'schemeID' => $buyerIdType]]],
                        ],
                        'PostalAddress' => [[
                            'CityName' => [['_' => $buyerCity]],
                            'PostalZone' => [['_' => $buyerPostcode]],
                            'CountrySubentityCode' => [['_' => $buyerState]],
                            'AddressLine' => [['Line' => [['_' => $buyerAddress]]]],
                            'Country' => [['IdentificationCode' => [['_' => 'MYS']]]],
                        ]],
                        'PartyLegalEntity' => [[
                            'RegistrationName' => [['_' => $buyerName]],
                        ]],
                    ]],
                ]],
                'TaxTotal' => [[
                    'TaxAmount' => [['_' => round($taxAmount, 2), 'currencyID' => 'MYR']],
                ]],
                'LegalMonetaryTotal' => [[
                    'LineExtensionAmount' => [['_' => round($subtotal, 2), 'currencyID' => 'MYR']],
                    'AllowanceTotalAmount' => [['_' => round($discount, 2), 'currencyID' => 'MYR']],
                    'TaxExclusiveAmount' => [['_' => $taxExclusive, 'currencyID' => 'MYR']],
                    'TaxInclusiveAmount' => [['_' => round($grandTotal, 2), 'currencyID' => 'MYR']],
                    'PayableAmount' => [['_' => round($grandTotal, 2), 'currencyID' => 'MYR']],
                ]],
                'InvoiceLine' => $lines,
            ])],
        ];
    }

    /**
     * Build LHDN MyInvois-structured UBL 2.1 XML document.
     */
    public function toXml(Order $order, SupplierProfile $supplier): string
    {
        $payload = $this->toJson($order, $supplier);
        $invoice = $payload['Invoice'][0];

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $ublNs = 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2';
        $cacNs = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';
        $cbcNs = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';

        $root = $dom->createElementNS($ublNs, 'Invoice');
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cac', $cacNs);
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cbc', $cbcNs);
        $dom->appendChild($root);

        $this->appendTextElement($dom, $root, $cbcNs, 'cbc:ID', (string) $invoice['ID'][0]['_']);
        if (! empty($invoice['UUID'][0]['_'])) {
            $this->appendTextElement($dom, $root, $cbcNs, 'cbc:UUID', (string) $invoice['UUID'][0]['_']);
        }
        $this->appendTextElement($dom, $root, $cbcNs, 'cbc:IssueDate', (string) $invoice['IssueDate'][0]['_']);
        $this->appendTextElement($dom, $root, $cbcNs, 'cbc:IssueTime', (string) $invoice['IssueTime'][0]['_']);

        $typeCode = $this->appendTextElement($dom, $root, $cbcNs, 'cbc:InvoiceTypeCode', (string) $invoice['InvoiceTypeCode'][0]['_']);
        $typeCode->setAttribute('listVersionID', '1.0');

        $this->appendTextElement($dom, $root, $cbcNs, 'cbc:DocumentCurrencyCode', 'MYR');

        if (! empty($invoice['BillingReference'][0]['InvoiceDocumentReference'][0])) {
            $refData = $invoice['BillingReference'][0]['InvoiceDocumentReference'][0];
            $billingRef = $dom->createElementNS($cacNs, 'cac:BillingReference');
            $root->appendChild($billingRef);
            $invDocRef = $dom->createElementNS($cacNs, 'cac:InvoiceDocumentReference');
            $billingRef->appendChild($invDocRef);
            $this->appendTextElement($dom, $invDocRef, $cbcNs, 'cbc:ID', (string) $refData['ID'][0]['_']);
            $this->appendTextElement($dom, $invDocRef, $cbcNs, 'cbc:UUID', (string) $refData['UUID'][0]['_']);
        }

        // Supplier Party
        $supplierData = $invoice['AccountingSupplierParty'][0]['Party'][0];
        $supplierParty = $dom->createElementNS($cacNs, 'cac:AccountingSupplierParty');
        $root->appendChild($supplierParty);
        $this->populatePartyXml($dom, $supplierParty, $cacNs, $cbcNs, $supplierData, true);

        // Customer Party
        $customerData = $invoice['AccountingCustomerParty'][0]['Party'][0];
        $customerParty = $dom->createElementNS($cacNs, 'cac:AccountingCustomerParty');
        $root->appendChild($customerParty);
        $this->populatePartyXml($dom, $customerParty, $cacNs, $cbcNs, $customerData, false);

        // Tax Total
        $taxTotal = $dom->createElementNS($cacNs, 'cac:TaxTotal');
        $root->appendChild($taxTotal);
        $taxAmountEl = $this->appendTextElement($dom, $taxTotal, $cbcNs, 'cbc:TaxAmount', number_format((float) $invoice['TaxTotal'][0]['TaxAmount'][0]['_'], 2, '.', ''));
        $taxAmountEl->setAttribute('currencyID', 'MYR');

        // Monetary Total
        $monetaryData = $invoice['LegalMonetaryTotal'][0];
        $monetaryEl = $dom->createElementNS($cacNs, 'cac:LegalMonetaryTotal');
        $root->appendChild($monetaryEl);
        foreach (['LineExtensionAmount', 'AllowanceTotalAmount', 'TaxExclusiveAmount', 'TaxInclusiveAmount', 'PayableAmount'] as $tag) {
            $el = $this->appendTextElement($dom, $monetaryEl, $cbcNs, "cbc:{$tag}", number_format((float) $monetaryData[$tag][0]['_'], 2, '.', ''));
            $el->setAttribute('currencyID', 'MYR');
        }

        // Invoice Lines
        foreach ($invoice['InvoiceLine'] as $lineData) {
            $lineEl = $dom->createElementNS($cacNs, 'cac:InvoiceLine');
            $root->appendChild($lineEl);

            $this->appendTextElement($dom, $lineEl, $cbcNs, 'cbc:ID', (string) $lineData['ID'][0]['_']);
            $qtyEl = $this->appendTextElement($dom, $lineEl, $cbcNs, 'cbc:InvoicedQuantity', (string) $lineData['InvoicedQuantity'][0]['_']);
            $qtyEl->setAttribute('unitCode', (string) $lineData['InvoicedQuantity'][0]['unitCode']);

            $extEl = $this->appendTextElement($dom, $lineEl, $cbcNs, 'cbc:LineExtensionAmount', number_format((float) $lineData['LineExtensionAmount'][0]['_'], 2, '.', ''));
            $extEl->setAttribute('currencyID', 'MYR');

            $lineTaxTotal = $dom->createElementNS($cacNs, 'cac:TaxTotal');
            $lineEl->appendChild($lineTaxTotal);
            $lineTaxAmount = $this->appendTextElement($dom, $lineTaxTotal, $cbcNs, 'cbc:TaxAmount', number_format((float) $lineData['TaxTotal'][0]['TaxAmount'][0]['_'], 2, '.', ''));
            $lineTaxAmount->setAttribute('currencyID', 'MYR');

            $lineSub = $lineData['TaxTotal'][0]['TaxSubtotal'][0];
            $subEl = $dom->createElementNS($cacNs, 'cac:TaxSubtotal');
            $lineTaxTotal->appendChild($subEl);
            $this->appendTextElement($dom, $subEl, $cbcNs, 'cbc:Percent', number_format((float) $lineSub['Percent'][0]['_'], 2, '.', ''));

            $itemEl = $dom->createElementNS($cacNs, 'cac:Item');
            $lineEl->appendChild($itemEl);
            $this->appendTextElement($dom, $itemEl, $cbcNs, 'cbc:Description', (string) $lineData['Item'][0]['Description'][0]['_']);
            $classEl = $dom->createElementNS($cacNs, 'cac:CommodityClassification');
            $itemEl->appendChild($classEl);
            $classCodeEl = $this->appendTextElement(
                $dom,
                $classEl,
                $cbcNs,
                'cbc:ItemClassificationCode',
                (string) $lineData['Item'][0]['CommodityClassification'][0]['ItemClassificationCode'][0]['_']
            );
            $classCodeEl->setAttribute('listID', 'CLASS');

            $priceEl = $dom->createElementNS($cacNs, 'cac:Price');
            $lineEl->appendChild($priceEl);
            $priceAmt = $this->appendTextElement($dom, $priceEl, $cbcNs, 'cbc:PriceAmount', number_format((float) $lineData['Price'][0]['PriceAmount'][0]['_'], 2, '.', ''));
            $priceAmt->setAttribute('currencyID', 'MYR');
        }

        return (string) $dom->saveXML();
    }

    /**
     * @param  array<string, mixed>  $partyData
     */
    private function populatePartyXml(DOMDocument $dom, DOMElement $container, string $cacNs, string $cbcNs, array $partyData, bool $includeMsic): void
    {
        $partyEl = $dom->createElementNS($cacNs, 'cac:Party');
        $container->appendChild($partyEl);

        if ($includeMsic && isset($partyData['IndustryClassificationCode'][0])) {
            $msicEl = $this->appendTextElement($dom, $partyEl, $cbcNs, 'cbc:IndustryClassificationCode', (string) $partyData['IndustryClassificationCode'][0]['_']);
            $msicEl->setAttribute('name', (string) $partyData['IndustryClassificationCode'][0]['name']);
        }

        foreach ($partyData['PartyIdentification'] as $ident) {
            $identEl = $dom->createElementNS($cacNs, 'cac:PartyIdentification');
            $partyEl->appendChild($identEl);
            $idEl = $this->appendTextElement($dom, $identEl, $cbcNs, 'cbc:ID', (string) $ident['ID'][0]['_']);
            $idEl->setAttribute('schemeID', (string) $ident['ID'][0]['schemeID']);
        }

        $postal = $partyData['PostalAddress'][0];
        $addrEl = $dom->createElementNS($cacNs, 'cac:PostalAddress');
        $partyEl->appendChild($addrEl);
        $this->appendTextElement($dom, $addrEl, $cbcNs, 'cbc:CityName', (string) $postal['CityName'][0]['_']);
        $this->appendTextElement($dom, $addrEl, $cbcNs, 'cbc:PostalZone', (string) $postal['PostalZone'][0]['_']);
        $this->appendTextElement($dom, $addrEl, $cbcNs, 'cbc:CountrySubentityCode', (string) $postal['CountrySubentityCode'][0]['_']);
        $lineWrap = $dom->createElementNS($cacNs, 'cac:AddressLine');
        $addrEl->appendChild($lineWrap);
        $this->appendTextElement($dom, $lineWrap, $cbcNs, 'cbc:Line', (string) $postal['AddressLine'][0]['Line'][0]['_']);

        $legalEl = $dom->createElementNS($cacNs, 'cac:PartyLegalEntity');
        $partyEl->appendChild($legalEl);
        $this->appendTextElement($dom, $legalEl, $cbcNs, 'cbc:RegistrationName', (string) $partyData['PartyLegalEntity'][0]['RegistrationName'][0]['_']);
    }

    private function appendTextElement(DOMDocument $dom, DOMElement $parent, string $ns, string $name, string $value): DOMElement
    {
        $el = $dom->createElementNS($ns, $name);
        $el->appendChild($dom->createTextNode($value));
        $parent->appendChild($el);

        return $el;
    }
}
