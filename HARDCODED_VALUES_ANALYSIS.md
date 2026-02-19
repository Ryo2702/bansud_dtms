# Prompt: Refactor Hardcoded Values for Configuration Flexibility

You are an expert Laravel Architect tasked with refactoring the Document Tracking Management System (DTMS) to eliminate hardcoded values and "magic numbers." The goal is to move all business rules, formatting strings, and organizational metadata into configurable sources (`config/`, `.env`, database settings, or Enums).

---

## 🎯 Implementation Objective
Transform the system from a "static" application where business rule changes require code edits, into a "configurable" application where admins can adjust behavior via settings.

---

## 🏗️ Phase 1: Foundation & Infrastructure
Create the central repositories for all configuration and constants.

### 1. **Global Configuration File**
Create `config/dtms.php` to house all system-wide defaults:
- **Business Rules**: `daily_hour_limit`, `business_hours` (8 AM - 5 PM defaults), `grace_period`.
- **Classification Thresholds**: `simple_max_days` (5), `complex_max_days` (10).
- **Date Formats**: A mapping of names to format strings (e.g., `'date' => 'M d, Y'`, `'datetime' => 'M d, Y h:i A'`).
- **Organization Info**: Map to `.env` variables for ORG_EMAIL, ORG_PHONE, etc.

### 2. **Time Constants**
Create `app/Constants/TimeConstants.php` to define and document "Magic Numbers":
```php
public const MINUTES_PER_HOUR = 60;
public const MINUTES_PER_CALENDAR_DAY = 1440;
public const MINUTES_PER_CALENDAR_WEEK = 10080;
```

### 3. **Workflow Classification Enum**
Create `app/Enums/WorkflowClassification.php` to centralize labels, CSS badges, and icons for `simple`, `complex`, and `highly_technical`.

### 4. **Date Formatting Helper**
Create `app/Helpers/DateFormat.php` to provide static methods for consistent formatting (e.g., `DateFormat::datetime($carbonInstance)`).

---

## 🛠️ Phase 2: Core Refactoring (Critical Tiers)

### 1. **Daily Hour Limits & Business Hours**
- Update `DailyHourLimitService.php` to use `config('dtms.daily_hour_limit')` instead of hardcoded constants.
- Update `TimeCalculationService.php` to use global config defaults for business hours start/end.

### 2. **Magic Number Replacement**
- Search and replace all instances of `1440`, `10080`, and `540` with their respective constants from `TimeConstants`.

### 3. **Workflow Classification Logic**
- Update `Workflow.php`'s `getCalculatedClassification()` to use thresholds from `config/dtms.php`.
- Replace hardcoded string checks with the `WorkflowClassification` Enum.

---

## 🟠 Phase 3: Global Formatting & UI (High Priority)

### 1. **Mass Date Format Update**
- Refactor ~50+ Blade files and Export classes.
- Replace `->format('M d, Y')` with `->format(config('dtms.date_formats.date'))` or use the `DateFormat` helper.

### 2. **Organizational Identity**
- Move hardcoded contact info in `TransactionReportPdfExport.php` to environment variables via `config/dtms.php`.
- **Security Check**: Ensure no PII (emails/phones) remains in the codebase.

---

## 🟡 Phase 4: Refinement & Admin Control

### 1. **Dashboard & Metrics**
- Make dashboard lookback periods (e.g., "Last 7 Days") configurable via `env('DASHBOARD_METRICS_DAYS', 7)`.
- Update `DashboardMetricsService.php` to respect these settings.

### 2. **Audit Log Filters**
- Bind filter ranges in `audit-log-filters.blade.php` to keys in `config/dtms.php`.

---

## 🧪 Implementation Checklist
- [ ] Create `config/dtms.php` and update `.env.example`.
- [ ] Implement `TimeConstants`, `WorkflowClassification` Enum, and `DateFormat` Helper.
- [ ] Replace `MAX_DAILY_HOURS` in `DailyHourLimitService`.
- [ ] Refactor magic numbers in `TimeCalculationService` and `helpers.php`.
- [ ] Global find-and-replace for date formatting strings in Blade templates.
- [ ] Extract organization metadata from PDF exports into config.
- [ ] Verify that `php artisan config:cache` works without errors.
- [ ] run `php artisan test` to ensure time calculations remain accurate.

---

## 📄 File Naming Guidelines
- **Enums**: `app/Enums/WorkflowClassification.php`
- **Constants**: `app/Constants/TimeConstants.php`
- **Helpers**: `app/Helpers/DateFormat.php`
- **Config**: `config/dtms.php`

