# MIS

Team, salary and payroll management for a small team. Built with Laravel and the official React starter kit (Inertia, TypeScript, Tailwind).

## What it does

- **Team members**: details, joining and leaving dates, monthly salary, paid leave allowance and an increment policy.
- **Evaluations and increments** (`/evaluations`): each member has an increment term, such as an evaluation every 6 months with a 5,000 increment (the default for new members), or a percentage. The page lists who is due now or within a month and who comes up later. For each one you can apply the term's amount, change it first, or record "No increment this time", which starts the next term from that date. Members due get an "Increment overdue" tag, also on their pay page. Salary history is kept, so past months use the salary that applied then, and the latest increment can be undone.
- **Bonuses**: add a one-off bonus to any month that isn't paid yet. It is paid with that month's salary, whether you pay that month alone or with others, and goes back to pending if that salary is removed.
- **Owed and pending salaries**: each member has a "Salary owed from" month. From that month on, every month without a salary counts as pending, so a month you don't pay simply carries forward. Nothing can be paid twice for the same month.
- **Monthly pay** (`/payroll`): for any month, who is due, who is already paid or paid ahead, and what is still pending from earlier months (which months, and how much after deductions), with totals. Members who have left still show while they are owed anything.
- **Paying one or several months**: the member's pay page lists pending months, this month and up to six months ahead. Tick the months a payment covers (for example four months at once after a member waited three) and it records one salary per month, with loan and advance deductions worked out month by month. Months paid ahead show as "Paid ahead" and drop out of later to-pay lists. A single month can also be paid with its own bonus, deductions or salary.
- **Loans**: money lent, repaid by a fixed amount from every salary from a chosen month until it is cleared.
- **Salary advances**: part of a coming salary paid early, such as half of next month. It is taken back from the next salary, or spread over a few, and shows separately from loan repayments on each salary. Any deduction can be left out of a payment, and cash repayments can be recorded too. Removing a salary puts its deductions back.
- **Time off and leave allowance** (`/time-off`): paid and unpaid leave, with each member's yearly paid leave used against their allowance. Leave is counted in date order, so the days after the allowance runs out are marked as over, and the member is flagged on the time off, member and monthly pay pages until you decide. For each case you can record a warning (the app shows a message you can copy and send yourself; nothing is sent from the app), take the extra days off a salary month that isn't paid yet, or allow it. Unpaid leave and deducted days come off at the salary divided by the days in that month.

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

Salary counts as owed from the month after the last salary the old app recorded for each member (or from this month if it recorded none). If the old app stopped being used for some months, move "Salary owed from" on the member's edit page.

Running it again skips members that were already imported and picks up new ones. `--fresh` deletes the imported members, with everything recorded on them here, and imports them again (it asks first; `--force` skips the question).

## Tests

```bash
php artisan test
```
