import { Empty, Table } from '@/components/mis/page';
import { Tag } from '@/components/mis/tags';
import { formatDate, formatMoney, formatMonth } from '@/lib/format';
import { type Payslip } from '@/types/models';

export function PayslipTable({ payslips, empty = 'No salaries issued yet.' }: { payslips: Payslip[]; empty?: string }) {
    if (payslips.length === 0) return <Empty>{empty}</Empty>;

    return (
        <Table>
            <thead>
                <tr>
                    <th>Month</th>
                    <th className="text-right">Salary</th>
                    <th className="text-right">Bonus</th>
                    <th className="text-right">Deductions</th>
                    <th className="text-right">Paid</th>
                    <th>Paid on</th>
                </tr>
            </thead>
            <tbody>
                {payslips.map((p) => {
                    const deductions = p.loan_deduction + p.advance_deduction + p.unpaid_leave_deduction + p.other_deduction;
                    return (
                        <tr key={p.id}>
                            <td>{formatMonth(p.month)}</td>
                            <td className="text-right">{formatMoney(p.salary)}</td>
                            <td className="text-right">{p.bonus ? formatMoney(p.bonus) : '-'}</td>
                            <td
                                className="text-right"
                                title={`Loan ${p.loan_deduction}, advance ${p.advance_deduction}, unpaid leave ${p.unpaid_leave_deduction}, other ${p.other_deduction}`}
                            >
                                {deductions ? formatMoney(deductions) : '-'}
                            </td>
                            <td className="text-right font-medium">{formatMoney(p.net_amount)}</td>
                            <td>
                                {formatDate(p.paid_on)} {p.paid_in_advance && <Tag tone="blue">In advance</Tag>}
                            </td>
                        </tr>
                    );
                })}
            </tbody>
        </Table>
    );
}
