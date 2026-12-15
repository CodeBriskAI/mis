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
    status: 'due' | 'paid' | 'advance';
    payslip: Payslip | null;
    preview: { salary: number; loan_deduction: number; unpaid_leave_deduction: number; net_amount: number } | null;
    increment_overdue: boolean;
    last_paid_month: string | null;
    paid_ahead_until: string | null;
}

interface Props {
    month: string;
    rows: Row[];
    totals: { to_pay: number; to_pay_count: number; paid: number; paid_count: number };
}

type Filter = 'all' | 'due' | 'paid';

export default function PayrollIndex({ month, rows, totals }: Props) {
    const [filter, setFilter] = useState<Filter>('all');
    const goTo = (m: string) => router.get(route('payroll.index'), { month: m }, { preserveState: false });

    const visible = rows.filter((r) => filter === 'all' || (filter === 'due' ? r.status === 'due' : r.status !== 'due'));

    return (
        <AppLayout breadcrumbs={[{ title: 'Monthly pay', href: route('payroll.index', { month }) }]}>
            <Head title={`Pay for ${formatMonth(month)}`} />
            <PageBody>
                <PageHeader
                    title={`Pay for ${formatMonth(month)}`}
                    description="Who to pay this month, and who is already paid or paid ahead."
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

                <div className="grid gap-4 sm:grid-cols-2">
                    <StatCard
                        label="To pay"
                        value={formatMoney(totals.to_pay)}
                        hint={`${totals.to_pay_count} ${totals.to_pay_count === 1 ? 'member' : 'members'}`}
                    />
                    <StatCard
                        label="Already paid"
                        value={formatMoney(totals.paid)}
                        hint={`${totals.paid_count} ${totals.paid_count === 1 ? 'member' : 'members'}, including any paid in advance`}
                    />
                </div>

                <div className="flex gap-1">
                    {(
                        [
                            ['all', `All (${rows.length})`],
                            ['due', `To pay (${totals.to_pay_count})`],
                            ['paid', `Don't pay (${totals.paid_count})`],
                        ] as [Filter, string][]
                    ).map(([key, label]) => (
                        <Button key={key} size="sm" variant={filter === key ? 'default' : 'outline'} onClick={() => setFilter(key)}>
                            {label}
                        </Button>
                    ))}
                </div>

                {visible.length === 0 ? (
                    <Empty>{rows.length === 0 ? 'No members were on the team this month.' : 'Nobody in this list.'}</Empty>
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Status</th>
                                <th className="text-right">Salary</th>
                                <th className="text-right">Deductions</th>
                                <th className="text-right">Net</th>
                                <th>Last paid</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            {visible.map((r) => {
                                const salary = r.payslip ? r.payslip.salary + r.payslip.bonus : (r.preview?.salary ?? 0);
                                const deductions = r.payslip
                                    ? r.payslip.loan_deduction + r.payslip.unpaid_leave_deduction + r.payslip.other_deduction
                                    : (r.preview?.loan_deduction ?? 0) + (r.preview?.unpaid_leave_deduction ?? 0);
                                const net = r.payslip ? r.payslip.net_amount : (r.preview?.net_amount ?? 0);
                                return (
                                    <tr key={r.member.id} className={cn(r.status !== 'due' && 'text-muted-foreground')}>
                                        <td>
                                            <Link href={route('members.show', r.member.id)} className="text-foreground font-medium hover:underline">
                                                {r.member.name}
                                            </Link>{' '}
                                            {r.increment_overdue && <IncrementOverdueTag />}
                                        </td>
                                        <td>
                                            {r.status === 'due' && <Tag tone="amber">To pay</Tag>}
                                            {r.status === 'paid' && <Tag tone="green">Paid {formatDate(r.payslip?.paid_on)}</Tag>}
                                            {r.status === 'advance' && <Tag tone="blue">Paid in advance {formatDate(r.payslip?.paid_on)}</Tag>}
                                            {r.paid_ahead_until && (
                                                <div className="mt-1 text-xs">Paid ahead through {formatMonth(r.paid_ahead_until)}</div>
                                            )}
                                        </td>
                                        <td className="text-right">{formatMoney(salary)}</td>
                                        <td className="text-right">{deductions ? `-${formatMoney(deductions)}` : '-'}</td>
                                        <td className="text-right font-medium">{formatMoney(net)}</td>
                                        <td>{r.last_paid_month ? formatMonth(r.last_paid_month) : 'Never'}</td>
                                        <td className="text-right">
                                            <Button size="sm" variant={r.status === 'due' ? 'default' : 'ghost'} asChild>
                                                <Link href={route('payroll.create', { member: r.member.id, month })}>
                                                    {r.status === 'due' ? 'Pay' : 'View'}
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
