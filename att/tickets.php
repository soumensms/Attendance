<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'includes/auth.php';

$employee_code = $_SESSION['employee_code'];
$employee_name = $_SESSION['full_name'];

// Get employee photo from database (reused logic for consistency)
$photo_sql = "SELECT photo FROM employees WHERE employee_code = ?";
$photo_stmt = $conn->prepare($photo_sql);
$photo_stmt->bind_param("s", $employee_code);
$photo_stmt->execute();
$photo_result = $photo_stmt->get_result();
$employee_photo = 'profile.jpg'; // default

if ($photo_result->num_rows > 0) {
    $photo_row = $photo_result->fetch_assoc();
    if (!empty($photo_row['photo'])) {
        $employee_photo = $photo_row['photo'];
    }
}
$photo_stmt->close();

// Check punch status for "On Duty" indicator
$status_sql = "SELECT punch_in_time, punch_out_time 
               FROM attendance 
               WHERE employee_code = ? 
               AND DATE(punch_in_time) = CURDATE()
               ORDER BY punch_in_time DESC 
               LIMIT 1";
$status_stmt = $conn->prepare($status_sql);
$status_stmt->bind_param("s", $employee_code);
$status_stmt->execute();
$status_result = $status_stmt->get_result();

$is_punched_in = false;
if ($status_result->num_rows > 0) {
    $row = $status_result->fetch_assoc();
    $is_punched_in = is_null($row['punch_out_time']);
}

// Get attendance data for cross-referencing (simple version for current month)
function getAttendanceForMonth($conn, $employee_code) {
    $current_month = date('m');
    $current_year = date('Y');
    $sql = "SELECT DATE(punch_in_time) as date FROM attendance 
            WHERE employee_code = ? AND MONTH(punch_in_time) = ? AND YEAR(punch_in_time) = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sii", $employee_code, $current_month, $current_year);
    $stmt->execute();
    $result = $stmt->get_result();
    $attendance = [];
    while ($row = $result->fetch_assoc()) {
        $attendance[$row['date']] = true;
    }
    return $attendance;
}
$attendance_data = getAttendanceForMonth($conn, $employee_code);

// --- Ticket System Logic ---
$tickets = [];

// Include CRM db connection file to access broadband DB
$crm_db_path = __DIR__ . '/../crm/db_connection.php';
if (file_exists($crm_db_path)) {
    require_once $crm_db_path;
    $broadband_conn = connectToBroadbandDB();
} else {
    // Fallback for local testing if file structure differs, or graceful failure
    $broadband_conn = new mysqli("localhost", "root", "", "u200522966_broadband");
}

if (!$broadband_conn->connect_error) {
    // Ensure we have employee_id
    if (!isset($_SESSION['employee_id'])) {
         $eid_sql = "SELECT employee_id FROM employees WHERE employee_code = ?";
         $eid_stmt = $conn->prepare($eid_sql);
         $eid_stmt->bind_param("s", $employee_code);
         $eid_stmt->execute();
         $eid_res = $eid_stmt->get_result();
         if ($row = $eid_res->fetch_assoc()) {
             $_SESSION['employee_id'] = $row['employee_id'];
         }
    }
    
    if (isset($_SESSION['employee_id'])) {
        $emp_id = $_SESSION['employee_id'];
        $ticket_status_filter = isset($_GET['ticket_status']) ? $_GET['ticket_status'] : 'open';
        
        $t_sql = "SELECT t.*, c.cust_name, c.cust_mobile, c.cust_address 
                  FROM ticket t 
                  JOIN customer c ON t.cust_id = c.cust_id 
                  WHERE t.assigned_to = ?";
                  
        if ($ticket_status_filter === 'open') {
            $t_sql .= " AND t.ticket_status != 'closed'";
        } elseif ($ticket_status_filter !== 'all') {
            $t_sql .= " AND t.ticket_status = '" . $broadband_conn->real_escape_string($ticket_status_filter) . "'";
        }
        
        $t_sql .= " ORDER BY t.priority DESC, t.ticket_date DESC";
        
        $t_stmt = $broadband_conn->prepare($t_sql);
        $t_stmt->bind_param("i", $emp_id);
        $t_stmt->execute();
        $t_result = $t_stmt->get_result();
        while ($t_row = $t_result->fetch_assoc()) {
            $tickets[] = $t_row;
        }
        $t_stmt->close();
    }
    $broadband_conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'includes/common_head.php'; ?>
    <title>My Tickets - <?= htmlspecialchars($employee_name) ?></title>
    <style>
         :root {
            --ios-background: #f5f5f7;
            --ios-card: rgba(255, 255, 255, 0.7);
            --ios-primary: #007AFF;
            --ios-success: #34C759;
            --ios-danger: #FF3B30;
            --ios-warning: #FF9500;
            --ios-text: #1d1d1f;
            --ios-text-secondary: #86868b;
            --ios-border: rgba(255, 255, 255, 0.4);
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'SF Pro Text', 'SF Pro Icons', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background: linear-gradient(135deg, var(--ios-background), #ffffff);
            color: var(--ios-text);
            min-height: 100vh;
            padding-bottom: 100px;
        }

        .compact-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 24px 36px rgba(0, 0, 0, 0.14), 0 10px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 15px;
            overflow: hidden;
            background: var(--ios-card);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
        }

        .compact-card .card-header {
            background: rgba(255, 255, 255, 0.8);
            border-bottom: 1px solid #ecf0f1;
            font-weight: 600;
            color: var(--secondary-color);
            padding: 12px 15px;
        }

        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            padding: 5px 0;
        }

        .nav-item {
            padding: 8px 16px;
            text-align: center;
            color: var(--ios-text-secondary);
            text-decoration: none;
            border-radius: 20px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .nav-item.active {
            color:#007AFF;
            background: rgba(0, 122, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 10px 18px rgba(0, 0, 0, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.4);
        }

        .nav-icon {
            font-size: 1.4rem;
            display: block;
            margin-bottom: 4px;
            transition: transform 0.2s ease;
        }

        .nav-item:active .nav-icon {
            transform: scale(0.9);
        }

        .nav-label {
            font-size: 0.75rem;
            font-weight: 500;
            letter-spacing: -0.01em;
        }
    </style>
</head>
<body>
    <div class="container py-3">
        <h4 class="mb-4">My Tickets</h4>

        <!-- Integrated Tickets Section -->
        <div class="card compact-card mb-4" id="tickets-section">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Assigned Tickets</span>
                <span class="badge <?= $is_punched_in ? 'bg-success' : 'bg-secondary' ?>">
                    <?= $is_punched_in ? 'On Duty' : 'Off Duty' ?>
                </span>
            </div>
            <div class="card-body p-0">
                <div class="d-flex justify-content-around border-bottom p-2 bg-light">
                    <a href="?ticket_status=open" class="text-decoration-none <?= (!isset($_GET['ticket_status']) || $_GET['ticket_status'] == 'open') ? 'fw-bold text-primary' : 'text-muted' ?>">Open</a>
                    <a href="?ticket_status=in_progress" class="text-decoration-none <?= (isset($_GET['ticket_status']) && $_GET['ticket_status'] == 'in_progress') ? 'fw-bold text-primary' : 'text-muted' ?>">In Progress</a>
                    <a href="?ticket_status=closed" class="text-decoration-none <?= (isset($_GET['ticket_status']) && $_GET['ticket_status'] == 'closed') ? 'fw-bold text-primary' : 'text-muted' ?>">Closed</a>
                    <a href="?ticket_status=all" class="text-decoration-none <?= (isset($_GET['ticket_status']) && $_GET['ticket_status'] == 'all') ? 'fw-bold text-primary' : 'text-muted' ?>">All</a>
                </div>
                
                <?php if (empty($tickets)): ?>
                    <div class="p-3 text-center text-muted">No tickets found.</div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($tickets as $ticket): 
                            $p_val = strtolower($ticket['priority']);
                            switch ($p_val) {
                                case 'high': $p_color = 'danger'; break;
                                case 'medium': $p_color = 'warning'; break;
                                case 'low': $p_color = 'success'; break;
                                default: $p_color = 'secondary';
                            }
                            
                            $t_date = date('Y-m-d', strtotime($ticket['ticket_date']));
                            // Check attendance for the ticket date
                            $att_status = isset($attendance_data[$t_date]) ? 'Present' : 'Absent/Unknown';
                        ?>
                        <div class="list-group-item">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">#<?= htmlspecialchars($ticket['ticket_no']) ?> - <?= htmlspecialchars($ticket['cust_name']) ?></h6>
                                <span class="badge bg-<?= $p_color ?>"><?= ucfirst($ticket['priority']) ?></span>
                            </div>
                            <p class="mb-1 small text-truncate"><?= htmlspecialchars($ticket['ticket_reason']) ?></p>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <small class="text-muted"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($ticket['cust_address']) ?></small>
                                <a href="../crm/employee/process_ticket.php?ticket_no=<?= $ticket['ticket_no'] ?>&source=att" class="btn btn-sm btn-outline-primary">Process</a>
                            </div>
                            <div class="mt-1 d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-light text-dark border"><?= htmlspecialchars($ticket['ticket_status']) ?></span>
                                    <small class="text-muted ms-1" style="font-size: 0.75em;">
                                        <?= date('d M', strtotime($ticket['assigned_at'])) ?>
                                    </small>
                                </div>
                                <small class="text-muted" style="font-size: 0.7em;" title="Attendance on ticket date">
                                    <i class="bi bi-calendar-check"></i> <?= $att_status ?>
                                </small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <?php $active = 'tickets'; include 'includes/bottom_nav.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>