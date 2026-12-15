<?php

namespace App\Http\Controllers;

use App\Models\Increment;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IncrementController extends Controller
{
    public function store(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'not_in:0'],
            'effective_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $latest = $member->increments()->first();
        if ($latest && $latest->effective_on->gt($data['effective_on'])) {
            throw ValidationException::withMessages(['effective_on' => 'The date has to be on or after the last increment ('.$latest->effective_on->toFormattedDateString().').']);
        }

        DB::transaction(function () use ($member, $data) {
            $previous = $member->salary;
            $new = round($previous + (float) $data['amount'], 2);

            $member->increments()->create([
                'effective_on' => $data['effective_on'],
                'previous_salary' => $previous,
                'amount' => round((float) $data['amount'], 2),
                'new_salary' => $new,
                'note' => $data['note'] ?? null,
            ]);

            $member->update(['salary' => $new]);
        });

        return back()->with('success', 'Increment applied. New salary is '.number_format($member->fresh()->salary).'.');
    }

    /**
     * Undo the latest increment and restore the salary before it.
     */
    public function destroy(Increment $increment): RedirectResponse
    {
        $member = $increment->member;

        if ($member->increments()->first()?->id !== $increment->id) {
            throw ValidationException::withMessages(['increment' => 'Only the latest increment can be removed.']);
        }

        DB::transaction(function () use ($member, $increment) {
            $member->update(['salary' => $increment->previous_salary]);
            $increment->delete();
        });

        return back()->with('success', 'Increment removed.');
    }
}
