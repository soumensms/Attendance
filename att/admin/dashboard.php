<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Remove role check here
?>
<?php
require_once '../db.php';



// Set PHP time zone to Kolkata
date_default_timezone_set('Asia/Kolkata');
$today = date('Y-m-d');

// Get quick stats
$stats = [
    'total_employees' => 0,
    'present_today' => 0,
    'on_leave' => 0,
    'pending_leaves' => 0
];

// Get all employees (code and name)
$all_employees = [];
$sql = "SELECT employee_code, CONCAT(first_name, ' ', last_name) as full_name FROM employees ORDER BY first_name, last_name";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $all_employees[$row['employee_code']] = $row['full_name'];
    }
}

// Get present employees today (code => name)

// Get all employees who punched in but not punched out across all dates (excluding today), grouped by date
$punch_in_not_out_by_date = [];
$sql = "SELECT employee_code, punch_in_time, id AS attendance_id, DATE(punch_in_time) as punch_date FROM attendance WHERE punch_out_time IS NULL AND DATE(punch_in_time) != ? ORDER BY punch_in_time DESC";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $code = $row['employee_code'];
        $punch_date = $row['punch_date'];
        if (isset($all_employees[$code])) {
            if (!isset($punch_in_not_out_by_date[$punch_date])) {
                $punch_in_not_out_by_date[$punch_date] = [];
            }
            $punch_in_not_out_by_date[$punch_date][$code] = [
                'name' => $all_employees[$code],
                'in_time' => $row['punch_in_time'],
                'attendance_id' => $row['attendance_id']
            ];
        }
    }
    $stmt->close();
} else {
    // Fallback if prepare fails
    $sql = "SELECT employee_code, punch_in_time, id AS attendance_id, DATE(punch_in_time) as punch_date FROM attendance WHERE punch_out_time IS NULL AND DATE(punch_in_time) != '" . $conn->real_escape_string($today) . "' ORDER BY punch_in_time DESC";
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $code = $row['employee_code'];
            $punch_date = $row['punch_date'];
            if (isset($all_employees[$code])) {
                if (!isset($punch_in_not_out_by_date[$punch_date])) {
                    $punch_in_not_out_by_date[$punch_date] = [];
                }
                $punch_in_not_out_by_date[$punch_date][$code] = [
                    'name' => $all_employees[$code],
                    'in_time' => $row['punch_in_time'],
                    'attendance_id' => $row['attendance_id']
                ];
            }
        }
    }
}
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $code = $row['employee_code'];
        $punch_date = $row['punch_date'];
        if (isset($all_employees[$code])) {
            if (!isset($punch_in_not_out_by_date[$punch_date])) {
                $punch_in_not_out_by_date[$punch_date] = [];
            }
            $punch_in_not_out_by_date[$punch_date][$code] = [
                'name' => $all_employees[$code],
                'in_time' => $row['punch_in_time'],
                'attendance_id' => $row['attendance_id']
            ];
        }
    }
}

// Get present employees today (code => ['name' => ..., 'in_time' => ...])
$present_employees = [];
$sql = "SELECT employee_code, MIN(punch_in_time) AS in_time FROM attendance WHERE DATE(punch_in_time) = ? AND punch_out_time IS NULL GROUP BY employee_code";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $code = $row['employee_code'];
        if (isset($all_employees[$code])) {
            $present_employees[$code] = [
                'name' => $all_employees[$code],
                'in_time' => $row['in_time']
            ];
        }
    }
} else {
    // Fallback if prepare fails
    $sql = "SELECT employee_code, MIN(punch_in_time) AS in_time FROM attendance WHERE DATE(punch_in_time) = '" . $conn->real_escape_string($today) . "' AND punch_out_time IS NULL GROUP BY employee_code";
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $code = $row['employee_code'];
            if (isset($all_employees[$code])) {
                $present_employees[$code] = [
                    'name' => $all_employees[$code],
                    'in_time' => $row['in_time']
                ];
            }
        }
    }
}

// Get employees on leave today (code => name)
$on_leave_employees = [];
$sql = "SELECT DISTINCT employee_code FROM leave_applications WHERE LOWER(status) = 'approved' AND ? BETWEEN start_date AND end_date";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $code = $row['employee_code'];
        if (isset($all_employees[$code])) {
            $on_leave_employees[$code] = $all_employees[$code];
        }
    }
} else {
    // Fallback if prepare fails
    $sql = "SELECT DISTINCT employee_code FROM leave_applications WHERE LOWER(status) = 'approved' AND '" . $conn->real_escape_string($today) . "' BETWEEN start_date AND end_date";
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $code = $row['employee_code'];
            if (isset($all_employees[$code])) {
                $on_leave_employees[$code] = $all_employees[$code];
            }
        }
    }
}

// Absent = not present and not on leave
$absent_employees = [];
foreach ($all_employees as $code => $name) {
    if (!isset($present_employees[$code]) && !isset($on_leave_employees[$code])) {
        $absent_employees[$code] = $name;
    }
}

// Get total employees
$sql = "SELECT COUNT(*) as count FROM employees WHERE deleted IS NULL OR deleted = 0";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $stats['total_employees'] = $row['count'];
    }
} else {
    // Fallback if prepare fails
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        $stats['total_employees'] = $row['count'];
    }
}

// Get present employees today
$sql = "SELECT COUNT(DISTINCT employee_code) as count FROM attendance 
        WHERE DATE(punch_in_time) = ? AND punch_out_time IS NULL";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $stats['present_today'] = $row['count'];
    }
} else {
    // Fallback if prepare fails
    $sql = "SELECT COUNT(DISTINCT employee_code) as count FROM attendance 
            WHERE DATE(punch_in_time) = '" . $conn->real_escape_string($today) . "' AND punch_out_time IS NULL";
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        $stats['present_today'] = $row['count'];
    }
}

// Get employees on leave
$sql = "SELECT COUNT(*) as count FROM leave_applications 
        WHERE LOWER(status) = 'approved' 
        AND ? BETWEEN start_date AND end_date";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $stats['on_leave'] = $row['count'];
    }
} else {
    // Fallback if prepare fails
    $sql = "SELECT COUNT(*) as count FROM leave_applications 
            WHERE LOWER(status) = 'approved' 
            AND '" . $conn->real_escape_string($today) . "' BETWEEN start_date AND end_date";
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        $stats['on_leave'] = $row['count'];
    }
}

// Get pending leave requests
$sql = "SELECT COUNT(*) as count FROM leave_applications WHERE LOWER(status) = 'pending'";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $stats['pending_leaves'] = $row['count'];
    }
} else {
    // Fallback if prepare fails
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        $stats['pending_leaves'] = $row['count'];
    }
}

// Calculate total leave balances for CL, SL, PL according to current schema (columns per type)
$leave_summaries = ['CL' => 0, 'SL' => 0, 'PL' => 0];
$sql = "SELECT SUM(CL) AS CL, SUM(SL) AS SL, SUM(PL) AS PL FROM employee_leave_balances";
$result = $conn->query($sql);
if ($result && $row = $result->fetch_assoc()) {
    $leave_summaries['CL'] = (float)($row['CL'] ?? 0);
    $leave_summaries['SL'] = (float)($row['SL'] ?? 0);
    $leave_summaries['PL'] = (float)($row['PL'] ?? 0);
}
?>

<?php $page_title = 'Dashboard'; $active_page = 'dashboard'; include __DIR__ . '/includes/header.php'; ?>
    <style>
        .admin-card { transition: transform 0.2s; }
        .admin-card:hover { transform: translateY(-5px); }
        .stat-card { border-left: 4px solid; }
        .stat-card.primary { border-left-color: #0d6efd; }
        .stat-card.success { border-left-color: #198754; }
        .stat-card.warning { border-left-color: #ffc107; }
        .stat-card.danger { border-left-color: #dc3545; }
    </style>

    <div class="container py-4">
        <!-- Quick Stats -->
        <div class="row g-4 mb-4">
            <div class="col-md-3 col-6">
                <div class="card stat-card primary h-100 shadow-lg border-0 rounded-4 position-relative overflow-hidden" style="background: linear-gradient(135deg, #e3f0ff 0%, #fafcff 100%);">
                <a class="nav-link" href="employees.php">    
                <div class="card-body d-flex flex-column align-items-start justify-content-center py-4">
                        <div class="mb-2"><i class="bi bi-people-fill fs-2 text-primary"></i></div>
                        <div class="text-muted fw-semibold" >Total Employees</div>
                        <div class="display-5 fw-bold text-primary mb-0"><?php echo $stats['total_employees']; ?></div>
                    </div>
                    </a>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card stat-card success h-100 shadow-lg border-0 rounded-4 position-relative overflow-hidden" style="background: linear-gradient(135deg, #e6f9f0 0%, #f8fffa 100%);">
                 <a class="nav-link" href="attendance.php">    
                <div class="card-body d-flex flex-column align-items-start justify-content-center py-4">
                        <div class="mb-2"><i class="bi bi-person-check-fill fs-2 text-success"></i></div>
                        <div class="text-muted fw-semibold">Present Today</div>
                        <div class="display-5 fw-bold text-success mb-0"><?php echo $stats['present_today']; ?></div>
                    </div>
                    </a>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card stat-card warning h-100 shadow-lg border-0 rounded-4 position-relative overflow-hidden" style="background: linear-gradient(135deg, #fffbe6 0%, #fffdf8 100%);">
                    <a class="nav-link" href="leaves.php">    
                    <div class="card-body d-flex flex-column align-items-start justify-content-center py-4">
                        <div class="mb-2"><i class="bi bi-person-dash-fill fs-2 text-warning"></i></div>
                        <div class="text-muted fw-semibold">On Leave</div>
                        <div class="display-5 fw-bold text-warning mb-0"><?php echo $stats['on_leave']; ?></div>
                    </div>
                    </a>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card stat-card danger h-100 shadow-lg border-0 rounded-4 position-relative overflow-hidden" style="background: linear-gradient(135deg, #ffeaea 0%, #fff8f8 100%);">
                <a class="nav-link" href="leaves.php">   
                <div class="card-body d-flex flex-column align-items-start justify-content-center py-4">
                        <div class="mb-2"><i class="bi bi-hourglass-split fs-2 text-danger"></i></div>
                        <div class="text-muted fw-semibold">Pending Leaves</div>
                        <div class="display-5 fw-bold text-danger mb-0"><?php echo $stats['pending_leaves']; ?></div>
                    </div>
                    </a>
                </div>
            </div>
        </div>

        <!-- Employee Status Lists -->
      
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card h-100">
                    <div class="card-header bg-success text-white">Present Today</div>
                    <div class="card-body">
                        <?php if (count($present_employees)): ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($present_employees as $code => $info): ?>
                                    <li class="list-group-item">
                                        <strong><?php echo htmlspecialchars($info['name']); ?></strong>
                                        <span class="text-muted">(<?php echo htmlspecialchars($code); ?>)</span>
                                        <?php if (!empty($info['in_time'])): ?>
                                           <strong> In: <?php echo date('h:i A', strtotime($info['in_time'])); ?></strong>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <div class="text-muted">No one is present today.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-3" id="need-punch-out-section">
                    <div class="card h-100">
                    <div class="card-header bg-info text-white">Need Punch Out (All Dates)</div>
                    <div class="card-body" id="need-punch-out-body" style="max-height: 400px; overflow-y: auto;">
                        <?php if (count($punch_in_not_out_by_date)): ?>
                            <?php foreach ($punch_in_not_out_by_date as $date => $employees): ?>
                                <div class="mb-3" data-punch-date="<?php echo $date; ?>">
                                    <h6 class="text-primary border-bottom pb-1">
                                        <i class="bi bi-calendar"></i> 
                                        <?php echo date('D, M j, Y', strtotime($date)); ?>
                                        <span class="badge bg-secondary ms-2"><?php echo count($employees); ?> employee(s)</span>
                                    </h6>
                                    <ul class="list-group list-group-flush">
                                        <?php foreach ($employees as $code => $info): ?>
                                            <li class="list-group-item d-flex justify-content-between align-items-center" data-attendance-id="<?php echo $info['attendance_id']; ?>" data-employee-code="<?php echo htmlspecialchars($code); ?>">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($info['name']); ?></strong>
                                                    <span class="text-muted">(<?php echo htmlspecialchars($code); ?>)</span>
                                                    <?php if (!empty($info['in_time'])): ?>
                                                       <br><small class="text-muted">In: <?php echo date('h:i A', strtotime($info['in_time'])); ?></small>
                                                    <?php endif; ?>
                                                </div>

                                                <button class="btn btn-sm btn-outline-primary" 
                                                        onclick="redirectToAttendance('<?php echo htmlspecialchars($code); ?>', '<?php echo $date; ?>')"
                                                        title="View Attendance">
                                                    <i class="bi bi-clock"></i> Punch Out
                                                </button>
                                                <script>
                                                function redirectToAttendance(employeeCode, date) {
                                                    const url = `attendance.php?employee_code=${encodeURIComponent(employeeCode)}&date=${encodeURIComponent(date)}`;
                                                    window.location.href = url;
                                                }
                                                </script>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-muted">All employees have punched out.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card h-100">
                    <div class="card-header bg-warning text-dark">On Leave Today</div>
                    <div class="card-body">
                        <?php if (count($on_leave_employees)): ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($on_leave_employees as $code => $name): ?>
                                    <li class="list-group-item">
                                        <strong><?php echo htmlspecialchars($name); ?></strong> <span class="text-muted">(<?php echo htmlspecialchars($code); ?>)</span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <div class="text-muted">No one is on leave today.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card h-100">
                    <div class="card-header bg-danger text-white">Absent Today</div>
                    <div class="card-body">
                        <?php if (count($absent_employees)): ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($absent_employees as $code => $name): ?>
                                    <li class="list-group-item">
                                        <strong><?php echo htmlspecialchars($name); ?></strong> <span class="text-muted">(<?php echo htmlspecialchars($code); ?>)</span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <div class="text-muted">No one is absent today.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        

        

        
    </div>

    <!-- Punch Out Modal -->
    <div class="modal fade" id="punchOutModal" tabindex="-1" aria-labelledby="punchOutModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="punchOutModalLabel">Add Punch Out Time</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="punchOutForm">
                        <input type="hidden" id="punchOutAttendanceId" name="attendance_id">
                        <input type="hidden" id="punchOutEmployeeCode" name="employee_code">
                        <input type="hidden" id="punchOutDate" name="punch_date">
                        <!-- store raw punch-in time (HH:MM) for client-side validation -->
                        <input type="hidden" id="punchOutInTimeRaw" name="punch_in_time">
                        
                        <div class="mb-3">
                            <label class="form-label">Employee</label>
                            <div id="punchOutEmployeeName" class="form-control-plaintext fw-bold"></div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Punch In Date & Time</label>
                            <div id="punchOutInTime" class="form-control-plaintext"></div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="punchOutTime" class="form-label">Punch Out Time</label>
                            <input type="time" class="form-control" id="punchOutTime" name="punch_out_time" required>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> 
                            This will manually add the punch out time for the employee. Make sure the time is correct.
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitPunchOut()">
                        <i class="bi bi-clock"></i> Add Punch Out
                    </button>
                </div>
            </div>
        </div>
    </div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
    // Open punch out modal
    function openPunchOutModal(employeeCode, employeeName, attendanceId, punchInTime, punchDate = null) {
        document.getElementById('punchOutEmployeeCode').value = employeeCode;
        document.getElementById('punchOutAttendanceId').value = attendanceId;
        document.getElementById('punchOutEmployeeName').textContent = employeeName + ' (' + employeeCode + ')';
        
        // Set the punch date if available
        if (punchDate) {
            document.getElementById('punchOutDate').value = punchDate;
        } else {
            // If no date provided, use today's date
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('punchOutDate').value = today;
        }
        
        // Format and display punch in time with date if available
        let inTimeDisplay = punchInTime;
        if (punchDate) {
            const inTime = new Date(punchDate + 'T' + punchInTime);
            inTimeDisplay = inTime.toLocaleString('en-US', { 
                weekday: 'short', 
                month: 'short', 
                day: 'numeric', 
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                hour12: true
            });
        }
        document.getElementById('punchOutInTime').textContent = inTimeDisplay;
        // store raw punch-in time for validation (may be HH:MM)
        if (document.getElementById('punchOutInTimeRaw')) {
            document.getElementById('punchOutInTimeRaw').value = punchInTime || '';
        }
        
        // Set default punch out time to current time
        const now = new Date();
        const currentTime = now.toTimeString().slice(0, 5); // HH:MM format
        document.getElementById('punchOutTime').value = currentTime;
        
        // Show modal
        const modal = new bootstrap.Modal(document.getElementById('punchOutModal'));
        modal.show();
    }

    // Submit punch out - reads values from modal form
    function submitPunchOut() {
        const attendanceId = document.getElementById('punchOutAttendanceId').value;
        const employeeCode = document.getElementById('punchOutEmployeeCode').value;
        const punchDate = document.getElementById('punchOutDate').value;
        const punchInTime = document.getElementById('punchOutInTimeRaw') ? document.getElementById('punchOutInTimeRaw').value : '';
        const punchOutTime = document.getElementById('punchOutTime').value;

        if (!attendanceId || !employeeCode || !punchOutTime) {
            alert('Missing required information.');
            return;
        }

        // Client-side validation if punchInTime is provided
        if (punchInTime) {
            const punchInDateTime = new Date(`${punchDate}T${punchInTime}`);
            const punchOutDateTime = new Date(`${punchDate}T${punchOutTime}`);
            if (!isNaN(punchInDateTime.getTime()) && !isNaN(punchOutDateTime.getTime())) {
                if (punchOutDateTime <= punchInDateTime) {
                    alert('Punch-out time must be after punch-in time.');
                    return;
                }
            }
        }

        // AJAX request to update punch-out time
        $.ajax({
            url: 'update_punch_out.php',
            type: 'POST',
            dataType: 'json',
            data: {
                attendance_id: attendanceId,
                employee_code: employeeCode,
                punch_out_time: punchOutTime,
                punch_date: punchDate
            },
            success: function (res) {
                if (res && res.success) {
                    // Close the modal (use Bootstrap API if available)
                    try {
                        var modalEl = document.getElementById('punchOutModal');
                        var modalInstance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                        modalInstance.hide();
                    } catch (e) {
                        try { $('#punchOutModal').modal('hide'); } catch (e2) {}
                    }

                    // Remove the corresponding list item from the Need Punch Out list
                    (function(){
                        var attendanceId = document.getElementById('punchOutAttendanceId').value;
                        if (!attendanceId) return;
                        // find the list item with data-attendance-id
                        var selector = '[data-attendance-id="' + attendanceId + '"]';
                        var li = document.querySelector(selector);
                        if (li) {
                            // remove the LI
                            var ul = li.parentElement;
                            li.parentElement.removeChild(li);

                            // if UL has no more LI children, remove the parent date block (.mb-3)
                            if (ul && ul.querySelectorAll('li').length === 0) {
                                var dateBlock = ul.closest('[data-punch-date]');
                                if (dateBlock) dateBlock.parentElement.removeChild(dateBlock);
                            }
                        }
                    })();

                    alert(res.message || 'Punch-out time added successfully.');
                } else {
                    console.error('Backend error:', res);
                    alert((res && res.message) ? res.message : 'An error occurred while adding punch-out time.');
                }
            },
            error: function (xhr, status, error) {
                console.error('AJAX error:', status, error, 'Response:', xhr.responseText);
                alert('An error occurred while adding punch-out time. Please check the console for details.');
            }
        });
    }
    
    // Ensure modal accessibility
    $('#punchOutModal').on('hidden.bs.modal', function () {
        $(this).removeAttr('aria-hidden');
    });

    $('#punchOutModal').on('shown.bs.modal', function () {
        $(this).attr('aria-hidden', 'false');
    });

    // Scroll to the "Need Punch Out (All Dates)" section if hash is present
    if (window.location.hash === "#need-punch-out") {
        const targetSection = document.getElementById("need-punch-out-section");
        if (targetSection) {
            targetSection.scrollIntoView({ behavior: "smooth" });
        }
    }
   

    
    // Set max time to current time for punch out
    document.addEventListener('DOMContentLoaded', function() {
        const now = new Date();
        const currentTime = now.toTimeString().slice(0, 5);
        document.getElementById('punchOutTime').setAttribute('max', currentTime);
    });
</script>
