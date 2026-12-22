import InputError from '@/components/input-error';
import { BonusForm, BonusList } from '@/components/mis/bonus-form';
import { Field } from '@/components/mis/field';
import { IncrementForm } from '@/components/mis/increment-form';
import { PageBody, PageHeader, Section, Table } from '@/components/mis/page';
import { PayslipTable } from '@/components/mis/payslip-table';
import { IncrementOverdueTag, Tag } from '@/components/mis/tags';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatMoney, formatMonth, shiftMonth } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type Bonus, type LoanSummary, type MemberSummary, type Payslip } from '@/types/models';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEventHandler, useState } from 'react';

interface PreviewLoan {
    id: number;
    type: 'loan' | 'advance';
    amount: number;
    balance: number;
    installment: number;
    deduction: number;
    note: string | null;
}

interface Choice {
    month: string;
    kind: 'past' | 'current' | 'ahead';
    owed: boolean;
}

interface PlanMonth {
    month: string;
    salary: number;
    bonus: number;
    over_allowance_days: number;
    loan_deduction: number;
    advance_deduction: number;
    unpaid_days: number;
    unpaid_leave_deduction: number;
    net_amount: number;
}

interface Preview {
    month: string;
    salary: number;
    bonus: number;
    over_allowance_days: number;
    loans: PreviewLoan[];
    loan_deduction: number;
    unpaid_days: number;
    unpaid_leave_deduction: number;
    increment_overdue: boolean;
    increment_due_on: string | null;
    suggested_increment: number;
}

interface Props {
    member: MemberSummary & { pay_from: string };
    month: string;
    preview: Preview | null;
    payslip: Payslip | null;
    choices: Choice[];
    selected: string[];
    skipLoans: number[];
    plan: { months: PlanMonth[]; total: number };
    loans: LoanSummary[];
    bonuses: Bonus[];
    recent: Payslip[];
    increments: { id: number; effective_on: string; amount: number; new_salary: number }[];
    today: string;
}

function IssueForm({ member, month, preview, today }: { member: MemberSummary; month: string; preview: Preview; today: string }) {
    const { data, setData, post, processing, errors } = useForm({
        month,
        salary: String(preview.salary),
        bonus: String(preview.bonus),
        unpaid_leave_deduction: String(preview.unpaid_leave_deduction),
        other_deduction: '0',
        loans: Object.fromEntries(preview.loans.map((l) => [l.id, String(l.deduction)])) as Record<string, string>,
        paid_on: today,
        note: '',
    });

    const loanTotal = Object.values(data.loans).reduce((sum, v) => sum + Number(v || 0), 0);
    const net =
        Number(data.salary || 0) + Number(data.bonus || 0) - loanTotal - Number(data.unpaid_leave_deduction || 0) - Number(data.other_deduction || 0);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('payroll.store', member.id));
    };

    const allErrors = errors as Record<string, string>;

    return (
        <form onSubmit={submit} className="grid gap-6">
            <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Salary" htmlFor="salary" error={errors.salary}>
                    <Input
                        id="salary"
                        type="number"
                        min="0"
                        step="any"
                        value={data.salary}
                        onChange={(e) => setData('salary', e.target.value)}
                        required
                    />
                </Field>
                <Field label="Bonus" htmlFor="bonus" error={errors.bonus}>
                    <Input id="bonus" type="number" min="0" step="any" value={data.bonus} onChange={(e) => setData('bonus', e.target.value)} />
                </Field>
            </div>

            {preview.loans.length > 0 && (
                <div className="grid gap-3">
                    <div className="text-sm font-medium">Loan and salary advance deductions</div>
                    {preview.loans.map((l) => (
                        <div key={l.id} className="grid items-center gap-2 sm:grid-cols-[1fr_12rem]">
                            <div className="text-sm">
                                {l.type === 'advance' ? 'Salary advance' : 'Loan'} of {formatMoney(l.amount)}, {formatMoney(l.balance)} left
                                <span className="text-muted-foreground"> · usually {formatMoney(l.installment)}</span>
                                {l.note && <span className="text-muted-foreground"> · {l.note}</span>}
                            </div>
                            <Input
                                type="number"
                                min="0"
                                max={l.balance}
                                step="any"
                                aria-label={`Deduction for ${l.type}`}
                                value={data.loans[l.id] ?? '0'}
                                onChange={(e) => setData('loans', { ...data.loans, [l.id]: e.target.value })}
                            />
                        </div>
                    ))}
                    <InputError message={allErrors.loans} />
                </div>
            )}

            <div className="grid gap-4 sm:grid-cols-2">
                <Field
                    label="Unpaid leave deduction"
                    htmlFor="unpaid"
                    error={errors.unpaid_leave_deduction}
                    hint={
                        preview.unpaid_days || preview.over_allowance_days
                            ? [
                                  preview.unpaid_days ? `${preview.unpaid_days} unpaid ${preview.unpaid_days === 1 ? 'day' : 'days'}` : null,
                                  preview.over_allowance_days ? `${preview.over_allowance_days} days over the leave allowance` : null,
                              ]
                                  .filter(Boolean)
                                  .join(' and ')
                            : 'No unpaid leave this month'
                    }
                >
                    <Input
                        id="unpaid"
                        type="number"
                        min="0"
                        step="any"
                        value={data.unpaid_leave_deduction}
                        onChange={(e) => setData('unpaid_leave_deduction', e.target.value)}
                    />
                </Field>
                <Field label="Other deduction" htmlFor="other" error={errors.other_deduction}>
                    <Input
                        id="other"
                        type="number"
                        min="0"
                        step="any"
                        value={data.other_deduction}
                        onChange={(e) => setData('other_deduction', e.target.value)}
                    />
                </Field>
                <Field label="Paid on" htmlFor="paid_on" error={errors.paid_on}>
                    <Input id="paid_on" type="date" value={data.paid_on} onChange={(e) => setData('paid_on', e.target.value)} required />
                </Field>
                <Field label="Note" htmlFor="note" error={errors.note}>
                    <Input id="note" value={data.note} onChange={(e) => setData('note', e.target.value)} placeholder="Optional" />
                </Field>
            </div>
            <InputError message={allErrors.month} />

            <div className="flex flex-wrap items-center justify-between gap-4 rounded-lg border p-4">
                <div>
                    <div className="text-muted-foreground text-sm">Net to pay</div>
                    <div className="text-2xl font-semibold">{formatMoney(net)}</div>
                </div>
                <Button size="lg" variant="outline" disabled={processing}>
                    Pay {formatMonth(month)} with these amounts
                </Button>
            </div>
        </form>
    );
}

const plural = (n: number, one: string, many = `${one}s`) => `${n} ${n === 1 ? one : many}`;

function PayMonthsForm({
    member,
    month,
    choices,
    selected,
    skipLoans,
    plan,
    loans,
    today,
}: Pick<Props, 'member' | 'month' | 'choices' | 'selected' | 'skipLoans' | 'plan' | 'loans' | 'today'>) {
    const { data, setData, post, processing, errors } = useForm({
        months: selected,
        skip_loans: skipLoans,
        paid_on: today,
        note: '',
        return_month: month,
    });
    const [loading, setLoading] = useState(false);

    // Ask the server for the breakdown of the chosen months, so deductions are worked out the same way they will be saved.
    const refresh = (months: string[], skip: number[]) => {
        setData((d) => ({ ...d, months, skip_loans: skip }));
        router.get(
            route('payroll.create', { member: member.id }),
            { month, months: months.length ? months : [''], skip_loans: skip },
            {
                only: ['plan', 'selected', 'skipLoans'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => setLoading(true),
                onFinish: () => setLoading(false),
            },
        );
    };

    const toggleMonth = (m: string) => {
        const months = data.months.includes(m) ? data.months.filter((x) => x !== m) : [...data.months, m].sort();
        refresh(months, data.skip_loans);
    };
    const toggleLoan = (id: number) => {
        const skip = data.skip_loans.includes(id) ? data.skip_loans.filter((x) => x !== id) : [...data.skip_loans, id];
        refresh(data.months, skip);
    };

    const byMonth = Object.fromEntries(plan.months.map((p) => [p.month, p]));
    const groups: [string, Choice[]][] = [
        ['Pending from earlier months', choices.filter((c) => c.kind === 'past' && c.owed)],
        ['This month', choices.filter((c) => c.kind === 'current')],
        ['Pay ahead', choices.filter((c) => c.kind === 'ahead')],
        ['Before salary was tracked', choices.filter((c) => c.kind === 'past' && !c.owed)],
    ];
    const count = plan.months.length;
    const allErrors = errors as Record<string, string>;

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('payroll.pay', member.id), { preserveScroll: true });
    };

    if (choices.length === 0) {
        return <p className="text-muted-foreground text-sm">Nothing is owed, and there are no months left to pay ahead.</p>;
    }

    return (
        <form onSubmit={submit} className="grid gap-6">
            <p className="text-muted-foreground text-sm">
                Tick every month this payment covers. Months you leave unticked stay pending. Salary is counted as owed from{' '}
                {formatMonth(member.pay_from)}; you can change that on the member's edit page.
            </p>

            {groups
                .filter(([, items]) => items.length > 0)
                .map(([title, items]) => (
                    <div key={title} className="grid gap-2">
                        <div className="text-sm font-medium">{title}</div>
                        <div className="grid gap-1">
                            {items.map((c) => {
                                const row = byMonth[c.month];
                                const deductions = row ? row.loan_deduction + row.advance_deduction + row.unpaid_leave_deduction : 0;
                                return (
                                    <label
                                        key={c.month}
                                        className="hover:bg-muted/50 flex cursor-pointer flex-wrap items-center gap-3 rounded-md border px-3 py-2 text-sm"
                                    >
                                        <input type="checkbox" checked={data.months.includes(c.month)} onChange={() => toggleMonth(c.month)} />
                                        <span className="w-28 font-medium">{formatMonth(c.month)}</span>
                                        {row ? (
                                            <span className="text-muted-foreground flex flex-1 flex-wrap gap-x-4">
                                                <span>Salary {formatMoney(row.salary)}</span>
                                                {row.bonus > 0 && <span>Bonus +{formatMoney(row.bonus)}</span>}
                                                {row.loan_deduction > 0 && <span>Loan -{formatMoney(row.loan_deduction)}</span>}
                                                {row.advance_deduction > 0 && <span>Advance -{formatMoney(row.advance_deduction)}</span>}
                                                {row.unpaid_leave_deduction > 0 && (
                                                    <span>
                                                        Leave ({row.unpaid_days + row.over_allowance_days}d) -
                                                        {formatMoney(row.unpaid_leave_deduction)}
                                                    </span>
                                                )}
                                                {deductions === 0 && row.bonus === 0 && <span>No deductions</span>}
                                            </span>
                                        ) : (
                                            <span className="text-muted-foreground flex-1">Not included</span>
                                        )}
                                        {row && <span className="ml-auto font-medium">{formatMoney(row.net_amount)}</span>}
                                    </label>
                                );
                            })}
                        </div>
                    </div>
                ))}

            {loans.length > 0 && (
                <div className="grid gap-2">
                    <div className="text-sm font-medium">Deductions</div>
                    {loans.map((l) => (
                        <label key={l.id} className="flex items-center gap-3 text-sm">
                            <input type="checkbox" checked={!data.skip_loans.includes(l.id)} onChange={() => toggleLoan(l.id)} />
                            <span>
                                Take {formatMoney(l.installment)} from each salary for the {l.type === 'advance' ? 'salary advance' : 'loan'} of{' '}
                                {formatMoney(l.amount)}
                                <span className="text-muted-foreground">
                                    {' '}
                                    · {formatMoney(l.balance)} left, from {formatMonth(l.deduct_from)}
                                </span>
                            </span>
                        </label>
                    ))}
                </div>
            )}

            <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Paid on" htmlFor="pay-paid-on" error={errors.paid_on}>
                    <Input id="pay-paid-on" type="date" value={data.paid_on} onChange={(e) => setData('paid_on', e.target.value)} required />
                </Field>
                <Field label="Note" htmlFor="pay-note" error={errors.note}>
                    <Input id="pay-note" value={data.note} onChange={(e) => setData('note', e.target.value)} placeholder="Optional" />
                </Field>
            </div>
            <InputError message={allErrors.months ?? allErrors['months.0'] ?? allErrors.loans} />

            <div className="flex flex-wrap items-center justify-between gap-4 rounded-lg border p-4">
                <div>
                    <div className="text-muted-foreground text-sm">{count ? `${plural(count, 'month')}, after deductions` : 'No months ticked'}</div>
                    <div className={cn('text-2xl font-semibold', loading && 'opacity-50')}>{formatMoney(plan.total)}</div>
                </div>
                <Button size="lg" disabled={processing || loading || count === 0}>
                    {count <= 1 ? `Pay ${count ? formatMonth(plan.months[0].month) : ''}` : `Pay ${count} months`}
                </Button>
            </div>
        </form>
    );
}

export default function PayrollIssue({
    member,
    month,
    preview,
    payslip,
    choices,
    selected,
    skipLoans,
    plan,
    loans,
    bonuses,
    recent,
    increments,
    today,
}: Props) {
    const [showSingle, setShowSingle] = useState(false);
    const [showIncrement, setShowIncrement] = useState(preview?.increment_overdue ?? false);
    const incrementOverdue = preview?.increment_overdue ?? member.increment_overdue;
    const incrementDueOn = preview?.increment_due_on ?? member.increment_due_on;
    const goTo = (m: string) => router.get(route('payroll.create', { member: member.id, month: m }));

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Monthly pay', href: route('payroll.index', { month }) },
                { title: member.name, href: route('payroll.create', { member: member.id, month }) },
            ]}
        >
            <Head title={`${member.name}, ${formatMonth(month)}`} />
            <PageBody>
                <PageHeader
                    title={`${member.name}, ${formatMonth(month)}`}
                    description={member.designation ?? undefined}
                    actions={
                        <>
                            <Button variant="outline" size="sm" onClick={() => goTo(shiftMonth(month, -1))}>
                                Previous month
                            </Button>
                            <Button variant="outline" size="sm" onClick={() => goTo(shiftMonth(month, 1))}>
                                Next month
                            </Button>
                            <Button variant="ghost" size="sm" asChild>
                                <Link href={route('members.show', member.id)}>Member profile</Link>
                            </Button>
                        </>
                    }
                />

                <div className="flex flex-wrap items-center gap-2 text-sm">
                    <span>Salary {formatMoney(member.salary)}</span>
                    {member.increment_policy && <Tag>{member.increment_policy}</Tag>}
                    {incrementOverdue ? (
                        <>
                            <IncrementOverdueTag />
                            <span className="text-muted-foreground">
                                Due {formatDate(incrementDueOn)}, suggested {formatMoney(member.suggested_increment)}
                            </span>
                        </>
                    ) : (
                        incrementDueOn && <span className="text-muted-foreground">Next increment {formatDate(incrementDueOn)}</span>
                    )}
                </div>

                {(incrementOverdue || showIncrement) && !payslip && (
                    <Section
                        title={incrementOverdue ? 'Increment is overdue' : 'Apply increment'}
                        actions={
                            <Button size="sm" variant="ghost" onClick={() => setShowIncrement(!showIncrement)}>
                                {showIncrement ? 'Hide' : 'Adjust and apply'}
                            </Button>
                        }
                    >
                        {showIncrement ? (
                            <IncrementForm member={member} defaultDate={incrementDueOn ?? today} key={member.salary} />
                        ) : (
                            <p className="text-muted-foreground text-sm">
                                You can adjust the amount before applying it, or pay the salary without it.
                            </p>
                        )}
                    </Section>
                )}

                <div className="grid gap-6 lg:grid-cols-[2fr_1fr]">
                    <div className="grid content-start gap-6">
                        {payslip ? (
                            <Section title={payslip.paid_in_advance ? `${formatMonth(month)} was paid ahead` : `${formatMonth(month)} is paid`}>
                                <Table>
                                    <tbody>
                                        <tr>
                                            <td>Salary</td>
                                            <td className="text-right">{formatMoney(payslip.salary)}</td>
                                        </tr>
                                        {payslip.bonus > 0 && (
                                            <tr>
                                                <td>Bonus</td>
                                                <td className="text-right">{formatMoney(payslip.bonus)}</td>
                                            </tr>
                                        )}
                                        {payslip.loan_deduction > 0 && (
                                            <tr>
                                                <td>Loan repayment</td>
                                                <td className="text-right">-{formatMoney(payslip.loan_deduction)}</td>
                                            </tr>
                                        )}
                                        {payslip.advance_deduction > 0 && (
                                            <tr>
                                                <td>Salary advance recovered</td>
                                                <td className="text-right">-{formatMoney(payslip.advance_deduction)}</td>
                                            </tr>
                                        )}
                                        {payslip.unpaid_leave_deduction > 0 && (
                                            <tr>
                                                <td>Unpaid leave</td>
                                                <td className="text-right">-{formatMoney(payslip.unpaid_leave_deduction)}</td>
                                            </tr>
                                        )}
                                        {payslip.other_deduction > 0 && (
                                            <tr>
                                                <td>Other deductions</td>
                                                <td className="text-right">-{formatMoney(payslip.other_deduction)}</td>
                                            </tr>
                                        )}
                                        <tr className="font-medium">
                                            <td>Paid {formatDate(payslip.paid_on)}</td>
                                            <td className="text-right">{formatMoney(payslip.net_amount)}</td>
                                        </tr>
                                    </tbody>
                                </Table>
                                {payslip.note && <p className="text-muted-foreground mt-2 text-sm">{payslip.note}</p>}
                                <div className="mt-4">
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => {
                                            if (
                                                window.confirm(
                                                    'Remove this salary? Any loan deductions in it will be added back to the loan balance.',
                                                )
                                            ) {
                                                router.delete(route('payslips.destroy', payslip.id));
                                            }
                                        }}
                                    >
                                        Remove this salary
                                    </Button>
                                </div>
                            </Section>
                        ) : null}

                        <Section title="Pay salary">
                            <PayMonthsForm
                                member={member}
                                month={month}
                                choices={choices}
                                selected={selected}
                                skipLoans={skipLoans}
                                plan={plan}
                                loans={loans}
                                today={today}
                            />
                        </Section>

                        {preview && (
                            <Section
                                title={`Change amounts for ${formatMonth(month)} only`}
                                actions={
                                    <Button size="sm" variant="ghost" onClick={() => setShowSingle(!showSingle)}>
                                        {showSingle ? 'Hide' : 'Show'}
                                    </Button>
                                }
                            >
                                {showSingle ? (
                                    <IssueForm key={`${month}-${preview.salary}`} member={member} month={month} preview={preview} today={today} />
                                ) : (
                                    <p className="text-muted-foreground text-sm">
                                        Add a bonus, change a deduction or set a different salary for this one month.
                                    </p>
                                )}
                            </Section>
                        )}
                    </div>

                    <div className="grid content-start gap-6">
                        <Section title="Bonuses not paid yet">
                            <div className="grid gap-4">
                                <BonusList bonuses={bonuses} />
                                <BonusForm memberId={member.id} defaultMonth={payslip ? undefined : month} />
                            </div>
                        </Section>
                        <Section title="Recent salaries">
                            <PayslipTable payslips={recent} />
                        </Section>
                        <Section title="Recent increments">
                            {increments.length === 0 ? (
                                <p className="text-muted-foreground text-sm">No increments yet.</p>
                            ) : (
                                <ul className="space-y-1 text-sm">
                                    {increments.map((i) => (
                                        <li key={i.id} className="flex justify-between gap-2">
                                            <span>{formatDate(i.effective_on)}</span>
                                            <span>
                                                +{formatMoney(i.amount)} to {formatMoney(i.new_salary)}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Section>
                    </div>
                </div>
            </PageBody>
        </AppLayout>
    );
}
