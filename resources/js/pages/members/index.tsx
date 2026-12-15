import { Empty, PageBody, PageHeader, Table } from '@/components/mis/page';
import { IncrementOverdueTag, Tag } from '@/components/mis/tags';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatMoney } from '@/lib/format';
import { type MemberSummary } from '@/types/models';
import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';

export default function MembersIndex({ members, showFormer }: { members: MemberSummary[]; showFormer: boolean }) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Team members', href: '/members' }]}>
            <Head title="Team members" />
            <PageBody>
                <PageHeader
                    title="Team members"
                    description={showFormer ? 'Everyone, including people who have left' : 'People on the team now'}
                    actions={
                        <>
                            <Button variant="outline" asChild>
                                <Link href={route('members.index', showFormer ? {} : { former: 1 })}>
                                    {showFormer ? 'Hide former members' : 'Show former members'}
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link href={route('members.create')}>
                                    <Plus /> Add member
                                </Link>
                            </Button>
                        </>
                    }
                />

                {members.length === 0 ? (
                    <Empty>No members yet. Add your first team member to get started.</Empty>
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Joined</th>
                                <th className="text-right">Salary</th>
                                <th>Increment policy</th>
                                <th>Next increment</th>
                                <th className="text-right">Loans left</th>
                            </tr>
                        </thead>
                        <tbody>
                            {members.map((m) => (
                                <tr key={m.id}>
                                    <td>
                                        <Link href={route('members.show', m.id)} className="font-medium hover:underline">
                                            {m.name}
                                        </Link>
                                        {m.designation && <div className="text-muted-foreground text-xs">{m.designation}</div>}
                                        {!m.active && <Tag className="ml-1">Left {formatDate(m.left_on)}</Tag>}
                                    </td>
                                    <td>{formatDate(m.joined_on)}</td>
                                    <td className="text-right">{formatMoney(m.salary)}</td>
                                    <td>{m.increment_policy ?? <span className="text-muted-foreground">None</span>}</td>
                                    <td>
                                        {m.increment_due_on ? formatDate(m.increment_due_on) : '-'}{' '}
                                        {m.active && m.increment_overdue && <IncrementOverdueTag />}
                                    </td>
                                    <td className="text-right">{m.outstanding_loans ? formatMoney(m.outstanding_loans) : '-'}</td>
                                </tr>
                            ))}
                        </tbody>
                    </Table>
                )}
            </PageBody>
        </AppLayout>
    );
}
