<?php
require_once '../db.php';
require_once 'mail_config.php';
require_once '../tcpdf/tcpdf.php';
require_once '../phpmailer/PHPMailer.php';
require_once '../phpmailer/SMTP.php';
require_once '../phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

if(isset($_GET['id'])) {
    $id = $_GET['id'];
    try {
        // Fetch salary and employee details using prepared statement
        $sql = "SELECT s.*, e.employee_id as emp_code, e.first_name, e.last_name, e.email 
                FROM salary_history s 
                LEFT JOIN employees e ON e.employee_id = s.employee_id 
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

        if(empty($row['email'])) {
            throw new Exception('Employee email address not found');
        }

        // Create PDF
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetCreator('Bengal Network');
        $pdf->SetAuthor('Bengal Network');
        $pdf->SetTitle('Salary Slip - ' . date('F Y', strtotime($row['salary_month'])));

        // Set margins
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetHeaderMargin(0);
        $pdf->SetFooterMargin(0);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        // Add a page
        $pdf->AddPage();

        // Set font
        $pdf->SetFont('helvetica', '', 12);

        // Company Header
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0, 10, 'BENGAL NETWORK', 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(0, 10, 'Salary Slip - ' . date('F Y', strtotime($row['salary_month'])), 0, 1, 'C');
        $pdf->Ln(10);

        // Employee Information
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'Employee Information', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 10);

        $empInfo = array(
            'Employee ID' => $row['emp_code'],
            'Name' => $row['first_name'] . ' ' . $row['last_name'],
            'Wage Days' => $row['present_days'],
            'Total Days' => $row['total_days'],
            'Gross Salary' => '₹' . number_format($row['gross_salary'], 2),
            'Paid Wages' => '₹' . number_format($row['paid_wages'], 2)
        );

        foreach($empInfo as $label => $value) {
            $pdf->Cell(60, 8, $label . ':', 0, 0);
            $pdf->Cell(0, 8, $value, 0, 1);
        }

        $pdf->Ln(5);

        // Earnings Section
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'Earnings', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 10);

        $earnings = array(
            'Basic Salary (45%)' => $row['basic_salary'],
            'HRA (25%)' => $row['hra'],
            'Special Allowance (20%)' => $row['compensatory_allowance'],
            'Conveyance (10%)' => $row['conveyance'],
            'Gross Earnings' => $row['gross_earnings']
        );

        foreach($earnings as $label => $amount) {
            $pdf->Cell(100, 8, $label, 0, 0);
            $pdf->Cell(0, 8, '₹' . number_format($amount, 2), 0, 1, 'R');
        }

        $pdf->Ln(5);

        // Deductions Section
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'Deductions', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 10);

        $deductions = array(
            'PF (12%)' => $row['pf_deduction'],
            'ESI (0.75%)' => $row['esi_deduction'],
            'Professional Tax' => $row['professional_tax'],
            'TDS (5%)' => $row['tds'],
            'Loan Deduction' => $row['loan_deduction'],
            'Total Deduction' => $row['total_deduction']
        );

        foreach($deductions as $label => $amount) {
            $pdf->Cell(100, 8, $label, 0, 0);
            $pdf->Cell(0, 8, '₹' . number_format($amount, 2), 0, 1, 'R');
        }

        $pdf->Ln(5);

        // Summary Section
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(100, 10, 'Net Salary:', 0, 0);
        $pdf->Cell(0, 10, '₹' . number_format($row['net_salary'], 2), 0, 1, 'R');
        $pdf->Cell(100, 10, 'CTC:', 0, 0);
        $pdf->Cell(0, 10, '₹' . number_format($row['ctc'], 2), 0, 1, 'R');

        // Save PDF
        $pdfPath = 'salary_slips/salary_slip_' . $row['emp_code'] . '_' . date('Y_m', strtotime($row['salary_month'])) . '.pdf';
        $pdf->Output($pdfPath, 'F');

        // Send Email
        $mail = new PHPMailer(true);
        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = SMTP_PORT;

            // Recipients
            $mail->setFrom(SMTP_FROM_EMAIL, 'Bengal Network HR');
            $mail->addAddress($row['email']);

            // Attachments
            $mail->addAttachment($pdfPath);

            // Content
            $mail->isHTML(true);
            $mail->Subject = 'Salary Slip - ' . date('F Y', strtotime($row['salary_month']));
            $mail->Body = 'Dear ' . $row['first_name'] . ' ' . $row['last_name'] . ',<br><br>'
                       . 'Please find attached your salary slip for ' . date('F Y', strtotime($row['salary_month'])) . '.<br><br>'
                       . 'Best Regards,<br>HR Team';

            $mail->send();
            unlink($pdfPath); // Delete the temporary PDF file

            header('Location: salary.php?msg=success');
            exit();

        } catch (Exception $e) {
            unlink($pdfPath); // Delete the temporary PDF file
            throw new Exception('Email could not be sent. Mailer Error: ' . $mail->ErrorInfo);
        }

    } catch (Exception $e) {
        header('Location: salary.php?msg=error&error=' . urlencode($e->getMessage()));
        exit();
    }
} else {
    header('Location: salary.php?msg=error&error=' . urlencode('Invalid request - salary ID not provided'));
    exit();
}