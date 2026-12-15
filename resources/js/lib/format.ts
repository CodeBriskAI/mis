const money = new Intl.NumberFormat('en-PK', { maximumFractionDigits: 2 });

export function formatMoney(value: number | string | null | undefined): string {
    const n = Number(value ?? 0);
    return `Rs ${money.format(n)}`;
}

export function formatNumber(value: number | string | null | undefined): string {
    return money.format(Number(value ?? 0));
}

/** "2026-12" -> "December 2026" */
export function formatMonth(month: string): string {
    const [y, m] = month.split('-').map(Number);
    return new Date(y, m - 1, 1).toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
}

/** "2026-12-15" -> "15 Dec 2026" */
export function formatDate(date: string | null | undefined): string {
    if (!date) return '';
    const [y, m, d] = date.split('-').map(Number);
    return new Date(y, m - 1, d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
}

/** Adds months to "YYYY-MM". */
export function shiftMonth(month: string, by: number): string {
    const [y, m] = month.split('-').map(Number);
    const d = new Date(y, m - 1 + by, 1);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
}

export function todayIso(): string {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}
