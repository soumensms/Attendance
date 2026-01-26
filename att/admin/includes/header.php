<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$page_title = isset($page_title) && $page_title ? $page_title : 'Admin';
$active_page = isset($active_page) ? $active_page : '';
$head_extras = isset($head_extras) ? $head_extras : '';
$user_full_name = $_SESSION['full_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Bengalnet Broadband Services Pvt. Ltd. </title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
    <style>
        :root {
          --background: #f5f6fa;
          --primary: #0d6efd;
          --primary-dark: #084298;
          --sidebar-bg: #0d6efd;
          --sidebar-text: #fff;
          --sidebar-hover: #084298;
          --btn-danger: #dc3545;
          --btn-success: #198754;
          --font-size-base: 0.92rem;
          --font-size-small: 0.85rem;
          --border-radius: 8px;
        }

        html, body {
          background: var(--background);
          font-family: 'Segoe UI', Verdana, Geneva, Tahoma, sans-serif;
          font-size: var(--font-size-base);
          color: #222;
        }

        .sidebar,
        #nav-bar {
          background: var(--sidebar-bg);
          color: var(--sidebar-text);
          font-size: var(--font-size-small);
        }

        .sidebar .nav-link,
        #nav-bar .nav-button {
          margin-bottom: 2px;      /* Reduce vertical gap */
          padding: 8px 12px;       /* Reduce padding */
          font-size: var(--font-size-small);
          border-radius: var(--border-radius);
          display: flex;
          align-items: center;
          gap: 6px;                /* Space between icon and text */
        }

        .sidebar .nav-link.active,
        .sidebar .nav-link:hover,
        #nav-bar .nav-button.active,
        #nav-bar .nav-button:hover {
          background: var(--sidebar-hover);
          color: var(--sidebar-text);
        }

        .btn-danger {
          background: var(--btn-danger);
          border-color: var(--btn-danger);
          font-size: var(--font-size-small);
        }

        .btn-success {
          background: var(--btn-success);
          border-color: var(--btn-success);
          font-size: var(--font-size-small);
        }

        .btn,
        input,
        select,
        textarea {
          font-size: var(--font-size-small);
          border-radius: var(--border-radius);
        }

        .table,
        .table th,
        .table td {
          font-size: var(--font-size-small);
        }

        .alert,
        .modal-title,
        label,
        .form-label {
          font-size: var(--font-size-small);
        }

        .navbar-brand span,
        .sidebar-footer span,
        #nav-footer-title,
        #nav-footer-subtitle {
          font-size: var(--font-size-small);
        }

        ::-webkit-input-placeholder { font-size: var(--font-size-small); }
        ::-moz-placeholder { font-size: var(--font-size-small); }
        :-ms-input-placeholder { font-size: var(--font-size-small); }
        ::placeholder { font-size: var(--font-size-small); }

        body { padding-left: 220px; transition: padding-left 0.3s; }
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 200px;
            background: #0d6efd;
            color: #fff;
            padding-top: 20px;
            z-index: 1040;
            transition: left 0.3s, width 0.3s;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }
        .sidebar .nav-link {
            font-size: 1.1rem;
            padding: 10px 18px;
            border-radius: 25px 0 0 25px; /* Only left side rounded */
            display: flex;
            align-items: center;
            gap: 10px;
            color: #fff;
            
        }
        .sidebar .nav-link.active, .sidebar .nav-link:hover {
            background: #f5f6fa;
            color: #0c6104ff;
            
        }
        .sidebar .navbar-brand img { height: 28px; width: auto; margin-right: 8px; }
        .sidebar .navbar-brand span { font-weight: 600; font-size: 0.95rem; }
        .sidebar-footer {
            position: absolute;
            bottom: 20px;
            left: 0;
            width: 100%;
            padding: 20px 18px 18px 18px;
            text-align: center;
            margin-top: auto;
        }
        @media (max-width: 991.98px) {
            body { padding-left: 0 !important; }
            .sidebar {
                left: -100vw;
                width: 80vw;
                min-width: 180px;
                max-width: 320px;
                box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            }
            .sidebar.show {
                left: 0;
            }
            .sidebar-backdrop {
                display: block;
                position: fixed;
                top: 0;
                left: 0;
                width: 100vw;
                height: 100vh;
                background: rgba(0,0,0,0.3);
                z-index: 1039;
            }
            .sidebar-toggle-btn {
                display: block;
            }
            .sidebar-footer {
                position: static;
                margin-top: 2rem;
                padding-bottom: 2rem;
            }
            .sidebar .navbar-brand span {
                font-size: 1rem;
                text-align: left;
                white-space: normal;
            }
        }
        @media (max-width: 575.98px) {
            .sidebar {
                width: 100vw;
                min-width: 0;
                max-width: 100vw;
            }
            .sidebar .navbar-brand img {
                height: 22px;
                margin-bottom: 4px;
            }
            .sidebar .nav-link {
                font-size: 1rem;
                padding: 12px 10px;
                gap: 6px;
            }
            .sidebar-footer {
                padding: 0 10px;
            }
        }
        .sidebar-toggle-btn {
            position: fixed;
            top: 10px;
            left: 10px;
            z-index: 1100;
            display: block; /* Always show for testing */
        }
    </style>
    <?php echo $head_extras; ?>
    <link rel="icon" href="logo.png">
    <meta name="theme-color" content="#0d6efd">
</head>
<body class="bg-light">
    <!-- Sidebar Toggle Button for mobile -->
    <button id="sidebarToggle" class="btn btn-primary sidebar-toggle-btn">
        <i class="bi bi-list"></i>
    </button>
    <!-- Sidebar -->
    <div class="sidebar d-flex flex-column" id="mainSidebar">
        <a class="navbar-brand d-flex flex-column align-items-center mb-4 text-center" href="dashboard.php">
            <img src="logo.png" alt="Bengalnet Logo">
            <span>Bengalnet Broadband<br> Services Pvt. Ltd.</span>
        </a>
        <nav class="nav flex-column">
            <a class="nav-link <?php echo $active_page==='dashboard'?'active':''; ?>" href="dashboard.php"><i class="bi bi-house"></i> Dashboard</a>
            <a class="nav-link <?php echo $active_page==='employees'?'active':''; ?>" href="employees.php"><i class="bi bi-people"></i> Employees</a>
            <a class="nav-link <?php echo $active_page==='attendance'?'active':''; ?>" href="attendance.php"><i class="bi bi-calendar-check"></i> Attendance</a>
            <?php $role = strtolower(trim($_SESSION['role'] ?? '')); if (!empty($_SESSION['is_admin']) || $role === 'manager'): ?>
            <a class="nav-link <?php echo $active_page==='tasks'?'active':''; ?>" href="tasks.php"><i class="bi bi-list-task"></i> Tasks</a>
            <?php endif; ?>
            <a class="nav-link <?php echo $active_page==='leaves'?'active':''; ?>" href="leaves.php"><i class="bi bi-calendar"></i> Leave</a>
            <a class="nav-link <?php echo $active_page==='salary'?'active':''; ?>" href="salary.php"><i class="bi bi-currency-rupee"></i> Salary</a>
            <a class="nav-link <?php echo $active_page==='holidays'?'active':''; ?>" href="holidays.php"><i class="bi bi-currency-rupee"></i> Holidays</a>
            <a class="nav-link" href="#" onclick="window.open('../scripts/cleanup_uploads_web.php','cleanup','width=900,height=700'); return false;"><i class="bi bi-images"></i> Cleanup Old Photos</a>
            <a class="nav-link <?php echo $active_page==='settings'?'active':''; ?>" href="settings.php"><i class="bi bi-gear"></i> Settings</a>
            <a class="nav-link <?php echo $active_page==='logs'?'active':''; ?>" href="logs.php"><i class="bi bi-journal-text"></i> Logs</a>
          </nav>
        <div class="sidebar-footer mt-auto">
            <span class="text-white mb-2 d-block">Welcome, <?php echo htmlspecialchars($user_full_name); ?></span>
            <a href="logout.php" class="btn btn-danger btn-sm w-100 mb-2">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
            <button type="button" class="btn btn-success btn-sm w-100" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                <i class="bi bi-key"></i> Change Password
            </button>
        </div>
    </div>
    <!-- Sidebar backdrop for mobile -->
    <div id="sidebarBackdrop" class="sidebar-backdrop" style="display:none;"></div>
    <!-- Page content starts below -->
    <div class="container-fluid px-2 px-md-4" style="padding-top: 30px;">
        <!-- Your page content goes here -->
    </div>

    <!-- Change Password Modal -->
    <div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <form method="post" action="change_password.php">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="changePasswordModalLabel">Change Password</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <input type="hidden" name="user_id" value="<?php echo $_SESSION['user_id']; ?>">
              <div class="mb-3 position-relative">
                <label for="new_password" class="form-label">New Password</label>
                <input type="password" class="form-control" name="new_password" id="new_password" required>
                <span class="position-absolute top-50 end-0 translate-middle-y me-3" style="cursor:pointer;" onclick="togglePassword('new_password', this)">
                  <i class="bi bi-eye-slash" id="eye_new_password"></i>
                </span>
              </div>
              <div class="mb-3 position-relative">
                <label for="confirm_password" class="form-label">Confirm New Password</label>
                <input type="password" class="form-control" name="confirm_password" id="confirm_password" required>
                <span class="position-absolute top-50 end-0 translate-middle-y me-3" style="cursor:pointer;" onclick="togglePassword('confirm_password', this)">
                  <i class="bi bi-eye-slash" id="eye_confirm_password"></i>
                </span>
              </div>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-success">Save</button>
            </div>
          </div>
        </form>
      </div>
    </div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePassword(fieldId, iconSpan) {
    const input = document.getElementById(fieldId);
    const icon = iconSpan.querySelector('i');
    if (input.type === "password") {
        input.type = "text";
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    } else {
        input.type = "password";
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    }
}

// Responsive sidebar toggle
const sidebarToggle = document.getElementById('sidebarToggle');
const mainSidebar = document.getElementById('mainSidebar');
const sidebarBackdrop = document.getElementById('sidebarBackdrop');
sidebarToggle.addEventListener('click', function() {
    mainSidebar.classList.toggle('show');
    sidebarBackdrop.style.display = mainSidebar.classList.contains('show') ? 'block' : 'none';
});
sidebarBackdrop.addEventListener('click', function() {
    mainSidebar.classList.remove('show');
    sidebarBackdrop.style.display = 'none';
});
</script>
</body>
</html>

