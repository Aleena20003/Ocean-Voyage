
<?php
// File: user/my_bookings.php

require_once '../includes/db.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

if (isset($_GET['success'])) {
    $message = "Voyage successfully booked and payment confirmed!";
}
if (isset($_GET['cancelled'])) {
    $message = "Trip successfully cancelled.";
}

// Handle Trip Cancellation / Deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['cancel_trip']) || isset($_POST['cancel_booking']))) {
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    
    if ($booking_id > 0) {
        try {
            // Delete related payment records first to maintain integrity
            try {
                $p_del = $conn->prepare("DELETE FROM payments WHERE booking_id = :bid");
                $p_del->execute(['bid' => $booking_id]);
            } catch (PDOException $ex) {}

            // Delete booking ensuring it belongs to the logged-in user
            $stmt = $conn->prepare("DELETE FROM bookings WHERE booking_id = :bid AND user_id = :uid");
            $stmt->execute([
                'bid' => $booking_id,
                'uid' => $user_id
            ]);
            
            header("Location: my_bookings.php?cancelled=1");
            exit();
        } catch (PDOException $e) {
            $error = "Could not cancel trip: " . $e->getMessage();
        }
    }
}

// Fetch user bookings with ship details
$bookings = [];
try {
    $stmt = $conn->prepare("
        SELECT b.booking_id, b.ship_id, s.ship_name, s.source, s.destination, s.departure_date, s.arrival_date, s.price, s.image_path
        FROM bookings b
        LEFT JOIN ships s ON b.ship_id = s.ship_id
        WHERE b.user_id = :uid
        ORDER BY b.booking_id DESC
    ");
    $stmt->execute(['uid' => $user_id]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Database Error: " . $e->getMessage();
}
?>

<?php include '../includes/header.php'; ?>

<style>
    body { background-color: #f4f7f6; }
    .dashboard-sidebar { background: white; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden; }
    .dashboard-sidebar .list-group-item { border: none; border-bottom: 1px solid #f1f1f1; padding: 15px 20px; font-weight: 500; color: #495057; text-align: left; }
    .dashboard-sidebar .list-group-item:hover { background-color: #f8f9fa; }
    .dashboard-sidebar .list-group-item.active { background: #0d6efd; color: white; }
    .dashboard-sidebar .list-group-item i { margin-right: 12px; }

    .page-header { border-bottom: 1px solid #e9ecef; padding-bottom: 15px; margin-bottom: 25px; }
    .booking-item-card { background: white; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.04); border: 1px solid #eaeaea; overflow: hidden; margin-bottom: 20px; transition: 0.2s; }
    .booking-item-card:hover { transform: translateY(-2px); box-shadow: 0 6px 25px rgba(0,0,0,0.08); }
    .ship-img { width: 100%; height: 160px; object-fit: cover; }
    .badge-confirmed { background: #d1e7dd; color: #0f5132; font-weight: 700; font-size: 0.75rem; padding: 6px 12px; border-radius: 50rem; }
    .badge-completed { background: #e2e3e5; color: #383d41; font-weight: 700; font-size: 0.75rem; padding: 6px 12px; border-radius: 50rem; }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <!-- Sidebar -->
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                <a href="profile.php" class="list-group-item <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>"><i class="bi bi-person-circle"></i> My Profile</a>
                <a href="search_cruises.php" class="list-group-item <?php echo basename($_SERVER['PHP_SELF']) == 'search_cruises.php' ? 'active' : ''; ?>"><i class="bi bi-search"></i> Search & Book Cruises</a>
                <a href="my_bookings.php" class="list-group-item <?php echo basename($_SERVER['PHP_SELF']) == 'my_bookings.php' ? 'active' : ''; ?>"><i class="bi bi-journal-bookmark-fill"></i> My Bookings</a>
                <a href="travel_history.php" class="list-group-item <?php echo basename($_SERVER['PHP_SELF']) == 'travel_history.php' ? 'active' : ''; ?>"><i class="bi bi-clock-history"></i> Travel History</a>
                <a href="check_in.php" class="list-group-item <?php echo basename($_SERVER['PHP_SELF']) == 'check_in.php' ? 'active' : ''; ?>"><i class="bi bi-person-bounding-box"></i> Check In/Out</a>
                <a href="report_lost_item.php" class="list-group-item <?php echo basename($_SERVER['PHP_SELF']) == 'report_lost_item.php' ? 'active' : ''; ?>"><i class="bi bi-bag-x-fill"></i> Report Lost Item</a>
                <a href="feedback.php" class="list-group-item <?php echo basename($_SERVER['PHP_SELF']) == 'feedback.php' ? 'active' : ''; ?>"><i class="bi bi-chat-left-text-fill"></i> Leave Feedback</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-9 col-xl-10">
            
            <div class="page-header">
                <h2 class="fw-bold text-dark mb-1"><i class="bi bi-journal-bookmark-fill text-primary me-2"></i> My Bookings</h2>
                <p class="text-muted mb-0">Manage your active cruise voyages and tickets.</p>
            </div>

            <?php if($message): ?>
                <div class="alert alert-success shadow-sm rounded-3 p-3 mb-4"><i class="bi bi-check-circle-fill me-2"></i> <?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-danger shadow-sm rounded-3 p-3 mb-4"><i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if (empty($bookings)): ?>
                <div class="card border-0 shadow-sm rounded-4 text-center py-5">
                    <div class="card-body">
                        <i class="bi bi-emoji-smile text-muted display-4 mb-3 d-block"></i>
                        <h4 class="fw-bold text-dark">No Bookings Found</h4>
                        <p class="text-muted mb-4">You haven't booked any voyages yet. Explore our available cruises!</p>
                        <a href="search_cruises.php" class="btn btn-primary px-4 py-2 rounded-pill fw-bold">Search Cruises</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($bookings as $b): 
                        $img = !empty($b['image_path']) ? '../' . $b['image_path'] : '../assets/images/ship_default.jpg';
                        $bid = $b['booking_id'];
                        $status_session = $_SESSION['travel_status'][$bid] ?? '';
                        $is_past_date = (!empty($b['departure_date']) && strtotime($b['departure_date']) < time());
                        $is_completed = ($is_past_date || $status_session === 'Completed');
                    ?>
                        <div class="col-12">
                            <div class="booking-item-card">
                                <div class="row g-0 align-items-center">
                                    <div class="col-md-3">
                                        <img src="<?php echo htmlspecialchars($img); ?>" alt="Ship Image" class="ship-img" onerror="this.src='../assets/images/ship_default.jpg';">
                                    </div>
                                    <div class="col-md-9 p-4">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h4 class="fw-bold text-primary mb-1"><?php echo htmlspecialchars($b['ship_name'] ?? 'Vessel'); ?></h4>
                                                <div class="text-muted small text-uppercase fw-bold">Booking ID: <span class="text-dark">#OV-<?php echo $b['booking_id']; ?></span></div>
                                            </div>
                                            <?php if ($is_completed): ?>
                                                <span class="badge-completed"><i class="bi bi-flag-fill me-1"></i> TRAVEL COMPLETED</span>
                                            <?php else: ?>
                                                <span class="badge-confirmed"><i class="bi bi-check-circle-fill me-1"></i> CONFIRMED</span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="row align-items-center mt-3">
                                            <div class="col-md-4 mb-2 mb-md-0">
                                                <div class="text-muted small text-uppercase fw-bold">Route</div>
                                                <div class="fw-bold text-dark"><i class="bi bi-geo-alt-fill text-danger me-1"></i> <?php echo htmlspecialchars($b['source']); ?> to <?php echo htmlspecialchars($b['destination']); ?></div>
                                            </div>
                                            <div class="col-md-4 mb-3 mb-md-0">
                                                <div class="text-muted small text-uppercase fw-bold">Departure</div>
                                                <div class="fw-bold text-dark"><i class="bi bi-calendar-event me-1"></i> <?php echo !empty($b['departure_date']) ? date('d M Y, h:i A', strtotime($b['departure_date'])) : 'N/A'; ?></div>
                                            </div>
                                            <div class="col-md-4 text-md-end">
                                                <div class="d-flex flex-wrap justify-content-md-end gap-2 align-items-center">
                                                    <?php if (!$is_completed): ?>
                                                        <form method="POST" action="" onsubmit="return confirm('Are you sure you want to cancel this trip?');" class="mb-0">
                                                            <input type="hidden" name="booking_id" value="<?php echo $b['booking_id']; ?>">
                                                            <button type="submit" name="cancel_trip" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-bold">Cancel Trip</button>
                                                        </form>

                                                        <a href="check_in.php?booking_id=<?php echo $b['booking_id']; ?>" class="btn btn-success btn-sm rounded-pill px-3 fw-bold"><i class="bi bi-check-circle me-1"></i> Check-In Now</a>
                                                    <?php endif; ?>
                                                    
                                                    <a href="download_ticket.php?booking_id=<?php echo $b['booking_id']; ?>" target="_blank" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold"><i class="bi bi-ticket-fill me-1"></i> E-Ticket</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>