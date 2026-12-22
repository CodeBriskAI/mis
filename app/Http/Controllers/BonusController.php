<?php

namespace App\Http\Controllers;

use App\Models\Bonus;
use App\Models\Member;
use App\Services\Payroll;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BonusController extends Controller
{
    /**
     * A one-off bonus, paid with the salary of the chosen month.
     */
    public function store(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'amount' => ['required', 'numeric', 'min:1'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $month = Payroll::month($data['month']);

        if ($member->payslips()->whereDate('month', $month)->exists()) {
            throw ValidationException::withMessages(['month' => "{$month->format('F Y')} is already paid. Choose a month that isn't paid yet."]);
        }

        $member->bonuses()->create(['month' => $month, 'amount' => $data['amount'], 'reason' => $data['reason'] ?? null]);

        return back()->with('success', 'Bonus added to the '.$month->format('F Y').' salary.');
    }

    public function destroy(Bonus $bonus): RedirectResponse
    {
        if ($bonus->payslip_id) {
            throw ValidationException::withMessages(['bonus' => 'This bonus was already paid. Remove that salary first.']);
        }

        $bonus->delete();

        return back()->with('success', 'Bonus removed.');
    }
}
