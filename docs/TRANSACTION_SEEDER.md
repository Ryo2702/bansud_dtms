# Transaction Seeder Documentation

## Overview
A new seeder has been created to populate the database with sample transactions of various statuses for testing and development purposes.

## File Location
- **Seeder**: [database/seeders/TransactionSeeder.php](database/seeders/TransactionSeeder.php)
- **Updated**: [database/seeders/DatabaseSeeder.php](database/seeders/DatabaseSeeder.php)

## Transaction Types Created

### 1. **In Progress Transactions** (5 total)
- Status: `in_progress`
- Has one pending reviewer
- Waiting for current reviewer action
- Useful for testing review workflows

### 2. **Cancelled Transactions** (5 total)
- Status: `cancelled`
- Has one cancelled reviewer
- Transaction is terminated
- Useful for testing cancellation flows

### 3. **Returned to Origin** (3 total)
- Initial status: `approved`
- Returns to origin department (re_submit status)
- Useful for testing return-to-origin workflows
- Tracks original reviewer and return reason

### 4. **Returned to Previous** (3 total)
- Initial status: `approved` 
- Returns to previous reviewer step (re_submit status)
- Useful for testing return-to-previous workflows
- Maintains revision_number = 2

### 5. **Approved/Completed Transactions** (4 total)
- Status: `completed`
- Has two approved reviewers (multi-step approval)
- Transaction fully processed
- Useful for testing completion workflows

## Total Transactions Created
**20 transactions** with various statuses and reviewer states

## How to Use

### Run the seeder standalone
```bash
php artisan db:seed --class=TransactionSeeder
```

### Run with full database seed
```bash
php artisan migrate:fresh --seed
```

This will automatically run `TransactionSeeder` as part of `DatabaseSeeder`.

## Key Features

✅ **Uses existing workflows** (TS0001, TS0002, TS0003)
✅ **Uses existing departments** (20 departments available)
✅ **Uses existing users** as reviewers
✅ **Generates unique transaction codes** with format: DTN-{RANDOM}-{TIMESTAMP}
✅ **Proper state management** with correct `current_state` values
✅ **Time tracking** with accumulated processing minutes
✅ **Processing status** (on_time, beyond_processing, cancelled)
✅ **Return workflows** with revision tracking
✅ **Revision numbers** for returned transactions (incremented properly)

## Database Relations

Each transaction includes:
- 1-2 TransactionReviewer records
- Proper status tracking for each reviewer
- Correct timestamp tracking (submitted_at, received_at, action_taken_at, etc.)
- Processing time metrics

## Notes

- Dates are relative to current time using `now()` and `subDays()`
- All transactions created in the seeder have `revision_number` properly set
- Return transactions include both the original and returned reviewer records
- Processing minutes are realistic and reflect the transaction status
- Each transaction is assigned to random departments and reviewers for variety

## Dependencies

Requires existing:
- Workflow records (from TransactionTypeSeeder)
- Department records (from DepartmentSeeder)
- User records (from DatabaseSeeder)
- Transaction Types (from TransactionTypeSeeder)
