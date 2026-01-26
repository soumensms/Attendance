
<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Role check: Only allow managers
if ($_SESSION['role'] !== 'manager') {
    $page_title='Holidays Management';
    $active_page='holidays';
    include __DIR__ . '/includes/header.php';
    echo '<div class="container-fluid"><div class="alert alert-danger text-center mt-5" style="font-size:1.5rem;">You are not authorized to access this page.</div></div>';
    include __DIR__ . '/includes/footer.php';
    exit();
}
?>



<?php

require_once '../db.php';

// Add holiday
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_holiday'])) {
    $holiday_date = $_POST['holiday_date'];
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    if ($holiday_date && $name) {
        $stmt = $conn->prepare("INSERT INTO holidays (holiday_date, name, description) VALUES (?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("sss", $holiday_date, $name, $description);
            $stmt->execute();
            $stmt->close();
        }
        // Redirect to avoid form resubmission
        header('Location: holidays.php');
        exit();
    }
}

// Delete holiday
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);
    $stmt = $conn->prepare("DELETE FROM holidays WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param('i', $delete_id);
        $stmt->execute();
        $stmt->close();
    }
    // Redirect to avoid form resubmission
    header('Location: holidays.php');
    exit();
}

// Fetch holidays
$holidays = $conn->query("SELECT * FROM holidays ORDER BY holiday_date ASC");

// include admin header for layout
$page_title = 'Holidays Management';
$active_page = 'holidays';
include __DIR__ . '/includes/header.php';
?>

<div class="container mt-4">
    <h4>Holiday List</h4>
    <form method="post" class="row g-2 mb-3">
        <div class="col-md-3">
            <input type="date" name="holiday_date" class="form-control" required>
        </div>
        <div class="col-md-3">
            <input type="text" name="name" class="form-control" placeholder="Holiday Name" required>
        </div>
        <div class="col-md-4">
            <input type="text" name="description" class="form-control" placeholder="Description">
        </div>
        <div class="col-md-2">
            <button type="submit" name="add_holiday" class="btn btn-success w-100">Add Holiday</button>
        </div>
    </form>
    <table class="table table-bordered table-sm">
        <thead>
            <tr>
                <th>Date</th>
                <th>Name</th>
                <th>Description</th>
                <th>Delete</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $holidays->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['holiday_date']); ?></td>
                <td><?php echo htmlspecialchars($row['name']); ?></td>
                <td><?php echo htmlspecialchars($row['description']); ?></td>
                <td>
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="delete_id" value="<?php echo $row['id']; ?>">
                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this holiday?');">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
