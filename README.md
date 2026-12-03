# Client Onboarding Workflow

A templated onboarding pipeline for new clients, built with Laravel 13 and PHP 8.3. A template defines ordered stages (contract signed, deposit paid, intake data collected, kickoff scheduled, access granted, handover). Starting an onboarding instantiates the template with due dates computed from the start date, an owner per stage, per-stage checklists, and hard dependencies: a stage cannot start until its predecessors are done.

## Features

- **Templates**: ordered stages, due-date offsets, default owners, checklists, and optional automatic-advance conditions.
- **Stage dependencies**: a blocked stage rejects checklist work and advancement until every earlier stage is done.
- **Advancement**: completing a checklist advances the stage and records who advanced it and when (stage event log). Stages with an automatic condition advance themselves when a payment is recorded or a document is uploaded, and chains of automatic stages collapse in one pass, including conditions met before the stage unblocked.
- **Overdue tracking**: open stages past their due date are flagged on the board, the list and the client page; `onboarding:remind-overdue` (scheduled daily at 08:00) emails each owner their overdue stages and logs the reminder as a stage event.
- **Progress**: per-client progress page (percent, blocked stages, next step and its owner, payments, documents, activity) plus a team board across all onboardings.
- **Payments and documents**: payments in cents with method and reference; documents stored on the private disk and served through an authorized download route only.
- **Access control**: admins manage templates; admins and managers start onboardings and record payments/documents; checklist work belongs to the stage owner (admins can step in). Policies enforce every rule, Form Requests validate every input, and all writes run in transactions.

## Stack

Laravel 13, PHP 8.3, Blade, hand-built stylesheet (`public/css/app.css`, no Tailwind CDN), sqlite for the demo (migrations are MySQL-compatible). Session auth with rate-limited login.

## Running locally

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Sign in as `abdallahel7asany@gmail.com` / `password` (admin), or `sara@example.com` / `omar@example.com` / `laila@example.com` with the same password. The seeder creates a six-stage template and three onboardings at different points in the pipeline, including one with an overdue stage.

## Tests

```bash
php artisan test
```

Feature tests cover template instantiation with computed dates, blocked-stage rejection, checklist-driven advancement and unblocking, automatic advancement on payment and on document upload (including conditions met before a stage unblocks), overdue detection, owner reminders, progress calculation, and the independence of two onboardings from the same template, plus the policy and validation edges.

## Overdue reminders

`php artisan onboarding:remind-overdue` notifies each stage owner by mail (one notification per owner, listing their overdue stages) and records a `reminder_sent` event on each stage. It is scheduled daily at 08:00 in `routes/console.php`.
