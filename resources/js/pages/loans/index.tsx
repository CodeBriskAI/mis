import { LoanForm } from '@/components/mis/loan-form';
import { Empty, PageBody, PageHeader, Section, Table } from '@/components/mis/page';
import { Tag } from '@/components/mis/tags';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatMoney, formatMonth } from '@/lib/format';
import { type LoanSummary, type Option } from '@/types/models';
import { Head, Link } from '@inertiajs/react';

function LoanTable({ loans, empty }: { loans: LoanSummary[]; empty: string }) {
    if (loans.length === 0) return <Empty>{empty}</Empty>;

    return (
        <Table>
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Given</th>
                    <th className="text-right">Amount</th>
                    <th className="text-right">Per salary</th>
                    <th>From</th>
                    <th className="text-right">Recovered</th>
                    <th className="text-right">Left</th>
                </tr>
            </thead>
            <tbody>
                {loans.map((l) => (
                    <tr key={l.id}>
                        <td>
                            <Link href={route('members.show', l.member_id)} className="font-medium hover:underline">
                                {l.member_name}
                            </Link>
                            {l.note && <div className="text-muted-foreground text-xs">{l.note}</div>}
                        </td>
                        <td>{formatDate(l.given_on)}</td>
                        <td className="text-right">{formatMoney(l.amount)}</td>
                        <td className="text-right">{formatMoney(l.installment)}</td>
                        <td>{formatMonth(l.deduct_from)}</td>
                        <td className="text-right">{formatMoney(l.repaid)}</td>
                        <td className="text-right">
                            {l.balance > 0 ? (
                                <>
                                    {formatMoney(l.balance)}
                                    {l.installments_left ? (
                                        <div className="text-muted-foreground text-xs">
                                            {l.installments_left} {l.installments_left === 1 ? 'salary' : 'salaries'} to go
                                        </div>
                                    ) : null}
                                </>
                            ) : (
                                <Tag tone="green">Cleared</Tag>
                            )}
                        </td>
                    </tr>
                ))}
            </tbody>
        </Table>
    );
}

export default function LoansIndex({ loans, showSettled, members }: { loans: LoanSummary[]; showSettled: boolean; members: Option[] }) {
    const loanRows = loans.filter((l) => l.type === 'loan');
    const advanceRows = loans.filter((l) => l.type === 'advance');
    const left = (rows: LoanSummary[]) => rows.reduce((sum, l) => sum + l.balance, 0);

    return (
        <AppLayout breadcrumbs={[{ title: 'Loans & advances', href: '/loans' }]}>
            <Head title="Loans and advances" />
            <PageBody>
                <PageHeader
                    title="Loans and advances"
                    description="Both are taken out of salaries on the monthly pay page until they are cleared."
                    actions={
                        <Button variant="outline" asChild>
                            <Link href={route('loans.index', showSettled ? {} : { settled: 1 })}>
                                {showSettled ? 'Hide cleared' : 'Show cleared'}
                            </Link>
                        </Button>
                    }
                />

                <Section title={`Loans · ${formatMoney(left(loanRows))} left`}>
                    <p className="text-muted-foreground mb-4 text-sm">Money lent, repaid by a fixed amount from every salary until it is cleared.</p>
                    <div className="mb-6 rounded-lg border p-4">
                        <LoanForm type="loan" members={members} />
                    </div>
                    <LoanTable loans={loanRows} empty="No loans outstanding." />
                </Section>

                <Section title={`Salary advances · ${formatMoney(left(advanceRows))} left`}>
                    <p className="text-muted-foreground mb-4 text-sm">
                        Part of a coming salary paid early, such as half of next month. It comes out of the next salary, or is spread over a few. To
                        pay whole months ahead instead, use Pay on the monthly pay page.
                    </p>
                    <div className="mb-6 rounded-lg border p-4">
                        <LoanForm type="advance" members={members} />
                    </div>
                    <LoanTable loans={advanceRows} empty="No salary advances outstanding." />
                </Section>
            </PageBody>
        </AppLayout>
    );
}
