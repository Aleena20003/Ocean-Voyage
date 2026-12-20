<?php
// Database connection settings
$host = 'localhost';
$dbname = 'ocean_voyage';
$db_user = 'root'; // Update with your database username if different
$db_pass = '';     // Update with your database password if different

$feedback_msg = '';
$feedback_class = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // Initialize PDO connection
        $pdo = new PDO("mysql:host=$host;dbname=$dbname", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Safely collect form data using ?? '' to prevent Undefined Variable warnings
        $name = htmlspecialchars(trim($_POST['full_name'] ?? ''));
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $phone = trim($_POST['phone'] ?? '');
        $address = htmlspecialchars(trim($_POST['address'] ?? ''));
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Backend Validation
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $feedback_msg = "Please enter a valid email address.";
            $feedback_class = "alert-danger";
        } elseif (!preg_match("/^[0-9]{10}$/", $phone)) {
            $feedback_msg = "Phone number must be exactly 10 digits.";
            $feedback_class = "alert-danger";
        } elseif (strlen($password) < 8) {
            $feedback_msg = "Password must be at least 8 characters long.";
            $feedback_class = "alert-danger";
        } elseif ($password !== $confirm_password) {
            $feedback_msg = "Passwords do not match.";
            $feedback_class = "alert-danger";
        } else {
            // Check if the email is already registered in the 'users' table
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                $feedback_msg = "An account with this email already exists.";
                $feedback_class = "alert-warning";
            } else {
                // Hash the password securely
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                
                // Default image placeholder or NULL since your database allows NULL
                $default_image = NULL;

                // Insert into the 'users' table using the correct column names
                $insertStmt = $pdo->prepare("INSERT INTO users (name, email, phone, address, password, profile_image) VALUES (?, ?, ?, ?, ?, ?)");
                $insertStmt->execute([$name, $email, $phone, $address, $hashed_password, $default_image]);
                
                $feedback_msg = "Account created successfully! You can now log in.";
                $feedback_class = "alert-success";
            }
        }
    } catch (PDOException $e) {
        $feedback_msg = "Database Error: " . $e->getMessage();
        $feedback_class = "alert-danger";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ocean Voyage - Create Account</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            /* Adds a dark gradient overlay on top of the background image for better contrast */
            background: linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.4)), 
                        url('https://images.unsplash.com/photo-1599640842225-85d111c60e6b?q=80&w=1920&auto=format&fit=crop') no-repeat center center fixed; 
            background-size: cover;
        }
        .register-card {
            background-color: #ffffff;
            border-radius: 20px;
            box-shadow: 0px 15px 40px rgba(0, 0, 0, 0.3);
            padding: 40px;
            max-width: 750px;
            width: 100%;
        }
        .form-control {
            background-color: #f4f6f9;
            border: none;
            padding: 12px 15px;
            border-radius: 8px;
        }
        .form-control:focus {
            background-color: #e9ecef;
            box-shadow: none;
        }
        .btn-primary {
            background-color: #0d6efd;
            border: none;
            padding: 12px;
            font-weight: bold;
            font-size: 1.1rem;
            border-radius: 8px;
        }
        .form-label {
            font-size: 0.95rem;
            margin-bottom: 0.4rem;
        }
    </style>
</head>
<body class="d-flex justify-content-center align-items-center vh-100 p-3">

    <div class="register-card">
        <div class="text-center mb-4">
            <h2 class="text-primary fw-bold">🌊 Ocean Voyage</h2>
            <p class="text-muted">Create a passenger account to book your next journey.</p>
        </div>

        <!-- Display feedback alerts -->
        <?php if (!empty($feedback_msg)): ?>
            <div class="alert <?php echo $feedback_class; ?> text-center" role="alert">
                <?php echo $feedback_msg; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="full_name" name="full_name" placeholder="John Doe" required>
                </div>
                
                <div class="col-md-6">
                    <label for="email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" required>
                </div>

                <div class="col-md-6">
                    <label for="phone" class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                    <input type="tel" class="form-control" id="phone" name="phone" placeholder="1234567890" pattern="[0-9]{10}" maxlength="10" title="Please enter exactly 10 digits" required>
                </div>

                <div class="col-md-6">
                    <label for="address" class="form-label fw-semibold">Home Address <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="address" name="address" placeholder="City, State" required>
                </div>

                <div class="col-md-6">
                    <label for="password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Create a password" minlength="8" required>
                    <small class="text-muted d-block mt-1" style="font-size: 0.8rem;">Min. 8 characters</small>
                </div>

                <div class="col-md-6">
                    <label for="confirm_password" class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Repeat password" minlength="8" required>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary w-100">CREATE ACCOUNT</button>
            </div>

            <div class="text-center mt-3">
                <span class="text-muted" style="font-size: 0.95rem;">Already have an account? <a href="login.php" class="text-primary text-decoration-none fw-bold">Sign in here</a></span>
            </div>
        </form>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Real-time phone number input restriction -->
    <script>
        document.getElementById('phone').addEventListener('input', function (e) {
            // Strips out any characters that are not numbers 0-9
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    </script>
</body>
</html>