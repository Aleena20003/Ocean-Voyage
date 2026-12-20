<?php
// File: ship/register.php
require_once '../includes/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Collect and sanitize form data
    $company_name = htmlspecialchars(trim($_POST['company_name'] ?? ''));
    $tax_id = htmlspecialchars(trim($_POST['tax_id'] ?? ''));
    $address = htmlspecialchars(trim($_POST['corporate_address'] ?? ''));
    $email = filter_var(trim($_POST['corporate_email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $phone = trim($_POST['support_phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // 2. Backend Validation
    if (empty($company_name) || empty($tax_id) || empty($address) || empty($email) || empty($phone) || empty($password)) {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid corporate email address.";
    } elseif (!preg_match("/^[0-9]{10}$/", $phone)) {
        // STRICT 10-DIGIT VALIDATION
        $error = "Support phone number must be exactly 10 digits.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        
        // 3. Handle File Upload (Verification Documents)
        $doc_path = '';
        if (isset($_FILES['verification_doc']) && $_FILES['verification_doc']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/documents/';
            
            // Create directory if it doesn't exist
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['verification_doc']['name'], PATHINFO_EXTENSION));
            $allowed_types = ['pdf', 'jpg', 'jpeg', 'png'];
            
            if (in_array($file_extension, $allowed_types)) {
                $filename = time() . '_doc.' . $file_extension;
                $target_file = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['verification_doc']['tmp_name'], $target_file)) {
                    $doc_path = 'uploads/documents/' . $filename;
                } else {
                    $error = "Failed to upload verification document.";
                }
            } else {
                $error = "Invalid file format. Only PDF and JPG are allowed.";
            }
        } else {
            $error = "Verification document is required.";
        }

        // 4. Insert into Database if no errors
        if (empty($error)) {
            try {
                // Check if email already exists
                $check_stmt = $conn->prepare("SELECT id FROM ship_operators WHERE corporate_email = :email");
                $check_stmt->execute(['email' => $email]);
                
                if ($check_stmt->rowCount() > 0) {
                    $error = "An application with this corporate email already exists.";
                } else {
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                    
                    // Insert query includes the Company Name and Tax ID fields
                    $stmt = $conn->prepare("
                        INSERT INTO ship_operators (company_name, tax_id, corporate_address, corporate_email, support_phone, password, verification_doc, status) 
                        VALUES (:cname, :tax, :addr, :email, :phone, :pass, :doc, 'Pending')
                    ");
                    
                    $stmt->execute([
                        'cname' => $company_name,
                        'tax'   => $tax_id,
                        'addr'  => $address,
                        'email' => $email,
                        'phone' => $phone,
                        'pass'  => $hashed_password,
                        'doc'   => $doc_path
                    ]);
                    
                    $success = "Application submitted successfully! Our team will review your documents.";
                }
            } catch (PDOException $e) {
                // If columns are missing in your DB, this will output the specific SQL error
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Partner With Us - Ocean Voyage</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    
    <style>
        body {
            /* Background scenic image */
            background: linear-gradient(rgba(0, 0, 0, 0.3), rgba(0, 0, 0, 0.3)), 
                        url('https://images.unsplash.com/photo-1599640842225-85d111c60e6b?q=80&w=1920&auto=format&fit=crop') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .register-card {
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0px 8px 30px rgba(0, 0, 0, 0.2);
            padding: 50px 60px;
            max-width: 850px;
            width: 100%;
        }
        .header-icon {
            width: 60px;
            height: 60px;
            background-color: #0d6efd;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin: 0 auto 20px auto;
            box-shadow: 0 4px 10px rgba(13, 110, 253, 0.3);
        }
        .form-control {
            border: 1px solid #ced4da;
            padding: 12px 15px;
            border-radius: 8px;
            color: #495057;
        }
        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15);
        }
        .form-label {
            font-size: 0.9rem;
            font-weight: 700;
            color: #343a40;
            margin-bottom: 0.5rem;
        }
        .section-title {
            color: #0d6efd;
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: 20px;
            margin-top: 30px;
            display: flex;
            align-items: center;
            border-bottom: 1px solid #e9ecef;
            padding-bottom: 10px;
        }
        .section-title i {
            margin-right: 10px;
            font-size: 1.3rem;
        }
        .btn-submit {
            background-color: #0d6efd;
            border: none;
            padding: 14px;
            font-weight: 800;
            font-size: 1.1rem;
            border-radius: 50rem;
            transition: 0.2s;
        }
        .btn-submit:hover {
            background-color: #0b5ed7;
            transform: translateY(-2px);
        }
        .text-muted-small {
            font-size: 0.8rem;
            color: #6c757d;
        }
        .back-home {
            position: absolute;
            top: 20px;
            left: 30px;
            color: #6c757d;
            text-decoration: none;
            font-weight: 500;
        }
        .back-home:hover {
            color: #0d6efd;
        }
    </style>
</head>
<body>

    <div class="container d-flex justify-content-center">
        <div class="register-card position-relative">
            
            <a href="../index.php" class="back-home"><i class="bi bi-arrow-left"></i> Home</a>

            <div class="header-icon">
                <i class="bi bi-building-add"></i>
            </div>
            <h2 class="fw-bold text-center mb-2" style="font-size: 2.2rem; color: #212529;">Partner With Us</h2>
            <p class="text-center text-muted mb-4 pb-2">Submit your company details for administrative verification.</p>
            
            <?php if ($error): ?>
                <div class="alert alert-danger shadow-sm"><i class="bi bi-exclamation-circle-fill me-2"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success shadow-sm"><i class="bi bi-check-circle-fill me-2"></i> <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                
                <!-- Company Information Section -->
                <div class="section-title mt-0">
                    <i class="bi bi-building"></i> Company Information
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Company Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="company_name" placeholder="e.g. Royal Seas Cruises" required>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">Registration / Tax ID Number <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="tax_id" placeholder="e.g. TAX-12345678" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Headquarters Address</label>
                    <textarea class="form-control" name="corporate_address" rows="3" placeholder="Full corporate address" required></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label">Verification Documents (PDF/JPG) <span class="text-danger">*</span></label>
                    <input class="form-control" type="file" name="verification_doc" accept=".pdf,.jpg,.jpeg,.png" required>
                    <div class="text-muted-small mt-1">You can select and upload multiple files at once (e.g., License, Tax Cert, ID).</div>
                </div>

                <!-- Account Details Section -->
                <div class="section-title">
                    <i class="bi bi-person-badge"></i> Account Details
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Corporate Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="corporate_email" placeholder="admin@company.com" required>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">Support Phone</label>
                        <!-- HTML validation attributes added here for 10 digits -->
                        <input type="tel" class="form-control" name="support_phone" id="support_phone" placeholder="Corporate support number" pattern="[0-9]{10}" maxlength="10" title="Please enter exactly 10 digits" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" name="password" id="password" placeholder="Create a secure password" required minlength="8">
                            <span class="input-group-text bg-white"><i class="bi bi-eye text-muted"></i></span>
                        </div>
                        <div class="text-muted-small mt-1">Min. 8 characters, include a special character (e.g. !@#$%)</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" name="confirm_password" placeholder="Repeat password" required minlength="8">
                            <span class="input-group-text bg-white"><i class="bi bi-eye text-muted"></i></span>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-submit w-100 text-white mt-4 shadow-sm">SUBMIT APPLICATION</button>
                
                <div class="text-center mt-4">
                    <span class="text-muted">Already registered? <a href="operator_login.php" class="text-primary text-decoration-none fw-bold">Sign In</a></span>
                </div>

            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Javascript Real-time Validation for Phone Number -->
    <script>
        // Prevents users from typing letters, spaces, or symbols in the phone field
        document.getElementById('support_phone').addEventListener('input', function (e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    </script>
</body>
</html>