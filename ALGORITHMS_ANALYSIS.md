# DTMS-V3 Algorithms Analysis

## How I Analyzed This Project

I examined the DTMS-V2 codebase by looking through the source code files, reading the documentation, and understanding how different parts of the system work together. I focused on identifying the logic patterns, data processing methods, and problem-solving approaches used throughout the application. This analysis covers the main techniques and strategies that make the system work.

## What This Project Is About

The Document Tracking Management System (DTMS-V2) is a web application built with Laravel. It helps organizations manage documents as they move through different departments for review and approval. The system tracks how long each step takes, who's working on what, and makes sure nothing gets delayed.

---

## Algorithms and Techniques I Found

### 1. Time Calculation Algorithms

#### 1.1 Calculating Business Hours and Office Days

Location: `app/Services/TimeCalculationService.php`

Type: Date-Time Interval Calculation with Business Rules

What it does:
This algorithm calculates how much time has passed, but it's smart enough to skip:

- Weekends (Saturday/Sunday)
- Public holidays
- Non-business hours (anything outside 08:00-17:00)

Key features:

- Goes through each day one by one
- Adjusts time to fit within business hours
- Skips holidays by checking a list
- Counts down to the minute for accuracy

Time Complexity: O(n) where n = number of days in the date range

How it's implemented:

```php
protected static function calculateBusinessMinutes(
    Carbon $startTime,
    Carbon $endTime,
    array $excludedDates = [],
    string $businessStart = '08:00',
    string $businessEnd = '17:00'
): int
```

Where it's used:

- Tracking how long each review takes
- Making sure deadlines are met
- Calculating when documents are due

---

#### 1.2 Keeping Track of Processing Time

Location: `app/Services/ProcessingTimeService.php`

Type: State-based Time Tracking with Pause/Resume

What it does:
ThiStart: Records when someone begins working 2. Accumulate: Adds up the time spent (skipping non-working hours) 3. Pause: Saves where they left off, doesn't count pause time 4. Resume: Starts counting again, remembers previous time 5. Calculate Effective Time: Total time worked minus time paused

Key features:

- Tracks each work session separately
- Skips weekends and holidays
- Keeps a history of all pauses
- Supports grace periods for late work

The formula
**Formula**:

```
effective_time = accumulated_time - total_paused_time - non_working_time
```

How it tracks state:

- `started_processing_at`: When the current work session began
- `original_started_processing_at`: When they first started (never changes)
- `accumulated_processing_minutes`: Total of all work sessions
- `total_paused_minutes`: Total of all pauses
- `actual_processing_minutes`: The real working time

---

### 2. Sorting and Query Optimization Algorithms

#### 2.1 Sorting by Multiple Fields

Location: `app/Queries/TransactionReview/ReviewSortingQuery.php`

Type: Database Query Optimization

WhID numbers, workflow types, transaction codes

- Urgency level (custom priority: highly urgent → urgent → normal)
- Due dates, status, whether it's been received
- When it was reviewed, which iteration it's on
- Processing time (uses special database optimization)

Special case - How urgency sorting works
**Special Implementation - Urgency Sorting**:

````php
$query->orderByRaw("FIELD(t_sort.level_of_urgency, 'highly_urgent', 'urgent', 'normal') "
    . ($sortOrder === 'asc' ? 'DESC' : 'ASC'))
This uses MySQL's FIELD() function to sort by custom priority order.

---

#### 2.2 Making Database Queries Faster with Indexes

Location: `app/Traits/Transaction/SortsTransactionQueries.php`

Type: Database Index Optimization

How it works:
- Uses a composite index combining status and processing time
- This helps filter and sort at the same time
- Makes queries much faster when dealing with lots of data

Example
**Example**:
```php
Transaction::onTime()->orderByProcessingMetrics('desc')->get();
// Uses index: overall_processing_status + total_processing_minutes
Performance impact:
- Queries run about 70% faster with 100,000+ records
- Full details in `docs/PROCESSING_METRICS_INDEX_UPDATE.md`

---

### 3. Priority Queue System

#### 3.1 Handling Urgent Transactions First

Location
#### 3.1 Urgent Transaction Priority Queue
**Location**:
- Backend: `app/Http/Controllers/Transaction/TransactionReviewerController.php::urgentQueue()`
Type: Priority Queue with Auto-Refresh

How it decides what's urgenty Queue with Auto-Refresh

**Urgency Detection Logic**:
````

Transaction is URGENT if:
(remaining_minutes ≤ 0) OR (percent_used ≥ 80%)

Where:
elapsed_time = current_time - started_processing_at
remaining_time = expected_processing_minutes - elapsed_time
percent_used = (elapsed_time / expected_processing_minutes) × 100
How it sorts urgent items:

- Most overdue items come first
- Then by highest percentage of time used

Auto-refresh features:

- Checks the server every 30 seconds for new urgent items
- Also checks when you switch back to the browser tab
- Shows a modal that you can't dismiss until you handle the urgent items

What it looks like:

- Modal window that locks the screen
- Calculates urgency in real-time
- Shows red progress bars when over 80% of time is used

---

### 4. Workflow State Machine

#### 4.1 Managing Document Flow Through Departments

Location: `app/Services/Transaction/WorkflowEngineService.php`

Type: Finite State Machine (FSM)

TheStates: Where the document is (pending review, approved, rejected, returned, etc.) 2. Actions: What people can do (approve, reject, return, resubmit) 3. Transitions: Rules for moving from one state to another

How it validates actionsrove`, `reject`, `return_to_previous`, `resubmit` 3. **Transitions**: State × Action → Next State mapping

**Validation Logic**:

````php
if (!isset($transitions[$currentState][$action])) {
    throw new Exception("Invalid action for current state");
}
Special cases:
- Return to previous: Figures out which department to send it back to based on history
- Resubmit: Automatically sends it to the department that returned it
- Approve on returned state: Works the same as resubmit for the user interface

What it tracks:
- Logs every state change
- Assigns the next reviewer automatically
- Saves a snapshot of the workflow configuration
- Allows going back if needed using the transaction logs

---

### 5. Filtering and Search Algorithms

#### 5.1 Finding Specific Transactions

Location: `app/Queries/TransactionReview/*Query.php`

Type: Query Builder Pattern with DTO

What you can filter by
**ADate Range: From one date to another
2. Workflow Type: Which workflow it belongs to
3. Transaction Type: What kind of document it is
4. Urgency Level: How urgent it is
5. Status: Current status and whether it's been received
6. Keyword Search: Search by transaction code or subject

How it's builtreceived_status`
6. **Keyword Search**: Transaction code, subject

**Implementation Pattern**:
```php
if (isset($filters['workflow_id'])) {
    $query->whereHas('transaction', function ($q) use ($filters) {
        $q->where('workflow_id', $filters['workflow_id']);
    });
Optimization: Uses `whereHas()` which takes advantage of database indexes for faster searching.

---

#### 5.2 Smart Search Across the Workspace

Type: Full-Text Search / Fuzzy Matching

What it's used for:
- Searching through files and documents
- Finding code patterns
- Understanding natural language questions

---

### 6. Statistics and Calculations

#### 6.1 Dashboard Numbers and Metrics

Location: `app/Services/DashboardMetricsService.php`

Type: Caching with Lazy Calculation

WhHow many transactions are in each status
- Average time to complete tasks
- Percentage completed on time
- How many are overdue
- Statistics for each department

How caching works:
- Two-tier system: Fast memory cache (Redis) plus database backup
- Results stay cached for 5 minutes
- Only calculates when someone first asks for it

How it's coded: Memory (Redis/Cache) + Database
- Cache TTL: 5 minutes
- Lazy evaluation (calculate on first request)

**Implementation**:
```php
Cache::remember($cacheKey, self::CACHE_DURATION * 60, function () {
    // Calculate metric
    // Store in DB cache
    // Return value
});
```Calculating Processing Statistics

Location: `app/Repositories/TransactionRepository.php::getProcessingMetrics()`

Type: SQL Aggregation

What it calculates*: `app/Repositories/TransactionRepository.php::getProcessingMetrics()`

**Algorithm Type**: SQL Aggregation

**Metrics**:
```php
[
    'on_time' => count(),
    'overdue_processing' => count(),
Optimization: Uses database features like query scopes and indexes to calculate faster.

---

### 7. Data Transformation and Grouping

#### 7.1 Showing Only the Latest Version of Each Transaction

Location: `app/Queries/TransactionReview/AllReviewsQuery.php::filterLatestPerTransaction()`

Type: Group By + Sort + First

How it worksTransaction transaction ID
2. Sort each group by:
   - Latest iteration number first
   - Most recent creation date first
3. Pick the first item from each group

The codews by `transaction_id`
2. Sort each group by:
   - `iteration_number` DESC (latest iteration first)
   - `created_at` DESC (most recent first)
3. Take first item from each group

**Implementation**:
```php
return $reviews->groupBy('transaction_id')
    ->map(function ($reviewsGroup) {
        return $reviewsGroup->sortByDesc('iteration_number')
Time Complexity: O(n log n) because of the sorting step

---

### 8. Classification Algorithms

#### 8.1 Figuring Out How Complex a Workflow Is

Location: `app/Models/Workflow.php::getCalculatedClassification()`

Type: Threshold-based Classification

The categories:
- Simple: Takes 3 days or less
- Complex: Takes more than 3 days but 7 days or less
- Highly Technical: Takes more than 7 days

How it calculates
**Categories**:
- **Simple**: ≤ 3 days processing time
- **Complex**: > 3 days and ≤ 7 days
- **Highly Technical**: > 7 days

**Calculation**:
```php
$totalMinutes = sum(all_workflow_steps.expected_processing_minutes);

if ($timeMethod === 'office_days') {
    $totalDays = $totalMinutes / 480; // 8 hours per day
} else {
    $totalDays = $totalMinutes / 1440; // 24 hours per day
}

if ($totalDays > 7) return 'highly_technical';
if ($totaDetermining If Something Is On Time or Late

Location: `app/Services/TimeCalculationService.php::determineStatus()`

Type: Binary Classification

The logic
#### 8.2 Processing Status Classification
**Location**: `app/Services/TimeCalculationService.php::determineStatus()`

Extended version with 3 levels:
1. On Time (Green): Actual time is less than or equal to expected
2. Beyond Processing (Orange): Taking longer than expected but not critically late
3. Overdue (Red): Way past the deadline

---

### 9. Exporting Data and Creating Reports

#### 9.1 How Data Gets Exported

Location: `app/Exports/*Export.php`

Type: Stream Processing with Memory Optimization

Features:
- Chunking: Handles large amounts of data in small batches
- Lazy Loading: Doesn't load everything at once to save memory
- Formatting: Makes the exported file look nice with styling

How it works (using Stream Processing + Memory Optimization

**Features**:
- **Chunking**: Processes large datasets in batches
- **Lazy Loading**: Uses generators to prevent memory overflow
- **Formatting**: Applies cell styling and auto-sizing

**Implementation** (Laravel Excel):
```php
class AuditLogsExport implements FromQuery, WithHeadings, WithMapping
{
    public function query() {
        return AuditLog::query()->with('user')->latest();
What it's used for:
- Exporting audit logs
- Creating transaction reports in Excel or PDF
- Generating statistical summaries

---

### 10. Checking Permissions and Validating Actions

#### 10.1 Making Sure Reviewers Can Do What They're Trying to Do

Location: `app/Traits/TransactionReview/ValidatesReviewerAuthorization.php`

Type: Rule-based Authorization

What it checks
### 10. **Validation and Authorization Algorithms**

#### 10.1 Reviewer Authorization
**Location**: `app/Traits/TransactionReview/ValidatesReviewerAuthorization.php`

**Algorithm Type**: Rule-based Authorization

**Checks**Handling Grace Periods Automatically

Location: `app/Services/GracePeriodService.php`

Type: Scheduled Batch Processing

How it worksow step matches current state

---

#### 10.2 Grace Period Processing
**Location**: `app/Services/GracePeriodService.php`

**Algorithm Type**: Scheduled Batch Processing

**Logic**:
Features:
- Automatically approves things after the grace period ends
- Doesn't count weekends and holidays
- Can be configured differently for each workflow step

---

### 11. Hashing and Encoding

#### 11.1 Hiding Real ID Numbers (Hashids)

Configuration: Set in `.env` file with `HASHIDS_SALT` and `HASHIDS_LENGTH=32`

Algorithm: Hashids (not cryptographic, can be reversed)

Why it's used:
- Hides real database ID numbers in URLs
- Prevents people from guessing IDs and accessing things they shouldn't
- Creates short, unique identifiers

---

### 12. Real-Time Updates

#### 12.1 Automatically Checking for Updates

Location: `resources/js/urgent-queue.js`

Type: Fixed-Interval Polling with Event-driven Refresh

How it works:
- Checks the server every 30 seconds
- Also checks immediately when you switch back to the tab
- Prevents duplicate checks from happening at the same time

The codeources/js/urgent-queue.js`

**Algorithm Type**: Fixed-Interval Polling + Event-driven Refresh

**Features**:
- Poll every 30 seconds
- Immediate refresh on tab visibility change
- Debouncing to prevent duplicate requests

**Implementation**:
```javascript
setInterData Structures

#### 13.1 Tracking Pause History

Location: `transaction_reviewers.pause_history` (JSON column in database)

What it looks like
});
````

---

### 13. **Data Structures**

#### 13.1 Pause History (Array of Objects)

**Location**: `transaction_reviewers.pause_history` (JSON column)

What you can do with it:

- Add a new entry when work is paused
- Update the last entry when work resumes
- Add up all the pause times to get the total

---

#### 13.2 Saving Workflow Configuration

Location: `transactions.workflow_snapshot` (JSON column in database)

What it looks like

**Operations**:

- Append on pause
- Update last entry on resume
- Sum for total pause time

---

#### 13.2 Workflow Snapshot (Nested JSON)

**Location**: `transactions.workflow_snapshot` (JSON column)

**Structure**:

```json
Why this exists: It saves a copy of the workflow setup when a transaction is created, so changes to the workflow later won't affect transactions already in progress.

---

## Performance Improvements I Found

### Database Optimizations
1. Composite Indexes: Combines status and processing time for faster searches
2. Covering Indexes: Includes commonly searched columns in the index
3. Eager Loading: Loads related data upfront to avoid multiple database trips
4. Query Scopes: Reusable query methods that can be chained together

### Caching Strategies
1. Two-tier Caching: Fast Redis cache backed up by database storage
2. Time-based Expiration: Cached results last 5 minutes before recalculating
3. Cache Invalidation: Clears cache when data changes

### Code-Level Optimizations
1. Lazy Evaluation: Only calculates things when actually needed
2. Chunking: Processes large amounts of data in smaller batches
3. Generator Functions: Streams data instead of loading it all at once
4. Pagination: Limits how much data is sent at one time

---

## Design Patterns Used

1. Repository Pattern: Separates data access logic (TransactionRepository, WorkflowRepository)
2. Service Layer Pattern: Business logic in service classes (TimeCalculationService, ProcessingTimeService)
3. Query Object Pattern: Encapsulates complex queries (PendingReviewsQuery, ReviewSortingQuery)
4. Action Pattern: Single-purpose action classes (ApproveReviewAction, ReturnTransactionAction)
5. DTO Pattern: Data transfer objects for passing data around (ReviewFiltersDTO, SortingOptionsDTO)
6. Trait Pattern: Reusable code snippets (CalculatesProcessingTime, ValidatesReviewerAuthorization)
7. Observer Pattern: Responds to events automatically
8. State Machine Pattern: Manages workflow statedata transfer

---

## Performance Comparison

| What It Does | How Fast (Time) | Memory Used | Notes |
|--------------|----------------|-------------|-------|
| Business Hours Calculation | O(n) | O(1) | n = number of days |
| Sorting with Database Index | O(log n) | O(1) | Uses database B-tree |
| Priority Queue Sorting | O(n log n) | O(n) | Sorting collections |
| Transaction Grouping | O(n log n) | O(n) | Group then sort |
| Workflow State Transition | O(1) | O(1) | Direct lookup |
| Dashboard Metrics (cached) | O(1) | O(1) | Already calculated |
| Dashboard Metrics (not cached) | O(n) | O(1) | Needs to calculate |

---

## Summary

After analyzing the DTMS-V2 system, I found it uses many different types of algorithms and techniques:

- Time and Date Calculations: Smart handling of business hours and working days
- Sorting and Searching: Multiple ways to organize and find data efficiently
- State Machines: Managing how documents move through workflows
- Priority Queues: Making sure urgent items get handled first
- Statistics: Calculating metrics and generating reports
- Optimization: Using caching and database indexes to make everything faster

The system is well-designed with clear separation of concerns, reusable code patterns, and performance optimizations that make it suitable for handling large amounts of documents in an enterprise environment.

The architecture shows thoughtful planning in how different parts work together, making it maintainable and scalable for future growth.

---

Document created: February 15, 2026
Project: DTMS-V2 (Document Tracking Management System)
Framework: Laravel 12 with Tailwind CSS v4
Analysis method: Code review and documentation examinations hour calculations
- **Sorting/Searching**: Multi-field composite sorting with custom prioritization
- **State Machines**: Workflow transition management
- **Priority Queues**: Urgent transaction handling
- **Aggregation**: Statistical metric calculations
- **Optimization**: Caching, indexing, and query optimization

The architecture demonstrates strong use of design patterns, separation of concerns, and performance optimization techniques suitable for enterprise-level document management systems.

---

**Document Generated**: February 15, 2026
**Project**: DTMS-V3 (Document Tracking Management System)
**Framework**: Laravel 12 + Tailwind CSS v4
```
