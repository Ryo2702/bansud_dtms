/**
 * Unified time-formatting utilities.
 *
 * Import wherever you need human-readable durations:
 *
 *   import { formatMinutes } from '../utils/time-formatter';
 *   formatMinutes(130);         // "2h 10m"
 *   formatMinutes(1500);        // "1d 1h"
 *   formatMinutes(45);          // "45m"
 *   formatMinutes(0);           // "0m"
 *   formatMinutes(null);        // "0m"
 */

/**
 * Convert a number of minutes into a compact human-readable string.
 *
 * Tiers:  ≥ 7 days  →  "Xw Yd"
 *         ≥ 1 day   →  "Xd Yh"
 *         ≥ 1 hour  →  "Xh Ym"
 *         otherwise →  "Xm"
 *
 * Zero-valued segments are omitted except when the result would be empty.
 *
 * @param {number|null|undefined} minutes  Total minutes (decimals are floored)
 * @returns {string}
 */
export function formatMinutes(minutes) {
    if (!minutes || minutes <= 0) return '0m';

    minutes = Math.floor(minutes);

    const hours = Math.floor(minutes / 60);
    const mins  = minutes % 60;

    if (hours === 0) {
        return `${mins}m`;
    }

    const days           = Math.floor(hours / 24);
    const remainingHours = hours % 24;

    if (days === 0) {
        return mins > 0 ? `${hours}h ${mins}m` : `${hours}h`;
    }

    if (days < 7) {
        return remainingHours > 0 ? `${days}d ${remainingHours}h` : `${days}d`;
    }

    const weeks         = Math.floor(days / 7);
    const remainingDays = days % 7;

    return remainingDays > 0 ? `${weeks}w ${remainingDays}d` : `${weeks}w`;
}

/**
 * Format a "DD:HH:MM:SS" time-string (used by workflow process-time inputs)
 * into a compact display string.
 *
 *   formatTimeString("00:02:30:00")  // "2h 30m"
 *   formatTimeString("01:04:15:00")  // "1d 4h 15m"
 *
 * @param {string} timeString  Colon-separated "DD:HH:MM:SS"
 * @returns {string}
 */
export function formatTimeString(timeString) {
    if (!timeString) return '0m';

    const parts   = timeString.split(':');
    const days    = parseInt(parts[0], 10) || 0;
    const hours   = parseInt(parts[1], 10) || 0;
    const minutes = parseInt(parts[2], 10) || 0;
    const seconds = parseInt(parts[3], 10) || 0;

    const result = [];
    if (days > 0)    result.push(`${days}d`);
    if (hours > 0)   result.push(`${hours}h`);
    if (minutes > 0) result.push(`${minutes}m`);
    if (seconds > 0) result.push(`${seconds}s`);

    return result.length > 0 ? result.join(' ') : '0m';
}

/**
 * Verbose variant – uses full words ("2 days 3 hours 15 mins").
 * Useful for user-facing descriptions rather than compact badges.
 *
 * @param {number|null|undefined} minutes
 * @returns {string}
 */
export function formatMinutesVerbose(minutes) {
    if (!minutes || minutes <= 0) return 'Not specified';

    minutes = Math.floor(minutes);

    const hours           = Math.floor(minutes / 60);
    const remainingMins   = minutes % 60;
    const days            = Math.floor(hours / 24);
    const remainingHours  = hours % 24;

    const parts = [];
    if (days > 0)           parts.push(`${days} day${days > 1 ? 's' : ''}`);
    if (remainingHours > 0) parts.push(`${remainingHours} hour${remainingHours > 1 ? 's' : ''}`);
    if (remainingMins > 0)  parts.push(`${remainingMins} min${remainingMins > 1 ? 's' : ''}`);

    return parts.length > 0 ? parts.join(' ') : 'Not specified';
}
