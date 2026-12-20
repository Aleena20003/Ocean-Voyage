<?php
// File: admin/view_feedback.php
require_once '../includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Fetch all feedback joining with users and ships
$stmt = $conn->query("
    SELECT f.*, u.name AS passenger_name, s.ship_name 
    FROM feedback f 
    JOIN users u ON f.user_id = u.user_id 
    JOIN ships s ON f.ship_id = s.ship_id 
    ORDER BY f.feedback_date DESC
");
$feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include '../includes/header.php'; ?>

<div class="row mt-4">
    
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                <a href="profile.php" class="list-group-item"><i class="bi bi-person-circle"></i> My Profile</a>
                <a href="search_cruises.php" class="list-group-item"><i class="bi bi-search"></i> Search & Book Cruises</a>
                <a href="my_bookings.php" class="list-group-item"><i class="bi bi-journal-bookmark-fill"></i> My Bookings</a>
                <a href="travel_history.php" class="list-group-item"><i class="bi bi-clock-history"></i> Travel History</a>
                <a href="check_in.php" class="list-group-item active"><i class="bi bi-clock-history"></i>check in/out</a>
                <a href="report_lost_item.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Report Lost Item</a>
                <a href="feedback.php" class="list-group-item"><i class="bi bi-chat-left-text-fill"></i> Leave Feedback</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
    <div class="col-md-9">
        <h2>Passenger Feedback Reports</h2>
        <hr>
        
        <div class="table-responsive">
            <table class="table table-bordered table-striped shadow-sm">
                <thead class="table-dark">
                    <tr>
                        <th>Date</th>
                        <th>Passenger</th>
                        <th>Ship Name</th>
                        <th>Rating</th>
                        <th>Comments</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($feedbacks) > 0): ?>
                        <?php foreach($feedbacks as $fb): ?>
                        <tr>
                            <td><?php echo date('d M Y', strtotime($fb['feedback_date'])); ?></td>
                            <td><?php echo htmlspecialchars($fb['passenger_name']); ?></td>
                            <td><?php echo htmlspecialchars($fb['ship_name']); ?></td>
                            <td>
                                <?php echo str_repeat('⭐', $fb['rating']); ?>
                                (<?php echo $fb['rating']; ?>/5)
                            </td>
                            <td><?php echo nl2br(htmlspecialchars($fb['comments'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center">No feedback received yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>