<?php
require_once 'includes/auth_check.php';
$page_title = "Profile";
include 'includes/header.php';

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT username, email, created_at FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$stmt = $pdo->prepare("SELECT COUNT(*) as total_habits FROM habits WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_habits = $stmt->fetch()['total_habits'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total_logs FROM habit_logs WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_logs = $stmt->fetch()['total_logs'];

$stmt = $pdo->prepare("SELECT habit_id, completed_date FROM habit_logs WHERE user_id = ? ORDER BY habit_id, completed_date ASC");
$stmt->execute([$user_id]);
$all_logs = $stmt->fetchAll();

$best_overall_streak = 0;
$current_habit = null;
$current_streak = 0;
$prev_date = null;

foreach ($all_logs as $log) {
    if ($log['habit_id'] != $current_habit) {
        if ($current_streak > $best_overall_streak) $best_overall_streak = $current_streak;
        $current_habit = $log['habit_id'];
        $current_streak = 1;
        $prev_date = new DateTime($log['completed_date']);
    } else {
        $curr_date = new DateTime($log['completed_date']);
        $diff = $prev_date->diff($curr_date)->days;
        if ($diff == 1) {
            $current_streak++;
        } else {
            if ($current_streak > $best_overall_streak) $best_overall_streak = $current_streak;
            $current_streak = 1;
        }
        $prev_date = $curr_date;
    }
}
if ($current_streak > $best_overall_streak) $best_overall_streak = $current_streak;

$stmt = $pdo->prepare("SELECT MIN(created_at) as first_habit FROM habits WHERE user_id = ?");
$stmt->execute([$user_id]);
$first = $stmt->fetch()['first_habit'];
if ($first) {
    $first_dt = new DateTime($first);
    $today_dt = new DateTime();
    $total_days = max(1, $first_dt->diff($today_dt)->days);
    $possible = $total_habits * $total_days;
    $completion_rate = $possible > 0 ? round(($total_logs / $possible) * 100, 1) : 0;
} else {
    $completion_rate = 0;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        $new_username = trim($_POST['username']);
        $new_email = trim($_POST['email']);
        
        if ($new_username !== $user['username'] || $new_email !== $user['email']) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
            $stmt->execute([$new_username, $new_email, $user_id]);
            if ($stmt->fetch()) {
                $error = "Username or email already taken.";
            } else {
                $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
                $stmt->execute([$new_username, $new_email, $user_id]);
                $_SESSION['username'] = $new_username;
                $message = "Profile updated successfully.";
                $user['username'] = $new_username;
                $user['email'] = $new_email;
            }
        } else {
            $message = "No changes made.";
        }
    } elseif (isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $hash = $stmt->fetch()['password'];
        
        if (!password_verify($current, $hash)) {
            $error = "Current password is incorrect.";
        } elseif ($new !== $confirm) {
            $error = "New passwords do not match.";
        } elseif (strlen($new) < 6) {
            $error = "Password must be at least 6 characters.";
        } else {
            $new_hash = password_hash($new, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$new_hash, $user_id]);
            $message = "Password changed successfully.";
        }
    } elseif (isset($_POST['delete_account'])) {
        $stmt = $pdo->prepare("DELETE FROM habit_logs WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stmt = $pdo->prepare("DELETE FROM habits WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        
        session_destroy();
        header("Location: index.php?deleted=1");
        exit();
    }
}
?>

<section class="page-header">
    <h1>Profile & Settings</h1>
</section>

<?php if ($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

<!-- ── Insights Panel ─────────────────────────────────────── -->
<section class="insights-section">
    <div class="card">
        <div class="card-header">
            <h2>🧠 Habit Insights</h2>
            <div class="card-icon">✦</div>
        </div>
        <div id="insights-loading" class="loading">Analysing your patterns…</div>
        <div id="insights-body" style="display:none;">

            <!-- 7-day bar chart -->
            <div class="insights-chart-wrap">
                <p class="insights-label">Last 7 days</p>
                <div class="insights-bar-chart" id="insights-chart"></div>
            </div>

            <!-- DOW heatmap -->
            <div class="insights-chart-wrap" style="margin-top:1.5rem;">
                <p class="insights-label">Completion rate by day of week</p>
                <div class="dow-heatmap" id="dow-heatmap"></div>
            </div>

            <!-- Time-of-day buckets -->
            <div class="insights-chart-wrap" style="margin-top:1.5rem;">
                <p class="insights-label">Completion rate by time of day</p>
                <div class="bucket-bars" id="bucket-bars"></div>
            </div>

            <!-- Pattern insights -->
            <div class="insights-cards" id="insights-cards"></div>

            <!-- Suggestions -->
            <div class="suggestions-box" id="suggestions-box"></div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', async () => {
    try {
        const res  = await fetch('get_insights.php');
        const data = await res.json();
        document.getElementById('insights-loading').style.display = 'none';
        document.getElementById('insights-body').style.display    = 'block';

        // ── 7-day bar chart ──────────────────────────────────
        const chartEl = document.getElementById('insights-chart');
        data.chart.forEach(day => {
            const col = document.createElement('div');
            col.className = 'bar-col';
            col.innerHTML =
                '<div class="bar-wrap">'
                + '<div class="bar-fill" style="height:' + day.pct + '%" title="' + day.pct + '%"></div>'
                + '</div>'
                + '<span class="bar-label">' + day.label + '</span>'
                + '<span class="bar-pct">' + day.pct + '%</span>';
            chartEl.appendChild(col);
        });

        // ── DOW heatmap ──────────────────────────────────────
        const dowEl = document.getElementById('dow-heatmap');
        const dowNames = data.dow_names;
        const dowRates = data.dow_rates;
        Object.keys(dowNames).forEach(d => {
            const rate = dowRates[d] || 0;
            const intensity = Math.round(rate / 100 * 9);  // 0-9
            const cell = document.createElement('div');
            cell.className = 'dow-cell heat-' + intensity;
            cell.title = dowNames[d] + ': ' + rate + '%';
            cell.innerHTML = '<span class="dow-name">' + dowNames[d].slice(0,3) + '</span><span class="dow-rate">' + rate + '%</span>';
            dowEl.appendChild(cell);
        });

        // ── Time-of-day buckets ──────────────────────────────
        const bucketEl = document.getElementById('bucket-bars');
        const bucketLabels = {morning:'🌅 Morning',afternoon:'☀️ Afternoon',evening:'🌆 Evening',night:'🌙 Night'};
        const bucketRates  = data.bucket_rates || {};
        if (Object.keys(bucketRates).length === 0) {
            bucketEl.innerHTML = '<p style="color:var(--text-muted);font-size:0.85rem;">Set reminder times on your habits to see time-of-day analysis.</p>';
        } else {
            Object.entries(bucketLabels).forEach(([key, label]) => {
                if (bucketRates[key] === undefined) return;
                const rate = bucketRates[key];
                const row = document.createElement('div');
                row.className = 'bucket-row';
                row.innerHTML =
                    '<span class="bucket-label">' + label + '</span>'
                    + '<div class="bucket-bar-wrap">'
                    + '<div class="bucket-bar-fill" style="width:' + rate + '%"></div>'
                    + '</div>'
                    + '<span class="bucket-pct">' + rate + '%</span>';
                bucketEl.appendChild(row);
            });
        }

        // ── Pattern insights ─────────────────────────────────
        const cardsEl = document.getElementById('insights-cards');
        if (data.insights.length === 0) {
            cardsEl.innerHTML = '<p style="color:var(--text-muted);font-size:0.9rem;">Keep tracking to unlock pattern insights!</p>';
        } else {
            data.insights.forEach(ins => {
                const card = document.createElement('div');
                card.className = 'insight-card insight-' + ins.type;
                card.innerHTML = '<span class="insight-icon">' + ins.icon + '</span><p>' + ins.text + '</p>';
                cardsEl.appendChild(card);
            });
        }

        // ── Suggestions ──────────────────────────────────────
        const sugEl = document.getElementById('suggestions-box');
        if (data.suggestions.length > 0) {
            sugEl.innerHTML = '<h3 class="suggestions-title">💡 Suggestions</h3>'
                + data.suggestions.map(s =>
                    '<div class="suggestion-item"><span>' + s.icon + '</span><p>' + s.text + '</p></div>'
                ).join('');
        }

    } catch (e) {
        document.getElementById('insights-loading').textContent = 'Could not load insights.';
        console.error(e);
    }
});
</script>

<section class="profile-grid">
    <div class="card profile-stats">
        <div class="card-header">
            <h2>Your Stats</h2>
            <div class="card-icon">📊</div>
        </div>
        <div class="stats-list">
            <div class="stat-row">
                <span>Total Habits</span>
                <strong><?php echo $total_habits; ?></strong>
            </div>
            <div class="stat-row">
                <span>Total Check-ins</span>
                <strong><?php echo $total_logs; ?></strong>
            </div>
            <div class="stat-row">
                <span>Best Streak</span>
                <strong><?php echo $best_overall_streak; ?> days</strong>
            </div>
            <div class="stat-row">
                <span>Completion Rate</span>
                <strong><?php echo $completion_rate; ?>%</strong>
            </div>
            <div class="stat-row">
                <span>Member Since</span>
                <strong><?php echo date('M Y', strtotime($user['created_at'])); ?></strong>
            </div>
        </div>
    </div>

    <div class="card profile-edit">
        <h2>Edit Profile</h2>
        <form method="POST" action="profile.php">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>
            <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
        </form>

        <hr class="divider">

        <h2>Change Password</h2>
        <form method="POST" action="profile.php">
            <div class="form-group">
                <label>Current Password</label>
                <input type="password" name="current_password" required placeholder="••••••••">
            </div>
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" required minlength="6" placeholder="At least 6 characters">
            </div>
            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" required placeholder="••••••••">
            </div>
            <button type="submit" name="change_password" class="btn btn-secondary">Change Password</button>
        </form>

        <hr class="divider">

        <h2 class="danger-zone">Danger Zone</h2>
        <p style="color: var(--text-muted); font-size: 0.85rem; margin-bottom: 1rem;">Once you delete your account, there is no going back. Please be certain.</p>
        <form method="POST" action="profile.php" onsubmit="return confirm('Are you absolutely sure? This will permanently delete all your data.');">
            <button type="submit" name="delete_account" class="btn btn-danger btn-block">Delete Account</button>
        </form>
    </div>
</section>

<?php include 'includes/footer.php'; ?>