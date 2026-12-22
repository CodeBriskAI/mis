export interface MemberSummary {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    designation: string | null;
    joined_on: string;
    left_on: string | null;
    active: boolean;
    salary: number;
    annual_leave_days: number;
    increment_policy: string | null;
    increment_due_on: string | null;
    increment_overdue: boolean;
    suggested_increment: number;
    outstanding_loans?: number;
    pay_from?: string;
    leave_needs_decision?: boolean;
}

export interface Payslip {
    id: number;
    member_id: number;
    month: string;
    salary: number;
    bonus: number;
    loan_deduction: number;
    advance_deduction: number;
    unpaid_leave_deduction: number;
    other_deduction: number;
    net_amount: number;
    paid_on: string;
    paid_in_advance: boolean;
    note: string | null;
}

export interface IncrementRow {
    id: number;
    effective_on: string;
    previous_salary?: number;
    amount: number;
    new_salary: number;
    note?: string | null;
}

export interface LoanSummary {
    id: number;
    member_id: number;
    member_name: string | null;
    type: 'loan' | 'advance';
    amount: number;
    given_on: string;
    installment: number;
    deduct_from: string;
    note: string | null;
    repaid: number;
    balance: number;
    installments_left: number | null;
}

export interface TimeOffRow {
    id: number;
    member_id: number;
    member_name: string | null;
    start_date: string;
    end_date: string;
    days: number;
    type: 'paid' | 'unpaid';
    reason: string | null;
    over_days: number;
    over_action: 'warned' | 'deducted' | 'allowed' | null;
    deduct_days: number;
    deduct_month: string | null;
    action_note: string | null;
    action_on: string | null;
}

export interface LeaveSummary {
    year: number;
    allowed: number;
    paid_taken: number;
    unpaid_taken: number;
    over: number;
    needs_decision: number;
}

export interface Bonus {
    id: number;
    member_id: number;
    month: string;
    amount: number;
    reason: string | null;
    paid: boolean;
}

export interface Option {
    id: number;
    name: string;
    salary?: number;
}
