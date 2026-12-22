import { Field } from '@/components/mis/field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatMoney, todayIso } from '@/lib/format';
import { type MemberSummary } from '@/types/models';
import { router, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

/**
 * Apply an increment after an evaluation. The amount starts at what the member's term suggests and can be changed,
 * or the evaluation can end with no increment, which starts the next term from that date.
 */
export function IncrementForm({ member, defaultDate }: { member: MemberSummary; defaultDate?: string }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        amount: member.suggested_increment ? String(member.suggested_increment) : '',
        effective_on: defaultDate ?? todayIso(),
        note: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('increments.store', member.id), { preserveScroll: true, onSuccess: () => reset('note') });
    };

    const newSalary = Number(member.salary) + Number(data.amount || 0);

    return (
        <form onSubmit={submit} className="grid gap-4 sm:grid-cols-3">
            <Field
                label="Increment amount"
                htmlFor="inc-amount"
                error={errors.amount}
                hint={member.increment_policy ? `Policy: ${member.increment_policy}` : undefined}
            >
                <Input id="inc-amount" type="number" step="any" value={data.amount} onChange={(e) => setData('amount', e.target.value)} required />
            </Field>
            <Field label="Effective from" htmlFor="inc-date" error={errors.effective_on}>
                <Input id="inc-date" type="date" value={data.effective_on} onChange={(e) => setData('effective_on', e.target.value)} required />
            </Field>
            <Field label="Note" htmlFor="inc-note" error={errors.note}>
                <Input id="inc-note" value={data.note} onChange={(e) => setData('note', e.target.value)} placeholder="Optional" />
            </Field>
            <div className="flex items-center gap-3 sm:col-span-3">
                <Button disabled={processing || !data.amount}>Apply increment</Button>
                {member.increment_policy && (
                    <Button
                        type="button"
                        variant="outline"
                        disabled={processing}
                        onClick={() =>
                            router.post(
                                route('evaluations.skip', member.id),
                                { effective_on: data.effective_on, note: data.note },
                                { preserveScroll: true, onSuccess: () => reset('note') },
                            )
                        }
                    >
                        No increment this time
                    </Button>
                )}
                <span className="text-muted-foreground text-sm">
                    {formatMoney(member.salary)} becomes <span className="text-foreground font-medium">{formatMoney(newSalary)}</span>
                </span>
            </div>
        </form>
    );
}
