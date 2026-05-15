<?php
require_once 'includes/auth_check.php';
$page_title = "Dashboard";
include 'includes/header.php';
?>

<section class="dashboard-header">
    <h1>Hello, <?php echo htmlspecialchars($_SESSION['username']); ?>! 👋</h1>
    <p class="motivation" id="motivation-text">Let's keep the streak alive!</p>
</section>

<section class="stats-bar">
    <div class="stat-card">
        <div>
            <h3 id="stat-total">0</h3>
            <p>Active Habits</p>
        </div>
    </div>
    <div class="stat-card">
        <div>
            <h3 id="stat-today">0</h3>
            <p>Completed Today</p>
        </div>
    </div>
    <div class="stat-card">
        <div>
            <h3 id="stat-streak">0</h3>
            <p>Best Streak</p>
        </div>
    </div>
</section>

<section class="dashboard-actions">
    <a href="habits.php" class="btn btn-secondary">+ Manage Habits</a>
    <button id="notify-btn" class="btn btn-outline btn-sm" onclick="requestNotifications()" style="display:none;">
        🔔 Enable Reminders
    </button>
    <span id="notify-status" style="font-size:0.85rem; color:var(--text-muted);"></span>
</section>

<section class="category-filter" id="category-filter" style="display:none;">
    <button class="cat-btn active" data-cat="all" onclick="filterByCategory('all', this)">All</button>
    <button class="cat-btn" data-cat="General"       onclick="filterByCategory('General', this)">📋 General</button>
    <button class="cat-btn" data-cat="Health"        onclick="filterByCategory('Health', this)">❤️ Health</button>
    <button class="cat-btn" data-cat="Fitness"       onclick="filterByCategory('Fitness', this)">💪 Fitness</button>
    <button class="cat-btn" data-cat="Learning"      onclick="filterByCategory('Learning', this)">📚 Learning</button>
    <button class="cat-btn" data-cat="Productivity"  onclick="filterByCategory('Productivity', this)">⚡ Productivity</button>
    <button class="cat-btn" data-cat="Mindfulness"   onclick="filterByCategory('Mindfulness', this)">🧘 Mindfulness</button>
    <button class="cat-btn" data-cat="Social"        onclick="filterByCategory('Social', this)">👥 Social</button>
    <button class="cat-btn" data-cat="Finance"       onclick="filterByCategory('Finance', this)">💰 Finance</button>
    <button class="cat-btn" data-cat="Other"         onclick="filterByCategory('Other', this)">🔖 Other</button>
</section>

<section class="habits-grid" id="habits-container">
    <div class="loading">Loading your habits...</div>
</section>

<!-- Progress Modal -->
<div id="progress-modal" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="closeModal()">&times;</span>
        <h2 id="modal-habit-name" style="margin-bottom: 1rem; font-size: 1.35rem; font-weight: 700;">Habit History</h2>

        <!-- Quick range buttons -->
        <div class="modal-range-btns">
            <button class="range-btn active" onclick="setRange(7, this)">Last 7 days</button>
            <button class="range-btn" onclick="setRange(30, this)">Last 30 days</button>
            <button class="range-btn" onclick="setRange('year', this)">This year</button>
            <button class="range-btn" onclick="setRange('custom', this)">Custom</button>
        </div>

        <!-- Custom date pickers (hidden by default) -->
        <div class="modal-filters" id="modal-custom-dates" style="display:none;">
            <label>From: <input type="date" id="modal-start"></label>
            <label>To: <input type="date" id="modal-end"></label>
            <button class="btn btn-sm btn-secondary" onclick="reloadHistory()">Update</button>
        </div>

        <div id="modal-stats"></div>
        <div class="calendar-grid" id="modal-calendar"></div>
        <!-- Notes journal list -->
        <div id="modal-notes"></div>
    </div>
</div>

<!-- Note input modal (shown when checking in) -->
<div id="note-modal" class="modal">
    <div class="modal-content" style="max-width:420px;">
        <span class="close-btn" onclick="closeNoteModal()">&times;</span>
        <h2 style="margin-bottom:0.5rem;font-size:1.1rem;font-weight:700;">Add a note</h2>
        <p style="font-size:0.85rem;color:var(--text-muted);margin-bottom:1rem;" id="note-habit-label"></p>
        <div class="form-group">
            <textarea id="note-input" rows="3" maxlength="300"
                placeholder="e.g. Ran 5km, Meditated for 15 min…"
                style="resize:vertical;"></textarea>
            <div style="text-align:right;font-size:0.75rem;color:var(--text-muted);margin-top:0.25rem;">
                <span id="note-char-count">0</span>/300
            </div>
        </div>
        <div style="display:flex;gap:0.75rem;">
            <button class="btn btn-primary" onclick="submitCheckin()">Check in ✓</button>
            <button class="btn btn-ghost" onclick="submitCheckin(true)">Skip note</button>
        </div>
    </div>
</div>

<script>
let currentHistoryHabitId = null;
let allHabits = [];
let activeCategory = 'all';

document.addEventListener('DOMContentLoaded', () => {
    loadDashboard();
});

async function loadDashboard() {
    try {
        const res = await fetch('get_habits.php');
        const data = await res.json();
        allHabits = data.habits;
        renderHabits(allHabits);
    } catch (err) {
        console.error(err);
        document.getElementById('habits-container').innerHTML = '<div class="alert alert-error">Failed to load habits. Please try again.</div>';
    }
}

function renderHabits(habits) {
    const container = document.getElementById('habits-container');
    const filterBar = document.getElementById('category-filter');
    container.innerHTML = '';

    if (habits.length === 0 && allHabits.length === 0) {
        container.innerHTML = '<div class="empty-state">No habits yet. <a href="habits.php">Create your first habit!</a></div>';
        updateStats(0, 0, 0);
        filterBar.style.display = 'none';
        return;
    }

    filterBar.style.display = 'flex';

    // Hide filter buttons for categories with no habits
    const usedCats = new Set(allHabits.map(h => h.category || 'General'));
    document.querySelectorAll('.cat-btn[data-cat]').forEach(btn => {
        const cat = btn.dataset.cat;
        btn.style.display = (cat === 'all' || usedCats.has(cat)) ? '' : 'none';
    });

    const filtered = activeCategory === 'all'
        ? habits
        : habits.filter(h => (h.category || 'General') === activeCategory);

    if (filtered.length === 0) {
        container.innerHTML = `<div class="empty-state">No habits in <b>${activeCategory}</b> yet.</div>`;
        updateStats(allHabits.length, allHabits.filter(h => h.completed_today).length,
            Math.max(0, ...allHabits.map(h => h.streak)));
        return;
    }

    let completedToday = 0, bestStreak = 0;
    allHabits.forEach(h => {
        if (h.completed_today) completedToday++;
        if (h.streak > bestStreak) bestStreak = h.streak;
    });

    filtered.forEach((habit, index) => {
        const card = document.createElement('div');
        card.className = `habit-card ${habit.completed_today ? 'completed' : ''}`;
        card.dataset.category = habit.category || 'General';
        card.style.animationDelay = `${index * 0.05}s`;
        card.innerHTML = `
            <div class="habit-info">
                <h3>${escapeHtml(habit.name)}</h3>
                <div class="habit-meta">
                    <span class="frequency">${escapeHtml(habit.frequency)}</span>
                    <span class="cat-tag">${escapeHtml(habit.category || 'General')}</span>
                </div>
                <div class="streak">🔥 ${habit.streak} day streak</div>
            </div>
            <div class="habit-actions">
                <button class="check-btn ${habit.completed_today ? 'checked' : ''}" onclick="toggleHabit(${habit.id}, this)" title="Mark complete">✓</button>
                <button class="history-btn" onclick="showHistory(${habit.id}, '${escapeHtml(habit.name)}')" title="View history">📊</button>
            </div>
        `;
        container.appendChild(card);
    });

    updateStats(allHabits.length, completedToday, bestStreak);
    updateMotivation(completedToday, allHabits.length);
}

function filterByCategory(cat, btn) {
    activeCategory = cat;
    document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    renderHabits(allHabits);
}

function updateStats(total, today, streak) {
    animateValue('stat-total', parseInt(document.getElementById('stat-total').textContent), total, 600);
    animateValue('stat-today', parseInt(document.getElementById('stat-today').textContent), today, 600);
    animateValue('stat-streak', parseInt(document.getElementById('stat-streak').textContent), streak, 600);
}

function animateValue(id, start, end, duration) {
    const el = document.getElementById(id);
    const startTime = performance.now();
    
    function update(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const easeOut = 1 - Math.pow(1 - progress, 3);
        el.textContent = Math.round(start + (end - start) * easeOut);
        if (progress < 1) requestAnimationFrame(update);
    }
    requestAnimationFrame(update);
}

function updateMotivation(completed, total) {
    const el = document.getElementById('motivation-text');
    if (total === 0) {
        el.textContent = "Start by adding a new habit!";
    } else if (completed === total) {
        el.textContent = "Amazing! All habits completed! 🎉 You're on fire!";
    } else if (completed / total > 0.5) {
        el.textContent = "More than halfway there! Keep pushing!";
    } else if (completed > 0) {
        el.textContent = "Great start! Every small step counts.";
    } else {
        el.textContent = "You've got this! Let's build that momentum.";
    }
}

async function toggleHabit(habitId, btn) {
    try {
        // If already checked — unchecking, no note needed
        if (btn.classList.contains('checked')) {
            btn.style.transform = 'scale(0.9)';
            const res = await fetch('toggle_habit.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({habit_id: habitId})
            });
            const result = await res.json();
            if (result.success) {
                await loadDashboard();
                renderHabits(allHabits);
            } else {
                alert(result.message || 'Error');
            }
        } else {
            // Checking in — show note modal
            openNoteModal(habitId, btn);
        }
    } catch (e) {
        alert('Network error');
    }
}

let pendingCheckinId  = null;
let pendingCheckinBtn = null;

function openNoteModal(habitId, btn) {
    pendingCheckinId  = habitId;
    pendingCheckinBtn = btn;
    const habit = allHabits.find(h => h.id === habitId);
    document.getElementById('note-habit-label').textContent =
        habit ? `Checking in: ${habit.name}` : 'Checking in';
    document.getElementById('note-input').value = '';
    document.getElementById('note-char-count').textContent = '0';
    document.getElementById('note-modal').style.display = 'flex';
    setTimeout(() => document.getElementById('note-input').focus(), 100);
}

function closeNoteModal() {
    document.getElementById('note-modal').style.display = 'none';
    pendingCheckinId  = null;
    pendingCheckinBtn = null;
}

async function submitCheckin(skipNote = false) {
    if (!pendingCheckinId) return;
    // Capture values BEFORE closing the modal clears them
    const habitId = pendingCheckinId;
    const note    = skipNote ? '' : document.getElementById('note-input').value.trim();
    closeNoteModal();
    try {
        const res = await fetch('toggle_habit.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({habit_id: habitId, note})
        });
        const result = await res.json();
        if (result.success) {
            await loadDashboard();
            renderHabits(allHabits);
        } else {
            alert(result.message || 'Error');
        }
    } catch (e) {
        alert('Network error');
    }
}

// Character counter for note input
document.addEventListener('DOMContentLoaded', () => {
    const noteInput = document.getElementById('note-input');
    if (noteInput) {
        noteInput.addEventListener('input', () => {
            document.getElementById('note-char-count').textContent = noteInput.value.length;
        });
        noteInput.addEventListener('keydown', e => {
            if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) submitCheckin();
        });
    }
    document.getElementById('note-modal').addEventListener('click', function(e) {
        if (e.target === this) closeNoteModal();
    });
});

function showHistory(habitId, habitName) {
    currentHistoryHabitId = habitId;
    document.getElementById('modal-habit-name').textContent = habitName + ' History';
    document.getElementById('progress-modal').style.display = 'flex';

    // Default to last 30 days, activate that button
    const defaultBtn = document.querySelector('.range-btn:nth-child(2)');
    document.querySelectorAll('.range-btn').forEach(b => b.classList.remove('active'));
    defaultBtn.classList.add('active');
    setRange(30, defaultBtn);
}

function setRange(range, btn) {
    document.querySelectorAll('.range-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    const customDates = document.getElementById('modal-custom-dates');

    if (range === 'custom') {
        customDates.style.display = 'flex';
        return; // user picks dates manually then clicks Update
    }

    customDates.style.display = 'none';

    const end   = new Date();
    let   start = new Date();

    if (range === 'year') {
        start = new Date(end.getFullYear(), 0, 1); // Jan 1 this year
    } else {
        start.setDate(end.getDate() - (range - 1));
    }

    const fmt = d => d.toISOString().split('T')[0];
    document.getElementById('modal-start').value = fmt(start);
    document.getElementById('modal-end').value   = fmt(end);
    reloadHistory();
}

async function reloadHistory() {
    if (!currentHistoryHabitId) return;
    const start = document.getElementById('modal-start').value;
    const end = document.getElementById('modal-end').value;
    
    const calendar = document.getElementById('modal-calendar');
    const statsDiv = document.getElementById('modal-stats');
    calendar.innerHTML = '<div class="loading">Loading...</div>';
    statsDiv.innerHTML = '';

    try {
        const res = await fetch(`get_progress.php?habit_id=${currentHistoryHabitId}&start=${start}&end=${end}`);
        const data = await res.json();

        statsDiv.innerHTML = `
            <div class="mini-stats">
                <span>Total Completions: <b>${data.total_completions}</b></span>
                <span>Longest Streak: <b>${data.longest_streak}</b></span>
                <span>Consistency: <b>${data.consistency}%</b></span>
            </div>
        `;

        calendar.innerHTML = '';

        // Day of week headers
        ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'].forEach(day => {
            const hdr = document.createElement('div');
            hdr.className = 'calendar-header-day';
            hdr.textContent = day;
            calendar.appendChild(hdr);
        });

        // Empty cells to align first day
        const startDate = new Date(start + 'T00:00:00');
        const endDate   = new Date(end   + 'T00:00:00');
        for (let i = 0; i < startDate.getDay(); i++) {
            const empty = document.createElement('div');
            empty.className = 'calendar-day empty';
            calendar.appendChild(empty);
        }

        let d = new Date(startDate);
        while (d <= endDate) {
            const dateStr = d.toISOString().split('T')[0];
            const isDone  = data.dates.includes(dateStr);
            const note    = data.notes && data.notes[dateStr];

            const dayEl = document.createElement('div');
            dayEl.className = `calendar-day ${isDone ? 'done' : ''}${note ? ' has-note' : ''}`;
            dayEl.innerHTML = `<span class="day-num">${d.getDate()}</span>${note ? '<span class="note-dot">●</span>' : ''}`;
            dayEl.title = note ? `${dateStr}: ${note}` : dateStr;
            calendar.appendChild(dayEl);

            d = new Date(d.getTime() + 86400000);
        }

        // Journal entries below calendar
        const notesDiv = document.getElementById('modal-notes');
        const noteEntries = data.dates
            .filter(dt => data.notes && data.notes[dt])
            .reverse();

        if (noteEntries.length > 0) {
            notesDiv.innerHTML = `
                <h3 class="notes-journal-title">📝 Journal</h3>
                <div class="notes-journal">
                    ${noteEntries.map(dt => `
                        <div class="journal-entry">
                            <span class="journal-date">${new Date(dt + 'T00:00:00').toLocaleDateString(undefined, {month:'short', day:'numeric', year:'numeric'})}</span>
                            <p class="journal-note">${escapeHtml(data.notes[dt])}</p>
                        </div>
                    `).join('')}
                </div>`;
        } else {
            notesDiv.innerHTML = '';
        }
    } catch (e) {
        calendar.innerHTML = '<div class="alert alert-error">Failed to load history.</div>';
    }
}

function closeModal() {
    document.getElementById('progress-modal').style.display = 'none';
    currentHistoryHabitId = null;
}

// Close modal on backdrop click
document.getElementById('progress-modal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});

// ── Notifications ────────────────────────────────────────────

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('sw.js').catch(console.error);
}

function initNotifyButton() {
    if (!('Notification' in window)) return;
    const btn    = document.getElementById('notify-btn');
    const status = document.getElementById('notify-status');
    if (Notification.permission === 'granted') {
        status.textContent = '🔔 Reminders on';
        schedulePerHabitReminders();
    } else if (Notification.permission !== 'denied') {
        btn.style.display = 'inline-flex';
    } else {
        status.textContent = '🔕 Notifications blocked in browser settings';
    }
}

async function requestNotifications() {
    const permission = await Notification.requestPermission();
    const btn    = document.getElementById('notify-btn');
    const status = document.getElementById('notify-status');
    if (permission === 'granted') {
        btn.style.display = 'none';
        status.textContent = '🔔 Reminders on';
        schedulePerHabitReminders();
    } else {
        status.textContent = '🔕 Permission denied';
    }
}

// Fire a notification for a single habit
async function notifyHabit(habit) {
    if (Notification.permission !== 'granted') return;
    // Check if it's already done today before firing
    try {
        const res  = await fetch('check_notifications.php');
        const data = await res.json();
        const stillUndone = data.undone.includes(habit.name);
        if (!stillUndone) return;

        const reg = await navigator.serviceWorker.ready;
        reg.showNotification(`HabitFlow: ${habit.name} 🔔`, {
            body: `Time for your habit! Don't break the streak 🔥`,
            icon: 'https://cdn-icons-png.flaticon.com/512/1828/1828884.png',
            tag: `habitflow-${habit.id}`,
            renotify: true,
            data: { url: 'dashboard.php' }
        });
    } catch (e) {
        console.error('Notification error', e);
    }
}

// Schedule reminders for each habit that has a reminder_time set
// Falls back to 20:00 for habits with no reminder_time
function schedulePerHabitReminders() {
    if (!allHabits.length) return;

    allHabits.forEach(habit => {
        const timeStr = habit.reminder_time || '20:00';
        const [hh, mm] = timeStr.split(':').map(Number);

        function msUntilNext() {
            const now  = new Date();
            const next = new Date();
            next.setHours(hh, mm, 0, 0);
            if (next <= now) next.setDate(next.getDate() + 1);
            return next - now;
        }

        // Schedule first fire, then repeat every 24h
        setTimeout(() => {
            notifyHabit(habit);
            setInterval(() => notifyHabit(habit), 24 * 60 * 60 * 1000);
        }, msUntilNext());
    });
}

document.addEventListener('DOMContentLoaded', initNotifyButton);
</script>

<?php include 'includes/footer.php'; ?>