<?php
// File: ship/profile.php
require_once '../includes/db.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle Form Submission for Profile Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $updated_name = trim($_POST['full_name']); // Form input is still named 'full_name'
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    // File Upload Logic
    $profile_image = null;
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $filename = $_FILES['profile_pic']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $upload_dir = '../uploads/profiles/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            $new_filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
            $destination = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $destination)) {
                $profile_image = 'uploads/profiles/' . $new_filename;
            } else {
                $error = "Failed to upload image.";
            }
        } else {
            $error = "Invalid file format. Only JPG and PNG are allowed.";
        }
    }

    if (empty($error)) {
        try {
            if ($profile_image) {
                // Try updating with image (Using correct column 'name')
                try {
                    $stmt = $conn->prepare("UPDATE users SET name = :name, email = :email, phone = :phone, address = :addr, profile_image = :img WHERE user_id = :uid");
                    $stmt->execute(['name' => $updated_name, 'email' => $email, 'phone' => $phone, 'addr' => $address, 'img' => $profile_image, 'uid' => $user_id]);
                } catch (PDOException $e) {
                    // Fallback if profile_image column doesn't exist
                    $stmt = $conn->prepare("UPDATE users SET name = :name, email = :email, phone = :phone, address = :addr WHERE user_id = :uid");
                    $stmt->execute(['name' => $updated_name, 'email' => $email, 'phone' => $phone, 'addr' => $address, 'uid' => $user_id]);
                }
            } else {
                // Update without image (Using correct column 'name')
                $stmt = $conn->prepare("UPDATE users SET name = :name, email = :email, phone = :phone, address = :addr WHERE user_id = :uid");
                $stmt->execute(['name' => $updated_name, 'email' => $email, 'phone' => $phone, 'addr' => $address, 'uid' => $user_id]);
            }
            
            // Update session if it's used elsewhere
            $_SESSION['full_name'] = $updated_name;
            $message = "Profile updated successfully!";
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}

// Fetch current user data safely
$user = [];
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = :uid");
    $stmt->execute(['uid' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Could not retrieve user data.";
}

// Ensure we fetch the actual name from the DB for display
$display_name = $user['name'] ?? 'User';

// Generate Initials dynamically based on logged-in user
$name_parts = explode(' ', $display_name);
$initials = strtoupper(substr($name_parts[0], 0, 1) . (isset($name_parts[1]) ? substr($name_parts[1], 0, 1) : ''));
?>

<?php include '../includes/header.php'; ?>

<style>
    body { background-color: #f4f7f6; }
    
    .dashboard-sidebar {
        background: white; border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden;
    }
    .dashboard-sidebar .list-group-item {
        border: none; border-bottom: 1px solid #f1f1f1;
        padding: 15px 20px; font-weight: 500; color: #495057;
        transition: background-color 0.2s ease; text-align: left;
    }
    .dashboard-sidebar .list-group-item:last-child { border-bottom: none; }
    .dashboard-sidebar .list-group-item:hover { background-color: #f8f9fa; }
    .dashboard-sidebar .list-group-item.active {
        background: #0d6efd; color: white; border-color: #0d6efd;
    }
    .dashboard-sidebar .list-group-item i {
        font-size: 1.1rem; margin-right: 12px; vertical-align: text-bottom;
    }
    .dashboard-sidebar .list-group-item.text-danger i { color: inherit; }

    .profile-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        padding: 40px;
        border: none;
    }
    .page-title { font-weight: 800; color: #212529; font-size: 1.8rem; margin-bottom: 5px; }
    .page-subtitle { color: #6c757d; font-size: 0.95rem; margin-bottom: 30px; }
    
    .avatar-wrapper {
        position: relative;
        width: 160px; height: 160px;
        margin: 0 auto 20px;
    }
    .avatar-circle {
        width: 100%; height: 100%;
        border-radius: 50%;
        background-color: #0d6efd;
        color: white;
        display: flex; align-items: center; justify-content: center;
        font-size: 4rem; font-weight: 500; letter-spacing: 2px;
        border: 4px solid #f8f9fa;
        box-shadow: 0 8px 20px rgba(13, 110, 253, 0.2);
        object-fit: cover;
    }
    
    .camera-btn {
        position: absolute;
        bottom: 5px; right: 5px;
        background-color: #0d6efd; color: white;
        width: 40px; height: 40px;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        border: 3px solid white;
        cursor: pointer;
        transition: all 0.2s;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        z-index: 10;
    }
    .camera-btn:hover { background-color: #0b5ed7; transform: scale(1.05); }
    
    .role-badge {
        background-color: #0d6efd; color: white;
        padding: 4px 15px; border-radius: 50rem;
        font-size: 0.75rem; font-weight: 700; text-transform: uppercase;
    }
    
    .form-label { font-weight: 700; color: #495057; font-size: 0.9rem; margin-bottom: 8px; }
    .form-control {
        background-color: #fcfcfc; border: 1px solid #e2e5e8;
        padding: 12px 15px; border-radius: 8px; font-size: 0.95rem; color: #212529;
    }
    .form-control:focus { border-color: #0d6efd; box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25); }
    
    .btn-save {
        background-color: #0d6efd; color: white;
        font-weight: 700; padding: 10px 30px;
        border-radius: 50rem; border: none; transition: all 0.2s;
    }
    .btn-save:hover { background-color: #0b5ed7; transform: translateY(-2px); box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3); }
    
    .divider { border-right: 1px solid #e9ecef; }
    @media (max-width: 991px) { .divider { border-right: none; border-bottom: 1px solid #e9ecef; padding-bottom: 30px; margin-bottom: 30px; } }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <!-- Sidebar Navigation -->
      <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                <a href="profile.php" class="list-group-item active"><i class="bi bi-person-circle"></i> My Profile</a>
                <a href="search_cruises.php" class="list-group-item"><i class="bi bi-search"></i> Search & Book Cruises</a>
                <a href="my_bookings.php" class="list-group-item"><i class="bi bi-journal-bookmark-fill"></i> My Bookings</a>
                <a href="travel_history.php" class="list-group-item"><i class="bi bi-clock-history"></i> Travel History</a>
                <a href="check_in.php" class="list-group-item"><i class="bi bi-person-bounding-box"></i>check in/out</a>
                <a href="report_lost_item.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Report Lost Item</a>
                <a href="feedback.php" class="list-group-item"><i class="bi bi-chat-left-text-fill"></i> Leave Feedback</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-9 col-xl-10">
            
            <div class="profile-card">
                <h2 class="page-title">Manage Profile</h2>
                <p class="page-subtitle">Update your personal details and profile picture.</p>
                
                <?php if($message): ?>
                    <div class="alert alert-success shadow-sm rounded-3 py-2"><i class="bi bi-check-circle-fill me-2"></i> <?php echo $message; ?></div>
                <?php endif; ?>
                <?php if($error): ?>
                    <div class="alert alert-danger shadow-sm rounded-3 py-2"><i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="update_profile" value="1">
                    
                    <div class="row mt-4">
                        <!-- Left Side: Avatar -->
                        <div class="col-lg-4 text-center divider">
                            <div class="avatar-wrapper">
                                <?php if(!empty($user['profile_image'])): ?>
                                    <img src="../<?php echo htmlspecialchars($user['profile_image']); ?>" class="avatar-circle" id="profilePreview" alt="Profile Picture">
                                <?php else: ?>
                                    <div class="avatar-circle" id="profilePreview"><?php echo htmlspecialchars($initials); ?></div>
                                <?php endif; ?>
                                
                                <div class="camera-btn" title="Upload Photo" onclick="document.getElementById('profileUpload').click();">
                                    <i class="bi bi-camera-fill"></i>
                                </div>
                                <input type="file" name="profile_pic" id="profileUpload" accept=".jpg, .jpeg, .png" style="display:none;" onchange="previewImage(this)">
                            </div>
                            
                            <!-- USING $display_name WHICH PULLS FROM THE CORRECT DB COLUMN -->
                            <h4 class="fw-bold text-dark mt-3 mb-1"><?php echo htmlspecialchars($display_name); ?></h4>
                            <span class="role-badge">Passenger</span>
                            <p class="text-muted small mt-3 px-3">Click the camera icon to upload a new photo. (JPG, PNG)</p>
                        </div>
                        
                        <!-- Right Side: Form Details -->
                        <div class="col-lg-8 ps-lg-5">
                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label class="form-label">Full Name</label>
                                    <!-- USING $user['name'] HERE SO THE FIELD POPULATES CORRECTLY -->
                                    <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label class="form-label">Mobile Number</label>
                                    <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label class="form-label">Home Address</label>
                                    <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <hr class="text-muted mt-2 mb-4">
                            
                            <div class="text-end">
                                <button type="submit" class="btn btn-save shadow-sm">Save Changes</button>
                            </div>
                        </div>
                    </div>
                </form>
                
            </div>

        </div>
    </div>
</div>

<script>
    // Live image preview when user selects a file
    function previewImage(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                var preview = document.getElementById('profilePreview');
                if(preview.tagName.toLowerCase() === 'div') {
                    var img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'avatar-circle';
                    img.id = 'profilePreview';
                    preview.parentNode.replaceChild(img, preview);
                } else {
                    preview.src = e.target.result;
                }
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>

<?php include '../includes/footer.php'; ?>