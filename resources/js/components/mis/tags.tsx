import { cn } from '@/lib/utils';

const tones = {
    red: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200',
    amber: 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    green: 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-200',
    blue: 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-200',
    gray: 'bg-muted text-muted-foreground',
};

export function Tag({ tone = 'gray', className, children }: { tone?: keyof typeof tones; className?: string; children: React.ReactNode }) {
    return (
        <span className={cn('inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap', tones[tone], className)}>
            {children}
        </span>
    );
}

export function IncrementOverdueTag() {
    return <Tag tone="red">Increment overdue</Tag>;
}
