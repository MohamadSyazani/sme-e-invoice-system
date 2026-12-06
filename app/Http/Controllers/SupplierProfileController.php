<?php

namespace App\Http\Controllers;

use App\Models\SupplierProfile;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplierProfileController extends Controller
{
    public function edit()
    {
        $profile = SupplierProfile::current();
        $stateOptions = SupplierProfile::stateOptions();
        $errorCodeOptions = SupplierProfile::errorCodeOptions();

        return view('settings.supplier', compact('profile', 'stateOptions', 'errorCodeOptions'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:150'],
            'lhdn_tin' => ['required', 'string', 'regex:/^[A-Z0-9]{10,14}$/i'],
            'brn_ssm' => ['required', 'string', 'max:30'],
            'sst_reg_no' => ['nullable', 'string', 'max:35'],
            'msic_code' => ['required', 'digits:5'],
            'business_activity' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'postcode' => ['required', 'string', 'max:10'],
            'city' => ['required', 'string', 'max:100'],
            'state_code' => ['required', Rule::in(array_keys(SupplierProfile::stateOptions()))],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:150'],
            'default_sst_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'einvoice_auto_threshold' => ['required', 'numeric', 'min:0'],
            'simulate_validation_error' => ['nullable', 'boolean'],
            'simulated_error_code' => ['nullable', 'string', 'max:60', 'required_if:simulate_validation_error,1'],
        ]);

        $simulateError = $request->boolean('simulate_validation_error');

        $attributes = [
            'company_name' => trim($validated['company_name']),
            'lhdn_tin' => strtoupper(trim($validated['lhdn_tin'])),
            'brn_ssm' => trim($validated['brn_ssm']),
            'sst_reg_no' => ! empty($validated['sst_reg_no']) ? trim($validated['sst_reg_no']) : null,
            'msic_code' => trim($validated['msic_code']),
            'business_activity' => trim($validated['business_activity']),
            'address' => trim($validated['address']),
            'postcode' => trim($validated['postcode']),
            'city' => trim($validated['city']),
            'state_code' => $validated['state_code'],
            'phone' => trim($validated['phone']),
            'email' => trim($validated['email']),
            'default_sst_rate' => round((float) $validated['default_sst_rate'], 2),
            'einvoice_auto_threshold' => round((float) $validated['einvoice_auto_threshold'], 2),
            'simulate_validation_error' => $simulateError,
            'simulated_error_code' => $simulateError ? trim((string) ($validated['simulated_error_code'] ?? 'ERR_INVALID_BUYER_TIN')) : null,
        ];

        $profile = SupplierProfile::query()->first();
        if ($profile) {
            $profile->update($attributes);
        } else {
            SupplierProfile::create($attributes);
        }

        return redirect()
            ->route('settings.supplier.edit')
            ->with('success', 'Supplier LHDN E-Invoice Profile & Simulator Settings updated.');
    }
}
