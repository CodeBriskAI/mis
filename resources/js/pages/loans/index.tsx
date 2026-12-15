import { LoanForm } from '@/components/mis/loan-form';
import { Empty, PageBody, PageHeader, Section, Table } from '@/components/mis/page';
import { Tag } from '@/components/mis/tags';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatMoney, formatMonth } from '@/lib/format';
import { type LoanSummary, type Option } from '@/types/models';
import { Head, Link } from '@inertiajs/react';

export default function LoansIndex({ loans, showSettled, members }: { loans: LoanSummary[]; showSettled: boolean; members: Option[] }) {
    const outstanding = loans.reduce((sum, l) => sum + l.balance, 0);

    return (
        <AppLayout breadcrumbs={[{ title: 'Loans & advances', href: '/loans' }]}>
            <Head title="Loans and advances" />
            <PageBody>
                <PageHeader
                    title="Loans and advances"
                    description={`${formatMoney(outstanding)} outstanding. Installments are deducted from salaries on the monthly pay page.`}
                    actions={
                        <Button variant="outline" asChild>
                            <Link href={route('loans.index', showSettled ? {} : { settled: 1 })}>{showSettled ? 'Hide repaid' : 'Show repaid'}</Link>
                        </Button>
                    }
                />

                <Section title="Give a loan or advance">
                    <LoanForm members={members} />
                </Section>

                {loans.length === 0 ? (
                    <Empty>Nothing outstanding.</Empty>
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Type</th>
                                <th>Given</th>
                                <th className="text-right">Amount</th>
                                <th className="text-right">Per salary</th>
                                <th>From</th>
                                <th className="text-right">Repaid</th>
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
                                    <td className="capitalize">{l.type}</td>
                                    <td>{formatDate(l.given_on)}</td>
                                    <td className="text-right">{formatMoney(l.amount)}</td>
                                    <td className="text-right">{formatMoney(l.installment)}</td>
                                    <td>{formatMonth(l.deduct_from)}</td>
                                    <td className="text-right">{formatMoney(l.repaid)}</td>
                                    <td className="text-right">{l.balance > 0 ? formatMoney(l.balance) : <Tag tone="green">Repaid</Tag>}</td>
                                </tr>
                            ))}
                        </tbody>
                    </Table>
                )}
            </PageBody>
        </AppLayout>
    );
}
