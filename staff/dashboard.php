<?php
/**
 * Staff Dashboard — AgriMarket Solutions (Page 13 of 13)
 * Tabs: Tasks | Performance
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Staff.php';

require_role('staff');

$db = Database::getInstance();
$staffObj = new Staff($db);
$uid = current_user_id();
$tab = sanitize($_GET['tab'] ?? 'tasks');

// ── POST Handlers ──────────────────────────────────────────────

if (isset($_POST['update_task'])) {
    $staffObj->updateTaskStatus((int) $_POST['task_id'], $_POST['task_status']);
    setFlash('success', 'Task status updated.');
    redirect(BASE_URL . '/staff/dashboard.php?tab=tasks');
}

if (isset($_POST['update_notes'])) {
    $staffObj->updateTaskNotes((int) $_POST['task_id'], sanitize($_POST['task_notes']));
    setFlash('success', 'Notes saved.');
    redirect(BASE_URL . '/staff/dashboard.php?tab=tasks');
}

if (isset($_POST['moderate_review_staff'])) {
    $staffObj->moderateReview((int) $_POST['review_id'], $_POST['review_action']);
    setFlash('success', 'Review moderated.');
    redirect(BASE_URL . '/staff/dashboard.php?tab=tasks');
}

// ── Load Data ─────────────────────────────────────────────────
$priorityFilter = sanitize($_GET['priority'] ?? '');
$statusFilter = sanitize($_GET['status'] ?? '');

$filters = [];
if ($priorityFilter)
    $filters['priority'] = $priorityFilter;
if ($statusFilter)
    $filters['status'] = $statusFilter;

$tasks = $staffObj->getTasks($uid, $filters);
$performance = $tab === 'performance' ? $staffObj->getPerformance($uid) : [];
$pendingReviews = $staffObj->getPendingReviews();

// Selected task for notes modal
$selectedTask = null;
if (!empty($_GET['task_id'])) {
    $selectedTask = $staffObj->getTaskById((int) $_GET['task_id']);
    if ($selectedTask && $selectedTask['assigned_to'] != $uid) {
        $selectedTask = null;
    }
}

$pageTitle = 'Staff Dashboard';
$extraCss = ['admin.css'];
require_once __DIR__ . '/../includes/header.php';
?>

<section class="staff-section">
    <h1>Staff Dashboard</h1>

    <!-- Tab Nav -->
    <div class="tab-nav">
        <a href="?tab=tasks" class="tab-btn <?= $tab === 'tasks' ? 'active' : '' ?>">📋 My Tasks</a>
        <a href="?tab=reviews" class="tab-btn <?= $tab === 'reviews' ? 'active' : '' ?>">⭐ Moderate Reviews</a>
        <a href="?tab=performance" class="tab-btn <?= $tab === 'performance' ? 'active' : '' ?>">📊 Performance</a>
    </div>

    <!-- ── Tasks Tab ── -->
    <?php if ($tab === 'tasks'): ?>
        <div class="task-filters">
            <form method="GET" class="filter-row">
                <input type="hidden" name="tab" value="tasks">
                <select name="priority" onchange="this.form.submit()">
                    <option value="">All Priorities</option>
                    <?php foreach (TASK_PRIORITIES as $p): ?>
                        <option value="<?= $p ?>" <?= $priorityFilter === $p ? 'selected' : '' ?>>
                            <?= ucfirst($p) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="status" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <?php foreach (['pending', 'in_progress', 'completed', 'cancelled'] as $s): ?>
                        <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>>
                            <?= ucfirst(str_replace('_', ' ', $s)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <?php if (empty($tasks)): ?>
            <div class="empty-state">
                <p>No tasks assigned to you yet.</p>
            </div>
        <?php else: ?>
            <div class="task-list">
                <?php foreach ($tasks as $task):
                    $priorityClass = 'priority-' . $task['priority'];
                    ?>
                    <div class="task-card <?= $priorityClass ?> status-card-<?= $task['status'] ?>">
                        <div class="task-card-header">
                            <div>
                                <h3><?= sanitize($task['title']) ?></h3>
                                <div class="task-meta">
                                    <span
                                        class="priority-badge priority-<?= $task['priority'] ?>"><?= ucfirst($task['priority']) ?></span>
                                    <span
                                        class="status-badge task-status-<?= $task['status'] ?>"><?= ucfirst(str_replace('_', ' ', $task['status'])) ?></span>
                                    <?php if ($task['due_date']): ?>
                                        <span
                                            class="due-date <?= strtotime($task['due_date']) < time() && $task['status'] !== 'completed' ? 'overdue' : '' ?>">
                                            Due: <?= date('d M Y', strtotime($task['due_date'])) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="task-actions">
                                <?php if ($task['status'] !== 'completed' && $task['status'] !== 'cancelled'): ?>
                                    <button class="btn btn-sm btn-outline"
                                        onclick="openTaskModal(<?= $task['task_id'] ?>, '<?= addslashes(sanitize($task['title'])) ?>', '<?= addslashes(sanitize($task['notes'] ?? '')) ?>', '<?= $task['status'] ?>')">
                                        ✏️ Update
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($task['description']): ?>
                            <p class="task-desc"><?= sanitize($task['description']) ?></p>
                        <?php endif; ?>

                        <?php if ($task['notes']): ?>
                            <div class="task-notes">
                                <strong>Notes:</strong> <?= sanitize($task['notes']) ?>
                            </div>
                        <?php endif; ?>

                        <div class="task-footer">
                            <small>Assigned by: <?= sanitize($task['assigned_by_name'] ?? 'Admin') ?></small>
                            <?php if ($task['completed_at']): ?>
                                <small>✅ Completed: <?= date('d M Y H:i', strtotime($task['completed_at'])) ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- ── Reviews Tab ── -->
    <?php elseif ($tab === 'reviews'): ?>
        <?php if (empty($pendingReviews)): ?>
            <div class="empty-state">✅ No pending reviews to moderate.</div>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Reviewer</th>
                        <th>Type</th>
                        <th>Rating</th>
                        <th>Comment</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingReviews as $r): ?>
                        <tr>
                            <td><?= sanitize($r['reviewer']) ?></td>
                            <td><?= sanitize($r['review_type']) ?> — <?= sanitize($r['product_name'] ?: $r['vendor_name']) ?></td>
                            <td><?= str_repeat('★', (int) $r['rating']) ?><?= str_repeat('☆', 5 - (int) $r['rating']) ?></td>
                            <td><?= sanitize(truncateText($r['comment'] ?? '', 100)) ?></td>
                            <td>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="review_id" value="<?= $r['review_id'] ?>">
                                    <input type="hidden" name="review_action" value="approved">
                                    <button name="moderate_review_staff" class="btn btn-sm btn-success">✅ Approve</button>
                                </form>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="review_id" value="<?= $r['review_id'] ?>">
                                    <input type="hidden" name="review_action" value="rejected">
                                    <button name="moderate_review_staff" class="btn btn-sm btn-danger">❌ Reject</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <!-- ── Performance Tab ── -->
    <?php elseif ($tab === 'performance'): ?>
        <div class="stats-grid">
            <?php
            $perfCards = [
                ['Tasks Assigned', $performance['total_tasks'] ?? 0, '📋'],
                ['Completed', $performance['completed'] ?? 0, '✅'],
                ['In Progress', $performance['in_progress'] ?? 0, '🔄'],
                ['Pending', $performance['pending'] ?? 0, '⏳'],
                ['Overdue', $performance['overdue'] ?? 0, '⚠️'],
                ['Reviews Done', $performance['reviews_moderated'] ?? 0, '⭐'],
            ];
            foreach ($perfCards as [$label, $value, $icon]): ?>
                <div class="stat-card">
                    <span class="stat-icon"><?= $icon ?></span>
                    <div><strong><?= $value ?></strong><span><?= $label ?></span></div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($performance['completion_rate'])): ?>
            <div class="card mt-4">
                <h3>Completion Rate</h3>
                <div class="progress-bar-wrap">
                    <div class="progress-bar" style="width: <?= min(100, round($performance['completion_rate'])) ?>%">
                        <?= round($performance['completion_rate']) ?>%
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($performance['recent_completed'])): ?>
            <div class="card mt-4">
                <h3>Recently Completed Tasks</h3>
                <ul class="task-history">
                    <?php foreach ($performance['recent_completed'] as $t): ?>
                        <li>
                            <span class="priority-badge priority-<?= $t['priority'] ?>"><?= ucfirst($t['priority']) ?></span>
                            <?= sanitize($t['title']) ?>
                            <small>— completed <?= timeAgo($t['completed_at']) ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

    <?php endif; ?>
</section>

<!-- Update Task Modal -->
<div id="task-modal" class="modal" role="dialog" aria-modal="true">
    <div class="modal-content">
        <button class="modal-close" onclick="closeModal('task-modal')">×</button>
        <h3>Update Task</h3>
        <form method="POST" id="task-update-form">
            <input type="hidden" name="task_id" id="modal-task-id">
            <div class="form-group">
                <label>Task: <strong id="modal-task-title"></strong></label>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="task_status" id="modal-task-status">
                    <option value="pending">Pending</option>
                    <option value="in_progress">In Progress</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="form-group">
                <label>Notes / Progress Update</label>
                <textarea name="task_notes" id="modal-task-notes" rows="4"
                    placeholder="Add notes or progress update..."></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" name="update_task" class="btn btn-primary">Update Status</button>
                <button type="submit" name="update_notes" class="btn btn-outline">Save Notes Only</button>
                <button type="button" onclick="closeModal('task-modal')" class="btn btn-outline">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openTaskModal(taskId, title, notes, status) {
        document.getElementById('modal-task-id').value = taskId;
        document.getElementById('modal-task-title').textContent = title;
        document.getElementById('modal-task-notes').value = notes;
        const sel = document.getElementById('modal-task-status');
        for (let opt of sel.options) {
            opt.selected = opt.value === status;
        }
        openModal('task-modal');
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>