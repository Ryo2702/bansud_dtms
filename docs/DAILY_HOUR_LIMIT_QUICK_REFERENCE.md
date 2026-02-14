# Daily Hour Limit - Quick Reference Guide

## What is the Daily Hour Limit?

The daily hour limit is a **9-hour cap** on transaction processing time. It starts when you log in and prevents you from creating transactions that exceed your daily allowance.

---

## How It Works

### 📅 Daily Cycle
- **Starts:** When you log in each day
- **Resets:** At midnight (new day begins)
- **Tracks:** All transactions you create that day

### 📊 Real-Time Tracking
When creating a transaction, you'll see:

```
╔════════════════════════════════════════╗
║   Daily Hour Limit Status              ║
╠════════════════════════════════════════╣
║   Used Today:        2h 30m            ║
║   [■■■■■■░░░░░░░░░░░░░] 27%            ║
║   Remaining:         6h 30m            ║
║   Session started:   08:00 AM          ║
╚════════════════════════════════════════╝
```

---

## Visual Indicators

### Progress Bar Colors
- 🟦 **Blue (0-80%):** Healthy usage, plenty of time remaining
- 🟧 **Orange (80-100%):** Approaching limit, plan carefully
- 🟥 **Red (>100%):** Limit exceeded, transaction blocked

### Button States
- ✅ **Submit Transaction** (enabled) - You can create this transaction
- 🚫 **Submit Transaction** (disabled) - This would exceed your daily limit

---

## Example Scenario

### Morning (8:00 AM)
```
✓ Login to system
  → Daily limit starts: 9h available
```

### Throughout the Day
```
09:00 AM - Create Transaction #1 (2h)
  ✓ Allowed | Used: 2h | Remaining: 7h

10:30 AM - Create Transaction #2 (3h)
  ✓ Allowed | Used: 5h | Remaining: 4h

02:00 PM - Create Transaction #3 (2h 30m)
  ✓ Allowed | Used: 7h 30m | Remaining: 1h 30m

04:00 PM - Create Transaction #4 (1h 30m)
  ✓ Allowed | Used: 9h | Remaining: 0h

05:00 PM - Try Transaction #5 (1h)
  ✗ BLOCKED | Would exceed limit
```

---

## What Happens When Limit is Reached?

### You'll See:
```
⚠️ Daily Hour Limit Reached

You have already used 9h today.
This transaction requires 1h, which would total 10h.
The daily limit is 9h.
```

### What You Can Do:
1. **Wait until tomorrow** - Limit resets at midnight
2. **Choose a smaller workflow** - If available and under remaining time
3. **Contact admin** - If urgent, admin can disable limit temporarily

---

## Administrator Controls

### Disabling the Limit
Admins can temporarily disable the limit:

**Location:** Admin → Time Control → Daily Hour Limit Control

**When Disabled:**
- ♾️ Unlimited transactions allowed
- Warning message hidden
- Progress bar shows "Limit Disabled"
- Setting persists for 30 days

---

## Tips for Managing Your Daily Limit

### ✅ Plan Ahead
- Check workflow processing times before creating
- Prioritize urgent/important transactions
- Spread large transactions across multiple days

### ✅ Monitor Progress
- Watch the progress bar while selecting workflows
- Note remaining time after each transaction
- Use morning hours for large workflows

### ✅ Optimize Workflows
- Use appropriate urgency levels
- Combine related transactions when possible
- Discuss workflow times with admin if unrealistic

---

## Frequently Asked Questions

### Q: Does the limit apply to all users?
**A:** Yes, every user has their own independent 9-hour daily limit.

### Q: What if I log in multiple times per day?
**A:** The limit continues from your first login. It doesn't reset until midnight.

### Q: Do transactions I review count toward my limit?
**A:** No, only transactions you **create** count toward your limit.

### Q: Can I see my usage history?
**A:** Currently shows today's usage. Historical tracking is a planned feature.

### Q: What if a workflow is estimated incorrectly?
**A:** Contact your administrator to adjust the workflow's processing time.

### Q: Does urgency level affect the limit?
**A:** No, all urgency levels count the same toward your daily limit.

### Q: Can I exceed the limit for emergencies?
**A:** Contact your administrator to temporarily disable the limit.

---

## Technical Details (for admins)

### Configuration
- **Limit:** 9 hours (540 minutes)
- **Tracking:** Per user, per day
- **Calculation:** Sum of `expected_processing_time` from all transactions created today
- **Storage:** Session (daily) + Cache (enable/disable)

### Validation
- **Frontend:** JavaScript prevents form submission
- **Backend:** Laravel validation in `TransactionRequest`
- **Both:** Must pass for transaction creation

### Reset Timing
- **Daily:** Midnight (00:00:00)
- **Automatic:** No manual reset needed
- **Persistent:** Survives page refreshes

---

## Related Features

- **Processing Time Tracking:** Monitors actual vs. estimated time
- **Time Control Module:** Admin controls for time-related features
- **Office Days Configuration:** Business hours and working days

---

## Support

### If you experience issues:
1. Refresh the page
2. Log out and log back in
3. Contact your administrator
4. Check Time Control settings (admin)

### For administrators:
- Test files: `tests/test_daily_hour_limit.php`
- Documentation: `docs/DAILY_HOUR_LIMIT.md`
- Service class: `app/Services/DailyHourLimitService.php`

---

**Last Updated:** February 14, 2026
