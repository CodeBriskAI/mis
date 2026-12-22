<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EvaluationController extends Controller
{
    /**
     * Who is due for an evaluation (or will be within a month), and who comes up later.
     */
    public function index(): Response
    {
        $today = CarbonImmutable::today();
        $soon = $today->addMonthNoOverflow();

        $rows = Member::activeIn($today)->orderBy('name')->get()
            ->filter(fn (Member $m) => $m->nextIncrementDueOn() !== null)
            ->map(function (Member $m) use ($today) {
                $last = $m->increments()->first();

                return [
                    ...MemberController::summary($m),
                    'last_review' => $last ? [
                        'on' => $last->effective_on->toDateString(),
                        'amount' => $last->amount,
                    ] : null,
                    'months_overdue' => $m->incrementOverdue() ? (int) $m->nextIncrementDueOn()->diffInMonths($today) : 0,
                ];
            })
            ->sortBy('increment_due_on')
            ->values();

        return Inertia::render('evaluations/index', [
            'due' => $rows->filter(fn ($r) => $r['increment_due_on'] <= $soon->toDateString())->values(),
            'later' => $rows->filter(fn ($r) => $r['increment_due_on'] > $soon->toDateString())->values(),
            'withoutTerm' => Member::activeIn($today)->whereNull('increment_every_months')->orderBy('name')->get(['id', 'name']),
            'today' => $today->toDateString(),
        ]);
    }

    /**
     * Record an evaluation that ends with no increment, so the next one is due a full term later.
     */
    public function skip(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'effective_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $latest = $member->increments()->first();
        if ($latest && $latest->effective_on->gt($data['effective_on'])) {
            throw ValidationException::withMessages(['effective_on' => 'The date has to be on or after the last increment ('.$latest->effective_on->toFormattedDateString().').']);
        }

        $member->increments()->create([
            'effective_on' => $data['effective_on'],
            'previous_salary' => $member->salary,
            'amount' => 0,
            'new_salary' => $member->salary,
            'note' => ($data['note'] ?? null) ?: 'Evaluated, no increment this time',
        ]);

        $next = $member->fresh()->nextIncrementDueOn();

        return back()->with('success', "Recorded no increment for {$member->name}.".($next ? ' Next evaluation '.$next->toFormattedDateString().'.' : ''));
    }
}
