import { Empty, PageBody, PageHeader, Section, StatCard, Table } from '@/components/mis/page';
import { IncrementOverdueTag } from '@/components/mis/tags';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatMoney, formatMonth } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { type LoanSummary, type MemberSummary } from '@/types/models';
import { Head, Link } from '@inertiajs/react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

interface Props {
    month: string;
    stats: {
        members: number;
        monthly_payroll: number;
        to_pay_count: number;
        to_pay_amount: number;
        to_pay_months: number;
        loans_outstanding: number;
    };
    overdueIncrements: MemberSummary[];
    loans: LoanSummary[];
}

export default function Dashboard({ month, stats, overdueIncrements, loans }: Props) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />
            <PageBody>
                <PageHeader
                    title="Dashboard"
                    description={formatMonth(month)}
                    actions={
                        <Button asChild>
                            <Link href={route('payroll.index', { month })}>Open {formatMonth(month)} pay</Link>
                        </Button>
                    }
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard label="Active members" value={stats.members} hint={`${formatMoney(stats.monthly_payroll)} in monthly salaries`} />
                    <StatCard
                        label="Still to pay"
                        value={formatMoney(stats.to_pay_amount)}
                        hint={`${stats.to_pay_count} ${stats.to_pay_count === 1 ? 'member' : 'members'}, ${stats.to_pay_months} ${stats.to_pay_months === 1 ? 'month' : 'months'} including any left pending`}
                    />
                    <StatCard label="Increments overdue" value={overdueIncrements.length} />
                    <StatCard label="Loans and advances outstanding" value={formatMoney(stats.loans_outstanding)} />
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Section title="Increments overdue">
                        {overdueIncrements.length === 0 ? (
                            <Empty>No increments are overdue.</Empty>
                        ) : (
                            <Table>
                                <thead>
                                    <tr>
                                        <th>Member</th>
                                        <th>Due since</th>
                                        <th className="text-right">Suggested</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {overdueIncrements.map((m) => (
                                        <tr key={m.id}>
                                            <td>
                                                <Link className="font-medium hover:underline" href={route('members.show', m.id)}>
                                                    {m.name}
                                                </Link>{' '}
                                                <IncrementOverdueTag />
                                            </td>
                                            <td>{formatDate(m.increment_due_on)}</td>
                                            <td className="text-right">{formatMoney(m.suggested_increment)}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </Table>
                        )}
                    </Section>

                    <Section
                        title="Open loans and advances"
                        actions={
                            <Link className="text-sm hover:underline" href={route('loans.index')}>
                                See all
                            </Link>
                        }
                    >
                        {loans.length === 0 ? (
                            <Empty>Nothing outstanding.</Empty>
                        ) : (
                            <Table>
                                <thead>
                                    <tr>
                                        <th>Member</th>
                                        <th className="text-right">Per salary</th>
                                        <th className="text-right">Left</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {loans.map((l) => (
                                        <tr key={l.id}>
                                            <td>
                                                <Link className="font-medium hover:underline" href={route('members.show', l.member_id)}>
                                                    {l.member_name}
                                                </Link>{' '}
                                                <span className="text-muted-foreground text-xs">{l.type}</span>
                                            </td>
                                            <td className="text-right">{formatMoney(l.installment)}</td>
                                            <td className="text-right">{formatMoney(l.balance)}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </Table>
                        )}
                    </Section>
                </div>
            </PageBody>
        </AppLayout>
    );
}
