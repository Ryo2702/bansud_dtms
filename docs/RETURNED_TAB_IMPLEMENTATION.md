# Returned Tab Implementation

## Overview
Added a "returned" tab across multiple transaction views to track transactions that have been returned to their origin department.

## Changes Made

### 1. Frontend (Blade Views)

#### Files Modified:
- `resources/views/components/transactions/tabs.blade.php`
- `resources/views/transactions/reviews/index.blade.php`
- `resources/views/transactions/archive/index.blade.php`

#### Changes:
- Added "Returned" tab with `corner-down-left` icon
- Color-coded badge (orange/purple) that highlights when count > 0
- Positioned between "Resubmission" and "To Receive" tabs (for transactions list)
- Added dedicated view section in reviews index for returned transactions
- Updated archive status display to show "Returned" badge for returned transactions

### 2. Backend (Controllers & Repository)

#### TransactionRepository.php
- **filterByStatusTab()**: Added 'returned' case that filters transactions with `current_state` like `'returned_to_%'`
- **getStatistics()**: Added 'returned' statistics calculation

#### TransactionReviewerController.php
- Added `$returnedReviews` query that filters for transactions with returned state
- Applied proper sorting and pagination (20 items per page)
- Added `$stats['returned']` to track count
- Passed `$returnedReviews` to the view

#### ArchiveController.php
- Updated base query to include transactions with `'returned_to_%'` state
- Added status filter handling for 'returned' status
- Added 'returned' count to statistics array

### 3. How It Works

The "returned" status is tracked via the `current_state` column in the transactions table:
- When a reviewer returns a transaction, the state is set to `'returned_to_<department_name>'`
- The pattern `returned_to_*` is used to identify all returned transactions
- No migration needed as this uses existing `current_state` column

### 4. Testing

Created two test files:
- `tests/test_returned_tab.php` - Basic functionality test
- `tests/test_returned_tab_comprehensive.php` - Comprehensive test with mock data

#### Test Results:
✅ All tests passed successfully
- Statistics calculation works correctly
- Tab filtering functions properly  
- Archive integration works as expected
- Status-specific filtering works correctly
- State pattern matching is accurate

### 5. User Experience

Users will now see:
1. **My Transactions Tab**: Shows transactions they created that were returned
2. **Reviews Tab**: Shows transactions assigned to them that are in returned state
3. **Archive Tab**: Can filter to see all returned transactions

The returned count badge:
- Shows in **orange** (transactions list) or **purple** (reviews) when count > 0
- Shows in **gray** when count is 0
- Updates dynamically based on real-time data

## Database Schema

No migration required. Uses existing columns:
- `transactions.current_state` - stores `'returned_to_<department>'` pattern
- `transactions.transaction_status` - remains 'in_progress' for returned items

## Routes

Uses existing routes with `tab` parameter:
- `transactions.my?tab=returned`
- `transactions.reviews.index?tab=returned`
- `transactions.archive.index?status=returned`

## Summary

The returned tab provides clear visibility into transactions that have been sent back to their origin, helping users track and manage items that need resubmission or correction. The implementation follows existing patterns in the codebase and requires no database changes.
