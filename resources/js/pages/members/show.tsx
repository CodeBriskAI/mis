import { BonusForm, BonusList } from '@/components/mis/bonus-form';
import { Field } from '@/components/mis/field';
import { IncrementForm } from '@/components/mis/increment-form';
import { LeaveDecision } from '@/components/mis/leave-decision';
import { LoanForm } from '@/components/mis/loan-form';
import { Empty, PageBody, PageHeader, Section, StatCard, Table } from '@/components/mis/page';
import { PayslipTable } from '@/components/mis/payslip-table';
import { IncrementOverdueTag, Tag } from '@/components/mis/tags';
import { TimeOffForm } from '@/components/mis/time-off-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatMoney, formatMonth, todayIso } from '@/lib/format';
import {
    type Bonus,
    type IncrementRow,
    type LeaveSummary,
    type LoanSummary,
    type MemberSummary,
    type Payslip,
    type TimeOffRow,
} from '@/types/models';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEventHandler, useState } from 'react';

interface LoanWithRepayments extends LoanSummary {
    repayments: { id: number; amount: number; paid_on: string; note: string | null; from_salary: boolean }[];
}

interface Props {
    member: MemberSummary & { notes: string | null; paid_leave_taken: number; outstanding_loans: number };
    year: number;
    payslips: Payslip[];
    increments: IncrementRow[];
    loans: LoanWithRepayments[];
    timeOffs: TimeOffRow[];
    leave: LeaveSummary;
    bonuses: Bonus[];
}

function RepaymentForm({ loan }: { loan: LoanSummary }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        amount: String(Math.min(loan.installment, loan.balance)),
        paid_on: todayIso(),
        note: '',
    });
    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('loans.repay', loan.id), { preserveScroll: true, onSuccess: () => reset('note') });
    };
    return (
        <form onSubmit={submit} className="mt-3 grid gap-3 sm:grid-cols-4">
            <Field label="Repaid in cash" htmlFor={`rp-${loan.id}`} error={errors.amount}>
                <Input
                    id={`rp-${loan.id}`}
                    type="number"
                    min="1"
                    step="any"
                    value={data.amount}
                    onChange={(e) => setData('amount', e.target.value)}
                />
            </Field>
            <Field label="On" htmlFor={`rpd-${loan.id}`} error={errors.paid_on}>
                <Input id={`rpd-${loan.id}`} type="date" value={data.paid_on} onChange={(e) => setData('paid_on', e.target.value)} />
            </Field>
            <Field label="Note" htmlFor={`rpn-${loan.id}`}>
                <Input id={`rpn-${loan.id}`} value={data.note} onChange={(e) => setData('note', e.target.value)} placeholder="Optional" />
            </Field>
            <div className="flex items-end">
                <Button variant="outline" disabled={processing}>
                    Record repayment
                </Button>
            </div>
        </form>
    );
}

function confirmDelete(message: string, url: string) {
    if (window.confirm(message)) {
        router.delete(url, { preserveScroll: true });
    }
}

export default function MemberShow({ member, year, payslips, increments, loans, timeOffs, leave, bonuses }: Props) {
    const [showBonusForm, setShowBonusForm] = useState(false);
    const [loanForm, setLoanForm] = useState<'loan' | 'advance' | null>(null);
    const [showTimeOffForm, setShowTimeOffForm] = useState(false);
    const [showIncrementForm, setShowIncrementForm] = useState(member.increment_overdue);
    const currentMonth = todayIso().slice(0, 7);
    const leaveLeft = member.annual_leave_days - member.paid_leave_taken;

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Team members', href: '/members' },
                { title: member.name, href: route('members.show', member.id) },
            ]}
        >
            <Head title={member.name} />
            <PageBody>
                <PageHeader
                    title={member.name}
                    description={[
                        member.designation,
                        `Joined ${formatDate(member.joined_on)}`,
                        member.left_on ? `Left ${formatDate(member.left_on)}` : null,
                    ]
                        .filter(Boolean)
                        .join(' · ')}
                    actions={
                        <>
                            {member.active && (
                                <Button asChild>
                                    <Link href={route('payroll.create', { member: member.id, month: currentMonth })}>
                                        Pay {formatMonth(currentMonth)} salary
                                    </Link>
                                </Button>
                            )}
                            <Button variant="outline" asChild>
                                <Link href={route('members.edit', member.id)}>Edit</Link>
                            </Button>
                            <Button
                                variant="ghost"
                                onClick={() =>
                                    confirmDelete(
                                        `Delete ${member.name} and all their salaries, loans and time off? This can't be undone.`,
                                        route('members.destroy', member.id),
                                    )
                                }
                            >
                                Delete
                            </Button>
                        </>
                    }
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard label="Monthly salary" value={formatMoney(member.salary)} />
                    <StatCard
                        label="Next increment"
                        value={
                            member.increment_due_on ? (
                                <span className="flex flex-wrap items-center gap-2">
                                    {formatDate(member.increment_due_on)} {member.increment_overdue && <IncrementOverdueTag />}
                                </span>
                            ) : (
                                'No policy'
                            )
                        }
                        hint={member.increment_policy ?? undefined}
                    />
                    <StatCard
                        label={`Paid leave in ${year}`}
                        value={
                            leave.over > 0 ? (
                                <span className="flex flex-wrap items-center gap-2">
                                    {leave.paid_taken} of {leave.allowed} days{' '}
                                    <Tag tone={leave.needs_decision ? 'red' : 'gray'}>{leave.over} over</Tag>
                                </span>
                            ) : (
                                `${leaveLeft} of ${leave.allowed} days left`
                            )
                        }
                        hint={leave.unpaid_taken ? `${leave.unpaid_taken} unpaid days too` : undefined}
                    />
                    <StatCard label="Loans and advances left" value={formatMoney(member.outstanding_loans)} />
                </div>

                <Section
                    title="Increments"
                    actions={
                        <Button size="sm" variant={showIncrementForm ? 'ghost' : 'outline'} onClick={() => setShowIncrementForm(!showIncrementForm)}>
                            {showIncrementForm ? 'Close' : 'Apply increment'}
                        </Button>
                    }
                >
                    {showIncrementForm && (
                        <div className="mb-6 rounded-lg border p-4">
                            <IncrementForm member={member} />
                        </div>
                    )}
                    {increments.length === 0 ? (
                        <Empty>No increments yet.</Empty>
                    ) : (
                        <Table>
                            <thead>
                                <tr>
                                    <th>Effective</th>
                                    <th className="text-right">Before</th>
                                    <th className="text-right">Increment</th>
                                    <th className="text-right">After</th>
                                    <th>Note</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                {increments.map((i, index) => (
                                    <tr key={i.id}>
                                        <td>{formatDate(i.effective_on)}</td>
                                        <td className="text-right">{formatMoney(i.previous_salary)}</td>
                                        <td className="text-right text-green-700 dark:text-green-400">
                                            {i.amount === 0 ? (
                                                <span className="text-muted-foreground">No increment</span>
                                            ) : (
                                                `+${formatMoney(i.amount)}`
                                            )}
                                        </td>
                                        <td className="text-right font-medium">{formatMoney(i.new_salary)}</td>
                                        <td>{i.note}</td>
                                        <td className="text-right">
                                            {index === 0 && (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    onClick={() =>
                                                        confirmDelete(
                                                            'Undo this increment and restore the salary before it?',
                                                            route('increments.destroy', i.id),
                                                        )
                                                    }
                                                >
                                                    Undo
                                                </Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    )}
                </Section>

                <Section title="Salary history">
                    <PayslipTable payslips={payslips} />
                </Section>

                <Section
                    title="Bonuses"
                    actions={
                        <Button size="sm" variant={showBonusForm ? 'ghost' : 'outline'} onClick={() => setShowBonusForm(!showBonusForm)}>
                            {showBonusForm ? 'Close' : 'Add a bonus'}
                        </Button>
                    }
                >
                    {showBonusForm && (
                        <div className="mb-6 rounded-lg border p-4">
                            <BonusForm memberId={member.id} />
                        </div>
                    )}
                    <BonusList bonuses={bonuses} />
                </Section>

                <Section
                    title="Loans and advances"
                    actions={
                        loanForm ? (
                            <Button size="sm" variant="ghost" onClick={() => setLoanForm(null)}>
                                Close
                            </Button>
                        ) : (
                            <div className="flex gap-2">
                                <Button size="sm" variant="outline" onClick={() => setLoanForm('loan')}>
                                    Give a loan
                                </Button>
                                <Button size="sm" variant="outline" onClick={() => setLoanForm('advance')}>
                                    Give a salary advance
                                </Button>
                            </div>
                        )
                    }
                >
                    {loanForm && (
                        <div className="mb-6 rounded-lg border p-4">
                            <LoanForm key={loanForm} type={loanForm} member={{ id: member.id, name: member.name, salary: member.salary }} />
                        </div>
                    )}
                    {loans.length === 0 ? (
                        <Empty>No loans or advances.</Empty>
                    ) : (
                        <div className="grid gap-4">
                            {loans.map((l) => (
                                <div key={l.id} className="rounded-lg border p-4">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <span className="font-medium">{l.type === 'advance' ? 'Salary advance' : 'Loan'}</span> of{' '}
                                            {formatMoney(l.amount)} on {formatDate(l.given_on)}{' '}
                                            {l.balance > 0 ? <Tag tone="amber">{formatMoney(l.balance)} left</Tag> : <Tag tone="green">Repaid</Tag>}
                                            <div className="text-muted-foreground text-sm">
                                                {formatMoney(l.installment)} from each salary starting {formatMonth(l.deduct_from)}
                                                {l.installments_left ? `, ${l.installments_left} more to go` : ''}
                                                {l.note ? ` · ${l.note}` : ''}
                                            </div>
                                        </div>
                                        {l.repayments.every((r) => !r.from_salary) && (
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                onClick={() => confirmDelete(`Delete this ${l.type}?`, route('loans.destroy', l.id))}
                                            >
                                                Delete
                                            </Button>
                                        )}
                                    </div>
                                    {l.repayments.length > 0 && (
                                        <ul className="mt-3 space-y-1 text-sm">
                                            {l.repayments.map((r) => (
                                                <li key={r.id} className="flex items-center gap-2">
                                                    <span className="text-muted-foreground w-28">{formatDate(r.paid_on)}</span>
                                                    <span>{formatMoney(r.amount)}</span>
                                                    <span className="text-muted-foreground">{r.note}</span>
                                                    {!r.from_salary && (
                                                        <button
                                                            className="text-muted-foreground text-xs hover:underline"
                                                            onClick={() => confirmDelete('Remove this repayment?', route('repayments.destroy', r.id))}
                                                        >
                                                            remove
                                                        </button>
                                                    )}
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                    {l.balance > 0 && <RepaymentForm loan={l} />}
                                </div>
                            ))}
                        </div>
                    )}
                </Section>

                <Section
                    title="Time off"
                    actions={
                        <Button size="sm" variant={showTimeOffForm ? 'ghost' : 'outline'} onClick={() => setShowTimeOffForm(!showTimeOffForm)}>
                            {showTimeOffForm ? 'Close' : 'Record time off'}
                        </Button>
                    }
                >
                    {showTimeOffForm && (
                        <div className="mb-6 rounded-lg border p-4">
                            <TimeOffForm memberId={member.id} />
                        </div>
                    )}
                    {timeOffs.length === 0 ? (
                        <Empty>No time off recorded.</Empty>
                    ) : (
                        <Table>
                            <thead>
                                <tr>
                                    <th>Dates</th>
                                    <th className="text-right">Days</th>
                                    <th>Type</th>
                                    <th>Reason</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                {timeOffs.map((t) => (
                                    <tr key={t.id}>
                                        <td>
                                            {formatDate(t.start_date)}
                                            {t.end_date !== t.start_date && ` to ${formatDate(t.end_date)}`}
                                        </td>
                                        <td className="text-right">{t.days}</td>
                                        <td>{t.type === 'paid' ? <Tag>Paid</Tag> : <Tag tone="amber">Unpaid</Tag>}</td>
                                        <td>
                                            {t.reason}
                                            <LeaveDecision timeOff={t} memberName={member.name} allowed={leave.allowed} />
                                        </td>
                                        <td className="text-right">
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                onClick={() => confirmDelete('Remove this time off?', route('time-off.destroy', t.id))}
                                            >
                                                Remove
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    )}
                </Section>

                {member.notes && (
                    <Section title="Notes">
                        <p className="text-sm whitespace-pre-line">{member.notes}</p>
                    </Section>
                )}
            </PageBody>
        </AppLayout>
    );
}
