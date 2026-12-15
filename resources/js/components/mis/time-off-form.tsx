import { Field } from '@/components/mis/field';
import { NativeSelect } from '@/components/mis/native-select';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { todayIso } from '@/lib/format';
import { type Option } from '@/types/models';
import { useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

function daysBetween(start: string, end: string): number {
    if (!start || !end) return 1;
    const diff = (new Date(end).getTime() - new Date(start).getTime()) / 86400000;
    return diff >= 0 ? diff + 1 : 1;
}

export function TimeOffForm({ members, memberId }: { members?: Option[]; memberId?: number }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        member_id: memberId ? String(memberId) : '',
        start_date: todayIso(),
        end_date: todayIso(),
        days: '1',
        type: 'paid',
        reason: '',
    });

    const setRange = (key: 'start_date' | 'end_date', value: string) => {
        const start = key === 'start_date' ? value : data.start_date;
        let end = key === 'end_date' ? value : data.end_date;
        if (end < start) end = start;
        setData((d) => ({ ...d, start_date: start, end_date: end, days: String(daysBetween(start, end)) }));
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('time-off.store'), { preserveScroll: true, onSuccess: () => reset('reason') });
    };

    return (
        <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {!memberId && (
                <Field label="Member" htmlFor="to-member" error={errors.member_id}>
                    <NativeSelect id="to-member" value={data.member_id} onChange={(e) => setData('member_id', e.target.value)} required>
                        <option value="">Choose a member</option>
                        {members?.map((m) => (
                            <option key={m.id} value={m.id}>
                                {m.name}
                            </option>
                        ))}
                    </NativeSelect>
                </Field>
            )}
            <Field label="From" htmlFor="to-start" error={errors.start_date}>
                <Input id="to-start" type="date" value={data.start_date} onChange={(e) => setRange('start_date', e.target.value)} required />
            </Field>
            <Field label="To" htmlFor="to-end" error={errors.end_date}>
                <Input id="to-end" type="date" value={data.end_date} onChange={(e) => setRange('end_date', e.target.value)} required />
            </Field>
            <Field label="Days" htmlFor="to-days" error={errors.days} hint="Use 0.5 for a half day.">
                <Input id="to-days" type="number" min="0.5" step="0.5" value={data.days} onChange={(e) => setData('days', e.target.value)} required />
            </Field>
            <Field label="Type" htmlFor="to-type" error={errors.type} hint="Unpaid days are deducted from that month's salary.">
                <NativeSelect id="to-type" value={data.type} onChange={(e) => setData('type', e.target.value)}>
                    <option value="paid">Paid leave</option>
                    <option value="unpaid">Unpaid leave</option>
                </NativeSelect>
            </Field>
            <Field label="Reason" htmlFor="to-reason" error={errors.reason}>
                <Input id="to-reason" value={data.reason} onChange={(e) => setData('reason', e.target.value)} placeholder="Optional" />
            </Field>
            <div className="sm:col-span-2 lg:col-span-3">
                <Button disabled={processing}>Record time off</Button>
            </div>
        </form>
    );
}
