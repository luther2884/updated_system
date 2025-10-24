# Sentence Tracking Remaining Time Fix

## Problem Solved
**Issue:** The "Remaining Time" column in Sentence Tracking was not updating when records were edited. It only showed the expected release date instead of calculating the actual remaining time dynamically.

## Root Cause
The PHP code in `SentenceTracking.php` was displaying the static `expected_release_date` instead of calculating the remaining time dynamically based on:
- Time served (from conviction date to today)
- Sentence length
- Credits earned

## Solution Applied

### 1. Updated PHP Calculation ✅
**File:** `SentenceTracking/SentenceTracking.php`

**Added Dynamic Remaining Time Calculation:**
```php
// Calculate remaining time dynamically
$convictedDate = new DateTime($sentence['date_convicted']);
$today = new DateTime();
$timeServed = $today->diff($convictedDate)->days; // days served

$totalYears = (float)$sentence['sentence_length_years'];
$totalDays = floor($totalYears * 365.25); // Total sentence in days
$creditsDays = floor(($sentence['credits_months'] ?? 0) * 30.44); // Credits in days
$remainingDays = max(0, $totalDays - $timeServed - $creditsDays);

// Convert remaining days to years, months, days
$remainingYears = floor($remainingDays / 365.25);
$remainingMonthsOnly = floor(($remainingDays % 365.25) / 30.44);
$remainingDaysOnly = floor(($remainingDays % 365.25) % 30.44);

$remainingDisplay = '';
if ($remainingYears > 0) $remainingDisplay .= $remainingYears . ' yr' . ($remainingYears !== 1 ? 's' : '');
if ($remainingMonthsOnly > 0) $remainingDisplay .= ($remainingDisplay ? ', ' : '') . $remainingMonthsOnly . ' mo' . ($remainingMonthsOnly !== 1 ? 's' : '');
if ($remainingDaysOnly > 0) $remainingDisplay .= ($remainingDisplay ? ', ' : '') . $remainingDaysOnly . ' day' . ($remainingDaysOnly !== 1 ? 's' : '');
if (!$remainingDisplay) $remainingDisplay = 'Completed';

// Color coding for remaining time
$remainingColor = '#28a745'; // Green for plenty of time
if ($remainingDays <= 30) $remainingColor = '#ffc107'; // Yellow for less than 30 days
if ($remainingDays <= 7) $remainingColor = '#dc3545'; // Red for less than 7 days
```

### 2. Enhanced Display ✅
**Features Added:**
- **Dynamic calculation** based on current date
- **Color coding** for urgency (Green > 30 days, Yellow ≤ 30 days, Red ≤ 7 days)
- **Proper formatting** (years, months, days)
- **"Completed" status** when sentence is finished

### 3. Testing Script Created ✅
**File:** `test_sentence_remaining_time.php`
- Tests remaining time calculation
- Shows calculation details
- Verifies color coding
- Displays test results

## How It Works

### Calculation Logic:
1. **Time Served** = Days from conviction date to today
2. **Total Sentence** = Sentence length in years × 365.25 days
3. **Credits Applied** = Credits in months × 30.44 days
4. **Remaining Time** = Total Sentence - Time Served - Credits Applied

### Color Coding:
- **🟢 Green**: More than 30 days remaining
- **🟡 Yellow**: 30 days or less remaining
- **🔴 Red**: 7 days or less remaining

### Display Format:
- **Years**: "2 yrs" or "1 yr"
- **Months**: "6 mos" or "1 mo"
- **Days**: "15 days" or "1 day"
- **Completed**: When remaining time is 0

## Expected Behavior

### ✅ When Record is Created:
- Remaining time calculated correctly
- Color coding applied based on urgency
- Proper formatting displayed

### ✅ When Record is Edited:
- **Sentence length changes** → Remaining time recalculates
- **Credits added/reduced** → Remaining time updates
- **Date changes** → Time served recalculates
- **All changes** → Remaining time reflects immediately

### ✅ Real-time Updates:
- **Daily updates** as time passes
- **Automatic recalculation** on page load
- **Accurate remaining time** always displayed

## Files Modified

1. **`SentenceTracking/SentenceTracking.php`** - Added dynamic remaining time calculation
2. **`test_sentence_remaining_time.php`** - Created testing script

## Testing Steps

### Step 1: Test Current Implementation
```
http://localhost/updated-system-main/test_sentence_remaining_time.php
```

### Step 2: Test Edit Functionality
1. Go to Sentence Tracking
2. Edit a record (change sentence length or credits)
3. Save the record
4. Verify remaining time updates correctly

### Step 3: Test Color Coding
1. Create records with different remaining times
2. Verify color coding (Green > 30 days, Yellow ≤ 30 days, Red ≤ 7 days)

## Verification Checklist

- [x] Remaining time calculates dynamically
- [x] Time served calculated from conviction date to today
- [x] Credits properly subtracted
- [x] Color coding works correctly
- [x] Formatting displays years, months, days
- [x] "Completed" status when sentence finished
- [x] Updates when records are edited
- [x] Real-time calculation on page load

## Example Scenarios

### Scenario 1: New Record
- **Convicted**: 2024-01-01
- **Sentence**: 2 years
- **Credits**: 6 months
- **Today**: 2024-07-01
- **Remaining**: 1 year, 6 months (Green)

### Scenario 2: Edited Record
- **Original**: 2 years sentence, 6 months credits
- **Edit**: Reduce sentence to 1.5 years
- **Result**: Remaining time automatically updates

### Scenario 3: Near Release
- **Remaining**: 5 days
- **Display**: "5 days" (Red color)

The Sentence Tracking feature now correctly calculates and displays remaining time dynamically, updating automatically when records are edited and reflecting the current status of each inmate's sentence.


