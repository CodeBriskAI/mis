import { Field } from '@/components/mis/field';
import { NativeSelect } from '@/components/mis/native-select';
import { PageBody, PageHeader } from '@/components/mis/page';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { todayIso } from '@/lib/format';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

interface MemberForm {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    designation: string | null;
    joined_on: string;
    left_on: string | null;
    pay_from: string;
    salary: number;
    increment_every_months: number | null;
    increment_type: 'percent' | 'fixed';
    increment_value: number | null;
    annual_leave_days: number;
    notes: string | null;
    has_increments: boolean;
}

export default function MemberFormPage({ member }: { member: MemberForm | null }) {
    const editing = member !== null;
    const { data, setData, post, put, processing, errors } = useForm({
        name: member?.name ?? '',
        email: member?.email ?? '',
        phone: member?.phone ?? '',
        designation: member?.designation ?? '',
        joined_on: member?.joined_on ?? todayIso(),
        left_on: member?.left_on ?? '',
        pay_from: member?.pay_from ?? '',
        salary: member?.salary?.toString() ?? '',
        increment_every_months: member?.increment_every_months?.toString() ?? (editing ? '' : '6'),
        increment_type: member?.increment_type ?? 'fixed',
        increment_value: member?.increment_value?.toString() ?? (editing ? '' : '5000'),
        annual_leave_days: member?.annual_leave_days?.toString() ?? '14',
        notes: member?.notes ?? '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (editing) {
            put(route('members.update', member.id));
        } else {
            post(route('members.store'));
        }
    };

    const title = editing ? `Edit ${member.name}` : 'Add a team member';

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Team members', href: '/members' },
                { title: editing ? member.name : 'Add', href: editing ? route('members.edit', member.id) : route('members.create') },
            ]}
        >
            <Head title={title} />
            <PageBody>
                <PageHeader title={title} />
                <form onSubmit={submit} className="grid max-w-3xl gap-8">
                    <fieldset className="grid gap-4 sm:grid-cols-2">
                        <legend className="mb-2 font-medium">Details</legend>
                        <Field label="Full name" htmlFor="name" error={errors.name}>
                            <Input id="name" value={data.name} onChange={(e) => setData('name', e.target.value)} required autoFocus />
                        </Field>
                        <Field label="Designation" htmlFor="designation" error={errors.designation}>
                            <Input id="designation" value={data.designation} onChange={(e) => setData('designation', e.target.value)} />
                        </Field>
                        <Field label="Email" htmlFor="email" error={errors.email}>
                            <Input id="email" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} />
                        </Field>
                        <Field label="Phone" htmlFor="phone" error={errors.phone}>
                            <Input id="phone" value={data.phone} onChange={(e) => setData('phone', e.target.value)} />
                        </Field>
                        <Field label="Joined on" htmlFor="joined_on" error={errors.joined_on}>
                            <Input
                                id="joined_on"
                                type="date"
                                value={data.joined_on}
                                onChange={(e) => setData('joined_on', e.target.value)}
                                required
                            />
                        </Field>
                        <Field label="Left on" htmlFor="left_on" error={errors.left_on} hint="Leave empty while they are on the team.">
                            <Input id="left_on" type="date" value={data.left_on} onChange={(e) => setData('left_on', e.target.value)} />
                        </Field>
                    </fieldset>

                    <fieldset className="grid gap-4 sm:grid-cols-2">
                        <legend className="mb-2 font-medium">Salary and time off</legend>
                        <Field
                            label={editing && member.has_increments ? 'Current salary' : 'Monthly salary'}
                            htmlFor="salary"
                            error={errors.salary}
                            hint={editing && member.has_increments ? 'Changes through increments, so the salary history stays right.' : undefined}
                        >
                            <Input
                                id="salary"
                                type="number"
                                min="0"
                                step="any"
                                value={data.salary}
                                onChange={(e) => setData('salary', e.target.value)}
                                disabled={editing && member.has_increments}
                                required
                            />
                        </Field>
                        <Field
                            label="Salary owed from"
                            htmlFor="pay_from"
                            error={errors.pay_from}
                            hint={
                                editing
                                    ? 'Months from here on without a salary show as pending.'
                                    : 'Leave empty to start from the month they joined, or this month if they joined earlier.'
                            }
                        >
                            <Input id="pay_from" type="month" value={data.pay_from} onChange={(e) => setData('pay_from', e.target.value)} />
                        </Field>
                        <Field label="Paid leave days per year" htmlFor="annual_leave_days" error={errors.annual_leave_days}>
                            <Input
                                id="annual_leave_days"
                                type="number"
                                min="0"
                                value={data.annual_leave_days}
                                onChange={(e) => setData('annual_leave_days', e.target.value)}
                            />
                        </Field>
                    </fieldset>

                    <fieldset className="grid gap-4 sm:grid-cols-3">
                        <legend className="mb-2 font-medium">Evaluation and increment term</legend>
                        <Field
                            label="Every (months)"
                            htmlFor="increment_every_months"
                            error={errors.increment_every_months}
                            hint="Leave empty for no policy."
                        >
                            <Input
                                id="increment_every_months"
                                type="number"
                                min="1"
                                value={data.increment_every_months}
                                onChange={(e) => setData('increment_every_months', e.target.value)}
                            />
                        </Field>
                        <Field label="Type" htmlFor="increment_type" error={errors.increment_type}>
                            <NativeSelect
                                id="increment_type"
                                value={data.increment_type}
                                onChange={(e) => setData('increment_type', e.target.value as 'percent' | 'fixed')}
                            >
                                <option value="percent">Percent of salary</option>
                                <option value="fixed">Fixed amount</option>
                            </NativeSelect>
                        </Field>
                        <Field
                            label={data.increment_type === 'percent' ? 'Percent' : 'Amount'}
                            htmlFor="increment_value"
                            error={errors.increment_value}
                        >
                            <Input
                                id="increment_value"
                                type="number"
                                min="0"
                                step="any"
                                value={data.increment_value}
                                onChange={(e) => setData('increment_value', e.target.value)}
                            />
                        </Field>
                    </fieldset>

                    <Field label="Notes" htmlFor="notes" error={errors.notes}>
                        <textarea
                            id="notes"
                            rows={3}
                            className="border-input bg-background rounded-md border px-3 py-2 text-sm"
                            value={data.notes}
                            onChange={(e) => setData('notes', e.target.value)}
                        />
                    </Field>

                    <div className="flex gap-2">
                        <Button disabled={processing}>{editing ? 'Save changes' : 'Add member'}</Button>
                        <Button variant="outline" asChild>
                            <Link href={editing ? route('members.show', member.id) : route('members.index')}>Cancel</Link>
                        </Button>
                    </div>
                </form>
            </PageBody>
        </AppLayout>
    );
}
