import { Field } from '@/components/mis/field';
import { NativeSelect } from '@/components/mis/native-select';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatMoney, shiftMonth, todayIso } from '@/lib/format';
import { type Option } from '@/types/models';
import { useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export function LoanForm({ members, memberId }: { members?: Option[]; memberId?: number }) {
    const nextMonth = shiftMonth(todayIso().slice(0, 7), 1);
    const { data, setData, post, processing, errors, reset } = useForm({
        member_id: memberId ? String(memberId) : '',
        type: 'loan',
        amount: '',
        given_on: todayIso(),
        installment: '',
        deduct_from: nextMonth,
        note: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('loans.store'), { preserveScroll: true, onSuccess: () => reset('amount', 'installment', 'note') });
    };

    const months = Number(data.amount) > 0 && Number(data.installment) > 0 ? Math.ceil(Number(data.amount) / Number(data.installment)) : null;

    return (
        <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {!memberId && (
                <Field label="Member" htmlFor="loan-member" error={errors.member_id}>
                    <NativeSelect id="loan-member" value={data.member_id} onChange={(e) => setData('member_id', e.target.value)} required>
                        <option value="">Choose a member</option>
                        {members?.map((m) => (
                            <option key={m.id} value={m.id}>
                                {m.name}
                            </option>
                        ))}
                    </NativeSelect>
                </Field>
            )}
            <Field label="Type" htmlFor="loan-type" error={errors.type}>
                <NativeSelect id="loan-type" value={data.type} onChange={(e) => setData('type', e.target.value)}>
                    <option value="loan">Loan</option>
                    <option value="advance">Advance</option>
                </NativeSelect>
            </Field>
            <Field label="Amount given" htmlFor="loan-amount" error={errors.amount}>
                <Input
                    id="loan-amount"
                    type="number"
                    min="1"
                    step="any"
                    value={data.amount}
                    onChange={(e) => setData('amount', e.target.value)}
                    required
                />
            </Field>
            <Field label="Given on" htmlFor="loan-date" error={errors.given_on}>
                <Input id="loan-date" type="date" value={data.given_on} onChange={(e) => setData('given_on', e.target.value)} required />
            </Field>
            <Field label="Deduct from each salary" htmlFor="loan-installment" error={errors.installment}>
                <Input
                    id="loan-installment"
                    type="number"
                    min="1"
                    step="any"
                    value={data.installment}
                    onChange={(e) => setData('installment', e.target.value)}
                    required
                />
            </Field>
            <Field label="Start deducting from" htmlFor="loan-from" error={errors.deduct_from}>
                <Input id="loan-from" type="month" value={data.deduct_from} onChange={(e) => setData('deduct_from', e.target.value)} required />
            </Field>
            <Field label="Note" htmlFor="loan-note" error={errors.note} className="lg:col-span-2">
                <Input id="loan-note" value={data.note} onChange={(e) => setData('note', e.target.value)} placeholder="Optional" />
            </Field>
            <div className="flex items-center gap-3 sm:col-span-2 lg:col-span-4">
                <Button disabled={processing}>Record {data.type}</Button>
                {months && (
                    <span className="text-muted-foreground text-sm">
                        {formatMoney(data.installment)} a month, repaid in {months} {months === 1 ? 'salary' : 'salaries'}
                    </span>
                )}
            </div>
        </form>
    );
}
