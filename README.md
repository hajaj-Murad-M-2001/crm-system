# CRM API

![Tests](https://github.com/hajaj-Murad-M-2001/crm-system/actions/workflows/tests.yml/badge.svg)

REST API built with Laravel for managing companies, contacts and a sales pipeline, with reports.

## Features
- Token authentication (Laravel Sanctum)
- Companies, contacts and deals CRUD
- Sales pipeline: lead, qualified, proposal, negotiation, won / lost
- Activity log per deal (note, call, email)
- Reports: value by stage, win rate, open pipeline value
- Authorization with Policies; users only access their own data
- Feature tests with Pest

## Design decisions
- **Pipeline rules live in the `DealStage` enum** (`allowedTransitions()`): stages cannot be skipped and closed deals cannot be reopened.
- **`stage` is not mass-assignable**; it changes only through a dedicated endpoint.
- **IDOR protection:** company and contact IDs are validated against the authenticated user.
- **Reports are aggregated in the database** (`SUM` / `GROUP BY`); money is `decimal(12,2)`.
- A company with deals cannot be deleted (`409`).

## Tech Stack
Laravel 13, PHP 8.4+, MySQL, Sanctum, Pest

## Installation
```bash
git clone https://github.com/hajaj-Murad-M-2001/crm-system.git
cd crm-system
composer install
cp .env.example .env
php artisan key:generate
# configure MySQL in .env
php artisan migrate
php artisan serve
```

## API Endpoints
| Method | Endpoint | Description |
|---|---|---|
| POST | /api/register, /api/login, /api/logout | Auth |
| GET/POST | /api/companies | List / Create |
| GET/PUT/DELETE | /api/companies/{id} | Show / Update / Delete |
| GET/POST | /api/contacts | List / Create |
| GET/PUT/DELETE | /api/contacts/{id} | Show / Update / Delete |
| GET/POST | /api/deals | List (`?stage=`, `?company_id=`, `?min_value=`) / Create |
| GET/PUT/DELETE | /api/deals/{id} | Show / Update / Delete |
| PATCH | /api/deals/{id}/stage | Move through the pipeline |
| POST | /api/deals/{id}/activities | Log an activity |
| GET | /api/reports/pipeline | Totals by stage |
| GET | /api/reports/conversion | Win rate and open pipeline value |

All requests need `Accept: application/json`; protected routes need `Authorization: Bearer <token>`.

## Testing
```bash
php artisan test
```