<?php
require_once '../db.php';

function getNextEmployeeCode($conn) {
    // Get the last employee code
    $sql = "SELECT employee_code FROM employees ORDER BY employee_code DESC LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $last_code = $result->fetch_assoc()['employee_code'];
        // Extract the number part and increment
        $number = intval(substr($last_code, 5)) + 1;
    } else {
        // If no employees exist, start with 1
        $number = 1;
    }
    
    // Format the new code with leading zeros
    return 'BBSPL' . str_pad($number, 3, '0', STR_PAD_LEFT);
}

// Return the next employee code as JSON
header('Content-Type: application/json');
echo json_encode(['code' => getNextEmployeeCode($conn)]);
?> 