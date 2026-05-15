<?php
require_once 'includes/config.php';
$page_title = "Welcome";
include 'includes/header.php';
?>

<section class="hero">
    <div class="hero-content">
        <h1>Build Better Habits,<br>One Day at a Time</h1>
        <p>Track your daily routines, visualize your progress, and stay consistent with your goals through elegant, data-driven insights.</p>
        <div class="hero-buttons">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="dashboard.php" class="btn btn-primary btn-lg">Go to Dashboard</a>
            <?php else: ?>
                <a href="signup.php" class="btn btn-primary btn-lg">Get Started Free</a>
                <a href="login.php" class="btn btn-outline btn-lg">Log In</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="features">
    <h2>Everything You Need to Succeed</h2>
    <div class="feature-grid">
        <div class="feature-card">
            <div class="feature-icon">📊</div>
            <h3>Smart Dashboard</h3>
            <p>Get a visual overview of all your habits with real-time completion status and streak tracking.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">➕</div>
            <h3>Flexible Management</h3>
            <p>Add, edit, and customize habits with flexible frequency settings that fit your lifestyle.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">📈</div>
            <h3>Progress Tracking</h3>
            <p>Track your streaks, view consistency scores, and analyze your patterns over time.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">⚙️</div>
            <h3>Profile & Insights</h3>
            <p>Manage your account and view lifetime statistics with detailed performance analytics.</p>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>