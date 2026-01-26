<?php
require_once 'includes/auth.php';

$employee_code = $_SESSION['employee_code'];

// Get employee details
$stmt = $conn->prepare("SELECT * FROM employees WHERE employee_code = ?");
$stmt->bind_param("s", $employee_code);
$stmt->execute();
$result = $stmt->get_result();
$employee = $result->fetch_assoc();
$stmt->close();

if (!$employee) {
    header("Location: login.html");
    exit();
}

// Format dates for display
$hire_date = $employee['hire_date'] ? date('d M Y', strtotime($employee['hire_date'])) : 'Not set';
$dob = $employee['dob'] ? date('d M Y', strtotime($employee['dob'])) : 'Not set';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'includes/common_head.php'; ?>
    <title>My Profile - <?= htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']) ?></title>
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
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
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
        
        .profile-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .detail-row {
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .detail-label {
            font-weight: 600;
            color: #7f8c8d;
            font-size: 0.85rem;
        }
        
        .detail-value {
            font-size: 0.95rem;
        }
        
        .section-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--secondary-color);
            margin-bottom: 15px;
            padding-bottom: 5px;
            border-bottom: 1px solid #eee;
        }
        
        /* Compact mobile layout */
        @media (max-width: 576px) {
            .compact-card {
                border-radius: 12px;
                box-shadow: 0 12px 22px rgba(0,0,0,0.08), 0 6px 10px rgba(0,0,0,0.05);
                margin-bottom: 12px;
            }
            .compact-card .card-header {
                padding: 10px 12px;
                font-size: 0.95rem;
            }
            .compact-card .card-body {
                padding: 12px;
            }
            .profile-photo {
                width: 84px;
                height: 84px;
                box-shadow: 0 8px 18px rgba(0,0,0,0.12);
            }
            .detail-row {
                margin-bottom: 8px;
                padding-bottom: 8px;
            }
            .detail-label {
                font-size: 0.8rem;
            }
            .detail-value {
                font-size: 0.9rem;
            }
            .section-title {
                font-size: 0.9rem;
                margin-bottom: 10px;
            }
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

    </style>
</head>
<body>
    <div class="container py-3">
        
        <!-- Profile Header -->
        <div class="card compact-card mb-4">
            <div class="card-body text-center">
                <img src="<?= $employee['photo'] ? ''. htmlspecialchars($employee['photo']) : 'https://via.placeholder.com/100?text=No+Photo' ?>" 
                     alt="Profile Photo" class="profile-photo mb-3">
                <h5 class="mb-1"><?= htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']) ?></h5>
                <p class="text-muted mb-2"><?= htmlspecialchars($employee['employee_code']) ?></p>
                <p class="text-muted mb-0"><?= htmlspecialchars($employee['designation']) ?></p>
                <p class="text-muted"><?= htmlspecialchars($employee['department_name']) ?></p>
            </div>
        </div>

        <!-- Personal Information -->
        <div class="card compact-card mb-4">
            <div class="card-header">
                Personal Information
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="detail-row">
                            <div class="detail-label">Date of Birth</div>
                            <div class="detail-value"><?= $dob ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Gender</div>
                            <div class="detail-value"><?= $employee['gender'] ? htmlspecialchars($employee['gender']) : 'Not set' ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Marital Status</div>
                            <div class="detail-value"><?= $employee['marital_status'] ? htmlspecialchars($employee['marital_status']) : 'Not set' ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Blood Group</div>
                            <div class="detail-value"><?= $employee['blood_group'] ? htmlspecialchars($employee['blood_group']) : 'Not set' ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-row">
                            <div class="detail-label">Parent Name</div>
                            <div class="detail-value"><?= $employee['parent_name'] ? htmlspecialchars($employee['parent_name']) : 'Not set' ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">ID Proof</div>
                            <div class="detail-value">
                                <?php if ($employee['id_proof_type'] && $employee['id_proof_number']): ?>
                                    <?= htmlspecialchars($employee['id_proof_type']) ?>: <?= htmlspecialchars($employee['id_proof_number']) ?>
                                <?php else: ?>
                                    Not set
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">PAN Number</div>
                            <div class="detail-value"><?= $employee['pan'] ? htmlspecialchars($employee['pan']) : 'Not set' ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Information -->
        <div class="card compact-card mb-4">
            <div class="card-header">
                Contact Information
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="detail-row">
                            <div class="detail-label">Email</div>
                            <div class="detail-value"><?= htmlspecialchars($employee['email']) ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Official Email</div>
                            <div class="detail-value"><?= $employee['official_email'] ? htmlspecialchars($employee['official_email']) : 'Not set' ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-row">
                            <div class="detail-label">Phone</div>
                            <div class="detail-value"><?= htmlspecialchars($employee['phone']) ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Alternate Numbers</div>
                            <div class="detail-value"><?= $employee['alt_numbers'] ? htmlspecialchars($employee['alt_numbers']) : 'Not set' ?></div>
                        </div>
                    </div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Address</div>
                    <div class="detail-value"><?= $employee['address'] ? nl2br(htmlspecialchars($employee['address'])) : 'Not set' ?></div>
                </div>
            </div>
        </div>

        <!-- Employment Details -->
        <div class="card compact-card mb-4">
            <div class="card-header">
                Employment Details
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="detail-row">
                            <div class="detail-label">Employee Code</div>
                            <div class="detail-value"><?= htmlspecialchars($employee['employee_code']) ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Hire Date</div>
                            <div class="detail-value"><?= $hire_date ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Employment Type</div>
                            <div class="detail-value"><?= $employee['employment_type'] ? htmlspecialchars($employee['employment_type']) : 'Not set' ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-row">
                            <div class="detail-label">Department</div>
                            <div class="detail-value"><?= htmlspecialchars($employee['department_name']) ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Designation</div>
                            <div class="detail-value"><?= htmlspecialchars($employee['designation']) ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Work Location</div>
                            <div class="detail-value"><?= $employee['work_location'] ? htmlspecialchars($employee['work_location']) : 'Not set' ?></div>
                        </div>
                    </div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Reporting Manager</div>
                    <div class="detail-value"><?= $employee['reporting_manager'] ? htmlspecialchars($employee['reporting_manager']) : 'Not set' ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Status</div>
                    <div class="detail-value">
                        <span class="badge bg-<?= $employee['status'] === 'active' ? 'success' : 'danger' ?>">
                            <?= ucfirst($employee['status']) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bank & Emergency Details -->
        <div class="card compact-card mb-4">
            <div class="card-header">
                Bank & Emergency Details
            </div>
            <div class="card-body">
                <div class="section-title">Bank Information</div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="detail-row">
                            <div class="detail-label">Bank Name</div>
                            <div class="detail-value"><?= $employee['bank_name'] ? htmlspecialchars($employee['bank_name']) : 'Not set' ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Account Number</div>
                            <div class="detail-value"><?= $employee['bank_account'] ? htmlspecialchars($employee['bank_account']) : 'Not set' ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-row">
                            <div class="detail-label">Branch Name</div>
                            <div class="detail-value"><?= $employee['branch_name'] ? htmlspecialchars($employee['branch_name']) : 'Not set' ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">IFSC Code</div>
                            <div class="detail-value"><?= $employee['ifsc'] ? htmlspecialchars($employee['ifsc']) : 'Not set' ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="section-title">Emergency Contact</div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="detail-row">
                            <div class="detail-label">Contact Name</div>
                            <div class="detail-value"><?= $employee['emergency_name'] ? htmlspecialchars($employee['emergency_name']) : 'Not set' ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Relationship</div>
                            <div class="detail-value"><?= $employee['emergency_relation'] ? htmlspecialchars($employee['emergency_relation']) : 'Not set' ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-row">
                            <div class="detail-label">Contact Number</div>
                            <div class="detail-value"><?= $employee['emergency_contact'] ? htmlspecialchars($employee['emergency_contact']) : 'Not set' ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="section-title">Other Details</div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="detail-row">
                            <div class="detail-label">PF Number</div>
                            <div class="detail-value"><?= $employee['pf_number'] ? htmlspecialchars($employee['pf_number']) : 'Not set' ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-row">
                            <div class="detail-label">ESI Number</div>
                            <div class="detail-value"><?= $employee['esi_number'] ? htmlspecialchars($employee['esi_number']) : 'Not set' ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <?php $active = 'profile'; include 'includes/bottom_nav.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>