<?php
// Consultation availability: weekly schedule minus blocked dates minus taken slots.

function consult_schedule(): array
{
    $s = json_decode(s('consult_schedule'), true);
    return is_array($s) ? $s : [];
}

function blocked_dates(): array
{
    $out = [];
    foreach (lines(s('consult_blocked')) as $l) {
        $ymd = jalali_to_ymd($l);
        if ($ymd) $out[$ymd] = true;
    }
    return $out;
}

/** Slots that are held: approved, waiting for review, or unpaid but recently created. */
function taken_slots(string $fromYmd, string $toYmd): array
{
    $holdMin = max(10, (int)s('consult_hold_minutes', '60'));
    $since = date('Y-m-d H:i:s', time() - $holdMin * 60);
    $rows = rows(
        "SELECT slot_date, slot_time FROM orders
         WHERE kind = 'consult' AND slot_date >= ? AND slot_date <= ?
           AND (status IN ('pending','approved') OR (status = 'unpaid' AND created_at >= ?))",
        [$fromYmd, $toYmd, $since]
    );
    $t = [];
    foreach ($rows as $r) $t[$r['slot_date'] . ' ' . $r['slot_time']] = true;
    return $t;
}

/** Upcoming days with free times, for the booking calendar. */
function available_days(): array
{
    $window = max(1, min(120, (int)s('consult_window_days', '30')));
    $minTs = time() + max(0, (int)s('consult_min_hours', '12')) * 3600;
    $schedule = consult_schedule();
    $blocked = blocked_dates();
    $from = date('Y-m-d');
    $to = date('Y-m-d', strtotime("+$window days"));
    $taken = taken_slots($from, $to);

    $days = [];
    for ($i = 0; $i <= $window; $i++) {
        $ts = strtotime("+$i days", strtotime($from));
        $ymd = date('Y-m-d', $ts);
        $w = (int)date('w', $ts);
        [$jy, $jm, $jd] = g2j((int)date('Y', $ts), (int)date('n', $ts), (int)date('j', $ts));
        $free = [];
        if (!isset($blocked[$ymd])) {
            foreach ($schedule[(string)$w] ?? [] as $t) {
                if (strtotime("$ymd $t") < $minTs) continue;
                if (isset($taken["$ymd $t"])) continue;
                $free[] = $t;
            }
        }
        sort($free);
        $days[] = [
            'date' => $ymd,
            'jy' => $jy, 'jm' => $jm, 'jd' => $jd,
            'month' => JALALI_MONTHS[$jm],
            'weekday' => ($w + 1) % 7, // 0 = Saturday
            'weekday_name' => JALALI_WEEKDAYS[$w],
            'label' => jdate_str($ymd, true),
            'slots' => $free,
        ];
    }
    return $days;
}

function slot_is_free(string $ymd, string $time): bool
{
    foreach (available_days() as $d) {
        if ($d['date'] === $ymd) return in_array($time, $d['slots'], true);
    }
    return false;
}

const ORDER_STATUS = [
    'unpaid' => 'در انتظار پرداخت',
    'pending' => 'در حال بررسی فیش',
    'approved' => 'تأیید شده',
    'rejected' => 'رد شده',
];
