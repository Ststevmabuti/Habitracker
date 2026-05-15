<?php
require_once 'includes/auth_check.php';
$page_title = "My Habits";
include 'includes/header.php';
?>

<section class="page-header">
    <h1>Manage Habits</h1>
    <p>Add, edit, or remove your tracked habits.</p>
</section>

<section class="habit-form-section">
    <div class="card">
        <div class="card-header">
            <h2>Add New Habit</h2>
            <div class="card-icon">+</div>
        </div>
        <form id="add-habit-form" class="habit-form">
            <div class="form-group habit-form-name">
                <label for="habit-name">Habit Name</label>
                <input type="text" id="habit-name" required maxlength="255" placeholder="e.g., Morning Meditation">
            </div>
            <div class="form-group habit-form-desc">
                <label for="habit-desc">Description (optional)</label>
                <textarea id="habit-desc" rows="3" placeholder="Brief description of your habit..."></textarea>
            </div>
            <div class="form-group">
                <label for="habit-freq">Frequency</label>
                <select id="habit-freq">
                    <option value="daily">Daily</option>
                    <option value="weekly">Weekly</option>
                    <option value="custom">Custom</option>
                </select>
            </div>
            <div class="form-group">
                <label for="habit-category">Category</label>
                <select id="habit-category">
                    <option value="General">📋 General</option>
                    <option value="Health">❤️ Health</option>
                    <option value="Fitness">💪 Fitness</option>
                    <option value="Learning">📚 Learning</option>
                    <option value="Productivity">⚡ Productivity</option>
                    <option value="Mindfulness">🧘 Mindfulness</option>
                    <option value="Social">👥 Social</option>
                    <option value="Finance">💰 Finance</option>
                    <option value="Other">🔖 Other</option>
                </select>
            </div>
            <div class="form-group">
                <label for="habit-date">Start Date</label>
                <input type="date" id="habit-date">
            </div>
            <div class="form-group">
                <label for="habit-time">⏰ Reminder Time</label>
                <input type="time" id="habit-time" placeholder="e.g. 08:00">
            </div>
            <div class="habit-form-submit">
                <button type="submit" class="btn btn-primary">Add Habit</button>
            </div>
        </form>
    </div>
</section>

<section class="habits-list-section">
    <div class="habits-section-header">
        <h2>Your Habits</h2>
        <button class="btn btn-outline btn-sm" id="toggle-archive-btn" onclick="toggleArchiveView()">
            📦 Show Archived
        </button>
    </div>
    <div id="habits-list" class="habits-list">
        <div class="loading">Loading...</div>
    </div>
</section>

<!-- Edit Modal -->
<div id="edit-modal" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="document.getElementById('edit-modal').style.display='none'">&times;</span>
        <h2 style="margin-bottom: 1.5rem; font-size: 1.35rem; font-weight: 700;">Edit Habit</h2>
        <form id="edit-habit-form" class="habit-form">
            <input type="hidden" id="edit-id">
            <div class="form-group">
                <label for="edit-name">Habit Name</label>
                <input type="text" id="edit-name" required maxlength="255">
            </div>
            <div class="form-group">
                <label for="edit-desc">Description</label>
                <textarea id="edit-desc" rows="2"></textarea>
            </div>
            <div class="form-group">
                <label for="edit-freq">Frequency</label>
                <select id="edit-freq">
                    <option value="daily">Daily</option>
                    <option value="weekly">Weekly</option>
                    <option value="custom">Custom</option>
                </select>
            </div>
            <div class="form-group">
                <label for="edit-category">Category</label>
                <select id="edit-category">
                    <option value="General">📋 General</option>
                    <option value="Health">❤️ Health</option>
                    <option value="Fitness">💪 Fitness</option>
                    <option value="Learning">📚 Learning</option>
                    <option value="Productivity">⚡ Productivity</option>
                    <option value="Mindfulness">🧘 Mindfulness</option>
                    <option value="Social">👥 Social</option>
                    <option value="Finance">💰 Finance</option>
                    <option value="Other">🔖 Other</option>
                </select>
            </div>
            <div class="form-group">
                <label for="edit-reminder-time">⏰ Reminder Time</label>
                <input type="time" id="edit-reminder-time">
            </div>
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    loadHabits();

    // Pre-fill date/time
    const now = new Date();
    const dateEl = document.getElementById('habit-date');
    const timeEl = document.getElementById('habit-time');
    if (dateEl) dateEl.value = now.toISOString().split('T')[0];
    if (timeEl) timeEl.value = now.toTimeString().slice(0, 5);

    document.getElementById('add-habit-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const name          = document.getElementById('habit-name').value.trim();
        const desc          = document.getElementById('habit-desc').value.trim();
        const freq          = document.getElementById('habit-freq').value;
        const category      = document.getElementById('habit-category').value;
        const reminder_time = document.getElementById('habit-time').value || null;

        const res = await fetch('manage_habits.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'add', name, description: desc, frequency: freq, category, reminder_time})
        });
        const result = await res.json();
        if (result.success) {
            document.getElementById('add-habit-form').reset();
            loadHabits();
            if (typeof showToast !== 'undefined') showToast('Habit added successfully!');
        } else {
            alert(result.message);
        }
    });

    document.getElementById('edit-habit-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id            = document.getElementById('edit-id').value;
        const name          = document.getElementById('edit-name').value.trim();
        const desc          = document.getElementById('edit-desc').value.trim();
        const freq          = document.getElementById('edit-freq').value;
        const category      = document.getElementById('edit-category').value;
        const reminder_time = document.getElementById('edit-reminder-time').value || null;

        const res = await fetch('manage_habits.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'edit', id, name, description: desc, frequency: freq, category, reminder_time})
        });
        const result = await res.json();
        if (result.success) {
            document.getElementById('edit-modal').style.display = 'none';
            loadHabits();
            if (typeof showToast !== 'undefined') showToast('Habit updated successfully!');
        } else {
            alert(result.message);
        }
    });

    document.getElementById('edit-modal').addEventListener('click', function(e) {
        if (e.target === this) this.style.display = 'none';
    });
});

let showingArchived = false;

async function loadHabits(archived) {
    if (archived === undefined) archived = showingArchived;
    const res  = await fetch('get_habits.php' + (archived ? '?archived=1' : ''));
    const data = await res.json();
    const list = document.getElementById('habits-list');
    list.innerHTML = '';

    if (data.habits.length === 0) {
        list.innerHTML = '<p class="empty-state">' + (archived ? 'No archived habits.' : 'No habits found. Add one above!') + '</p>';
        return;
    }

    data.habits.forEach(function(h, index) {
        const item = document.createElement('div');
        item.className = 'habit-list-item' + (archived ? ' archived-item' : '');
        item.style.animationDelay = (index * 0.05) + 's';

        const reminderHtml = h.reminder_time
            ? '<p class="habit-created">⏰ Reminder at ' + formatTime(h.reminder_time) + '</p>'
            : '';
        const archivedBadge = archived ? ' <span class="badge badge-archived">Archived</span>' : '';
        const createdHtml = '<p class="habit-created">🕒 Added ' + formatDateTime(h.created_at) + '</p>';

        const actionsHtml = archived
            ? '<button class="btn btn-sm btn-secondary" onclick="unarchiveHabit(' + h.id + ')">↩ Restore</button>'
              + '<button class="btn btn-sm btn-danger" onclick="deleteHabit(' + h.id + ')">🗑 Delete</button>'
            : '<button class="btn btn-sm btn-secondary" onclick="openEdit(' + h.id + ',\''
              + escapeHtml(h.name).replace(/'/g,"&#39;") + '\',\''
              + escapeHtml(h.description || '').replace(/'/g,"&#39;") + '\',\''
              + h.frequency + '\',\''
              + escapeHtml(h.category || 'General').replace(/'/g,"&#39;") + '\',\''
              + (h.reminder_time || '') + '\')">Edit</button>'
              + '<button class="btn btn-sm btn-outline" onclick="archiveHabit(' + h.id + ')">📦 Archive</button>';

        item.innerHTML =
            '<div class="habit-list-info">'
            + '<h4>' + escapeHtml(h.name) + archivedBadge + '</h4>'
            + '<p>' + escapeHtml(h.description || '') + ' • <span class="badge">' + h.frequency + '</span>'
            + ' <span class="badge badge-category">' + escapeHtml(h.category || 'General') + '</span></p>'
            + reminderHtml
            + createdHtml
            + '</div>'
            + '<div class="habit-list-actions">' + actionsHtml + '</div>';

        list.appendChild(item);
    });
}

function toggleArchiveView() {
    showingArchived = !showingArchived;
    const btn = document.getElementById('toggle-archive-btn');
    btn.textContent = showingArchived ? '✅ Show Active' : '📦 Show Archived';
    btn.className   = showingArchived ? 'btn btn-secondary btn-sm' : 'btn btn-outline btn-sm';
    loadHabits(showingArchived);
}

function openEdit(id, name, desc, freq, category, reminderTime) {
    document.getElementById('edit-id').value            = id;
    document.getElementById('edit-name').value          = name;
    document.getElementById('edit-desc').value          = desc;
    document.getElementById('edit-freq').value          = freq;
    document.getElementById('edit-category').value      = category || 'General';
    document.getElementById('edit-reminder-time').value = reminderTime || '';
    document.getElementById('edit-modal').style.display = 'flex';
}

async function archiveHabit(id) {
    if (!confirm('Archive this habit? It will be hidden from your dashboard but history is preserved.')) return;
    const res = await fetch('manage_habits.php', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'archive', id})
    });
    const result = await res.json();
    if (result.success) { loadHabits(showingArchived); if (typeof showToast !== 'undefined') showToast('Habit archived.'); }
    else alert(result.message);
}

async function unarchiveHabit(id) {
    const res = await fetch('manage_habits.php', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'unarchive', id})
    });
    const result = await res.json();
    if (result.success) { loadHabits(showingArchived); if (typeof showToast !== 'undefined') showToast('Habit restored!'); }
    else alert(result.message);
}

async function deleteHabit(id) {
    if (!confirm('Permanently delete this habit? All history will be lost forever.')) return;
    const res = await fetch('manage_habits.php', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'delete', id})
    });
    const result = await res.json();
    if (result.success) { loadHabits(showingArchived); if (typeof showToast !== 'undefined') showToast('Habit permanently deleted.'); }
    else alert(result.message);
}

function formatTime(timeStr) {
    if (!timeStr) return '';
    const parts = timeStr.split(':');
    const d = new Date();
    d.setHours(parseInt(parts[0]), parseInt(parts[1]));
    return d.toLocaleTimeString(undefined, {hour: '2-digit', minute: '2-digit'});
}

function formatDateTime(datetimeStr) {
    if (!datetimeStr) return 'Unknown';
    const d = new Date(datetimeStr.replace(' ', 'T'));
    return d.toLocaleDateString(undefined, {year: 'numeric', month: 'short', day: 'numeric'})
        + ' at ' + d.toLocaleTimeString(undefined, {hour: '2-digit', minute: '2-digit'});
}
</script>

<?php include 'includes/footer.php'; ?>