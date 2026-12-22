import { IncrementForm } from '@/components/mis/increment-form';
import { Empty, PageBody, PageHeader, Section, Table } from '@/components/mis/page';
import { IncrementOverdueTag, Tag } from '@/components/mis/tags';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatMoney } from '@/lib/format';
import { type MemberSummary, type Option } from '@/types/models';
import { Head, Link } from '@inertiajs/react';

interface Row extends MemberSummary {
    last_review: { on: string; amount: number } | null;
    months_overdue: number;
}

interface Props {
    due: Row[];
    later: Row[];
    withoutTerm: Option[];
    today: string;
}

function lastReview(r: Row) {
    if (!r.last_review) return `None yet · joined ${formatDate(r.joined_on)}`;
    return `${formatDate(r.last_review.on)} · ${r.last_review.amount ? `+${formatMoney(r.last_review.amount)}` : 'no increment'}`;
}

export default function EvaluationsIndex({ due, later, withoutTerm, today }: Props) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Evaluations', href: '/evaluations' }]}>
            <Head title="Evaluations" />
            <PageBody>
                <PageHeader
                    title="Evaluations"
                    description="Who is due for an evaluation under their increment term. Apply the term's amount, change it, or record no increment this time."
                />

                <Section title={`Due now or within a month (${due.length})`}>
                    {due.length === 0 ? (
                        <Empty>Nobody is due for an evaluation.</Empty>
                    ) : (
                        <div className="grid gap-4">
                            {due.map((r) => (
                                <div key={r.id} className="rounded-lg border p-4">
                                    <div className="mb-4 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                                        <Link href={route('members.show', r.id)} className="text-base font-medium hover:underline">
                                            {r.name}
                                        </Link>
                                        {r.increment_overdue ? <IncrementOverdueTag /> : <Tag tone="amber">Due {formatDate(r.increment_due_on)}</Tag>}
                                        <span>Salary {formatMoney(r.salary)}</span>
                                        <span className="text-muted-foreground">Term: {r.increment_policy}</span>
                                        <span className="text-muted-foreground">Last evaluation: {lastReview(r)}</span>
                                        {r.months_overdue > 0 && (
                                            <span className="text-muted-foreground">
                                                Due {formatDate(r.increment_due_on)}, {r.months_overdue} {r.months_overdue === 1 ? 'month' : 'months'}{' '}
                                                ago
                                            </span>
                                        )}
                                    </div>
                                    <IncrementForm
                                        key={`${r.id}-${r.salary}-${r.increment_due_on}`}
                                        member={r}
                                        defaultDate={r.increment_due_on && r.increment_due_on > today ? r.increment_due_on : today}
                                    />
                                </div>
                            ))}
                        </div>
                    )}
                </Section>

                <Section title="Coming up">
                    {later.length === 0 ? (
                        <Empty>Nothing else scheduled.</Empty>
                    ) : (
                        <Table>
                            <thead>
                                <tr>
                                    <th>Member</th>
                                    <th>Next evaluation</th>
                                    <th>Term</th>
                                    <th className="text-right">Salary</th>
                                    <th>Last evaluation</th>
                                </tr>
                            </thead>
                            <tbody>
                                {later.map((r) => (
                                    <tr key={r.id}>
                                        <td>
                                            <Link href={route('members.show', r.id)} className="font-medium hover:underline">
                                                {r.name}
                                            </Link>
                                        </td>
                                        <td>{formatDate(r.increment_due_on)}</td>
                                        <td>{r.increment_policy}</td>
                                        <td className="text-right">{formatMoney(r.salary)}</td>
                                        <td>{lastReview(r)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    )}
                    {withoutTerm.length > 0 && (
                        <p className="text-muted-foreground mt-4 text-sm">
                            No increment term set for{' '}
                            {withoutTerm.map((m, i) => (
                                <span key={m.id}>
                                    {i > 0 && ', '}
                                    <Link href={route('members.edit', m.id)} className="underline">
                                        {m.name}
                                    </Link>
                                </span>
                            ))}
                            .
                        </p>
                    )}
                </Section>
            </PageBody>
        </AppLayout>
    );
}
