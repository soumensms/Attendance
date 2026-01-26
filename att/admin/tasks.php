<?php
session_start();
require_once __DIR__ . '/../db.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit(); }
$role = strtolower(trim($_SESSION['role'] ?? ''));
$admin_ok = !empty($_SESSION['is_admin']) || in_array($role, ['admin','administrator','superadmin','super_admin','manager'], true);
if (!$admin_ok) { header('Location: dashboard.php'); exit(); }
$user_id = (int)($_SESSION['user_id'] ?? 0);
$tab = $_GET['tab'] ?? 'inbox';
$errors = [];
$messages = [];
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
$csrf_token = $_SESSION['csrf_token'];

function add_audit($conn, $task_id, $action, $actor_type, $actor_id, $notes = '') {
    $stmt = $conn->prepare("INSERT INTO task_audit_logs (task_id, action, actor_type, actor_id, notes, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("issss", $task_id, $action, $actor_type, $actor_id, $notes);
    $stmt->execute();
}

function upsert_rating($conn, $task_id) {
    $q = $conn->prepare("SELECT created_at, approved_at, completed_at FROM tasks WHERE id=?");
    $q->bind_param("i", $task_id);
    $q->execute();
    $r = $q->get_result()->fetch_assoc();
    if (empty($r['completed_at'])) return;
    $base = !empty($r['approved_at']) ? $r['approved_at'] : $r['created_at'];
    $time_sec = (int)((strtotime($r['completed_at']) - strtotime($base)));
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
    if (isset($_POST['admin_create'])) {
        $title = trim($_POST['title'] ?? '');
        $priority = trim($_POST['priority'] ?? 'Medium');
        $description = trim($_POST['description'] ?? '');
        $codes = $_POST['employee_codes'] ?? [];
        if ($title === '') { $errors[] = 'Title is required'; }
        if (!$errors) {
            $ins = $conn->prepare("INSERT INTO tasks (title, description, priority, status, created_by_admin_user, created_at, approved_at) VALUES (?, ?, ?, 'approved', ?, NOW(), NOW())");
            $ins->bind_param("sssi", $title, $description, $priority, $user_id);
            if ($ins->execute()) {
                $task_id = $ins->insert_id;
                add_audit($conn, $task_id, 'create', 'admin', (string)$user_id, '');
                if (!empty($codes)) {
                    foreach ($codes as $code) {
                        $stmt = $conn->prepare("INSERT INTO task_assignments (task_id, assigned_to_employee_code, assigned_by_admin_user, assigned_at, active) VALUES (?, ?, ?, NOW(), 1)");
                        $stmt->bind_param("isi", $task_id, $code, $user_id);
                        $stmt->execute();
                        add_audit($conn, $task_id, 'assign', 'admin', (string)$user_id, $code);
                    }
                    $u = $conn->prepare("UPDATE tasks SET status='assigned' WHERE id=?");
                    $u->bind_param("i", $task_id);
                    $u->execute();
                    $messages[] = 'Task created and assigned';
                } else {
                    $messages[] = 'Task created';
                }
                $tab = 'create';
            } else { $errors[] = 'Unable to create task'; }
        }
    }
    if (isset($_POST['assign_to_creator'])) {
        $task_id = (int)($_POST['task_id'] ?? 0);
        $code = trim($_POST['employee_code'] ?? '');
        $token = $_POST['csrf_token'] ?? '';
        if ($token !== ($_SESSION['csrf_token'] ?? '')) { $errors[] = 'Invalid CSRF token'; }
        elseif ($task_id > 0 && $code !== '') {
            $stmt = $conn->prepare("INSERT INTO task_assignments (task_id, assigned_to_employee_code, assigned_by_admin_user, assigned_at, active) VALUES (?, ?, ?, NOW(), 1)");
            $stmt->bind_param("isi", $task_id, $code, $user_id);
            if ($stmt->execute()) {
                $u = $conn->prepare("UPDATE tasks SET status='assigned' WHERE id=? AND status<>'completed'");
                $u->bind_param("i", $task_id);
                $u->execute();
                add_audit($conn, $task_id, 'assign', 'admin', (string)$user_id, $code);
                $messages[] = 'Assigned to creator';
            } else { $errors[] = 'Assign failed'; }
        } else { $errors[] = 'Missing creator information'; }
    } elseif (isset($_POST['approve'])) {
        $task_id = (int)($_POST['task_id'] ?? 0);
        $u = $conn->prepare("UPDATE tasks SET status='approved', approved_at=NOW() WHERE id=?");
        $u->bind_param("i", $task_id);
        if ($u->execute()) { add_audit($conn, $task_id, 'approve', 'admin', (string)$user_id, ''); $messages[]='Approved'; } else { $errors[]='Approve failed'; }
    }
    if (isset($_POST['decline'])) {
        $task_id = (int)($_POST['task_id'] ?? 0);
        $u = $conn->prepare("UPDATE tasks SET status='declined' WHERE id=?");
        $u->bind_param("i", $task_id);
        if ($u->execute()) { add_audit($conn, $task_id, 'decline', 'admin', (string)$user_id, ''); $messages[]='Declined'; } else { $errors[]='Decline failed'; }
    }
    if (isset($_POST['assign'])) {
        $task_id = (int)($_POST['task_id'] ?? 0);
        $codes = $_POST['employee_codes'] ?? [];
        $notes = trim($_POST['assignment_notes'] ?? '');
        $q = $conn->prepare("SELECT description FROM tasks WHERE id=?");
        $q->bind_param("i", $task_id);
        $q->execute();
        $current_desc = $q->get_result()->fetch_assoc()['description'] ?? '';
        $full_desc = $current_desc;
        if (!empty($notes)) {
            $full_desc .= ' / ' . $notes;
        }
        foreach ($codes as $code) {
            $stmt = $conn->prepare("INSERT INTO task_assignments (task_id, assigned_to_employee_code, assigned_by_admin_user, assigned_at, active) VALUES (?, ?, ?, NOW(), 1)");
            $stmt->bind_param("isi", $task_id, $code, $user_id);
            $stmt->execute();
            add_audit($conn, $task_id, 'assign', 'admin', (string)$user_id, $notes ?: $code);
        }
        if (!empty($codes)) {
            $u = $conn->prepare("UPDATE tasks SET status='assigned', description=? WHERE id=? AND status<>'completed'");
            $u->bind_param("si", $full_desc, $task_id);
            $u->execute();
            $messages[] = 'Assigned';
        }
    }
    if (isset($_POST['reassign'])) {
        $assignment_id = (int)($_POST['assignment_id'] ?? 0);
        $new_code = $_POST['new_employee_code'] ?? '';
        $q = $conn->prepare("SELECT task_id, assigned_to_employee_code FROM task_assignments WHERE id=? AND active=1");
        $q->bind_param("i", $assignment_id);
        $q->execute();
        $row = $q->get_result()->fetch_assoc();
        if ($row) {
            $upd = $conn->prepare("UPDATE task_assignments SET active=0, reassigned_at=NOW(), reassigned_from_employee_code=? WHERE id=?");
            $upd->bind_param("si", $row['assigned_to_employee_code'], $assignment_id);
            $upd->execute();
            $ins = $conn->prepare("INSERT INTO task_assignments (task_id, assigned_to_employee_code, assigned_by_admin_user, assigned_at, active) VALUES (?, ?, ?, NOW(), 1)");
            $ins->bind_param("isi", $row['task_id'], $new_code, $user_id);
            $ins->execute();
            add_audit($conn, (int)$row['task_id'], 'reassign', 'admin', (string)$user_id, $new_code);
            $messages[] = 'Reassigned';
        } else {
            $errors[] = 'Assignment not found';
        }
    }

}

$sort_inbox = $_GET['sort_inbox'] ?? 'created_desc';
$sort_assign = $_GET['sort_assign'] ?? 'created_desc';
$sort_reassign = $_GET['sort_reassign'] ?? 'assigned_desc';
$sort_ratings = $_GET['sort_ratings'] ?? 'completed_desc';
$map = [
  'created_asc' => 't.created_at ASC',
  'created_desc' => 't.created_at DESC',
  'assigned_asc' => 'a.assigned_at ASC',
  'assigned_desc' => 'a.assigned_at DESC',
  'completed_asc' => 't.completed_at ASC',
  'completed_desc' => 't.completed_at DESC'
];
$order_inbox = $map[$sort_inbox] ?? $map['created_desc'];
$order_assign = $map[$sort_assign] ?? $map['created_desc'];
$order_reassign = $map[$sort_reassign] ?? $map['assigned_desc'];
$order_ratings = $map[$sort_ratings] ?? $map['completed_desc'];

$inbox = $conn->query("SELECT t.id, t.title, t.description, t.priority, t.created_by_employee_code, t.created_at, CONCAT(e.first_name, ' ', e.last_name) AS creator_name FROM tasks t LEFT JOIN employees e ON e.employee_code = t.created_by_employee_code WHERE t.status='pending_approval' ORDER BY $order_inbox")->fetch_all(MYSQLI_ASSOC);
$to_assign_q = $conn->query("SELECT t.id, t.title, t.description, t.priority, t.created_by_employee_code, t.created_at, (SELECT notes FROM task_audit_logs WHERE task_id=t.id ORDER BY created_at DESC LIMIT 1) AS latest_notes FROM tasks t WHERE t.status='approved' ORDER BY $order_assign");
$to_assign = $to_assign_q ? $to_assign_q->fetch_all(MYSQLI_ASSOC) : [];
if (!$to_assign_q) { $errors[] = 'Failed to load Assign list: ' . $conn->error; }
$active_assignments = $conn->query("SELECT a.id AS assignment_id, t.id AS task_id, t.title, t.description, a.assigned_to_employee_code, a.assigned_at, t.created_at FROM task_assignments a INNER JOIN tasks t ON t.id=a.task_id WHERE a.active=1 AND t.status<>'completed' ORDER BY $order_reassign")->fetch_all(MYSQLI_ASSOC);
$ratings = $conn->query("SELECT t.id, t.title, t.description, t.closing_note, t.created_at, t.completed_at, t.created_by_employee_code, r.rating_score, r.time_to_completion_seconds, r.reassignment_count, (SELECT assigned_to_employee_code FROM task_assignments a WHERE a.task_id=t.id ORDER BY a.assigned_at DESC LIMIT 1) AS assigned_code, (SELECT assigned_at FROM task_assignments a WHERE a.task_id=t.id ORDER BY a.assigned_at DESC LIMIT 1) AS last_assigned_at FROM tasks t INNER JOIN task_ratings r ON r.task_id=t.id ORDER BY $order_ratings")->fetch_all(MYSQLI_ASSOC);
$employees = $conn->query("SELECT employee_code, first_name, last_name FROM employees WHERE (deleted IS NULL OR deleted=0) ORDER BY first_name, last_name")->fetch_all(MYSQLI_ASSOC);
$emp_map = [];
foreach($employees as $e){ $emp_map[$e['employee_code']] = trim(($e['first_name'] ?? '').' '.($e['last_name'] ?? '')); }
?>
<?php $page_title = 'Admin Tasks'; $active_page = 'tasks'; include __DIR__ . '/includes/header.php'; ?>
<style>
.section-card{border:0;border-radius:1rem;box-shadow:0 10px 24px rgba(0,0,0,.08)}
.section-card .card-body{padding:1rem}
</style>
<div class="container py-4">
    <h4 class="mb-3">Admin Tasks</h4>
    <?php foreach($errors as $e): ?><div class="alert alert-danger"><?php echo htmlspecialchars($e, ENT_QUOTES, 'UTF-8'); ?></div><?php endforeach; ?>
    <?php foreach($messages as $m): ?><div class="alert alert-success"><?php echo htmlspecialchars($m, ENT_QUOTES, 'UTF-8'); ?></div><?php endforeach; ?>
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item"><a class="nav-link <?php echo $tab==='inbox'?'active':''; ?>" href="?tab=inbox">Approvals(<?php echo count($inbox); ?>)</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $tab==='create'?'active':''; ?>" href="?tab=create">Create</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $tab==='assign'?'active':''; ?>" href="?tab=assign">Assign(<?php echo count($to_assign); ?>)</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $tab==='reassign'?'active':''; ?>" href="?tab=reassign">Reassign(<?php echo count($active_assignments); ?>)</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $tab==='ratings'?'active':''; ?>" href="?tab=ratings">Ratings(<?php echo count($ratings); ?>)</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $tab==='report'?'active':''; ?>" href="?tab=report">Report</a></li>
    </ul>

    <?php if ($tab==='inbox'): ?>
        <div class="card section-card"><div class="card-body">
            <form method="get" class="d-flex justify-content-end mb-2">
                <input type="hidden" name="tab" value="inbox">
                <select name="sort_inbox" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="created_desc" <?php echo $sort_inbox==='created_desc'?'selected':''; ?>>Created ↓</option>
                    <option value="created_asc" <?php echo $sort_inbox==='created_asc'?'selected':''; ?>>Created ↑</option>
                </select>
            </form>
            <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead><tr><th>ID</th><th>Created</th><th>Created By</th><th>Title</th><th>Description</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach($inbox as $t): ?>
                    <tr>
                        <td>#<?php echo (int)$t['id']; ?></td>
                        <td><?php echo htmlspecialchars(format_dt($t['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($t['creator_name'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($t['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo nl2br(htmlspecialchars($t['description'] ?? '—', ENT_QUOTES, 'UTF-8')); ?></td>

                        <td class="text-nowrap">
                            <form method="post" class="d-inline"><input type="hidden" name="task_id" value="<?php echo (int)$t['id']; ?>"><button class="btn btn-success btn-sm" name="approve">Approve</button></form>
                            <form method="post" class="d-inline"><input type="hidden" name="task_id" value="<?php echo (int)$t['id']; ?>"><button class="btn btn-danger btn-sm" name="decline">Decline</button></form>
                            <form method="post" class="assign-creator-form d-inline">
                                <input type="hidden" name="task_id" value="<?php echo (int)$t['id']; ?>">
                                <input type="hidden" name="employee_code" value="<?php echo htmlspecialchars($t['created_by_employee_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                <button class="btn btn-primary btn-sm" name="assign_to_creator" title="Assign to creator" <?php echo empty($t['created_by_employee_code']) ? 'disabled' : ''; ?>>Assign</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div></div>
    <?php elseif ($tab==='create'): ?>
        <div class="card section-card"><div class="card-body">
            <form method="post" class="row g-3">
                <input type="hidden" name="admin_create" value="1">
                <div class="col-12"><label class="form-label">Title</label><input type="text" name="title" class="form-control" required></div>
                <div class="col-sm-4"><label class="form-label">Priority</label>
                    <select name="priority" class="form-select"><option>High</option><option selected>Medium</option><option>Low</option></select>
                </div>
                <div class="col-sm-8"><label class="form-label">Assign to (optional)</label>
                    <select name="employee_codes[]" class="form-select" multiple>
                        <?php foreach($employees as $e): ?>
                            <option value="<?php echo htmlspecialchars($e['employee_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars(($e['first_name'] ?? '').' '.($e['last_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($e['employee_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12"><label class="form-label">Description</label><textarea name="description" rows="4" class="form-control"></textarea></div>
                <div class="col-12"><button class="btn btn-primary">Create</button></div>
            </form>
        </div></div>
    <?php elseif ($tab==='assign'): ?>
        <div class="card section-card"><div class="card-body">
            <form method="get" class="d-flex justify-content-end mb-2">
                <input type="hidden" name="tab" value="assign">
                <select name="sort_assign" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="created_desc" <?php echo $sort_assign==='created_desc'?'selected':''; ?>>Created ↓</option>
                    <option value="created_asc" <?php echo $sort_assign==='created_asc'?'selected':''; ?>>Created ↑</option>
                </select>
            </form>
            <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead><tr><th>ID</th><th>Created</th><th>Created By</th><th>Title</th><th>Description</th><th>Assignment Notes</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach($to_assign as $t): ?>
                <form method="post">
                <input type="hidden" name="task_id" value="<?php echo (int)$t['id']; ?>">
                    <tr>
                        <td>#<?php echo (int)$t['id']; ?></td>
                        <td><?php echo htmlspecialchars(format_dt($t['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php $cb = $emp_map[$t['created_by_employee_code'] ?? ''] ?? '—'; echo htmlspecialchars($cb, ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($t['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo nl2br(htmlspecialchars($t['description'] ?? '—', ENT_QUOTES, 'UTF-8')); ?></td>
                        <td><textarea name="assignment_notes" rows="2" class="form-control" placeholder="Add notes for this assignment..."><?php echo htmlspecialchars($t['latest_notes'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></td>
                        <td>
                                    <select name="employee_codes[]" class="form-select" multiple required>
                                        <?php foreach($employees as $e): ?>
                                            <option value="<?php echo htmlspecialchars($e['employee_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php echo htmlspecialchars(($e['first_name'] ?? '').' '.($e['last_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($e['employee_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                            <button class="btn btn-primary mt-2" name="assign">Assign</button>
                        </td>
                    </tr>
                </form>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div></div>
    <?php elseif ($tab==='reassign'): ?>
        <div class="card section-card"><div class="card-body">
            <form method="get" class="d-flex justify-content-end mb-2">
                <input type="hidden" name="tab" value="reassign">
                <select name="sort_reassign" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="assigned_desc" <?php echo $sort_reassign==='assigned_desc'?'selected':''; ?>>Assigned ↓</option>
                    <option value="assigned_asc" <?php echo $sort_reassign==='assigned_asc'?'selected':''; ?>>Assigned ↑</option>
                </select>
            </form>
            <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead><tr><th>ID</th><th>Created</th><th>Assigned To</th><th>Assigned Date</th><th>Title</th><th>Description</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach($active_assignments as $a): ?>
                    <tr>
                        <td>#<?php echo (int)$a['task_id']; ?></td>
                        <td><?php echo htmlspecialchars(format_dt($a['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php $nm = $emp_map[$a['assigned_to_employee_code'] ?? ''] ?? ($a['assigned_to_employee_code'] ?? '—'); echo htmlspecialchars($nm, ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars(format_dt($a['assigned_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($a['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo nl2br(htmlspecialchars($a['description'] ?? '—', ENT_QUOTES, 'UTF-8')); ?></td>
                        <td>
                            <form method="post" class="row g-2 align-items-end">
                                <input type="hidden" name="assignment_id" value="<?php echo (int)$a['assignment_id']; ?>">
                                <div class="col-sm-8">
                                    <select name="new_employee_code" class="form-select" required>
                                        <?php foreach($employees as $e): ?>
                                            <option value="<?php echo htmlspecialchars($e['employee_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php echo htmlspecialchars(($e['first_name'] ?? '').' '.($e['last_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($e['employee_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-sm-4"><button class="btn btn-warning w-100" name="reassign">Reassign</button></div>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div></div>
    <?php elseif ($tab==='ratings'): ?>
        <div class="card section-card"><div class="card-body">
            <form method="get" class="d-flex justify-content-end mb-2">
                <input type="hidden" name="tab" value="ratings">
                <select name="sort_ratings" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="completed_desc" <?php echo $sort_ratings==='completed_desc'?'selected':''; ?>>Completed ↓</option>
                    <option value="completed_asc" <?php echo $sort_ratings==='completed_asc'?'selected':''; ?>>Completed ↑</option>
                </select>
            </form>
            <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead><tr><th>ID</th><th>Created</th><th>Completed</th><th>Assigned To</th><th>Assigned Date</th><th>Created By</th><th>Title</th><th>Description</th><th>Closing Note</th><th>Rating</th></tr></thead>
                <tbody>
                <?php foreach($ratings as $r): ?>
                    <tr>
                        <td>#<?php echo (int)$r['id']; ?></td>
                        <td><?php echo htmlspecialchars(format_dt($r['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars(format_dt($r['completed_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php $nm = $emp_map[$r['assigned_code'] ?? ''] ?? ($r['assigned_code'] ?? '—'); echo htmlspecialchars($nm, ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars(format_dt($r['last_assigned_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php $cb = $emp_map[$r['created_by_employee_code'] ?? ''] ?? '—'; echo htmlspecialchars($cb, ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($r['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo nl2br(htmlspecialchars($r['description'] ?? '—', ENT_QUOTES, 'UTF-8')); ?></td>
                        <td><?php echo nl2br(htmlspecialchars($r['closing_note'] ?? '—', ENT_QUOTES, 'UTF-8')); ?></td>
                        <td><span class="badge bg-success"><?php echo htmlspecialchars((string)$r['rating_score'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td>—</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div></div>
    <?php elseif ($tab==='report'): ?>
        <div class="card section-card"><div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <div class="card"><div class="card-header">By Status</div><div class="card-body">
                        <?php $rs = $conn->query("SELECT status, COUNT(*) AS cnt FROM tasks GROUP BY status"); $by_status = $rs ? $rs->fetch_all(MYSQLI_ASSOC) : []; ?>
                        <table class="table table-sm"><thead><tr><th>Status</th><th>Count</th></tr></thead><tbody>
                        <?php foreach($by_status as $s): ?><tr><td><?php echo htmlspecialchars($s['status'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo (int)($s['cnt'] ?? 0); ?></td></tr><?php endforeach; ?>
                        </tbody></table>
                    </div></div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="card"><div class="card-header">Average Completion Time</div><div class="card-body">
                        <?php $rt = $conn->query("SELECT AVG(TIMESTAMPDIFF(SECOND, COALESCE(approved_at, created_at), completed_at)) AS avg_sec FROM tasks WHERE completed_at IS NOT NULL"); $avg = $rt ? ($rt->fetch_assoc()['avg_sec'] ?? 0) : 0; ?>
                        <div class="h6"><?php echo number_format((float)$avg, 0); ?> seconds</div>
                    </div></div>
                </div>
                <div class="col-12">
                    <div class="card"><div class="card-header">Top Assigned Employees</div><div class="card-body">
                        <?php $ta = $conn->query("SELECT assigned_to_employee_code AS code, COUNT(*) AS cnt FROM task_assignments GROUP BY assigned_to_employee_code ORDER BY cnt DESC LIMIT 10"); $top = $ta ? $ta->fetch_all(MYSQLI_ASSOC) : []; ?>
                        <table class="table table-sm"><thead><tr><th>Employee</th><th>Assignments</th></tr></thead><tbody>
                        <?php foreach($top as $row): $nm = $emp_map[$row['code'] ?? ''] ?? ($row['code'] ?? '—'); ?><tr><td><?php echo htmlspecialchars($nm, ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo (int)($row['cnt'] ?? 0); ?></td></tr><?php endforeach; ?>
                        </tbody></table>
                    </div></div>
                </div>
            </div>
        </div></div>
    <?php endif; ?>
</div>
<script>
  document.querySelectorAll('.assign-creator-form').forEach(function(f){
    f.addEventListener('submit', function(){
      var btn = f.querySelector('button[name="assign_to_creator"]');
      if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Assigning...'; }
    });
  });
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>