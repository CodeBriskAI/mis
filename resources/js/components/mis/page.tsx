import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import { useEffect, useState } from 'react';

export function PageHeader({ title, description, actions }: { title: string; description?: string; actions?: React.ReactNode }) {
    return (
        <div className="flex flex-wrap items-start justify-between gap-4">
            <div className="space-y-1">
                <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
                {description && <p className="text-muted-foreground text-sm">{description}</p>}
            </div>
            {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
        </div>
    );
}

export function Flash() {
    const { flash } = usePage<SharedData & { flash?: { success?: string | null } }>().props;
    const message = flash?.success;
    const [visible, setVisible] = useState(Boolean(message));

    useEffect(() => {
        setVisible(Boolean(message));
        if (!message) return;
        const t = setTimeout(() => setVisible(false), 5000);
        return () => clearTimeout(t);
    }, [message]);

    if (!visible || !message) return null;

    return (
        <div className="flex items-center gap-2 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">
            <CheckCircle2 className="size-4" />
            {message}
        </div>
    );
}

export function PageBody({ children }: { children: React.ReactNode }) {
    return (
        <div className="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <Flash />
            {children}
        </div>
    );
}

export function StatCard({ label, value, hint }: { label: string; value: React.ReactNode; hint?: React.ReactNode }) {
    return (
        <div className="border-sidebar-border/70 dark:border-sidebar-border rounded-xl border p-4">
            <div className="text-muted-foreground text-sm">{label}</div>
            <div className="mt-1 text-2xl font-semibold">{value}</div>
            {hint && <div className="text-muted-foreground mt-1 text-xs">{hint}</div>}
        </div>
    );
}

export function Section({ title, actions, children }: { title: string; actions?: React.ReactNode; children: React.ReactNode }) {
    return (
        <section className="border-sidebar-border/70 dark:border-sidebar-border rounded-xl border">
            <div className="flex items-center justify-between gap-2 border-b px-4 py-3">
                <h2 className="font-medium">{title}</h2>
                {actions}
            </div>
            <div className="p-4">{children}</div>
        </section>
    );
}

export function Table({ children }: { children: React.ReactNode }) {
    return (
        <div className="overflow-x-auto">
            <table className="[&_thead]:text-muted-foreground w-full text-left text-sm [&_tbody_tr]:border-t [&_td]:px-3 [&_td]:py-2 [&_th]:px-3 [&_th]:py-2 [&_th]:font-medium">
                {children}
            </table>
        </div>
    );
}

export function Empty({ children }: { children: React.ReactNode }) {
    return <p className="text-muted-foreground py-6 text-center text-sm">{children}</p>;
}
