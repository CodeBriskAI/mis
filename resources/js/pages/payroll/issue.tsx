import InputError from '@/components/input-error';
import { Field } from '@/components/mis/field';
import { IncrementForm } from '@/components/mis/increment-form';
import { PageBody, PageHeader, Section, Table } from '@/components/mis/page';
import { PayslipTable } from '@/components/mis/payslip-table';
import { IncrementOverdueTag, Tag } from '@/components/mis/tags';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatMoney, formatMonth, shiftMonth } from '@/lib/format';
import { type MemberSummary, type Payslip } from '@/types/models';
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

interface Preview {
    month: string;
    salary: number;
    loans: PreviewLoan[];
    loan_deduction: number;
    unpaid_days: number;
    unpaid_leave_deduction: number;
    increment_overdue: boolean;
    increment_due_on: string | null;
    suggested_increment: number;
}

interface Props {
    member: MemberSummary;
    month: string;
    preview: Preview;
    payslip: Payslip | null;
    recent: Payslip[];
    increments: { id: number; effective_on: string; amount: number; new_salary: number }[];
    today: string;
}

function IssueForm({ member, month, preview, today }: { member: MemberSummary; month: string; preview: Preview; today: string }) {
    const { data, setData, post, processing, errors } = useForm({
        month,
        salary: String(preview.salary),
        bonus: '0',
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
                    <div className="text-sm font-medium">Loan and advance deductions</div>
                    {preview.loans.map((l) => (
                        <div key={l.id} className="grid items-center gap-2 sm:grid-cols-[1fr_12rem]">
                            <div className="text-sm">
                                <span className="capitalize">{l.type}</span> of {formatMoney(l.amount)}, {formatMoney(l.balance)} left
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
                        preview.unpaid_days
                            ? `${preview.unpaid_days} unpaid ${preview.unpaid_days === 1 ? 'day' : 'days'} this month`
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
                <Button size="lg" disabled={processing}>
                    Issue {formatMonth(month)} salary
                </Button>
            </div>
        </form>
    );
}

function AdvanceForm({ member, month, today }: { member: MemberSummary; month: string; today: string }) {
    const { data, setData, post, processing, errors } = useForm({ from: shiftMonth(month, 1), months: '2', paid_on: today, note: '' });
    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('payroll.advance', member.id));
    };
    const count = Math.max(1, Number(data.months || 1));
    return (
        <form onSubmit={submit} className="grid gap-4 sm:grid-cols-3">
            <Field label="From month" htmlFor="adv-from" error={errors.from}>
                <Input id="adv-from" type="month" value={data.from} onChange={(e) => setData('from', e.target.value)} required />
            </Field>
            <Field label="Number of months" htmlFor="adv-months" error={errors.months}>
                <Input
                    id="adv-months"
                    type="number"
                    min="1"
                    max="24"
                    value={data.months}
                    onChange={(e) => setData('months', e.target.value)}
                    required
                />
            </Field>
            <Field label="Paid on" htmlFor="adv-paid" error={errors.paid_on}>
                <Input id="adv-paid" type="date" value={data.paid_on} onChange={(e) => setData('paid_on', e.target.value)} required />
            </Field>
            <div className="flex flex-wrap items-center gap-3 sm:col-span-3">
                <Button variant="outline" disabled={processing}>
                    Pay {count} {count === 1 ? 'month' : 'months'} ahead
                </Button>
                <span className="text-muted-foreground text-sm">
                    {formatMonth(data.from)} to {formatMonth(shiftMonth(data.from, count - 1))}, about {formatMoney(member.salary * count)} at the
                    current salary. Those months will show as paid.
                </span>
            </div>
        </form>
    );
}

export default function PayrollIssue({ member, month, preview, payslip, recent, increments, today }: Props) {
    const [showIncrement, setShowIncrement] = useState(preview.increment_overdue);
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
                    {preview.increment_overdue ? (
                        <>
                            <IncrementOverdueTag />
                            <span className="text-muted-foreground">
                                Due {formatDate(preview.increment_due_on)}, suggested {formatMoney(preview.suggested_increment)}
                            </span>
                        </>
                    ) : (
                        preview.increment_due_on && (
                            <span className="text-muted-foreground">Next increment {formatDate(preview.increment_due_on)}</span>
                        )
                    )}
                </div>

                {(preview.increment_overdue || showIncrement) && !payslip && (
                    <Section
                        title={preview.increment_overdue ? 'Increment is overdue' : 'Apply increment'}
                        actions={
                            <Button size="sm" variant="ghost" onClick={() => setShowIncrement(!showIncrement)}>
                                {showIncrement ? 'Hide' : 'Adjust and apply'}
                            </Button>
                        }
                    >
                        {showIncrement ? (
                            <IncrementForm member={member} defaultDate={preview.increment_due_on ?? today} key={member.salary} />
                        ) : (
                            <p className="text-muted-foreground text-sm">
                                You can adjust the amount before applying it, or issue the salary without it.
                            </p>
                        )}
                    </Section>
                )}

                <div className="grid gap-6 lg:grid-cols-[2fr_1fr]">
                    <div className="grid content-start gap-6">
                        {payslip ? (
                            <Section title={payslip.paid_in_advance ? 'Paid in advance' : 'Already paid'}>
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
                                                <td>Loan deductions</td>
                                                <td className="text-right">-{formatMoney(payslip.loan_deduction)}</td>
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
                        ) : (
                            <Section title="Issue salary">
                                <IssueForm key={`${month}-${preview.salary}`} member={member} month={month} preview={preview} today={today} />
                            </Section>
                        )}

                        <Section title="Pay salary in advance">
                            <AdvanceForm member={member} month={month} today={today} />
                        </Section>
                    </div>

                    <div className="grid content-start gap-6">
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
