# MIS

Team, salary and payroll management for a small team. Built with Laravel and the official React starter kit (Inertia, TypeScript, Tailwind).

## What it does

- **Team members**: details, joining and leaving dates, monthly salary, paid leave allowance and an increment policy.
- **Increment policy**: every N months, either a percentage of salary or a fixed amount. When an increment is due the member gets an "Increment overdue" tag. You can adjust the suggested amount before applying it, and the latest increment can be undone. Salary history is kept, so past months use the salary that applied then.
- **Monthly pay** (`/payroll`): for any month, who to pay, who is already paid and who was paid in advance, with totals. Each member's issue page shows the salary, loan deductions, unpaid leave deduction, bonus and other deductions before you issue it.
- **Loans and advances**: give an amount and set how much to deduct from each salary, starting from a chosen month (for example 3,000 a month). Deductions are suggested on each salary and can be changed; cash repayments can be recorded too. Removing an issued salary puts its deduction back on the loan.
- **Salary in advance**: pay one or more future months at once. Those months then show as "Paid in advance" and drop out of the to-pay list.
- **Time off**: paid and unpaid leave with yearly balances. Unpaid days are suggested as a deduction on that month's salary.

Only the first account can sign up; after that, registration is closed.

## Setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run build        # or: composer dev
```

Optional sample data: `php artisan db:seed --class=DemoSeeder`.

## Tests

```bash
php artisan test
```
