<?php
require_once 'includes/auth.php';

$employee_code = $_SESSION['employee_code'];
$employee_name = $_SESSION['full_name'];
$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leave_type = $_POST['leave_type'] ?? '';
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $reason = $_POST['reason'] ?? '';

    // Validate input
    if ($leave_type && $start_date && $end_date && $reason) {
        // Fetch employee_id using employee_code
        $emp_stmt = $conn->prepare("SELECT employee_id FROM employees WHERE employee_code = ?");
        $emp_stmt->bind_param("s", $employee_code);
        $emp_stmt->execute();
        $emp_stmt->bind_result($employee_id);
        $emp_stmt->fetch();
        $emp_stmt->close();

        if (!$employee_id) {
            $error = "Employee not found.";
        } else {
            // Calculate duration
            $start = new DateTime($start_date);
            $end = new DateTime($end_date);
            $duration = $start->diff($end)->days + 1;

            // Check if leave balance is sufficient
            $valid_leave_types = ['CL', 'SL', 'PL', 'ML', 'PAL', 'BL', 'CO', 'MRL', 'HL'];

            if (in_array($leave_type, $valid_leave_types)) {
                // Get current financial year
                $month = (int)date('m', strtotime($start_date));
                $year = (int)date('Y', strtotime($start_date));

                if ($month >= 4) {
                    $fy_start = date('Y-04-01', strtotime($start_date));
                    $fy_end = date('Y-03-31', strtotime('+1 year', strtotime($fy_start)));
                } else {
                    $fy_start = date('Y-04-01', strtotime('-1 year', strtotime($start_date)));
                    $fy_end = date('Y-03-31', strtotime($start_date));
                }

                // Check leave balance
                $bal_sql = "SELECT * FROM employee_leave_balances 
                           WHERE employee_code = ? 
                           AND financial_year_start <= ? 
                           AND financial_year_end >= ?";
                $bal_stmt = $conn->prepare($bal_sql);
                $bal_stmt->bind_param("sss", $employee_code, $start_date, $end_date);
                $bal_stmt->execute();
                $bal_result = $bal_stmt->get_result();

                if ($bal_result->num_rows === 0) {
                    // Create a new balance record
                    $insert_sql = "INSERT INTO employee_leave_balances 
                                  (employee_code, CL, SL, PL, ML, PAL, BL, CO, MRL, HL, financial_year_start, financial_year_end) 
                                  VALUES (?, 0, 0, 0, 0, 0, 0, 0, 0, 0, ?, ?)";
                    $insert_stmt = $conn->prepare($insert_sql);
                    $insert_stmt->bind_param("sss", $employee_code, $fy_start, $fy_end);
                    $insert_stmt->execute();

                    // Get the newly created balance record
                    $bal_stmt->execute();
                    $bal_result = $bal_stmt->get_result();
                }

                $balance_row = $bal_result->fetch_assoc();
                $current_balance = $balance_row[$leave_type];

                if ($current_balance < $duration) {
                    $error = "Insufficient $leave_type balance. Available: $current_balance, Required: $duration";
                } else {
                    // Insert leave application
                    $sql = "INSERT INTO leave_applications (employee_id, employee_code, leave_type, start_date, end_date, reason, status)
                            VALUES (?, ?, ?, ?, ?, ?, 'pending')";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("isssss", $employee_id, $employee_code, $leave_type, $start_date, $end_date, $reason);

                    if ($stmt->execute()) {
                        $success = "Leave application submitted successfully.";
                        // Reset form fields
                        $_POST = array();
                    } else {
                        $error = "Failed to submit application: " . $stmt->error;
                    }
                    $stmt->close();
                }
            } else {
                // Insert leave application without balance check for non-standard leave types
                $sql = "INSERT INTO leave_applications (employee_id, employee_code, leave_type, start_date, end_date, reason, status)
                        VALUES (?, ?, ?, ?, ?, ?, 'pending')";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("isssss", $employee_id, $employee_code, $leave_type, $start_date, $end_date, $reason);

                if ($stmt->execute()) {
                    $success = "Leave application submitted successfully.";
                    // Reset form fields
                    $_POST = array();
                } else {
                    $error = "Failed to submit application: " . $stmt->error;
                }
                $stmt->close();
            }
        }
    } else {
        $error = "Please fill in all fields.";
    }
}

// Get leave applications for this employee
$leave_applications = [];
$stmt = $conn->prepare("SELECT * FROM leave_applications WHERE employee_code = ? ORDER BY start_date DESC");
$stmt->bind_param("s", $employee_code);
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    $leave_applications = $result->fetch_all(MYSQLI_ASSOC);
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php include 'includes/common_head.php'; ?>
    <title>Leaves - <?= htmlspecialchars($employee_name) ?></title>
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --success-color: #2ecc71;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
            --info-color: #1abc9c;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            padding-bottom: 60px;
            color: #333;
        }

        .compact-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 15px;
            overflow: hidden;
        }

        .compact-card .card-header {
            background: white;
            border-bottom: 1px solid #ecf0f1;
            font-weight: 600;
            color: var(--secondary-color);
            padding: 12px 15px;
        }

        .compact-card .card-body {
            padding: 15px;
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
            color: var(--ios-primary);
            background: rgba(0, 122, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .nav-icon {
            font-size: 1.4rem;
            display: block;
            margin-bottom: 4px;
            transition: transform 0.2s ease;
        }

       
        .nav-item.active {
            color:#007AFF;
            background: rgba(0, 122, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .nav-label {
            font-size: 0.75rem;
            font-weight: 500;
            letter-spacing: -0.01em;
        }

        .leave-type-badge {
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 4px;
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
        }

        .status-badge {
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 4px;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-approved {
            background-color: #d4edda;
            color: #155724;
        }

        .status-rejected {
            background-color: #f8d7da;
            color: #721c24;
        }

        .leave-item {
            border-left: 4px solid;
            padding-left: 10px;
            margin-bottom: 10px;
        }

        .leave-item-pending {
            border-left-color: #ffc107;
        }

        .leave-item-approved {
            border-left-color: #28a745;
        }

        .leave-item-rejected {
            border-left-color: #dc3545;
        }
    </style>
</head>

<body>
    <div class="container py-3">
        <?php if ($success): ?>
            <div class="alert alert-success mb-4"><?= $success ?></div>
        <?php elseif ($error): ?>
            <div class="alert alert-danger mb-4"><?= $error ?></div>
        <?php endif; ?>

        <div class="card compact-card mb-4">
            <div class="card-header">
                Leave Application Form
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="leave_type" class="form-label">Leave Type</label>
                        <select name="leave_type" id="leave_type" class="form-select" required>
                            <option value="">-- Select Leave Type --</option>
                            <option value="CL" <?= isset($_POST['leave_type']) && $_POST['leave_type'] === 'CL' ? 'selected' : '' ?>>Casual Leave (CL)</option>
                            <option value="SL" <?= isset($_POST['leave_type']) && $_POST['leave_type'] === 'SL' ? 'selected' : '' ?>>Sick Leave (SL)</option>
                            <option value="PL" <?= isset($_POST['leave_type']) && $_POST['leave_type'] === 'PL' ? 'selected' : '' ?>>Privilege Leave (PL)</option>
                            <option value="ML" <?= isset($_POST['leave_type']) && $_POST['leave_type'] === 'ML' ? 'selected' : '' ?>>Maternity Leave (ML)</option>
                            <option value="PAL" <?= isset($_POST['leave_type']) && $_POST['leave_type'] === 'PAL' ? 'selected' : '' ?>>Paternity Leave (PAL)</option>
                            <option value="BL" <?= isset($_POST['leave_type']) && $_POST['leave_type'] === 'BL' ? 'selected' : '' ?>>Bereavement Leave (BL)</option>
                            <option value="CO" <?= isset($_POST['leave_type']) && $_POST['leave_type'] === 'CO' ? 'selected' : '' ?>>Compensatory Off (CO)</option>
                            <option value="MRL" <?= isset($_POST['leave_type']) && $_POST['leave_type'] === 'MRL' ? 'selected' : '' ?>>Marriage Leave (MRL)</option>
                            <option value="HL" <?= isset($_POST['leave_type']) && $_POST['leave_type'] === 'HL' ? 'selected' : '' ?>>Half-Day Leave (HL)</option>
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="date" name="start_date" id="start_date" class="form-control"
                                value="<?= isset($_POST['start_date']) ? htmlspecialchars($_POST['start_date']) : '' ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="date" name="end_date" id="end_date" class="form-control"
                                value="<?= isset($_POST['end_date']) ? htmlspecialchars($_POST['end_date']) : '' ?>" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="reason" class="form-label">Reason (max 40 characters)</label>
                        <textarea name="reason" id="reason" rows="2" class="form-control"
                            placeholder="Enter reason for leave...within 40 characters"
                            maxlength="40"
                            oninput="countChars()"
                            required><?= isset($_POST['reason']) ? htmlspecialchars($_POST['reason']) : '' ?></textarea>
                        <div class="text-end small text-muted">
                            <span id="charCount">0</span>/40 characters
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-send"></i> Submit Application
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Current Leave Balances -->
        <div class="card compact-card mb-4">
            <div class="card-header">
                Current Leave Balances
            </div>
            <div class="card-body">
                <?php
                // Get leave balances
                $stmt = $conn->prepare("SELECT * FROM employee_leave_balances 
                                      WHERE employee_code = ? 
                                      ORDER BY financial_year_end DESC 
                                      LIMIT 1");
                $stmt->bind_param("s", $employee_code);
                $stmt->execute();
                $result = $stmt->get_result();
                $leave_balances = $result->fetch_assoc() ?: [
                    'CL' => 0,
                    'SL' => 0,
                    'PL' => 0,
                    'ML' => 0,
                    'PAL' => 0,
                    'BL' => 0,
                    'CO' => 0,
                    'MRL' => 0,
                    'HL' => 0
                ];
                $stmt->close();
                ?>

                <div class="row row-cols-3 g-2">
                    <?php foreach ($leave_balances as $type => $balance):
                        if (
                            $type === 'id' || $type === 'employee_code' ||
                            $type === 'financial_year_start' || $type === 'financial_year_end'
                        ) continue;
                    ?>
                        <div class="col">
                            <div class="d-flex align-items-center p-2 border rounded">
                                <div>
                                    <div class="small text-muted">
                                        <?php
                                        $labels = [
                                            'CL' => 'Casual',
                                            'SL' => 'Sick',
                                            'PL' => 'Privilege',
                                            'ML' => 'Maternity',
                                            'PAL' => 'Paternity',
                                            'BL' => 'Bereavement',
                                            'CO' => 'Comp Off',
                                            'MRL' => 'Marriage',
                                            'HL' => 'Half Day'
                                        ];
                                        echo $labels[$type] ?? $type;
                                        ?>
                                    </div>
                                    <div class="fw-bold"><?= $balance ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Leave Applications Status -->
        <div class="card compact-card mb-4">
            <div class="card-header">
                My Leave Applications
            </div>
            <div class="card-body">
                <?php if (empty($leave_applications)): ?>
                    <div class="text-center text-muted py-3">
                        No leave applications found
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($leave_applications as $application):
                            $start_date = new DateTime($application['start_date']);
                            $end_date = new DateTime($application['end_date']);
                            $duration = $start_date->diff($end_date)->days + 1;

                            // Determine status class
                            $status_class = '';
                            $item_class = '';
                            if ($application['status'] === 'approved') {
                                $status_class = 'status-approved';
                                $item_class = 'leave-item-approved';
                            } elseif ($application['status'] === 'rejected') {
                                $status_class = 'status-rejected';
                                $item_class = 'leave-item-rejected';
                            } else {
                                $status_class = 'status-pending';
                                $item_class = 'leave-item-pending';
                            }
                        ?>
                            <div class="list-group-item border-0 px-0 py-2 <?= $item_class ?>">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <div>
                                        <span class="fw-bold"><?= htmlspecialchars($application['leave_type']) ?></span>
                                        <span class="status-badge <?= $status_class ?> ms-2">
                                            <?= ucfirst($application['status']) ?>
                                        </span>
                                    </div>
                                    <div class="text-muted small">
                                        <?= $duration ?> day<?= $duration > 1 ? 's' : '' ?>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="text-muted small">
                                        <?= $start_date->format('M d, Y') ?> - <?= $end_date->format('M d, Y') ?>
                                    </div>
                                    <?php if (!empty($application['reason'])): ?>
                                        <div class="text-truncate ms-2" style="max-width: 200px;" title="<?= htmlspecialchars($application['reason']) ?>">
                                            <i class="bi bi-chat-left-text"></i> <?= htmlspecialchars($application['reason']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <?php $active = 'leaves'; include 'includes/bottom_nav.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Update end date min when start date changes
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('start_date').addEventListener('change', function() {
                document.getElementById('end_date').min = this.value;
            });
        });

        function countChars() {
            const reason = document.getElementById('reason');
            const charCount = document.getElementById('charCount');
            charCount.textContent = reason.value.length;
        }

        // Initialize character count on page load
        document.addEventListener('DOMContentLoaded', function() {
            const reason = document.getElementById('reason');
            if (reason.value) {
                document.getElementById('charCount').textContent = reason.value.length;
            }

            // Your existing date validation code...
            document.getElementById('start_date').addEventListener('change', function() {
                document.getElementById('end_date').min = this.value;
            });
        });
    </script>
</body>

</html>