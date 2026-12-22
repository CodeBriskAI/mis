import { Field } from '@/components/mis/field';
import { NativeSelect } from '@/components/mis/native-select';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatMoney, formatMonth, shiftMonth, todayIso } from '@/lib/format';
import { type Option } from '@/types/models';
import { useForm } from '@inertiajs/react';
import { FormEventHandler, useState } from 'react';

type Kind = 'loan' | 'advance';

interface Props {
    type: Kind;
    members?: Option[];
    member?: Option;
}

/**
 * A loan is repaid by a fixed amount from each salary until it is cleared.
 * A salary advance is part of coming salaries paid early, recovered from the next salary or spread over a few.
 */
export function LoanForm({ type, members, member }: Props) {
    const nextMonth = shiftMonth(todayIso().slice(0, 7), 1);
    const { data, setData, transform, post, processing, errors, reset } = useForm({
        member_id: member ? String(member.id) : '',
        type,
        amount: '',
        given_on: todayIso(),
        installment: '',
        deduct_from: nextMonth,
        note: '',
    });
    const [recoverOver, setRecoverOver] = useState('1');

    const chosen = member ?? members?.find((m) => String(m.id) === data.member_id);
    const salary = chosen?.salary ?? 0;
    const amount = Number(data.amount) || 0;
    const over = Math.max(1, Math.floor(Number(recoverOver) || 1));
    const advanceInstallment = amount > 0 ? Math.ceil(amount / over) : 0;

    transform((d) => (type === 'advance' ? { ...d, installment: String(advanceInstallment) } : d));

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('loans.store'), {
            preserveScroll: true,
            errorBag: type,
            onSuccess: () => {
                reset('amount', 'installment', 'note');
                setRecoverOver('1');
            },
        });
    };

    const loanMonths = amount > 0 && Number(data.installment) > 0 ? Math.ceil(amount / Number(data.installment)) : null;

    return (
        <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {!member && (
                <Field label="Member" htmlFor={`${type}-member`} error={errors.member_id}>
                    <NativeSelect id={`${type}-member`} value={data.member_id} onChange={(e) => setData('member_id', e.target.value)} required>
                        <option value="">Choose a member</option>
                        {members?.map((m) => (
                            <option key={m.id} value={m.id}>
                                {m.name}
                            </option>
                        ))}
                    </NativeSelect>
                </Field>
            )}
            <Field
                label={type === 'loan' ? 'Loan amount' : 'Advance amount'}
                htmlFor={`${type}-amount`}
                error={errors.amount}
                hint={type === 'advance' && salary > 0 ? `Salary is ${formatMoney(salary)}` : undefined}
            >
                <Input
                    id={`${type}-amount`}
                    type="number"
                    min="1"
                    step="any"
                    value={data.amount}
                    onChange={(e) => setData('amount', e.target.value)}
                    required
                />
            </Field>
            {type === 'advance' && salary > 0 && (
                <div className="flex flex-wrap items-end gap-2 lg:col-span-2">
                    {(
                        [
                            ['Half a month', 0.5],
                            ['1 month', 1],
                            ['2 months', 2],
                        ] as [string, number][]
                    ).map(([label, factor]) => (
                        <Button
                            key={label}
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => setData('amount', String(Math.round(salary * factor)))}
                        >
                            {label}
                        </Button>
                    ))}
                </div>
            )}
            <Field label="Given on" htmlFor={`${type}-date`} error={errors.given_on}>
                <Input id={`${type}-date`} type="date" value={data.given_on} onChange={(e) => setData('given_on', e.target.value)} required />
            </Field>
            {type === 'loan' ? (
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
            ) : (
                <Field label="Recover over" htmlFor="advance-over" error={errors.installment} hint="Number of salaries">
                    <Input
                        id="advance-over"
                        type="number"
                        min="1"
                        max="24"
                        value={recoverOver}
                        onChange={(e) => setRecoverOver(e.target.value)}
                        required
                    />
                </Field>
            )}
            <Field label={type === 'loan' ? 'Start deducting from' : 'Recover from'} htmlFor={`${type}-from`} error={errors.deduct_from}>
                <Input id={`${type}-from`} type="month" value={data.deduct_from} onChange={(e) => setData('deduct_from', e.target.value)} required />
            </Field>
            <Field label="Note" htmlFor={`${type}-note`} error={errors.note} className="lg:col-span-2">
                <Input id={`${type}-note`} value={data.note} onChange={(e) => setData('note', e.target.value)} placeholder="Optional" />
            </Field>
            <div className="flex flex-wrap items-center gap-3 sm:col-span-2 lg:col-span-4">
                <Button disabled={processing}>{type === 'loan' ? 'Record loan' : 'Record advance'}</Button>
                {type === 'loan' && loanMonths && (
                    <span className="text-muted-foreground text-sm">
                        {formatMoney(data.installment)} from each salary, repaid in {loanMonths} {loanMonths === 1 ? 'salary' : 'salaries'}
                    </span>
                )}
                {type === 'advance' && amount > 0 && (
                    <span className="text-muted-foreground text-sm">
                        {over === 1
                            ? `All of it comes out of the ${formatMonth(data.deduct_from)} salary`
                            : `${formatMoney(advanceInstallment)} from each salary, ${formatMonth(data.deduct_from)} to ${formatMonth(shiftMonth(data.deduct_from, over - 1))}`}
                    </span>
                )}
            </div>
        </form>
    );
}
