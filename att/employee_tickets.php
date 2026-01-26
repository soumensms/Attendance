<?php
session_start();

// Integrate attendance auth and DB connections
require_once '../../att/includes/auth.php';
require_once '../db_connection.php';

// Broadband (tickets) DB connection
$broadband_conn = connectToBroadbandDB();

// Ensure employee is authenticated via attendance auth
if (!isset($_SESSION['employee_code'])) {
    header("Location: ../../att/login.php");
    exit();
}

$employee_code = $_SESSION['employee_code'];
$employee_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : '';

// Get employee photo from attendance DB (fallback)
$employee_photo = 'profile.jpg';
$photo_sql = "SELECT photo FROM employees WHERE employee_code = ?";
$photo_stmt = $conn->prepare($photo_sql);
if ($photo_stmt) {
    $photo_stmt->bind_param("s", $employee_code);
    $photo_stmt->execute();
    $photo_result = $photo_stmt->get_result();
    if ($photo_result && $photo_result->num_rows > 0) {
        $photo_row = $photo_result->fetch_assoc();
        if (!empty($photo_row['photo'])) {
            $employee_photo = $photo_row['photo'];
        }
    }
    $photo_stmt->close();
}

// Check today's punch status
$status_sql = "SELECT punch_in_time, punch_out_time FROM attendance WHERE employee_code = ? AND DATE(punch_in_time) = CURDATE() ORDER BY punch_in_time DESC LIMIT 1";
$status_stmt = $conn->prepare($status_sql);
$has_punched_today = false;
$has_punched_out_today = false;
$is_punched_in = false;
if ($status_stmt) {
    $status_stmt->bind_param("s", $employee_code);
    $status_stmt->execute();
    $status_result = $status_stmt->get_result();
    if ($status_result && $status_result->num_rows > 0) {
        $row = $status_result->fetch_assoc();
        $has_punched_today = true;
        $has_punched_out_today = !is_null($row['punch_out_time']);
        $is_punched_in = is_null($row['punch_out_time']);
    }
    $status_stmt->close();
}


$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

$sql = "SELECT t.ticket_no, t.cust_id, c.cust_name, c.cust_mobile, c.cust_address, c.cust_pin, c.cust_area, t.ticket_date, t.ticket_status, t.assigned_at, t.priority, t.admin_notes, t.status_notes, t.ticket_category, t.ticket_reason, t.ticket_image, t.ticket_attend_image
        FROM ticket t JOIN customer c ON t.cust_id = c.cust_id WHERE t.assigned_to=? AND t.ticket_status != 'closed'";

$param_types = "i";
$params = [$_SESSION['employee_id'] ?? 0];

if (!empty($status_filter) && $status_filter !== 'all') {
    $sql .= " AND t.ticket_status = ?";
    $param_types .= "s";
    $params[] = $status_filter;
}

$stmt = $broadband_conn->prepare($sql);
if ($stmt === false) {
    error_log("MySQL prepare error: " . $broadband_conn->error);
    die("Error preparing statement: " . $broadband_conn->error);
}

$stmt->bind_param($param_types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../../att/includes/common_head.php'; ?>
    <title>Employee Tickets - <?= htmlspecialchars($employee_name) ?></title>
    <style>
        /* Minimal helpers to align with existing theme (Bootstrap-based) */
        :root{--ticket-card-radius:10px}
        body{background:#f5f7fa}
        .ticket-card{border-radius:var(--ticket-card-radius);box-shadow:0 2px 8px rgba(0,0,0,0.04);border:1px solid #e9edf2}
        .ticket-title{font-weight:600;color:var(--ios-primary);font-size:1rem}
        .ticket-meta{color:var(--ios-text-secondary);font-size:0.9rem}
        .status-badge{font-size:0.75rem;padding:4px 8px;border-radius:999px;font-weight:600}
        .status-open{background:#fff6e8;color:#b45309}
        .status-in_progress{background:#eef2ff;color:#3730a3}
        .status-closed{background:#ecfeff;color:#065f46}
        .ticket-notes{background:#fff;padding:8px;border-radius:8px;border:1px solid #eef2f6}
        .thumbs img{width:48px;height:48px;object-fit:cover;border-radius:6px;border:1px solid #eef2f6}
        .pill{font-size:.9rem}
        .bottom-nav{display:block !important}
        .modal{display:none;position:fixed;z-index:1300;left:0;top:0;width:100%;height:100%;background:rgba(0,0,0,0.85);align-items:center;justify-content:center}
        .modal img{max-width:92%;max-height:86%;border-radius:8px}
        .modal .close{position:absolute;top:14px;right:18px;color:#fff;font-size:28px;cursor:pointer}
    </style>
    <script>
        // ensure bottom nav visible and minimal DOM-ready handlers
        document.addEventListener('DOMContentLoaded', function(){
            var nav = document.querySelector('nav.bottom-nav');
            if(nav){nav.style.display='flex';nav.style.position='fixed';nav.style.left='0';nav.style.right='0';nav.style.bottom='0';nav.style.zIndex='1100'}
        });
    </script>
</head>
<body>
    <div class="container py-3">
        <div class="d-flex align-items-center mb-3">
            <img src="../uploads/<?php echo htmlspecialchars($employee_photo); ?>" alt="Profile" class="rounded me-3" style="width:64px;height:64px;object-fit:cover;border:1px solid #eef2f6">
            <div>
                <h4 class="mb-0">Your Assigned Tickets</h4>
                <div class="text-muted small"><?php echo htmlspecialchars($employee_name); ?> • <?php echo htmlspecialchars($_SESSION['employee_code']); ?></div>
            </div>
            <div class="ms-auto text-end">
                <?php if ($is_punched_in): ?>
                    <div class="small">Status: <span class="text-success fw-bold">Punched In</span></div>
                <?php elseif ($has_punched_today): ?>
                    <div class="small">Status: <span class="text-muted fw-bold">Punched Out</span></div>
                <?php else: ?>
                    <div class="small">Status: <span class="text-muted fw-bold">Not Punched</span></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="mb-3">
            <a href="employee_tickets.php?status=all" class="btn btn-sm btn-outline-secondary pill me-1" data-status="all">All</a>
            <a href="employee_tickets.php?status=open" class="btn btn-sm btn-outline-primary pill me-1" data-status="open">Open</a>
            <a href="employee_tickets.php?status=in_progress" class="btn btn-sm btn-outline-primary pill me-1" data-status="in_progress">In Progress</a>
            <a href="employee_tickets.php?status=closed" class="btn btn-sm btn-outline-secondary pill" data-status="closed">Closed</a>
        </div>

        <div class="row g-3">
            <?php while ($row = $result->fetch_assoc()):
                $tno = htmlspecialchars($row['ticket_no']);
                $cust = htmlspecialchars($row['cust_name']);
                $cmobile = htmlspecialchars($row['cust_mobile']);
                $caddr = htmlspecialchars($row['cust_address']);
                $carea = htmlspecialchars($row['cust_area']);
                $cdate = htmlspecialchars($row['ticket_date']);
                $tstatus = htmlspecialchars($row['ticket_status']);
                $priority = htmlspecialchars($row['priority']);
                $admin_notes = htmlspecialchars($row['admin_notes']);
                $status_notes = htmlspecialchars($row['status_notes']);
                $tcat = htmlspecialchars($row['ticket_category']);
                $treason = htmlspecialchars($row['ticket_reason']);
                $attend_img = !empty($row['ticket_attend_image']) ? '../uploads/'.htmlspecialchars($row['ticket_attend_image']) : '';
                $cust_img = !empty($row['ticket_image']) ? '../uploads/tickets/'.htmlspecialchars($row['ticket_image']) : '';
            ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card ticket-card" data-status="<?php echo strtolower(str_replace(' ', '_', $row['ticket_status'])); ?>">
                    <div class="card-body p-3">
                        <div class="d-flex w-100">
                            <div>
                                <div class="ticket-title"><?php echo $tno; ?></div>
                                <div class="ticket-meta"><?php echo $cust; ?> • <?php echo $cmobile; ?></div>
                            </div>
                            <div class="ms-auto text-end">
                                <div>
                                    <span class="status-badge status-<?php echo strtolower(str_replace(' ', '_', $row['ticket_status'])); ?> small"><?php echo $tstatus; ?></span>
                                </div>
                                <div class="mt-2"><span class="badge bg-light text-muted">Priority: <?php echo $priority; ?></span></div>
                            </div>
                        </div>

                        <hr class="my-2">

                        <div class="small text-muted">Address</div>
                        <div class="mb-2"><?php echo $caddr; ?><?php echo $carea ? ', '.$carea : ''; ?></div>
                        <div class="small text-muted">Date: <?php echo $cdate; ?></div>

                        <?php if ($admin_notes || $status_notes): ?>
                        <div class="ticket-notes mt-2">
                            <?php if ($admin_notes): ?><div><strong>Admin:</strong> <?php echo $admin_notes; ?></div><?php endif; ?>
                            <?php if ($status_notes): ?><div class="mt-1"><strong>Status:</strong> <?php echo $status_notes; ?></div><?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <div class="d-flex align-items-center justify-content-between mt-3">
                            <div class="d-flex gap-2 thumbs">
                                <?php if ($attend_img): ?>
                                    <a href="<?php echo $attend_img; ?>" class="image-link" title="Attended image"><img src="<?php echo $attend_img; ?>" alt="attended"></a>
                                <?php endif; ?>
                                <?php if ($cust_img): ?>
                                    <a href="<?php echo $cust_img; ?>" class="image-link" title="Customer image"><img src="<?php echo $cust_img; ?>" alt="customer"></a>
                                <?php endif; ?>
                            </div>

                            <div>
                                <a class="btn btn-sm btn-outline-primary me-2" href="tel:<?php echo htmlspecialchars($row['cust_mobile']); ?>">Call</a>
                                <a class="btn btn-sm btn-primary" href="process_ticket.php?ticket_no=<?php echo $tno; ?>">Process</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

    </div>

    <?php $active = 'tickets'; include '../../att/includes/bottom_nav.php'; ?>

    <!-- Image Modal -->
    <div id="imageModal" class="modal" role="dialog" aria-hidden="true">
        <span class="close" aria-label="Close">&times;</span>
        <img id="modalImage" src="" alt="Preview">
    </div>

    <script>
        // activate filter pill based on query
        (function(){
            const url = new URL(window.location.href);
            const status = url.searchParams.get('status') || 'all';
            document.querySelectorAll('.pill').forEach(p=>{ if(p.dataset.status===status) p.classList.add('active'); });

            // image modal
            const modal = document.getElementById('imageModal');
            const modalImage = document.getElementById('modalImage');
            const close = modal.querySelector('.close');
            document.querySelectorAll('.image-link').forEach(a=>{
                a.addEventListener('click', function(e){
                    e.preventDefault(); modalImage.src = this.href; modal.style.display='flex'; modal.setAttribute('aria-hidden','false');
                });
            });
            close.addEventListener('click', ()=>{ modal.style.display='none'; modal.setAttribute('aria-hidden','true'); modalImage.src=''; });
            modal.addEventListener('click', (e)=>{ if(e.target===modal) { modal.style.display='none'; modal.setAttribute('aria-hidden','true'); modalImage.src=''; } });
            document.addEventListener('keydown', (e)=>{ if(e.key==='Escape'){ modal.style.display='none'; modal.setAttribute('aria-hidden','true'); modalImage.src=''; } });
        })();
    </script>
</body>
</html>
