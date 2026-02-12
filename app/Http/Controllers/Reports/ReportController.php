<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;

/**
 * @deprecated This controller has been split into:
 * - AdminReportController: For admin global reports
 * - HeadReportController: For department head reports
 * - ReportExportController: For report exports
 * 
 * All business logic has been moved to services:
 * - ReportStatisticsService: Statistics calculations
 * - ReportFilterService: Filter application
 * - TransactionReportQuery: Query building and data mapping
 * 
 * This file is kept for reference only and will be removed in the future.
 */
class ReportController extends Controller
{
    // All functionality has been moved to specialized controllers and services.
    // Please use:
    // - AdminReportController for admin global reports
    // - HeadReportController for department head reports
    // - ReportExportController for report exports
}
