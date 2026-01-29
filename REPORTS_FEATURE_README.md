# Reports Feature Documentation

## Overview
The Reports feature provides comprehensive analytics and insights for the DTMS (Document Tracking Management System). This feature is accessible to both administrators and authorized users (Heads/Staff), allowing them to view transaction statistics, filter data, and export reports for any transaction type.

## Features

### 1. **Accessible to All Users**
- Reports are available to administrators and authorized users (Heads/Staff)
- All users can access the Reports section from the sidebar navigation
- Quick access links are available on the dashboard

### 2. **Comprehensive Filtering**
All report pages include filtering options:
- **Transaction Type**: Filter by specific transaction types (any type in the system)
- **Department**: Filter by department
- **Status**: Filter by transaction status (Pending, In Progress, Completed, Rejected)
- **Date Range**: Filter by date from and date to
- **Requester**: Filter by specific user who created the transaction

### 3. **Statistics Dashboard**
The main reports page displays:
- Total number of transactions
- Number of unique requesters
- Completed transactions count
- Pending transactions count
- Transactions by type (with progress bars)
- Transactions by department (grid view)
- Quick links to view reports for each transaction type

### 4. **Transaction Type Reports**
Dynamic reports for any transaction type that:
- Automatically generates based on selected transaction type
- Displays employee information with their department
- Shows the number of requests per employee
- Provides filtering options by department, status, and date range
- Includes direct links to view detailed transactions for each employee
- Lists all requesters with their request counts

### 5. **Detailed Transaction View**
- Shows all transactions in a paginated table
- Displays transaction code, type, requester, department, status, and creation date
- Lists all requesters with their request counts
- Supports all filtering options
- Can be filtered by specific transaction type using URL slug

### 6. **Export Functionality**
- Export reports to Excel format
- Includes all filtered data
- Contains columns: Transaction Code, Type, Department, Requested By, Status, Urgency Level, Dates, and Workflow Steps

## Routes

### Main Routes
- `GET /reports` - Main reports dashboard with statistics
- `GET /reports/{typeSlug}` - Detailed report for specific transaction type (dynamic)
- `GET /reports/export` - Export report data to Excel

### Route Names
```php
reports.index    // Main reports page
reports.show     // Detailed report view by transaction type slug
reports.export   // Export to Excel
```

## Controller Methods

### ReportController

#### `index(Request $request)`
Displays the main reports dashboard with statistics and filters.

#### `show(Request $request, $typeSlug = null)`
Shows detailed transaction report with optional type filtering.

#### `travelOrderRequesters(Request $request)`
Generates Travel Order requesters report.

#### `purchaseRequestReport(Request $request)`
Generaates statistics based on applied filters.

#### `getRequestersList($filters)` (protected)
Retrieves list of requesters with their transaction counts.

#### `applyFilters($query, $filters)` (protected)
Applies filter parameters to the query.

## Database Relationships

The reports feature uses the following model relationships:

### User Model
```php
transactionsCreated()  // Transactions created by the user
transactionsRequested() // Transactions requested by the user
```

### Transaction Model
```php
creator()           // User who created the transaction
transactionType()   // Type of transaction
department()        // Department associated with transaction
workflow()          // Workflow configuration
```

## Views

### Main Views
1. **reports/index.blade.php** - Main reports dashboard
2. **reports/show.blade.php** - Detailed transaction report
3. **reports/travel-order-requesters.blade.php** - Travel Order requesters
4. **reports/purchase-request.blade.php** - Purchase Request report

### View Components
- Filter forms with dropdowns for all filter options with statistics and links to all transaction types
2. **reports/show.blade.php** - Detailed transaction report for any transaction type

### View Components
- Filter forms with dropdowns for all filter options
- Statistics cards showing key metrics
- Data visualization with progress bars
- Responsive grid layouts for requester cards and transaction type link both Admin and non-Admin users under "Reports & Analytics" section.

### Dashboard
Quick access cards for reports are displayed on both Admin and User dashboards:
- View All Reports
- Travel Orders (Admin only)
- Purchase Requests (Admin only)
- View Reports link in Quick Actions (Users)

## Usage Examples

### Accessing Rep for reports is displayed on both Admin and User dashboards:
- "View Reports & Analytics" link (Admin)
- "View Reports"ecific report types for detailed views

### Filtering Data
1. Select filter criteria (transaction type, department, status, dates, requester)
2. Click "Apany transaction type card to view detailed reports for that type

### Filtering Data
1. Select filter criteria (transaction type, department, status, dates, requester)
2. Click "Apply Filters" button
3. Results update automatically
4. Use "Reset Filters" to clear all filters

### Viewing Reports by Transaction Type
1. Navigate to Reports main page
2. View all available transaction types in the "Reports by Transaction Type" section
3. Click on any transaction type to view detailed report
4. See all employees who submitted requests for that type
5. Filter by department, status, or date range
6. Click "Export to Excel" button
3. Excel file downloads with all filtered data

## Permissions
- All authenticated users can access reports
- No special permissions required (uses `auth` middleware)
- Data filtering ensures users see appropriate information

## Excel Export Format

The exported Excel file includes:
- Transaction Code
- Type
- Department
- Requested By
- Status
- Urgency Level
- Created Date
- Submitted Date
- Completed Date
- Current Step
- Total Steps

## Technical Details

### Dependencies
- Laravel Excel (Maatwebsite/Excel) for exports
- Blade components for UI
- Tailwind CSS for styling

### Performance Considerations
- Queries use eager loading to prevent N+1 problems
- Pagination is implemented for large datasets (20 items per page)
- Filters use indexed database columns for optimal performance

## Future Enhancements
- Chart visualizations (graphs, pie charts)
- PDF export option
- Scheduled report generation
- Email report delivery
- Custom report builder
- Advanced analytics dashboard
