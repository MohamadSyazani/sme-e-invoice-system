<?php

namespace App\Http\Controllers;

use App\Models\ShopExpense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateExpense($request);

        ShopExpense::create([
            'recorded_by' => Auth::id(),
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'expense_date' => $validated['expense_date'],
            'description' => trim(strip_tags((string) $validated['description'])),
        ]);

        return redirect()->route('dashboard')
            ->with('active_tab', 'expenses')
            ->with('success', 'Operating expense recorded and deducted from Net Profit.');
    }

    public function update(Request $request, ShopExpense $expense): RedirectResponse
    {
        $validated = $this->validateExpense($request);

        $expense->update([
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'expense_date' => $validated['expense_date'],
            'description' => trim(strip_tags((string) $validated['description'])),
        ]);

        return redirect()->route('dashboard')
            ->with('active_tab', 'expenses')
            ->with('success', 'Operating expense updated.');
    }

    public function destroy(ShopExpense $expense): RedirectResponse
    {
        $expense->delete();

        return redirect()->route('dashboard')
            ->with('active_tab', 'expenses')
            ->with('success', 'Operating expense deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateExpense(Request $request): array
    {
        return $request->validate([
            'category' => ['required', 'in:RENT,UTILITIES,WAGES,TRANSPORT_FUEL,MAINTENANCE,OTHER'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'expense_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
        ]);
    }
}
