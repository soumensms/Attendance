<?php
// $active should be one of: 'home', 'tickets', 'tasks', 'attendance', 'leaves', 'profile'
$active = $active ?? '';
?>
<nav class="bottom-nav d-md-none">
    <div class="row">
        <div class="col nav-item <?= $active === 'home' ? 'active' : '' ?>">
            <a href="dashboard.php" class="text-decoration-none text-muted d-block">
                <i class="bi bi-house-door<?= $active === 'home' ? '-fill' : '' ?> nav-icon"></i>
                <span class="nav-label">Home</span>
            </a>
        </div>
               <div class="col nav-item <?= $active === 'tasks' ? 'active' : '' ?>">
            <a href="tasks.php" class="text-decoration-none text-muted d-block">
                <i class="bi bi-list-task nav-icon"></i>
                <span class="nav-label">Tasks</span>
            </a>
        </div>
        <div class="col nav-item <?= $active === 'attendance' ? 'active' : '' ?>">
            <a href="attendance.php" class="text-decoration-none text-muted d-block">
                <i class="bi bi-calendar-check<?= $active === 'attendance' ? '-fill' : '' ?> nav-icon"></i>
                <span class="nav-label">Attendance</span>
            </a>
        </div>
        <div class="col nav-item <?= $active === 'leaves' ? 'active' : '' ?>">
            <a href="leaves.php" class="text-decoration-none text-muted d-block">
                <i class="bi bi-file-earmark-text<?= $active === 'leaves' ? '-fill' : '' ?> nav-icon"></i>
                <span class="nav-label">Leaves</span>
            </a>
        </div>
        <div class="col nav-item <?= $active === 'profile' ? 'active' : '' ?>">
            <a href="profile.php" class="text-decoration-none text-muted d-block">
                <i class="bi bi-person<?= $active === 'profile' ? '-fill' : '' ?> nav-icon"></i>
                <span class="nav-label">Profile</span>
            </a>
        </div>
    </div>
</nav>


