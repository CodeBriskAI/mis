import { Empty, PageBody, PageHeader, Section, Table } from '@/components/mis/page';
import { Tag } from '@/components/mis/tags';
import { TimeOffForm } from '@/components/mis/time-off-form';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { type Option, type TimeOffRow } from '@/types/models';
import { Head, Link, router } from '@inertiajs/react';

interface Balance {
    id: number;
    name: string;
    allowed: number;
    paid_taken: number;
    unpaid_taken: number;
}

export default function TimeOffIndex({
    year,
    timeOffs,
    balances,
    members,
}: {
    year: number;
    timeOffs: TimeOffRow[];
    balances: Balance[];
    members: Option[];
}) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Time off', href: '/time-off' }]}>
            <Head title="Time off" />
            <PageBody>
                <PageHeader
                    title={`Time off in ${year}`}
                    actions={
                        <>
                            <Button variant="outline" size="sm" asChild>
                                <Link href={route('time-off.index', { year: year - 1 })}>{year - 1}</Link>
                            </Button>
                            <Button variant="outline" size="sm" asChild>
                                <Link href={route('time-off.index', { year: year + 1 })}>{year + 1}</Link>
                            </Button>
                        </>
                    }
                />

                <Section title="Record time off">
                    <TimeOffForm members={members} />
                </Section>

                <div className="grid gap-6 lg:grid-cols-[1fr_2fr]">
                    <Section title="Leave balances">
                        {balances.length === 0 ? (
                            <Empty>No members yet.</Empty>
                        ) : (
                            <Table>
                                <thead>
                                    <tr>
                                        <th>Member</th>
                                        <th className="text-right">Paid used</th>
                                        <th className="text-right">Left</th>
                                        <th className="text-right">Unpaid</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {balances.map((b) => (
                                        <tr key={b.id}>
                                            <td>
                                                <Link href={route('members.show', b.id)} className="hover:underline">
                                                    {b.name}
                                                </Link>
                                            </td>
                                            <td className="text-right">
                                                {b.paid_taken} / {b.allowed}
                                            </td>
                                            <td className="text-right">
                                                {b.allowed - b.paid_taken < 0 ? (
                                                    <Tag tone="red">{b.allowed - b.paid_taken}</Tag>
                                                ) : (
                                                    b.allowed - b.paid_taken
                                                )}
                                            </td>
                                            <td className="text-right">{b.unpaid_taken || '-'}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </Table>
                        )}
                    </Section>

                    <Section title="All time off">
                        {timeOffs.length === 0 ? (
                            <Empty>No time off recorded in {year}.</Empty>
                        ) : (
                            <Table>
                                <thead>
                                    <tr>
                                        <th>Member</th>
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
                                            <td>{t.member_name}</td>
                                            <td>
                                                {formatDate(t.start_date)}
                                                {t.end_date !== t.start_date && ` to ${formatDate(t.end_date)}`}
                                            </td>
                                            <td className="text-right">{t.days}</td>
                                            <td>{t.type === 'paid' ? <Tag>Paid</Tag> : <Tag tone="amber">Unpaid</Tag>}</td>
                                            <td>{t.reason}</td>
                                            <td className="text-right">
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    onClick={() =>
                                                        window.confirm('Remove this time off?') &&
                                                        router.delete(route('time-off.destroy', t.id), { preserveScroll: true })
                                                    }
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
                </div>
            </PageBody>
        </AppLayout>
    );
}
