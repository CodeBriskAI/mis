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

## Bringing data over from the old MIS

Give this app its own empty database (set `DB_DATABASE` in `.env`), then point it at the old one:

```dotenv
LEGACY_DB_DATABASE=mis          # the old app's database
# LEGACY_DB_HOST, LEGACY_DB_PORT, LEGACY_DB_USERNAME and LEGACY_DB_PASSWORD
# default to the DB_* values, so set them only if the old database lives elsewhere.
```

```bash
php artisan migrate
php artisan mis:import-legacy --dry-run   # shows the counts, saves nothing
php artisan mis:import-legacy
```

The old database is only read; on MySQL the session is also set to read-only.

What comes over:

- **Teammates → members:** name, email, mobile, designation, joining date, leave allowance and increment interval. Current salary is the old basic pay plus every increment. Father's name, date of birth, address, home phone and hourly rate go into the member's notes. Inactive teammates get a leaving date at the end of their last paid month.
- **Increments:** each one with the salary before and after it. The increment policy is set to a fixed amount equal to the last increment, which you can change.
- **Approved leaves → paid time off,** counting 8 hours as a day. Leave requests that were never approved are skipped.
- **Issued salaries → payslips,** one per month (the latest entry wins if a month was issued twice). Hourly pay is added to the bonus and mentioned in the payslip note.
- **Admin logins,** with their old passwords. Other logins are skipped, because anyone who can sign in here can see every salary.

What doesn't: projects, timesheets, expenses, callouts, admissions, integrations and permissions.

Running it again skips members that were already imported and picks up new ones. `--fresh` deletes the imported members, with everything recorded on them here, and imports them again (it asks first; `--force` skips the question).

## Tests

```bash
php artisan test
```
