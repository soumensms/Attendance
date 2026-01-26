<?php
require_once '../db.php';

if(isset($_GET['id'])) {
    $id = $_GET['id'];
    try {
        $sql = "SELECT s.*, e.first_name, e.last_name, e.department_name, e.designation, 
                e.pan, e.hire_date, e.gross_salary, e.esi_number, e.pf_number, 
                e.bank_account, e.bank_name 
                FROM salary_history s 
                LEFT JOIN employees e ON e.employee_code = s.employee_code 
                WHERE s.id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if(!$result) {
            throw new Exception('Database query failed: ' . $conn->error);
        }
        
        $row = $result->fetch_assoc();
        if(!$row) {
            throw new Exception('Salary record not found');
        }
    } catch (Exception $e) {
        die('Error: ' . $e->getMessage());
    }
} else {
    die('Error: Invalid request - salary ID not provided');
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salary Slip - Bengalnet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print {
                display: none;
            }
            body {
                padding: 0;
                margin: 0;
            }
        }
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            padding: 20px;
            max-width: 800px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .company-logo {
            max-width: 150px;
            margin-bottom: 10px;
        }
        .employee-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        .info-item {
            margin-bottom: 1px;
            display: flex;
        }
        .info-label {
            min-width: 150px;
            font-weight: 500;
        }
        .info-value {
            flex: 1;
        }
        .salary-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        .section {
            margin-bottom: 1px;
            border: 1px solid #ddd;
            padding: 15px;
        }
        .section-title {
            font-weight: bold;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 1px solid #ddd;
        }
        .amount-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1px;
        }
        .total-row {
  
            font-weight: bold;
            border-top: 1px solid #ddd;
            margin-top: 10px;
            padding-top: 8px;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 0.9em;
            color: #666;
        }
        .no-print {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" class="btn btn-primary btn-sm">Print</button>
        <a href="salary.php" class="btn btn-secondary btn-sm">Back</a>
    </div>

    <div class="header">
        <img src="logo.png" alt="Bengalnet Logo" class="company-logo">
        <h4>Bengalnet Broadband Services Pvt. Ltd.</h4>
    </div>

    <div class="employee-info">
        <div>
            <div class="info-item">
                <span class="info-label">Employee Name</span>
                <span class="info-value">: <?php echo $row['first_name'].' '.$row['last_name']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Employee Code</span>
                <span class="info-value">: <?php echo $row['employee_code']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Department</span>
                <span class="info-value">: <?php echo $row['department_name'] ?: 'N/A'; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Designation</span>
                <span class="info-value">: <?php echo $row['designation'] ?: 'N/A'; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Pan Card</span>
                <span class="info-value">: <?php echo $row['pan'] ?: 'N/A'; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Joining Date</span>
                <span class="info-value">: <?php echo $row['hire_date'] ? date('d M Y', strtotime($row['hire_date'])) : 'N/A'; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Gross Salary</span>
                <span class="info-value">: ₹<?php echo number_format($row['gross_salary'], 2); ?></span>
            </div>
        </div>
        <div>
            <div class="info-item">
                <span class="info-label">Payment Mode</span>
                <span class="info-value">: Money Transfer</span>
            </div>
            <div class="info-item">
                <span class="info-label">E.S.I.C A/c No.</span>
                <span class="info-value">: <?php echo $row['esi_number'] ?: 'N/A'; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">UAN</span>
                <span class="info-value">: <?php echo $row['pf_number'] ?: 'N/A'; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Bank Account No.</span>
                <span class="info-value">: <?php echo $row['bank_account'] ?: 'N/A'; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Bank Name</span>
                <span class="info-value">: <?php echo $row['bank_name'] ?: 'N/A'; ?></span>
            </div>
        </div>
    </div>

    <div class="text-center mb-4">
        <div class="info-item">
            <span>Total Days : <?php echo $row['total_days']; ?></span>
            <span class="ms-4">Wage Days: <?php echo $row['wage_days']; ?></span>
        </div>
    </div>

    <div class="salary-details">
        <div class="section">
            <div class="section-title">Earnings Salary</div>
            <div class="amount-row">
                <span>Basic Salary</span>
                <span>₹<?php echo number_format($row['basic_salary'], 2); ?></span>
            </div>
            <div class="amount-row">
                <span>HRA</span>
                <span>₹<?php echo number_format($row['hra'], 2); ?></span>
            </div>
            <div class="amount-row">
                <span>Special Allow.</span>
                <span>₹<?php echo number_format($row['compensatory_allowance'], 2); ?></span>
            </div>
            <div class="amount-row">
                <span>Conveyance</span>
                <span>₹<?php echo number_format($row['conveyance'], 2); ?></span>
            </div>
            <div class="amount-row total-row">
                <span>Total Earnings</span>
                <span>₹<?php echo number_format($row['gross_earnings'], 2); ?></span>
            </div>
        </div>

        <div class="section">
            <div class="section-title">Deductions</div>
            <div class="amount-row">
                <span>ESI</span>
                <span>₹<?php echo number_format($row['esi_deduction'], 2); ?></span>
            </div>
            <div class="amount-row">
                <span>P. Tax</span>
                <span>₹<?php echo number_format($row['professional_tax'], 2); ?></span>
            </div>
            <div class="amount-row">
                <span>Provident Fund</span>
                <span>₹<?php echo number_format($row['pf_deduction'], 2); ?></span>
            </div>
            <div class="amount-row">
                <span>Loan Deduction</span>
                <span>₹<?php echo number_format($row['loan_deduction'], 2); ?></span>
            </div>
            <div class="amount-row total-row">
                <span>Total Deductions</span>
                <span>₹<?php echo number_format($row['total_deduction'], 2); ?></span>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="amount-row total-row">
            <span>CTC</span>
            <span>₹<?php echo number_format($row['ctc'], 2); ?></span>
        </div>
        <div class="amount-row total-row">
            <span>Net Payable</span>
            <span>₹<?php echo number_format($row['net_salary'], 2); ?></span>
        </div>
    </div>

    <div class="section">
        <strong>Net Salary (In Words) :</strong> <?php 
            function numberToWords($number) {
                $ones = array(
                    0 => "", 1 => "One", 2 => "Two", 3 => "Three", 4 => "Four", 
                    5 => "Five", 6 => "Six", 7 => "Seven", 8 => "Eight", 9 => "Nine",
                    10 => "Ten", 11 => "Eleven", 12 => "Twelve", 13 => "Thirteen", 
                    14 => "Fourteen", 15 => "Fifteen", 16 => "Sixteen", 
                    17 => "Seventeen", 18 => "Eighteen", 19 => "Nineteen"
                );
                $tens = array(
                    2 => "Twenty", 3 => "Thirty", 4 => "Forty", 5 => "Fifty",
                    6 => "Sixty", 7 => "Seventy", 8 => "Eighty", 9 => "Ninety"
                );
                
                if ($number == 0) return "Zero";
                
                $words = "";
                
                if (($number/10000000) > 0) {
                    $words .= numberToWords(floor($number/10000000)) . " Crore ";
                    $number %= 10000000;
                }
                
                if (($number/100000) > 0) {
                    $words .= numberToWords(floor($number/100000)) . " Lakh ";
                    $number %= 100000;
                }
                
                if (($number/1000) > 0) {
                    $words .= numberToWords(floor($number/1000)) . " Thousand ";
                    $number %= 1000;
                }
                
                if (($number/100) > 0) {
                    $words .= numberToWords(floor($number/100)) . " Hundred ";
                    $number %= 100;
                }
                
                if ($number > 0) {
                    if ($number < 20) {
                        $words .= $ones[$number];
                    } else {
                        $words .= $tens[floor($number/10)];
                        if ($number % 10) $words .= " " . $ones[$number % 10];
                    }
                }
                
                return trim($words);
            }
            
            $amount = $row['net_salary'];
             $rupees = floor($amount);
             $paise = round(($amount - $rupees) * 100);
             
             // Remove redundant zero parts
             $words = numberToWords($rupees);
             $words = preg_replace('/Zero (Crore|Lakh|Thousand|Hundred) /i', '', $words);
             
             echo $words . " Rupees";
             if ($paise > 0) {
                 $paiseWords = numberToWords($paise);
                 $paiseWords = preg_replace('/Zero (Crore|Lakh|Thousand|Hundred) /i', '', $paiseWords);
                 echo " and " . $paiseWords . " Paise";
             }
             echo " Only";
        ?>
    </div>

    <div class="footer">
        This is a system generated payslip and does not require signature
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>