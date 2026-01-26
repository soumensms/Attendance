<?php
require_once 'db.php';

// Check leave applications status
$sql = "SELECT id, status FROM leave_applications";
$result = $conn->query($sql);

echo "<h2>Leave Applications Status</h2>";
echo "<table border='1'>";
echo "<tr><th>ID</th><th>Status</th></tr>";

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='2'>No leave applications found</td></tr>";
}

echo "</table>";

// Add a button to update all status values to lowercase
echo "<br><form method='post'>";
echo "<button type='submit' name='update_status'>Update All Status Values to Lowercase</button>";
echo "</form>";

// Process the update if the button is clicked
if (isset($_POST['update_status'])) {
    // Update Pending to pending
    $sql = "UPDATE leave_applications SET status = 'pending' WHERE status = 'Pending'";
    $conn->query($sql);
    
    // Update Approved to approved
    $sql = "UPDATE leave_applications SET status = 'approved' WHERE status = 'Approved'";
    $conn->query($sql);
    
    // Update Rejected to rejected
    $sql = "UPDATE leave_applications SET status = 'rejected' WHERE status = 'Rejected'";
    $conn->query($sql);
    
    echo "<p>Status values updated to lowercase. <a href='check_leave_status.php'>Refresh</a> to see changes.</p>";
}

$conn->close();
?>