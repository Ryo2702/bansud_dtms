<?php

namespace App\DataTransferObjects;

/**
 * Immutable value object representing the resolved processing status
 * for a TransactionReviewer.
 *
 * Single source of truth for the decision tree:
 *   not_received → paused_non_working_day → paused → received_not_started
 *   → in_progress_overdue / in_progress_on_time
 *   → completed_overdue / completed_on_time
 */
class ProcessingStatusData
{
    public function __construct(
        /** Machine-readable status key */
        public readonly string $status,

        /** Tailwind background class (e.g. "bg-green-100") */
        public readonly string $bg,

        /** Tailwind text colour class (e.g. "text-green-800") */
        public readonly string $text,

        /** Lucide icon name */
        public readonly string $icon,

        /** Short human-readable label ("On Time", "Overdue", …) */
        public readonly string $label,

        /** Detail line ("3h 15m left", "45m overdue", …) */
        public readonly string $detail,

        /** Optional extra context ("(Resubmitted)", "(Returned)", …) */
        public readonly ?string $additionalInfo,

        /** ISO-8601 due timestamp for JS countdowns (calendar_days only) */
        public readonly ?string $dueTime,

        /** ISO-8601 start timestamp */
        public readonly ?string $startTime,

        /** Expected processing budget in minutes */
        public readonly int $expectedMinutes,

        /** Effective minutes spent so far (null when not applicable) */
        public readonly ?int $effectiveMinutes = null,

        /** Remaining minutes (null when not applicable) */
        public readonly ?int $remainingMinutes = null,

        /** Minutes past deadline (null when not applicable) */
        public readonly ?int $overdueMinutes = null,

        /** Whether the workflow uses office_days time calculation */
        public readonly bool $isOfficeDays = false,

        /** Whether the reviewer has been returned before */
        public readonly bool $hasBeenReturned = false,

        /** Whether the processing timer is paused */
        public readonly bool $isPaused = false,

        /** Accumulated minutes before any pause */
        public readonly int $accumulatedMinutes = 0,

        /** Number of times the timer was paused */
        public readonly int $pauseCount = 0,
    ) {}

    /**
     * Convert to the legacy array format used by getProcessingTimeBadgeConfig().
     *
     * @return array{bg: string, text: string, icon: string, label: string, detail: string, additionalInfo: ?string, dueTime: ?string, startTime: ?string, expectedMinutes: int}
     */
    public function toBadgeConfig(): array
    {
        return [
            'bg' => $this->bg,
            'text' => $this->text,
            'icon' => $this->icon,
            'label' => $this->label,
            'detail' => $this->detail,
            'additionalInfo' => $this->additionalInfo,
            'dueTime' => $this->dueTime,
            'startTime' => $this->startTime,
            'expectedMinutes' => $this->expectedMinutes,
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Status-group helpers                                               */
    /* ------------------------------------------------------------------ */

    public function isNotReceived(): bool
    {
        return $this->status === 'not_received';
    }

    public function isPausedForNonWorkingDay(): bool
    {
        return $this->status === 'paused_non_working_day';
    }

    public function isPausedForReturn(): bool
    {
        return $this->status === 'paused';
    }

    public function isAnyPaused(): bool
    {
        return $this->isPausedForNonWorkingDay() || $this->isPausedForReturn();
    }

    public function isReceivedNotStarted(): bool
    {
        return $this->status === 'received_not_started';
    }

    public function isInProgress(): bool
    {
        return in_array($this->status, ['in_progress_on_time', 'in_progress_overdue'], true);
    }

    public function isCompleted(): bool
    {
        return in_array($this->status, ['completed_on_time', 'completed_overdue'], true);
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, ['in_progress_overdue', 'completed_overdue'], true);
    }

    public function isOnTime(): bool
    {
        return in_array($this->status, ['in_progress_on_time', 'completed_on_time'], true);
    }
}
