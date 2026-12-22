import { Empty, PageBody, PageHeader, StatCard, Table } from '@/components/mis/page';
import { IncrementOverdueTag, Tag } from '@/components/mis/tags';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatMoney, formatMonth, shiftMonth } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type MemberSummary, type Payslip } from '@/types/models';
import { Head, Link, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useState } from 'react';

interface Row {
    member: MemberSummary;
    status: 'due' | 'paid' | 'advance' | 'not_owed';
    payslip: Payslip | null;
    this_month: {
        salary: number;
        bonus: number;
        loan_deduction: number;
        advance_deduction: number;
        unpaid_leave_deduction: number;
        net_amount: number;
    } | null;
    earlier: { months: string[]; amount: number };
    total_owed: number;
    increment_overdue: boolean;
    leave_needs_decision: boolean;
    last_paid_month: string | null;
    paid_ahead_until: string | null;
}

interface Props {
    month: string;
    rows: Row[];
    totals: {
        this_month: number;
        this_month_count: number;
        earlier: number;
        earlier_count: number;
        to_pay: number;
        to_pay_count: number;
        paid: number;
        paid_count: number;
        settled_count: number;
    };
}

type Filter = 'all' | 'owing' | 'settled';

const plural = (n: number, one: string, many = `${one}s`) => `${n} ${n === 1 ? one : many}`;

function monthSpan(months: string[]): string {
    if (months.length === 1) return formatMonth(months[0]);
    return `${formatMonth(months[0])} to ${formatMonth(months[months.length - 1])}`;
}

export default function PayrollIndex({ month, rows, totals }: Props) {
    const [filter, setFilter] = useState<Filter>('all');
    const goTo = (m: string) => router.get(route('payroll.index'), { month: m }, { preserveState: false });

    const owing = (r: Row) => r.status === 'due' || r.earlier.months.length > 0;
    const visible = rows.filter((r) => filter === 'all' || (filter === 'owing' ? owing(r) : !owing(r)));

    return (
        <AppLayout breadcrumbs={[{ title: 'Monthly pay', href: route('payroll.index', { month }) }]}>
            <Head title={`Pay for ${formatMonth(month)}`} />
            <PageBody>
                <PageHeader
                    title={`Pay for ${formatMonth(month)}`}
                    description="Who to pay, who is already paid or paid ahead, and salaries still pending from earlier months."
                    actions={
                        <div className="flex items-center gap-1">
                            <Button variant="outline" size="icon" onClick={() => goTo(shiftMonth(month, -1))} aria-label="Previous month">
                                <ChevronLeft />
                            </Button>
                            <Input type="month" className="w-40" value={month} onChange={(e) => e.target.value && goTo(e.target.value)} />
                            <Button variant="outline" size="icon" onClick={() => goTo(shiftMonth(month, 1))} aria-label="Next month">
                                <ChevronRight />
                            </Button>
                        </div>
                    }
                />

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatCard
                        label={`Due for ${formatMonth(month)}`}
                        value={formatMoney(totals.this_month)}
                        hint={`${plural(totals.this_month_count, 'member')}, after loan and advance deductions`}
                    />
                    <StatCard
                        label="Pending from earlier months"
                        value={formatMoney(totals.earlier)}
                        hint={totals.earlier_count ? `${plural(totals.earlier_count, 'member')} waiting` : 'Nothing left pending'}
                    />
                    <StatCard
                        label={`Already paid for ${formatMonth(month)}`}
                        value={formatMoney(totals.paid)}
                        hint={`${plural(totals.paid_count, 'member')}, including any paid ahead`}
                    />
                </div>

                <div className="flex flex-wrap items-center gap-1">
                    {(
                        [
                            ['all', `All (${rows.length})`],
                            ['owing', `To pay (${totals.to_pay_count})`],
                            ['settled', `Paid up (${totals.settled_count})`],
                        ] as [Filter, string][]
                    ).map(([key, label]) => (
                        <Button key={key} size="sm" variant={filter === key ? 'default' : 'outline'} onClick={() => setFilter(key)}>
                            {label}
                        </Button>
                    ))}
                    <span className="text-muted-foreground ml-2 text-sm">
                        {formatMoney(totals.to_pay)} in all. Anyone you don't pay stays pending and carries into next month.
                    </span>
                </div>

                {visible.length === 0 ? (
                    <Empty>{rows.length === 0 ? 'Nobody was owed a salary for this month.' : 'Nobody in this list.'}</Empty>
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>{formatMonth(month)}</th>
                                <th className="text-right">Salary</th>
                                <th className="text-right">Deductions</th>
                                <th className="text-right">Net</th>
                                <th>Pending from earlier</th>
                                <th className="text-right">Owed in all</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            {visible.map((r) => {
                                const p = r.payslip;
                                const t = r.this_month;
                                const salary = p ? p.salary + p.bonus : t ? t.salary + t.bonus : 0;
                                const deductions = p
                                    ? p.loan_deduction + p.advance_deduction + p.unpaid_leave_deduction + p.other_deduction
                                    : t
                                      ? t.loan_deduction + t.advance_deduction + t.unpaid_leave_deduction
                                      : 0;
                                const net = p ? p.net_amount : (t?.net_amount ?? 0);
                                const deductionNote = p
                                    ? `Loan ${p.loan_deduction}, advance ${p.advance_deduction}, unpaid leave ${p.unpaid_leave_deduction}, other ${p.other_deduction}`
                                    : t
                                      ? `Loan ${t.loan_deduction}, advance ${t.advance_deduction}, unpaid leave ${t.unpaid_leave_deduction}`
                                      : undefined;
                                return (
                                    <tr key={r.member.id} className={cn(!owing(r) && 'text-muted-foreground')}>
                                        <td>
                                            <Link href={route('members.show', r.member.id)} className="text-foreground font-medium hover:underline">
                                                {r.member.name}
                                            </Link>{' '}
                                            {r.increment_overdue && <IncrementOverdueTag />}{' '}
                                            {r.leave_needs_decision && <Tag tone="red">Over leave allowance</Tag>}
                                            {!r.member.active && <div className="text-xs">Left {formatDate(r.member.left_on)}</div>}
                                        </td>
                                        <td>
                                            {r.status === 'due' && <Tag tone="amber">To pay</Tag>}
                                            {r.status === 'paid' && <Tag tone="green">Paid {formatDate(p?.paid_on)}</Tag>}
                                            {r.status === 'advance' && <Tag tone="blue">Paid ahead {formatDate(p?.paid_on)}</Tag>}
                                            {r.status === 'not_owed' && <span className="text-xs">Not on payroll</span>}
                                            {r.paid_ahead_until && (
                                                <div className="mt-1 text-xs">Paid ahead through {formatMonth(r.paid_ahead_until)}</div>
                                            )}
                                        </td>
                                        <td className="text-right">{r.status === 'not_owed' ? '-' : formatMoney(salary)}</td>
                                        <td className="text-right" title={deductionNote}>
                                            {deductions ? `-${formatMoney(deductions)}` : '-'}
                                        </td>
                                        <td className="text-right font-medium">{r.status === 'not_owed' ? '-' : formatMoney(net)}</td>
                                        <td>
                                            {r.earlier.months.length > 0 ? (
                                                <>
                                                    <Tag tone="red">
                                                        {plural(r.earlier.months.length, 'month')}, {formatMoney(r.earlier.amount)}
                                                    </Tag>
                                                    <div className="mt-1 text-xs">{monthSpan(r.earlier.months)}</div>
                                                </>
                                            ) : (
                                                <span className="text-xs">
                                                    {r.last_paid_month ? `None · last paid ${formatMonth(r.last_paid_month)}` : 'None'}
                                                </span>
                                            )}
                                        </td>
                                        <td className="text-right font-medium">{r.total_owed ? formatMoney(r.total_owed) : '-'}</td>
                                        <td className="text-right">
                                            <Button size="sm" variant={owing(r) ? 'default' : 'ghost'} asChild>
                                                <Link href={route('payroll.create', { member: r.member.id, month })}>
                                                    {owing(r) ? 'Pay' : 'View'}
                                                </Link>
                                            </Button>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </Table>
                )}
            </PageBody>
        </AppLayout>
    );
}
