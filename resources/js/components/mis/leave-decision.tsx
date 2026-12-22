import InputError from '@/components/input-error';
import { Tag } from '@/components/mis/tags';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate, formatMonth, todayIso } from '@/lib/format';
import { type TimeOffRow } from '@/types/models';
import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';

/** A ready-to-send note for a warning. Nothing is sent from the app; it's only here to copy. */
function warningText(name: string, t: TimeOffRow, allowed: number | undefined) {
    const first = name.split(' ')[0];
    const allowance = allowed !== undefined ? ` against your allowance of ${allowed} days` : '';
    return `Hi ${first}, your leave from ${formatDate(t.start_date)} took you ${t.over_days} ${t.over_days === 1 ? 'day' : 'days'} past your paid leave for the year${allowance}. Please check with me before taking more leave this year, as further days may be taken off your salary.`;
}

/**
 * For paid leave that went past the yearly allowance: record a warning, take the extra days off a salary, or allow it.
 */
export function LeaveDecision({ timeOff, memberName, allowed }: { timeOff: TimeOffRow; memberName: string; allowed?: number }) {
    const [mode, setMode] = useState<'none' | 'warn' | 'deduct'>('none');
    const [copied, setCopied] = useState(false);
    const leaveMonth = timeOff.start_date.slice(0, 7);
    const { data, setData, post, processing, errors, transform } = useForm({
        action: 'warned' as 'warned' | 'deducted' | 'allowed',
        days: String(timeOff.over_days),
        month: leaveMonth < todayIso().slice(0, 7) ? todayIso().slice(0, 7) : leaveMonth,
        note: '',
    });
    const allErrors = errors as Record<string, string>;

    const send = (action: 'warned' | 'deducted' | 'allowed') => {
        transform((d) => ({ ...d, action }));
        post(route('time-off.decide', timeOff.id), { preserveScroll: true, onSuccess: () => setMode('none') });
    };

    if (timeOff.over_days <= 0) return null;

    if (timeOff.over_action) {
        return (
            <div className="flex flex-wrap items-center gap-2 text-xs">
                <Tag tone="gray">{timeOff.over_days} over</Tag>
                {timeOff.over_action === 'warned' && <span>Warned {formatDate(timeOff.action_on)}</span>}
                {timeOff.over_action === 'deducted' && (
                    <span>
                        {timeOff.deduct_days} {timeOff.deduct_days === 1 ? 'day' : 'days'} off the {formatMonth(timeOff.deduct_month ?? '')} salary
                    </span>
                )}
                {timeOff.over_action === 'allowed' && <span>Allowed</span>}
                {timeOff.action_note && <span className="text-muted-foreground">· {timeOff.action_note}</span>}
                <button
                    className="text-muted-foreground hover:underline"
                    onClick={() => router.delete(route('time-off.undecide', timeOff.id), { preserveScroll: true })}
                >
                    change
                </button>
                <InputError message={allErrors.action} />
            </div>
        );
    }

    return (
        <div className="grid gap-2 text-xs">
            <div className="flex flex-wrap items-center gap-2">
                <Tag tone="red">{timeOff.over_days} over allowance</Tag>
                <Button size="sm" variant="outline" className="h-7" onClick={() => setMode(mode === 'warn' ? 'none' : 'warn')}>
                    Warn
                </Button>
                <Button size="sm" variant="outline" className="h-7" onClick={() => setMode(mode === 'deduct' ? 'none' : 'deduct')}>
                    Deduct
                </Button>
                <Button size="sm" variant="ghost" className="h-7" disabled={processing} onClick={() => send('allowed')}>
                    Allow
                </Button>
            </div>
            {mode === 'warn' && (
                <div className="grid max-w-md gap-2 rounded-md border p-2">
                    <p className="text-muted-foreground">Nothing is sent from here. Copy this if you want to send it yourself:</p>
                    <p className="bg-muted rounded p-2">{warningText(memberName, timeOff, allowed)}</p>
                    <div className="flex gap-2">
                        <Button
                            size="sm"
                            variant="outline"
                            className="h-7"
                            onClick={() => {
                                navigator.clipboard?.writeText(warningText(memberName, timeOff, allowed));
                                setCopied(true);
                            }}
                        >
                            {copied ? 'Copied' : 'Copy'}
                        </Button>
                        <Input
                            className="h-7 text-xs"
                            placeholder="Note (optional)"
                            value={data.note}
                            onChange={(e) => setData('note', e.target.value)}
                        />
                        <Button size="sm" className="h-7" disabled={processing} onClick={() => send('warned')}>
                            Record warning
                        </Button>
                    </div>
                </div>
            )}
            {mode === 'deduct' && (
                <div className="flex max-w-md flex-wrap items-center gap-2 rounded-md border p-2">
                    <span>Take</span>
                    <Input
                        type="number"
                        min="0.5"
                        step="0.5"
                        max={timeOff.days}
                        className="h-7 w-16 text-xs"
                        value={data.days}
                        onChange={(e) => setData('days', e.target.value)}
                        aria-label="Days to deduct"
                    />
                    <span>days off the salary for</span>
                    <Input
                        type="month"
                        className="h-7 w-36 text-xs"
                        value={data.month}
                        onChange={(e) => setData('month', e.target.value)}
                        aria-label="Salary month"
                    />
                    <Button size="sm" className="h-7" disabled={processing} onClick={() => send('deducted')}>
                        Deduct
                    </Button>
                </div>
            )}
            <InputError message={allErrors.days ?? allErrors.month ?? allErrors.action} />
        </div>
    );
}
