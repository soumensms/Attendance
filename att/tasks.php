<?php
require_once __DIR__ . '/includes/auth.php';
$employee_code = $_SESSION['employee_code'];
$tab = $_GET['tab'] ?? 'assigned';
$errors = [];
$messages = [];
$me_stmt = $conn->prepare("SELECT first_name, last_name FROM employees WHERE employee_code=?");
$me_stmt->bind_param("s", $employee_code);
$me_stmt->execute();
$me = $me_stmt->get_result()->fetch_assoc();
$user_initials = '';
if (!empty($me['first_name']) || !empty($me['last_name'])) { $user_initials = strtoupper(substr($me['first_name'] ?? '',0,1).substr($me['last_name'] ?? '',0,1)); }
if ($user_initials === '') { $user_initials = strtoupper(preg_replace('/[^A-Za-z]/','',$employee_code)); $user_initials = substr($user_initials,0,2); }

function add_audit($conn, $task_id, $action, $actor_type, $actor_id, $notes = '') {
    $stmt = $conn->prepare("INSERT INTO task_audit_logs (task_id, action, actor_type, actor_id, notes, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("issss", $task_id, $action, $actor_type, $actor_id, $notes);
    $stmt->execute();
}

function upsert_rating($conn, $task_id) {
    $q = $conn->prepare("SELECT created_at, approved_at, completed_at FROM tasks WHERE id = ?");
    $q->bind_param("i", $task_id);
    $q->execute();
    $r = $q->get_result()->fetch_assoc();
    if (empty($r['completed_at'])) return;
    $base = !empty($r['approved_at']) ? $r['approved_at'] : $r['created_at'];
    $time_sec = (int) ((strtotime($r['completed_at']) - strtotime($base)));
    $c = $conn->prepare("SELECT COUNT(*) AS cnt FROM task_audit_logs WHERE task_id=? AND action='reassign'");
    $c->bind_param("i", $task_id);
    $c->execute();
    $cnt = $c->get_result()->fetch_assoc()['cnt'] ?? 0;
    $score = 5.0;
    if ($time_sec > 172800) $score -= 1.0; else if ($time_sec > 86400) $score -= 0.5;
    $score -= min(2, (float)$cnt) * 0.5;
    if ($score < 1.0) $score = 1.0;
    $ins = $conn->prepare("INSERT INTO task_ratings (task_id, rating_score, time_to_completion_seconds, reassignment_count, calculated_at) VALUES (?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE rating_score=VALUES(rating_score), time_to_completion_seconds=VALUES(time_to_completion_seconds), reassignment_count=VALUES(reassignment_count), calculated_at=VALUES(calculated_at)");
    $ins->bind_param("isii", $task_id, $score, $time_sec, $cnt);
    $ins->execute();
}

function format_dt($input) {
    if ($input === null || $input === '') return '';
    $ts = strtotime($input);
    if ($ts === false) return '';
    $out = date('d-m-y h:i A', $ts);
    if (!preg_match('/^\d{2}-\d{2}-\d{2} \d{2}:\d{2} (AM|PM)$/', $out)) return '';
    return $out;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_task'])) {
        $title = trim($_POST['title'] ?? '');
        $priority = trim($_POST['priority'] ?? 'Medium');
        $description = trim($_POST['description'] ?? '');
        if ($title === '') $errors[] = 'Title is required';
        if (!$errors) {
            $stmt = $conn->prepare("INSERT INTO tasks (title, description, priority, status, created_by_employee_code, created_at) VALUES (?, ?, ?, 'pending_approval', ?, NOW())");
            $stmt->bind_param("ssss", $title, $description, $priority, $employee_code);
            if ($stmt->execute()) {
                $task_id = $stmt->insert_id;
                add_audit($conn, $task_id, 'create', 'employee', $employee_code, 'request');
                $messages[] = 'Task request submitted for approval';
                $tab = 'create';
            } else {
                $errors[] = 'Unable to create task';
            }
        }
    }
    if (isset($_POST['mark_complete'])) {
        $task_id = (int)($_POST['task_id'] ?? 0);
        $completion_note = trim($_POST['completion_note'] ?? '');
        if ($task_id > 0 && $completion_note !== '') {
            $u = $conn->prepare("UPDATE tasks SET status='completed', completed_at=NOW(), closing_note=? WHERE id=?");
            $u->bind_param("si", $completion_note, $task_id);
            if ($u->execute()) {
                $ua = $conn->prepare("UPDATE task_assignments SET active=0 WHERE task_id=? AND assigned_to_employee_code=? AND active=1");
                $ua->bind_param("is", $task_id, $employee_code);
                $ua->execute();
                add_audit($conn, $task_id, 'complete', 'employee', $employee_code, $completion_note);
                upsert_rating($conn, $task_id);
                $messages[] = 'Task marked as completed';
                $tab = 'assigned';
            } else {
                $errors[] = 'Unable to mark complete';
            }
        } else {
            $errors[] = 'Closing note is required';
        }
    }
    if (isset($_POST['mark_pending'])) {
        $task_id = (int)($_POST['task_id'] ?? 0);
        $note = trim($_POST['completion_note'] ?? '');
        if ($task_id > 0) {
            $u = $conn->prepare("UPDATE tasks SET status='approved' WHERE id=?");
            $u->bind_param("i", $task_id);
            if ($u->execute()) {
                $ua = $conn->prepare("UPDATE task_assignments SET active=0 WHERE task_id=? AND assigned_to_employee_code=? AND active=1");
                $ua->bind_param("is", $task_id, $employee_code);
                $ua->execute();
                add_audit($conn, $task_id, 'pending', 'employee', $employee_code, $note);
                $messages[] = 'Task marked as pending for reassignment';
                $tab = 'assigned';
            } else {
                $errors[] = 'Unable to mark pending';
            }
        }
    }
}

$sort = $_GET['sort'] ?? 'created_desc';
$allowed = [
  'created_asc' => 't.created_at ASC',
  'created_desc' => 't.created_at DESC',
  'assigned_asc' => 'a.assigned_at ASC',
  'assigned_desc' => 'a.assigned_at DESC'
];
$order_by = $allowed[$sort] ?? $allowed['created_desc'];
$assigned_stmt = $conn->prepare("SELECT t.id, t.title, t.description, t.priority, t.status, t.created_at, a.assigned_at, a.id AS assignment_id, (SELECT COUNT(*) FROM task_assignments a2 WHERE a2.assigned_to_employee_code=a.assigned_to_employee_code AND DATE(a2.assigned_at)=DATE(a.assigned_at) AND a2.assigned_at<=a.assigned_at) AS seq_num, t.created_by_employee_code, t.created_by_admin_user, e.first_name, e.last_name FROM tasks t INNER JOIN task_assignments a ON a.task_id=t.id AND a.assigned_to_employee_code=? AND a.active=1 LEFT JOIN employees e ON e.employee_code=t.created_by_employee_code WHERE t.status <> 'completed' ORDER BY $order_by");
$assigned_stmt->bind_param("s", $employee_code);
$assigned_stmt->execute();
$assigned = $assigned_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Filter out completed requests for Create tab efficiently at DB level
$requests_stmt = $conn->prepare("SELECT id, title, description, priority, status, created_at FROM tasks WHERE created_by_employee_code=? AND status NOT IN ('completed','declined') ORDER BY created_at DESC");
$requests_stmt->bind_param("s", $employee_code);
$requests_stmt->execute();
$requests = $requests_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$today = date('Y-m-d');
$raw_start = $_GET['start'] ?? '';
$raw_end = $_GET['end'] ?? '';
$start_valid = preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw_start);
$end_valid = preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw_end);
$start = $start_valid ? $raw_start : $today;
$end = $end_valid ? $raw_end : $today;
$start_invalid = (!$start_valid && $raw_start !== '');
$end_invalid = (!$end_valid && $raw_end !== '');
$is_default_filter = ($start === $today && $end === $today);
$from = $start.' 00:00:00';
$to = $end.' 23:59:59';
$completed_sql = "SELECT t.id, t.title, t.description, t.closing_note, t.priority, t.created_at, t.completed_at, r.rating_score FROM tasks t LEFT JOIN task_ratings r ON r.task_id=t.id WHERE t.status='completed' AND (t.created_by_employee_code=? OR t.id IN (SELECT task_id FROM task_assignments WHERE assigned_to_employee_code=?)) AND t.completed_at BETWEEN ? AND ? ORDER BY t.completed_at DESC";
$completed_stmt = $conn->prepare($completed_sql);
$completed_stmt->bind_param("ssss", $employee_code, $employee_code, $from, $to);
$completed_stmt->execute();
$completed = $completed_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php include __DIR__ . '/includes/common_head.php'; ?>
<title>Tasks</title>
<style>
body{padding-bottom:80px}
.compact-card{border:1px solid #eee;border-radius:16px;box-shadow:0 4px 14px rgba(0,0,0,.06)}
.btn-primary{background:var(--ios-primary);border-color:var(--ios-primary)}
.badge-pill{border-radius:999px}
</style>
</head>
<body>
<div class="container py-3" style="max-width:800px; padding-bottom:80px">
    <h5 class="mb-3">Tasks</h5>
    <?php foreach($errors as $e): ?><div class="alert alert-danger"><?php echo htmlspecialchars($e, ENT_QUOTES, 'UTF-8'); ?></div><?php endforeach; ?>
    <?php foreach($messages as $m): ?><div class="alert alert-success"><?php echo htmlspecialchars($m, ENT_QUOTES, 'UTF-8'); ?></div><?php endforeach; ?>
    <ul class="nav nav-pills mb-3" role="tablist" aria-label="Task tabs">
        <li ><a id="tab-assigned" class="nav-link <?php echo $tab==='assigned'?'active':''; ?>" href="?tab=assigned" role="tab" aria-controls="panel-assigned" aria-selected="<?php echo $tab==='assigned'?'true':'false'; ?>">Assigned (<?php echo count($assigned); ?>)</a></li>
        <li ><a id="tab-create" class="nav-link <?php echo $tab==='create'?'active':''; ?>" href="?tab=create" role="tab" aria-controls="panel-create" aria-selected="<?php echo $tab==='create'?'true':'false'; ?>">Create (<?php echo count($requests); ?>)</a></li>
        <li ><a id="tab-completed" class="nav-link <?php echo $tab==='completed'?'active':''; ?>" href="?tab=completed" role="tab" aria-controls="panel-completed" aria-selected="<?php echo $tab==='completed'?'true':'false'; ?>">Completed (<?php echo count($completed); ?>)</a></li>
    </ul>

    <?php if ($tab==='create'): ?>
        <div class="card compact-card mb-3"><div class="card-body">
            <form method="post">
                <div class="mb-2"><label class="form-label">Title</label><input type="text" name="title" class="form-control" required></div>
                <div class="mb-2"><label class="form-label">Priority</label>
                    <select name="priority" class="form-select">
                        <option>High</option><option selected>Medium</option><option>Low</option>
                    </select>
                </div>
                <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="4" class="form-control"></textarea></div>
                <button type="submit" name="create_task" class="btn btn-primary w-100">Submit Request</button>
            </form>
        </div></div>
        <div class="card compact-card"><div class="card-header">My Requests : <?php echo count($requests); ?></div><div class="card-body">
            <?php foreach($requests as $t): ?>
            <?php /* Filter completed/declined requests on render and provide Unknown fallback for missing status */ $__st = strtolower(trim($t['status'] ?? '')); if ($__st === 'completed' || $__st === 'declined') { continue; } $status_label = $t['status'] ?? 'Unknown'; ?>
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <div>
                        <div class="fw-semibold">#<?php echo (int)$t['id']; ?> - <?php echo htmlspecialchars($t['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="text-muted small"><?php echo htmlspecialchars($t['status'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                    <span class="badge bg-secondary badge-pill"><?php echo htmlspecialchars($t['priority'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endforeach; ?>
        </div></div>
    <?php elseif ($tab==='assigned'): ?>
        <div class="card compact-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div><div>Assigned To Me</div></div>
                <form method="get" class="d-flex align-items-center gap-2 tab-loading-form" aria-label="Sort assigned">
                    <input type="hidden" name="tab" value="assigned">
                    <label class="form-label mb-0 small">Sort</label>
                    <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="created_desc" <?php echo ($sort==='created_desc'?'selected':''); ?>>Created ↓</option>
                        <option value="created_asc" <?php echo ($sort==='created_asc'?'selected':''); ?>>Created ↑</option>
                        <option value="assigned_desc" <?php echo ($sort==='assigned_desc'?'selected':''); ?>>Assigned ↓</option>
                        <option value="assigned_asc" <?php echo ($sort==='assigned_asc'?'selected':''); ?>>Assigned ↑</option>
                    </select>
                </form>
            </div>
            <div class="card-body">
            <?php foreach($assigned as $t): ?>
                <div class="py-2 border-bottom">
                    <div class="d-flex justify-content-between">
                        <div class="fw-semibold">#<?php echo (int)$t['id']; ?> - <?php echo htmlspecialchars($t['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
                        <span class="badge bg-info text-dark badge-pill"><?php echo htmlspecialchars($t['priority'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <div class="text-muted small">
                        <span data-bs-toggle="tooltip" title="<?php echo htmlspecialchars(format_dt($t['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">Created: <?php echo htmlspecialchars(format_dt($t['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                        &nbsp;|&nbsp;
                        <span data-bs-toggle="tooltip" title="<?php echo htmlspecialchars(format_dt($t['assigned_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">Assigned: <?php echo htmlspecialchars(format_dt($t['assigned_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <?php $seq = (int)($t['seq_num'] ?? 0); if ($seq < 1) { $seq = 1; } $serial = strtoupper($user_initials).'-'.date('Ymd', strtotime($t['assigned_at'] ?? '')).'-'.str_pad($seq,3,'0',STR_PAD_LEFT); $chk = $conn->prepare("SELECT COUNT(*) AS c FROM task_audit_logs WHERE task_id=? AND action='serial' AND actor_type='system' AND actor_id=? AND notes=?"); $chk->bind_param("iss", $t['id'], $employee_code, $serial); $chk->execute(); $c = $chk->get_result()->fetch_assoc()['c'] ?? 0; if ((int)$c === 0) { add_audit($conn, (int)$t['id'], 'serial', 'system', $employee_code, $serial); } ?>

                    <?php $creator_name = trim((($t['first_name'] ?? '')).' '.(($t['last_name'] ?? ''))); $creator_label = $creator_name !== '' ? ($creator_name.' '.(isset($t['created_by_employee_code']) && $t['created_by_employee_code']!=='' ? '(' . $t['created_by_employee_code'] . ')' : '')) : ('Admin #' . (string)($t['created_by_admin_user'] ?? '')); ?>
                    <div class="text-muted small">Created By: <?php echo htmlspecialchars($creator_label, ENT_QUOTES, 'UTF-8'); ?></div>
                    
                    <div class="mb-2"><div class="p-2 bg-green rounded" style="white-space: pre-wrap; background-color: #b5ec8fff;"><?php echo nl2br(htmlspecialchars($t['description'] ?? '', ENT_QUOTES, 'UTF-8')); ?></div></div>
                    <form method="post">
                        <input type="hidden" name="task_id" value="<?php echo (int)$t['id']; ?>">
                        <div class="mb-2">
                            <textarea name="completion_note" class="form-control" rows="2" placeholder="Enter closing note..." ></textarea>
                        </div>
                        <button type="submit" name="mark_complete" class="btn btn-success btn-sm">Mark Complete</button>
                        <button type="submit" name="mark_pending" class="btn btn-warning btn-sm">Mark Pending</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div></div>
    <?php else: ?>
        <div class="card compact-card">
            <div class="card-header d-flex justify-content-end align-items-center">
                <form method="get" class="row g-2 align-items-center">
                    <input type="hidden" name="tab" value="completed">
                    <div class="col-auto">
                        <label class="form-label mb-0 small">From Date</label>
                        <input type="date" name="start" class="form-control form-control-sm <?php echo $start_invalid?'is-invalid':''; ?>" value="<?php echo htmlspecialchars($start, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php if ($start_invalid): ?><div class="invalid-feedback">Enter date as YYYY-MM-DD</div><?php endif; ?>
                    </div>
                    <div class="col-auto">
                        <label class="form-label mb-0 small">To Date</label>
                        <input type="date" name="end" class="form-control form-control-sm <?php echo $end_invalid?'is-invalid':''; ?>" value="<?php echo htmlspecialchars($end, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php if ($end_invalid): ?><div class="invalid-feedback">Enter date as YYYY-MM-DD</div><?php endif; ?>
                    </div>
                    <div class="col-auto"><button class="btn btn-outline-secondary btn-sm">Filter</button></div>
                    <div class="col-auto"><a href="?tab=completed" class="btn btn-outline-danger btn-sm">Reset</a></div>
                </form>
            </div>
            <div class="card-body">
            <?php if (count($completed)===0): ?>
                <div class="text-center text-muted py-3">No completed tasks for selected date</div>
            <?php endif; ?>
            <?php foreach($completed as $t): ?>
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <div class="w-100">
                        <div class="d-flex justify-content_between">
                            <div class="fw-semibold">#<?php echo (int)$t['id']; ?> - <?php echo htmlspecialchars($t['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
                            <span class="badge bg_success badge-pill"><?php echo htmlspecialchars((string)$t['rating_score'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="text-muted small">Created: <?php echo htmlspecialchars(format_dt($t['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> | Completed: <?php echo htmlspecialchars(format_dt($t['completed_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="mt-2">
                            <div class="text-muted small mb-1">Description</div>
                            <div class="p-2 bg-light rounded" style="white-space: pre-wrap;"><?php echo nl2br(htmlspecialchars($t['description'] ?? '', ENT_QUOTES, 'UTF-8')); ?></div>
                        </div>
                        <div class="mt-2">
                            <div class="text-muted small mb-1">Closing Note</div>
                            <div class="p-2 bg-light rounded" style="white-space: pre-wrap;"><?php echo nl2br(htmlspecialchars($t['closing_note'] ?? '', ENT_QUOTES, 'UTF-8')); ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div></div>
    <?php endif; ?>
</div>
<?php $active='tasks'; include __DIR__ . '/includes/bottom_nav.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function(){
  var t = document.querySelectorAll('[data-bs-toggle="tooltip"]');
  t.forEach(function(el){ new bootstrap.Tooltip(el); });
})();
</script>
</body>
</html>