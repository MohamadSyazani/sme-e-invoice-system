<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $totalCustomers = Customer::where('status', 'ACTIVE')->count();
        $totalWalkIn = Customer::where('status', 'ACTIVE')
            ->where('customer_type', 'WALK_IN')->count();
        $totalContractors = Customer::where('status', 'ACTIVE')
            ->where('customer_type', 'CONTRACTOR')->count();
        $totalArchived = Customer::where('status', 'ARCHIVED')->count();

        $query = Customer::where('status', 'ACTIVE');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();

            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('phone', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('tin', 'LIKE', "%{$search}%")
                    ->orWhere('brn', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('customer_type')) {
            $query->where('customer_type', $request->input('customer_type'));
        }

        $customers = $query->latest()->paginate(10)->withQueryString();

        return view('customers.index', compact(
            'customers',
            'totalCustomers',
            'totalWalkIn',
            'totalContractors',
            'totalArchived'
        ));
    }

    public function create()
    {
        return view('customers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'customer_type' => ['required', Rule::in(['WALK_IN', 'CONTRACTOR'])],
            'tin' => ['nullable', 'required_if:customer_type,CONTRACTOR', 'string', 'max:255'],
            'brn' => ['nullable', 'required_if:customer_type,CONTRACTOR', 'string', 'max:255'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($validated['customer_type'] === 'WALK_IN') {
            $validated['tin'] = null;
            $validated['brn'] = null;
        }

        $validated['credit_limit'] = $validated['credit_limit'] ?? 0;
        $validated['current_debt'] = 0;
        $validated['loyalty_points'] = 0;
        $validated['status'] = 'ACTIVE';

        Customer::create($validated);

        return redirect()->route('customers.index')
            ->with('success', 'Customer added successfully!');
    }

    public function show(Customer $customer)
    {
        return view('customers.show', compact('customer'));
    }

    public function edit(Customer $customer)
    {
        if (!$customer->isActive()) {
            return redirect()->route('customers.index')
                ->with('error', 'Archived customers cannot be edited.');
        }

        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        if (!$customer->isActive()) {
            return redirect()->route('customers.index')
                ->with('error', 'Archived customers cannot be updated.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'customer_type' => ['required', Rule::in(['WALK_IN', 'CONTRACTOR'])],
            'tin' => ['nullable', 'required_if:customer_type,CONTRACTOR', 'string', 'max:255'],
            'brn' => ['nullable', 'required_if:customer_type,CONTRACTOR', 'string', 'max:255'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($validated['customer_type'] === 'WALK_IN') {
            $validated['tin'] = null;
            $validated['brn'] = null;
        }

        // Do not overwrite current_debt or loyalty_points here.
        $customer->update($validated);

        return redirect()->route('customers.index')
            ->with('success', 'Customer updated successfully!');
    }

    public function archive(Customer $customer)
    {
        if (!$customer->isActive()) {
            return back()->with('error', 'Customer is already archived.');
        }

        if ($customer->customer_type === 'WALK_IN') {
            return back()->with('error', 'The Walk-In customer cannot be archived.');
        }

        $customer->update(['status' => 'ARCHIVED']);

        return redirect()->route('customers.index')
            ->with('success', 'Customer archived successfully!');
    }

    public function archived()
    {
        $customers = Customer::where('status', 'ARCHIVED')
            ->latest()->paginate(10);

        return view('customers.archived', compact('customers'));
    }

    public function restore(Customer $customer)
    {
        if ($customer->status !== 'ARCHIVED') {
            return back()->with('error', 'Customer is not archived.');
        }

        $customer->update(['status' => 'ACTIVE']);

        return redirect()->route('customers.archived')
            ->with('success', 'Customer restored successfully!');
    }
}
