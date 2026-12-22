<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\LoanRepayment;
use App\Models\Member;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoanController extends Controller
{
    public function index(Request $request): Response
    {
        $showSettled = $request->boolean('settled');

        $loans = Loan::with('member')->orderByDesc('given_on')->get()
            ->map(fn (Loan $l) => $l->toSummary())
            ->when(! $showSettled, fn ($c) => $c->filter(fn ($l) => $l['balance'] > 0))
            ->values();

        return Inertia::render('loans/index', [
            'loans' => $loans,
            'showSettled' => $showSettled,
            'members' => Member::activeIn(CarbonImmutable::today())->orderBy('name')->get(['id', 'name', 'salary']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'type' => ['required', Rule::in(['loan', 'advance'])],
            'amount' => ['required', 'numeric', 'min:1'],
            'given_on' => ['required', 'date'],
            'installment' => ['required', 'numeric', 'min:1', 'lte:amount'],
            'deduct_from' => ['required', 'date_format:Y-m'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $data['deduct_from'] = CarbonImmutable::createFromFormat('Y-m-d', $data['deduct_from'].'-01');

        Loan::create($data);

        return back()->with('success', $data['type'] === 'advance' ? 'Salary advance recorded.' : 'Loan recorded.');
    }

    public function destroy(Loan $loan): RedirectResponse
    {
        if ($loan->repayments()->whereNotNull('payslip_id')->exists()) {
            throw ValidationException::withMessages(['loan' => 'This loan has deductions from issued salaries. Remove those salaries first.']);
        }

        $loan->delete();

        return back()->with('success', 'Loan removed.');
    }

    /**
     * Record a repayment made outside of a salary, for example in cash.
     */
    public function repay(Request $request, Loan $loan): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:'.$loan->balance()],
            'paid_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $loan->repayments()->create($data);

        return back()->with('success', 'Repayment recorded.');
    }

    public function destroyRepayment(LoanRepayment $repayment): RedirectResponse
    {
        if ($repayment->payslip_id) {
            throw ValidationException::withMessages(['repayment' => 'This was deducted from a salary. Remove that salary instead.']);
        }

        $repayment->delete();

        return back()->with('success', 'Repayment removed.');
    }
}
