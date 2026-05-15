<?php
require_once __DIR__ . '/includes/auth_check.php';
header('Content-Type: application/json');

$user_id = $_SESSION['user_id'];
$insights = [];
$suggestions = [];

// ── 1. Fetch all active habits with reminder_time ─────────────────────────
$stmt = $pdo->prepare(
    "SELECT id, name, category, reminder_time FROM habits
     WHERE user_id = ? AND is_archived = 0"
);
$stmt->execute([$user_id]);
$habits = $stmt->fetchAll();

if (empty($habits)) {
    echo json_encode(['insights' => [], 'suggestions' => [], 'chart' => []]);
    exit();
}

$habit_ids  = array_column($habits, 'id');
$habit_map  = [];
foreach ($habits as $h) $habit_map[$h['id']] = $h;

// ── 2. Fetch last 90 days of logs ─────────────────────────────────────────
$since = date('Y-m-d', strtotime('-90 days'));
$placeholders = implode(',', array_fill(0, count($habit_ids), '?'));
$params = array_merge([$user_id, $since], $habit_ids);

$stmt = $pdo->prepare(
    "SELECT habit_id, completed_date, DAYOFWEEK(completed_date) as dow
     FROM habit_logs
     WHERE user_id = ? AND completed_date >= ?
     AND habit_id IN ($placeholders)
     ORDER BY completed_date ASC"
);
$stmt->execute($params);
$logs = $stmt->fetchAll();

if (empty($logs)) {
    echo json_encode(['insights' => [], 'suggestions' => [
        ['icon' => '🌱', 'text' => 'Start checking in your habits to unlock pattern insights!']
    ], 'chart' => []]);
    exit();
}

// ── 3. Build per-habit completion counts ─────────────────────────────────
$habit_completions = [];   // habit_id => count
$dow_completions   = array_fill(1, 7, 0);  // 1=Sun..7=Sat => count
$dow_totals        = array_fill(1, 7, 0);  // possible days per DOW in 90d window

foreach ($logs as $log) {
    $habit_completions[$log['habit_id']] = ($habit_completions[$log['habit_id']] ?? 0) + 1;
    $dow_completions[$log['dow']]++;
}

// Count how many of each DOW exist in the last 90 days
$start_dt = new DateTime($since);
$end_dt   = new DateTime();
$interval = new DateInterval('P1D');
$period   = new DatePeriod($start_dt, $interval, $end_dt);
foreach ($period as $day) {
    $dow_totals[(int)$day->format('N') % 7 + 1]++;  // PHP N=1(Mon)..7(Sun), DAYOFWEEK=1(Sun)..7(Sat)
}

// ── 4. Day-of-week completion rates ──────────────────────────────────────
$dow_names = [1=>'Sunday',2=>'Monday',3=>'Tuesday',4=>'Wednesday',5=>'Thursday',6=>'Friday',7=>'Saturday'];
$dow_rates = [];
foreach ($dow_names as $d => $name) {
    $possible = $dow_totals[$d] * count($habits);
    $dow_rates[$d] = $possible > 0 ? round($dow_completions[$d] / $possible * 100, 1) : 0;
}

arsort($dow_rates);
$best_dow_id   = array_key_first($dow_rates);
$worst_dow_id  = array_key_last($dow_rates);
$best_dow_rate = $dow_rates[$best_dow_id];
$worst_dow_rate= $dow_rates[$worst_dow_id];

if ($best_dow_rate > 0) {
    $insights[] = [
        'icon' => '📅',
        'type' => 'day',
        'text' => "You complete habits most on {$dow_names[$best_dow_id]}s ({$best_dow_rate}% completion rate)."
    ];
}
if ($worst_dow_rate < $best_dow_rate && $worst_dow_rate >= 0) {
    $diff = round($best_dow_rate - $worst_dow_rate, 1);
    $insights[] = [
        'icon' => '⚠️',
        'type' => 'day',
        'text' => "{$dow_names[$worst_dow_id]}s are your weakest day — {$diff}% lower than your best day."
    ];
}

// ── 5. Time-of-day buckets (based on reminder_time) ──────────────────────
// Morning 05-11, Afternoon 12-16, Evening 17-20, Night 21-04
function getTimeBucket($timeStr) {
    if (!$timeStr) return null;
    $h = (int)substr($timeStr, 0, 2);
    if ($h >= 5  && $h < 12) return 'morning';
    if ($h >= 12 && $h < 17) return 'afternoon';
    if ($h >= 17 && $h < 21) return 'evening';
    return 'night';
}

$bucket_completions = ['morning'=>0,'afternoon'=>0,'evening'=>0,'night'=>0,'none'=>0];
$bucket_habits      = ['morning'=>0,'afternoon'=>0,'evening'=>0,'night'=>0,'none'=>0];

foreach ($habits as $h) {
    $bucket = getTimeBucket($h['reminder_time']) ?? 'none';
    $bucket_habits[$bucket]++;
    $bucket_completions[$bucket] += $habit_completions[$h['id']] ?? 0;
}

$bucket_rates = [];
foreach (['morning','afternoon','evening','night'] as $b) {
    if ($bucket_habits[$b] > 0) {
        // Rate = completions / (habits_in_bucket * 90 days)
        $possible = $bucket_habits[$b] * 90;
        $bucket_rates[$b] = round($bucket_completions[$b] / $possible * 100, 1);
    }
}

if (count($bucket_rates) >= 2) {
    arsort($bucket_rates);
    $best_bucket  = array_key_first($bucket_rates);
    $worst_bucket = array_key_last($bucket_rates);
    $best_rate    = $bucket_rates[$best_bucket];
    $worst_rate   = $bucket_rates[$worst_bucket];
    $diff         = round($best_rate - $worst_rate, 1);

    if ($diff > 5) {
        $insights[] = [
            'icon' => '🌅',
            'type' => 'time',
            'text' => "You complete {$best_bucket} habits {$diff}% more often than {$worst_bucket} habits."
        ];
    }
}

// ── 6. Category performance ───────────────────────────────────────────────
$cat_completions = [];
$cat_habits      = [];
foreach ($habits as $h) {
    $cat = $h['category'] ?: 'General';
    $cat_habits[$cat] = ($cat_habits[$cat] ?? 0) + 1;
    $cat_completions[$cat] = ($cat_completions[$cat] ?? 0) + ($habit_completions[$h['id']] ?? 0);
}

$cat_rates = [];
foreach ($cat_habits as $cat => $count) {
    $possible = $count * 90;
    $cat_rates[$cat] = round($cat_completions[$cat] / $possible * 100, 1);
}

if (count($cat_rates) >= 2) {
    arsort($cat_rates);
    $best_cat  = array_key_first($cat_rates);
    $worst_cat = array_key_last($cat_rates);
    if ($cat_rates[$best_cat] > 0) {
        $insights[] = [
            'icon' => '🏆',
            'type' => 'category',
            'text' => "Your strongest category is {$best_cat} ({$cat_rates[$best_cat]}% completion rate)."
        ];
    }
    if ($cat_rates[$worst_cat] < $cat_rates[$best_cat]) {
        $insights[] = [
            'icon' => '💡',
            'type' => 'category',
            'text' => "{$worst_cat} habits need attention — only {$cat_rates[$worst_cat]}% completion rate."
        ];
    }
}

// ── 7. Streak momentum ───────────────────────────────────────────────────
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$completed_today = 0;
$completed_yesterday = 0;
foreach ($logs as $log) {
    if ($log['completed_date'] === $today) $completed_today++;
    if ($log['completed_date'] === $yesterday) $completed_yesterday++;
}
$total_habits_count = count($habits);
if ($total_habits_count > 0) {
    $today_pct = round($completed_today / $total_habits_count * 100);
    if ($today_pct === 100) {
        $insights[] = ['icon' => '🔥', 'type' => 'streak', 'text' => "Perfect day! You completed all habits today."];
    } elseif ($today_pct >= 50) {
        $insights[] = ['icon' => '💪', 'type' => 'streak', 'text' => "You're {$today_pct}% done today — keep the momentum going!"];
    }
}

// ── 8. Suggestions ───────────────────────────────────────────────────────
// Suggest best time for habits with no reminder set
$no_reminder = array_filter($habits, fn($h) => empty($h['reminder_time']));
if (!empty($no_reminder) && !empty($bucket_rates)) {
    arsort($bucket_rates);
    $best_b = array_key_first($bucket_rates);
    $time_suggestions = ['morning'=>'7:00 AM','afternoon'=>'1:00 PM','evening'=>'7:00 PM','night'=>'9:00 PM'];
    $suggestions[] = [
        'icon' => '⏰',
        'text' => "Set a {$best_b} reminder ({$time_suggestions[$best_b]}) for habits without a time — that's when you're most consistent."
    ];
}

// Suggest focus on worst DOW
if ($worst_dow_rate < 50 && $best_dow_rate > 0) {
    $suggestions[] = [
        'icon' => '📆',
        'text' => "Plan ahead for {$dow_names[$worst_dow_id]}s — try preparing the night before to boost your {$worst_dow_rate}% completion rate."
    ];
}

// Suggest breaking up evening habits if they underperform
if (isset($bucket_rates['evening']) && isset($bucket_rates['morning']) && $bucket_rates['morning'] > $bucket_rates['evening'] + 10) {
    $suggestions[] = [
        'icon' => '🌄',
        'text' => "Consider moving some evening habits to the morning — you're " . round($bucket_rates['morning'] - $bucket_rates['evening'], 1) . "% more consistent then."
    ];
}

if (empty($suggestions)) {
    $suggestions[] = ['icon' => '✨', 'text' => "Great consistency! Keep tracking to unlock more personalised insights."];
}

// ── 9. Chart data: last 7 days completion % ──────────────────────────────
$chart = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $dow_label = date('D', strtotime($date));
    $count = 0;
    foreach ($logs as $log) {
        if ($log['completed_date'] === $date) $count++;
    }
    $pct = $total_habits_count > 0 ? round($count / $total_habits_count * 100) : 0;
    $chart[] = ['date' => $date, 'label' => $dow_label, 'pct' => $pct, 'count' => $count];
}

echo json_encode([
    'insights'    => $insights,
    'suggestions' => $suggestions,
    'chart'       => $chart,
    'dow_rates'   => $dow_rates,
    'dow_names'   => $dow_names,
    'bucket_rates'=> $bucket_rates,
]);
