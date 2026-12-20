<?php
// File: user/feedback.php
require_once '../includes/db.php';

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Fetch available ships for the dropdown
$ships = [];
try {
    $stmt = $conn->prepare("SELECT ship_id, ship_name FROM ships ORDER BY ship_name ASC");
    $stmt->execute();
    $ships = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // If it fails, the array remains empty
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // We now grab ship_id instead of subject
    $ship_id = (int)$_POST['ship_id'];
    $rating = (int)$_POST['rating'];
    $comments = trim($_POST['message']); // The form textarea is still named 'message'

    if (empty($ship_id) || empty($rating) || empty($comments)) {
        $error = "Please fill in all fields.";
    } else {
        try {
            // FIXED: Updated SQL to match your exact database columns!
            $sql = "INSERT INTO feedback (user_id, ship_id, rating, comments) VALUES (:uid, :sid, :rat, :com)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                'uid' => $user_id,
                'sid' => $ship_id,
                'rat' => $rating,
                'com' => $comments
            ]);
            $message = "Thank you! Your feedback has been submitted successfully.";
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}
?>

<?php include '../includes/header.php'; ?>

<style>
    body { background-color: #f4f7f6; }
    
    /* Uniform Sidebar with Icons */
    .dashboard-sidebar {
        background: white; border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden;
    }
    .dashboard-sidebar .list-group-item {
        border: none; border-bottom: 1px solid #f1f1f1;
        padding: 15px 20px; font-weight: 500; color: #495057;
        transition: background-color 0.2s ease;
        text-align: left;
    }
    .dashboard-sidebar .list-group-item:last-child { border-bottom: none; }
    .dashboard-sidebar .list-group-item:hover { background-color: #f8f9fa; }
    .dashboard-sidebar .list-group-item.active {
        background: #0052D4; color: white; border-color: #0052D4;
    }
    .dashboard-sidebar .list-group-item i {
        font-size: 1.1rem; margin-right: 12px; vertical-align: text-bottom;
    }
    .dashboard-sidebar .list-group-item.text-danger i {
        color: inherit;
    }

    .page-header {
        border-bottom: 2px solid #e9ecef;
        padding-bottom: 15px;
        margin-bottom: 30px;
    }

    /* Form & Card Styling */
    .custom-card {
        border: none;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        background: white;
        overflow: hidden;
    }
    .form-control, .form-select {
        background-color: #f8f9fa;
        border: 1px solid #e9ecef;
        padding: 12px 15px;
        border-radius: 8px;
    }
    .form-control:focus, .form-select:focus {
        background-color: #fff;
        border-color: #0052D4;
        box-shadow: 0 0 0 0.25rem rgba(0, 82, 212, 0.1);
    }
    .form-label {
        font-weight: 600;
        color: #495057;
        margin-bottom: 8px;
    }
    
    /* Star Rating Radio Buttons */
    .rating-group {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
    }
    .rating-btn {
        flex: 1;
        text-align: center;
    }
    .rating-btn input[type="radio"] {
        display: none;
    }
    .rating-btn label {
        display: block;
        padding: 12px 10px;
        background: #f8f9fa;
        border: 2px solid #e9ecef;
        border-radius: 10px;
        cursor: pointer;
        font-weight: bold;
        color: #6c757d;
        transition: all 0.2s ease;
    }
    .rating-btn input[type="radio"]:checked + label {
        background: #fff3cd;
        border-color: #ffc107;
        color: #856404;
    }
    .rating-btn i {
        color: #ffc107;
        font-size: 1.2rem;
        margin-bottom: 5px;
        display: block;
    }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <!-- Sidebar Navigation -->
          
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                <a href="profile.php" class="list-group-item"><i class="bi bi-person-circle"></i> My Profile</a>
                <a href="search_cruises.php" class="list-group-item"><i class="bi bi-search"></i> Search & Book Cruises</a>
                <a href="my_bookings.php" class="list-group-item"><i class="bi bi-journal-bookmark-fill"></i> My Bookings</a>
                <a href="travel_history.php" class="list-group-item"><i class="bi bi-clock-history"></i> Travel History</a>
                <a href="check_in.php" class="list-group-item"><i class="bi bi-person-bounding-box"></i>check in/out</a>
                <a href="report_lost_item.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Report Lost Item</a>
                <a href="feedback.php" class="list-group-item active"><i class="bi bi-chat-left-text-fill"></i> Leave Feedback</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-9 col-xl-10">
            
            <div class="page-header">
                <h2 class="fw-bold text-dark mb-0"><i class="bi bi-chat-heart-fill text-primary me-2"></i> Feedback & Reviews</h2>
                <p class="text-muted mt-1 mb-0">Help us improve your experience by sharing your thoughts with our team.</p>
            </div>

            <?php if($message): ?>
                <div class="alert alert-success shadow-sm fw-bold rounded-4 p-3"><i class="bi bi-check-circle-fill me-2 fs-5 align-middle"></i> <?php echo $message; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-danger shadow-sm rounded-4 p-3"><i class="bi bi-exclamation-triangle-fill me-2 fs-5 align-middle"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="row justify-content-center">
                <div class="col-xl-8 col-lg-10">
                    <div class="card custom-card">
                        <div class="card-header bg-white border-0 pt-4 pb-2 px-4">
                            <h4 class="fw-bold text-dark mb-0">Submit Your Feedback</h4>
                        </div>
                        <div class="card-body p-4">
                            <form method="POST" action="">
                                
                                <div class="mb-4">
                                    <label class="form-label">Which ship did you travel on? <span class="text-danger">*</span></label>
                                    <select name="ship_id" class="form-select" required>
                                        <option value="" disabled selected>Select a vessel...</option>
                                        <?php if (!empty($ships)): ?>
                                            <?php foreach ($ships as $ship): ?>
                                                <option value="<?php echo htmlspecialchars($ship['ship_id']); ?>">
                                                    <?php echo htmlspecialchars($ship['ship_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <option value="" disabled>No ships available in database</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label">How would you rate your overall experience? <span class="text-danger">*</span></label>
                                    <div class="rating-group">
                                        <div class="rating-btn">
                                            <input type="radio" id="star1" name="rating" value="1" required>
                                            <label for="star1"><i class="bi bi-star-fill"></i> 1 - Poor</label>
                                        </div>
                                        <div class="rating-btn">
                                            <input type="radio" id="star2" name="rating" value="2">
                                            <label for="star2"><i class="bi bi-star-fill"></i> 2 - Fair</label>
                                        </div>
                                        <div class="rating-btn">
                                            <input type="radio" id="star3" name="rating" value="3">
                                            <label for="star3"><i class="bi bi-star-fill"></i> 3 - Good</label>
                                        </div>
                                        <div class="rating-btn">
                                            <input type="radio" id="star4" name="rating" value="4">
                                            <label for="star4"><i class="bi bi-star-fill"></i> 4 - Great</label>
                                        </div>
                                        <div class="rating-btn">
                                            <input type="radio" id="star5" name="rating" value="5">
                                            <label for="star5"><i class="bi bi-star-fill"></i> 5 - Excellent</label>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label">Your Comments <span class="text-danger">*</span></label>
                                    <textarea name="message" class="form-control" rows="5" placeholder="Tell us more about your experience..." required></textarea>
                                </div>
                                
                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary px-5 py-2 fw-bold rounded-pill shadow-sm">
                                        <i class="bi bi-send-fill me-2"></i> Send Feedback
                                    </button>
                                </div>
                                
                            </form>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>