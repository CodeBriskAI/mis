import { Field } from '@/components/mis/field';
import { Tag } from '@/components/mis/tags';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatMoney, formatMonth, todayIso } from '@/lib/format';
import { type Bonus } from '@/types/models';
import { router, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

/** Add a one-off bonus to a month's salary. It is paid when that month is paid. */
export function BonusForm({ memberId, defaultMonth }: { memberId: number; defaultMonth?: string }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        month: defaultMonth ?? todayIso().slice(0, 7),
        amount: '',
        reason: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('bonuses.store', memberId), { preserveScroll: true, onSuccess: () => reset('amount', 'reason') });
    };

    return (
        <form onSubmit={submit} className="grid gap-4 sm:grid-cols-4">
            <Field label="Amount" htmlFor="bonus-amount" error={errors.amount}>
                <Input
                    id="bonus-amount"
                    type="number"
                    min="1"
                    step="any"
                    value={data.amount}
                    onChange={(e) => setData('amount', e.target.value)}
                    required
                />
            </Field>
            <Field label="Pay with salary for" htmlFor="bonus-month" error={errors.month}>
                <Input id="bonus-month" type="month" value={data.month} onChange={(e) => setData('month', e.target.value)} required />
            </Field>
            <Field label="Reason" htmlFor="bonus-reason" error={errors.reason}>
                <Input
                    id="bonus-reason"
                    value={data.reason}
                    onChange={(e) => setData('reason', e.target.value)}
                    placeholder="Eid, project, performance"
                />
            </Field>
            <div className="flex items-end">
                <Button disabled={processing}>Add bonus</Button>
            </div>
        </form>
    );
}

export function BonusList({ bonuses }: { bonuses: Bonus[] }) {
    if (bonuses.length === 0) return <p className="text-muted-foreground text-sm">No bonuses.</p>;

    return (
        <ul className="space-y-1 text-sm">
            {bonuses.map((b) => (
                <li key={b.id} className="flex flex-wrap items-center gap-2">
                    <span className="w-24">{formatMonth(b.month)}</span>
                    <span className="font-medium">{formatMoney(b.amount)}</span>
                    {b.reason && <span className="text-muted-foreground">{b.reason}</span>}
                    {b.paid ? (
                        <Tag tone="green">Paid</Tag>
                    ) : (
                        <>
                            <Tag tone="amber">Not paid yet</Tag>
                            <button
                                className="text-muted-foreground text-xs hover:underline"
                                onClick={() =>
                                    window.confirm('Remove this bonus?') && router.delete(route('bonuses.destroy', b.id), { preserveScroll: true })
                                }
                            >
                                remove
                            </button>
                        </>
                    )}
                </li>
            ))}
        </ul>
    );
}
