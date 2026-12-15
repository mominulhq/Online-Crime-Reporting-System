<div align="center">

<img src="assets/img/logo.svg" alt="" width="84">

# Online Crime Reporting System

**Report a crime online. Follow it until it is solved. See where and when crime is reported.**

A web platform for Bangladesh that lets citizens report crimes, missing persons, missing vehicles and lost items without visiting a police station, track every report with a reference code, and explore live crime statistics. Officers get a dashboard with interactive analytics, case management and CSV export.

[![CI](https://github.com/mominulhq/Online-Crime-Reporting-System/actions/workflows/ci.yml/badge.svg)](https://github.com/mominulhq/Online-Crime-Reporting-System/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-8.0%20%7C%2010.6%2B-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-4-FF6384?logo=chartdotjs&logoColor=white)
![License](https://img.shields.io/badge/License-GPLv3-blue)

[Features](#features) · [Screenshots](#screenshots) · [Visual analytics](#visual-analytics) · [Quick start](#quick-start) · [Architecture](#architecture) · [Security](#security)

</div>

---

## Why this project

Many incidents in Bangladesh go unreported because filing a complaint means travelling to a station, waiting, and returning again to ask about progress. This system moves the first step online:

- a **citizen** files a report in a few minutes, from any phone or computer, and may stay anonymous;
- every report gets a **reference code** (for example `OCR-7K2M9QXA`) that shows its status and the officers' public notes;
- **officers** see all incoming reports in one place, assign them, record progress and close them;
- **everyone** can see aggregated, anonymised statistics on how many reports are filed, where, when, and how quickly they are resolved.

The project started in January 2022 as a course project for *Visual Internet Programming*. Version 2 is a full rebuild with a new data model, a secure code base, the tracking workflow and the analytics layer. See [What changed in version 2](#what-changed-in-version-2).

## Features

**For citizens**
- Report form for six categories: General Crime, Missing Person, Missing Vehicle, Lost Item, Cyber Crime and Other
- Anonymous reporting option
- Validation for Bangladeshi mobile numbers and national ID formats
- Unique reference code with one-click copy
- Public tracking page with a progress stepper and a timeline of updates
- Public statistics page with filters by period and division

**For officers**
- Dashboard overview with KPI tiles and five interactive charts
- Report list with full-text search, filters (category, status, division, date range, assignment), sorting and pagination
- Case page: change status, assign an officer, re-classify, and add notes that are either public or internal
- "Similar reports nearby": same category and division within 30 days, to spot patterns
- CSV export of any filtered list (UTF-8, opens correctly in Excel)
- Officer self-registration with administrator approval, and role management (administrator / officer)

**Engineering**
- Prepared statements everywhere, hashed passwords, CSRF tokens, escaped output, security headers
- One-command Docker setup, or XAMPP
- Reproducible synthetic demo data (884 reports over 18 months), with dates relative to the import day so charts always look current
- Continuous integration: PHP lint, schema and seed import into MariaDB, end-to-end smoke tests and automatic screenshots

## Screenshots

| Home | Crime statistics |
|---|---|
| ![Home page](docs/screenshots/home.png) | ![Public statistics page](docs/screenshots/statistics.png) |
| **File a report** | **Track a report** |
| ![Report form](docs/screenshots/report-form.png) | ![Tracking page](docs/screenshots/tracking.png) |
| **Officer dashboard** | **Case management** |
| ![Dashboard overview](docs/screenshots/dashboard.png) | ![Case page](docs/screenshots/case.png) |

A walkthrough video of the original 2022 version is in [`docs/demo/`](docs/demo).

## Visual analytics

All charts read live data through one JSON endpoint ([`api/stats.php`](api/stats.php)), which returns counts and averages only: no names, phone numbers or report text. The same filters (period: 3, 6, 12 or 24 months; division) drive every chart on the page without a reload.

| Chart | Where | What it answers |
|---|---|---|
| KPI tiles | Statistics, Dashboard | How many reports, what share is resolved, average days to resolve, this month against the same point last month |
| Filed vs. resolved per month (line) | Statistics, Dashboard | Is the backlog growing or shrinking? |
| Reports per month by category (stacked bars) | Dashboard | Which kinds of report drive the volume, and how the mix changes (for example the growth of cyber crime) |
| Reports by category (bars) | Statistics | What people report most |
| Reports by division / case status by division (bars) | Statistics, Dashboard | Where reports come from, and where cases are still open |
| Average days to resolve by category (bars) | Dashboard | Which case types take longest |
| Day-of-week × hour heatmap | Statistics, Dashboard | When reports come in, for planning duty rosters |

Design choices:
- Each category keeps the same colour on every chart. The palette order was checked for colour-vision deficiency.
- Statuses use their own reserved colours and always come with an icon and a label, never colour alone.
- Every chart has a **Table** button that shows the same numbers as an accessible data table.
- Charts have no dual axes, and the bars start at zero.

## Quick start

### Option 1: Docker (recommended)

```bash
git clone https://github.com/mominulhq/Online-Crime-Reporting-System.git
cd Online-Crime-Reporting-System
docker compose up -d
```

Open **http://localhost:8080**. The database is created and filled with demo data on the first start. phpMyAdmin is available with `docker compose --profile tools up -d` at http://localhost:8081.

### Option 2: XAMPP / WAMP / LAMP

1. Copy the project folder to `htdocs/ocrs` (XAMPP) or your web root.
2. Start Apache and MySQL.
3. In phpMyAdmin, import [`database/schema.sql`](database/schema.sql), then [`database/seed.sql`](database/seed.sql). Or from a terminal:
   ```bash
   mysql -u root < database/schema.sql
   mysql -u root < database/seed.sql
   ```
4. Open **http://localhost/ocrs/**.

The defaults in [`config/config.php`](config/config.php) match XAMPP (`root`, no password, database `ocrs`). To change them, edit that file or set the environment variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`.

### Option 3: PHP built-in server

```bash
php -S localhost:8080 tests/router.php
```

### Demo accounts

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@ocrs.test` | `Admin@1234` |
| Officer | `officer@ocrs.test` | `Officer@1234` |

All people, phone numbers and e-mail addresses in the demo data are invented. To regenerate the data, run `php database/generate_seed.php`. **Change or remove the demo accounts before any real deployment.**

## Architecture

```mermaid
flowchart LR
    subgraph Browser
        C[Citizen pages<br/>home · report · track · statistics]
        O[Officer dashboard<br/>overview · reports · case · officers]
        J[charts.js<br/>Chart.js 4]
    end
    subgraph "PHP 8 application"
        B[includes/bootstrap.php<br/>config · session · headers]
        A[auth.php · csrf.php]
        S[stats.php<br/>aggregate queries]
        API[api/stats.php<br/>JSON]
    end
    DB[(MySQL / MariaDB)]

    C --> B
    O --> B
    J -- fetch --> API
    B --> A
    B --> S
    API --> S
    S --> DB
    A --> DB
```

### Data model

```mermaid
erDiagram
    OFFICERS ||--o{ REPORTS : "is assigned"
    REPORTS ||--|{ REPORT_UPDATES : "has timeline"
    OFFICERS ||--o{ REPORT_UPDATES : writes

    OFFICERS {
        int id PK
        string email UK
        string badge_no UK
        string division
        string password_hash
        string role "admin | officer"
        bool is_active
    }
    REPORTS {
        int id PK
        string reference_code UK
        string category
        string title
        text description
        date incident_date
        string division
        string location
        bool is_anonymous
        string reporter_name
        string reporter_phone
        string status "pending | in_progress | resolved | rejected"
        int assigned_officer_id FK
        datetime created_at
        datetime closed_at
    }
    REPORT_UPDATES {
        int id PK
        int report_id FK
        int officer_id FK
        string status
        text note
        bool is_public
        datetime created_at
    }
```

### Report life cycle

```mermaid
stateDiagram-v2
    [*] --> Pending: citizen files report
    Pending --> InProgress: officer takes the case
    Pending --> Rejected: duplicate / not actionable
    InProgress --> Resolved: outcome recorded
    InProgress --> Rejected
    Resolved --> InProgress: re-opened
    Resolved --> [*]
    Rejected --> [*]
```

### Project structure

```
├── index.php, report.php, track.php, statistics.php   Public pages
├── login.php, register.php, logout.php                Officer accounts
├── dashboard/        Overview, report list, case page, officers, CSV export
├── api/stats.php     Aggregated statistics as JSON
├── includes/         Bootstrap, database, auth, CSRF, helpers, statistics, page partials
├── assets/           CSS, JavaScript (charts, form), logo
├── config/           Configuration (environment variables supported)
├── database/         schema.sql, seed.sql and the seed generator
├── docker/, docker-compose.yml
├── tests/            Smoke tests, screenshot script, router for the built-in server
└── docs/             Screenshots and the original demo video
```

## Security

| Risk | Measure |
|---|---|
| SQL injection | PDO prepared statements for every query, with emulated prepares disabled |
| Stored passwords | `password_hash()` (bcrypt), rehashed automatically when the algorithm changes |
| Cross-site scripting | All output is escaped with `htmlspecialchars` |
| Cross-site request forgery | A per-session token is checked on every POST, including sign-out |
| Session fixation | The session ID is regenerated at login; cookies are HttpOnly and SameSite=Lax |
| Brute force | The login is locked for 5 minutes after 5 failed attempts in a session |
| Open redirect | After login, the app only returns to its own dashboard pages |
| Data exposure | The tracking page and the API show no personal data; `includes/`, `config/` and `database/` are not web-accessible |
| CSV formula injection | Exported cells that start with `=`, `+`, `-` or `@` are neutralised |
| Clickjacking / MIME sniffing | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff` |

Before a public deployment, also serve the site over HTTPS, replace the demo accounts, and use a database user with access to this database only.

## What changed in version 2

| Version 1 (2022) | Version 2 |
|---|---|
| Five copies of the same table, one per category, filled by hand | One `reports` table with category, status, division, assignment and a timeline |
| SQL built from form input (injectable), plain-text passwords | Prepared statements, hashed passwords, CSRF protection, escaped output |
| Crime-rate chart with fixed numbers | Seven live, filterable visualisations, plus a JSON API |
| Reporters could not follow up | Reference codes, a tracking page and public timeline notes |
| Officers saw one long list | Search, filters, pagination, assignment, internal notes, CSV export |
| Anyone could register as an officer | Registration needs administrator approval; roles |
| Database dump with real personal data | Generated, clearly fictional demo data |
| XAMPP only | Docker, XAMPP or the PHP built-in server, and CI on every push |

The 2022 version is kept in the git history under the tag [`v1.0`](../../tree/v1.0).

## Roadmap

- Photo and document attachments, with type and size checks
- E-mail or SMS notification when a report's status changes
- Map view of reports by district (GeoJSON choropleth)
- Bangla language interface
- REST API with tokens for a mobile app

## Authors

- **Mominul Haque** ([@mominulhq](https://github.com/mominulhq))
- **Proshenjit Karmakar**

Originally built for the *Visual Internet Programming* course.

## License

Released under the [GNU General Public License v3.0](LICENSE).
