# Laravel Uptime Monitor API

A lightweight uptime monitoring API for tracking website availability, response time, and history. The service creates monitors and records checks through the `MonitorService`.

---

## Overview

This API supports:

- creating a new monitor
- listing all monitors
- fetching monitor history

The monitoring logic is encapsulated in `app/Services/MonitorService.php`, which:

- creates monitors with default interval and threshold values
- performs HTTP checks using `Http::timeout()`
- records each `MonitorCheck`
- updates monitor status, consecutive failure count, and uptime percentage
- sends email notifications when status changes to or from `DOWN`

---

## Endpoints

### Create Monitor

`POST /api/monitors`

Request body:

```json
{
    "url": "https://example.com",
    "check_interval": 5,
    "threshold": 3
}
```

Response:

- `201 Created`
- returns created monitor data

Validation rules:

- `url`: required, valid URL, must start with `http://` or `https://`, unique
- `check_interval`: optional integer between `1` and `60`
- `threshold`: optional integer = `1`

### List Monitors

`GET /api/monitors`

Response:

- `200 OK`
- returns all monitors ordered by newest first

### Monitor History

`GET /api/monitors/{id}/history?per_page=15`

Response:

- `200 OK` with paginated monitor checks
- `404 Not Found` if monitor does not exist

---

## Data Returned

### Monitor Resource

```json
{
    "id": 1,
    "url": "https://example.com",
    "check_interval": 5,
    "threshold": 3,
    "status": "pending",
    "last_checked_at": null,
    "uptime_percentage": null,
    "created_at": "2026-05-15T12:00:00.000000Z"
}
```

### Monitor Check Resource

```json
{
    "id": 1,
    "monitor_id": 1,
    "status_code": 200,
    "response_time_ms": 180,
    "is_up": true,
    "checked_at": "2026-05-15T12:05:00.000000Z"
}
```

---

## Service Behavior

`MonitorService::createMonitor(array $data)`

- Stores new monitor
- Sets initial status to `PENDING`
- Sets defaults:
    - `check_interval`: `5`
    - `threshold`: `3`

`MonitorService::checkMonitor(Monitor $monitor)`

- Sends an HTTP GET request to the monitor's URL
- Captures:
    - `status_code`
    - `response_time_ms`
    - `is_up`
- Saves a `MonitorCheck` entry
- Updates monitor status and uptime percentage

Status rules:

- `UP` when HTTP status code is `200-399`
- `DOWN` once `consecutive_failures` reaches `threshold`

Notification:

- Sends an email when status changes to or from `DOWN`
- Uses `config('uptime.notifications.email')`

---

## Configuration

Set alert email in `.env`:

```env
UPTIME_ALERT_EMAIL=alerts@example.com
```

Default config is located in `config/uptime.php`.

---

## Local Setup

1. Install PHP dependencies:

```bash
composer install
```

2. Install frontend dependencies:

```bash
npm install
```

3. Copy environment file and generate application key:

```bash
cp .env.example .env
php artisan key:generate
```

4. Configure your `.env` values, especially database and queue settings:

```env
DB_CONNECTION=sqlite
DB_DATABASE=/full/path/to/your/project/database/database.sqlite
QUEUE_CONNECTION=database
UPTIME_ALERT_EMAIL=alerts@example.com
```

If you use SQLite, create the database file first:

```bash
mkdir -p database
New-Item -Path database/database.sqlite -ItemType File
```

5. Run migrations:

```bash
php artisan migrate
```

6. Build assets for local development:

```bash
npm run build
```

7. Start the application server:

```bash
php artisan serve
```

### Queue worker

The monitor check jobs are queued by `CheckMonitorJob`. Start a local queue worker:

```bash
php artisan queue:work database --tries=3
```

### Dispatch due monitor checks

The `monitors:dispatch-due-checks` command looks for monitors whose `last_checked_at` is older than their `check_interval` and dispatches `CheckMonitorJob` for each due monitor.

Run it manually:

```bash
php artisan monitors:dispatch-due-checks
```

### Scheduler

To run monitor dispatch automatically, schedule the command with your system scheduler. For example, use cron to run every minute:

```bash
* * * * * cd /path/to/project && php artisan monitors:dispatch-due-checks >> /dev/null 2>&1
```

On Windows, use Task Scheduler to run the same Artisan command every minute.

---

## Notes

- The API is unauthenticated for public access by default
- `MonitorController` handles:
    - `store`
    - `index`
    - `history`
- The monitor history endpoint includes pagination metadata:
    - `current_page`
    - `per_page`
    - `total`
