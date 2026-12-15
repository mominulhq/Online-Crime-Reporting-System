# Changelog

## 2.0.0

A complete rebuild of the 2022 course project.

### Added
- Reference codes and a public tracking page with a progress stepper and timeline
- Anonymous reporting, a Cyber Crime category, incident date and division fields
- Public statistics page and officer dashboard with interactive charts (Chart.js 4):
  - monthly trend
  - category mix
  - division and status breakdown
  - resolution time
  - day × hour heatmap
- Table view for every chart
- JSON statistics endpoint `api/stats.php` (aggregates only)
- Case management:
  - status changes, assignment and re-classification
  - public and internal notes
  - similar-report suggestions
- Report search, filters, sorting, pagination and CSV export
- Officer registration with administrator approval; administrator and officer roles
- Docker Compose setup, a router for PHP's built-in server, and continuous integration with smoke tests and screenshots
- Reproducible synthetic demo data generator

### Changed
- Single `reports` table and a `report_updates` timeline replace the five per-category tables
- New responsive interface on Bootstrap 5.3
- Configuration through environment variables

### Security
- Prepared statements, hashed passwords, CSRF tokens, output escaping
- Session hardening, login throttling and security headers
- Removed the database dump that contained personal data

## 1.0.0 (January 2022)

The original course project for *Visual Internet Programming*: a complaint form, officer registration and login, per-category report lists and a static crime-rate chart.
