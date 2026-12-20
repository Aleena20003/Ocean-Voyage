<?php
// File: user/travel_history.php
require_once '../includes/db.php';


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch completed or past bookings
$history = [];
try {
    $stmt = $conn->prepare("
        SELECT b.booking_id, s.ship_name, s.source, s.destination, s.departure_date, s.arrival_date, s.price, s.image_path
        FROM bookings b
        LEFT JOIN ships s ON b.ship_id = s.ship_id
        WHERE b.user_id = :uid
        ORDER BY b.booking_id DESC
    ");
    $stmt->execute(['uid' => $user_id]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}
?>

<?php include '../includes/header.php'; ?>

<style>
    body { background-color: #f4f7f6; }
    .dashboard-sidebar { background: white; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden; }
    .dashboard-sidebar .list-group-item { border: none; border-bottom: 1px solid #f1f1f1; padding: 15px 20px; font-weight: 500; color: #495057; text-align: left; }
    .dashboard-sidebar .list-group-item:hover { background-color: #f8f9fa; }
    .dashboard-sidebar .list-group-item.active { background: #0d6efd; color: white; }
    .dashboard-sidebar .list-group-item i { margin-right: 12px; }
    .history-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); border: 1px solid #eaeaea; margin-bottom: 15px; }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
         <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                <a href="profile.php" class="list-group-item"><i class="bi bi-person-circle"></i> My Profile</a>
                <a href="search_cruises.php" class="list-group-item"><i class="bi bi-search"></i> Search & Book Cruises</a>
                <a href="my_bookings.php" class="list-group-item"><i class="bi bi-journal-bookmark-fill"></i> My Bookings</a>
                <a href="travel_history.php" class="list-group-item active"><i class="bi bi-clock-history"></i> Travel History</a>
                <a href="check_in.php" class="list-group-item"><i class="bi bi-person-bounding-box"></i>check in/out</a>
                <a href="report_lost_item.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Report Lost Item</a>
                <a href="feedback.php" class="list-group-item"><i class="bi bi-chat-left-text-fill"></i> Leave Feedback</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <div class="col-md-9 col-lg-9 col-xl-10">
            <div class="border-bottom pb-3 mb-4">
                <h2 class="fw-bold text-dark mb-1"><i class="bi bi-clock-history text-primary me-2"></i> Travel History</h2>
                <p class="text-muted mb-0">Review your past voyages and completed cruise journeys.</p>
            </div>

            <?php if (empty($history)): ?>
                <div class="card border-0 shadow-sm rounded-4 text-center py-5">
                    <div class="card-body">
                        <i class="bi bi-compass text-muted display-4 mb-3 d-block"></i>
                        <h4 class="fw-bold text-dark">No Travel History Yet</h4>
                        <p class="text-muted">Your completed voyages will appear here once you travel.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($history as $h): ?>
                    <div class="history-card">
                        <div class="row align-items-center">
                            <div class="col-md-3">
                                <h5 class="fw-bold text-primary mb-1"><?php echo htmlspecialchars($h['ship_name']); ?></h5>
                                <span class="badge bg-secondary">Ref: #OV-<?php echo $h['booking_id']; ?></span>
                            </div>
                            <div class="col-md-4">
                                <span class="text-muted small">Route</span>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($h['source']); ?> &rarr; <?php echo htmlspecialchars($h['destination']); ?></div>
                            </div>
                            <div class="col-md-3">
                                <span class="text-muted small">Departure Date</span>
                                <div class="fw-bold text-dark"><?php echo !empty($h['departure_date']) ? date('d M Y', strtotime($h['departure_date'])) : 'N/A'; ?></div>
                            </div>
                            <div class="col-md-2 text-md-end mt-3 mt-md-0">
                                <span class="badge bg-success px-3 py-2">Completed</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>