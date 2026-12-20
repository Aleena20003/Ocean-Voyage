<?php
// File: user/check_in.php
require_once '../includes/db.php';

// Set timezone to strictly enforce the 1-hour Check-In window
date_default_timezone_set('Asia/Kolkata');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$error = '';

// Handle Check-In / Check-Out Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id']) && isset($_POST['action'])) {
    $b_id = (int)$_POST['booking_id'];
    $action = $_POST['action'];
    
    try {
        $new_status = ($action === 'check_in') ? 'Checked-In' : 'Checked-Out';
        
        // Try updating the check_in_status column
        $stmt = $conn->prepare("UPDATE bookings SET check_in_status = :st WHERE booking_id = :id AND user_id = :uid");
        $stmt->execute(['st' => $new_status, 'id' => $b_id, 'uid' => $user_id]);
        
        header("Location: check_in.php");
        exit();
    } catch (PDOException $e) {
        // Fallback just in case the primary key is named 'id' instead of 'booking_id'
        try {
            $stmt = $conn->prepare("UPDATE bookings SET check_in_status = :st WHERE id = :id AND user_id = :uid");
            $stmt->execute(['st' => $new_status, 'id' => $b_id, 'uid' => $user_id]);
            header("Location: check_in.php");
            exit();
        } catch (PDOException $e2) {
            $error = "Update Error: Make sure your bookings table has a 'check_in_status' column.";
        }
    }
}

// Fetch Active Bookings safely via PHP
$active_bookings = [];
try {
    $sql = "
        SELECT b.*, s.ship_name, s.source, s.destination, s.departure_date 
        FROM bookings b
        JOIN ships s ON b.ship_id = s.ship_id 
        WHERE b.user_id = :uid
        ORDER BY s.departure_date ASC
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute(['uid' => $user_id]);
    $all_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($all_bookings as $booking) {
        
        // Hide past ships (We use '-1 day' to ensure today's ships ALWAYS show up regardless of timezone)
        if (strtotime($booking['departure_date']) < strtotime('-1 day')) {
            continue; 
        }

        // Hide cancelled bookings safely
        $general_status = '';
        if (isset($booking['status'])) {
            $general_status = strtolower(trim((string)$booking['status']));
        } elseif (isset($booking['booking_status'])) {
            $general_status = strtolower(trim((string)$booking['booking_status']));
        }

        if ($general_status === 'cancelled' || $general_status === 'canceled') {
            continue;
        }

        // Figure out the check-in status safely
        $ci_raw = 'Pending';
        if (!empty($booking['check_in_status'])) {
            $ci_raw = $booking['check_in_status'];
        } elseif (!empty($booking['checkin_status'])) {
            $ci_raw = $booking['checkin_status'];
        }
        
        $ci_status = strtolower(trim((string)$ci_raw));

        // Skip bookings that are already checked out (This is why your screen was blank after checking out)
        if ($ci_status === 'checked-out' || $ci_status === 'completed') {
            continue;
        }

        // Standardize the display format
        if ($ci_status === 'checked-in' || $ci_status === 'checked in') {
            $booking['display_status'] = 'Checked-In';
        } else {
            $booking['display_status'] = 'Pending';
        }

        // Safely map the booking ID
        $booking['real_booking_id'] = isset($booking['booking_id']) ? $booking['booking_id'] : (isset($booking['id']) ? $booking['id'] : 0);
        
        $active_bookings[] = $booking;
    }

} catch (PDOException $e) {
    $error = "Database Error: " . $e->getMessage();
}
?>

<?php include '../includes/header.php'; ?>

<style>
    body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    
    .dashboard-sidebar { background: white; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden; }
    .dashboard-sidebar .list-group-item { border: none; border-bottom: 1px solid #f1f1f1; padding: 15px 20px; font-weight: 500; color: #495057; }
    .dashboard-sidebar .list-group-item:hover { background-color: #f8f9fa; }
    .dashboard-sidebar .list-group-item.active { background: #0d6efd; color: white; border-left: 4px solid #0a58ca; }
    .dashboard-sidebar .list-group-item i { margin-right: 12px; width: 20px; text-align: center; }

    .checkin-card { background: white; border-radius: 12px; border: 1px solid #dee2e6; box-shadow: 0 4px 15px rgba(0,0,0,0.02); padding: 25px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; transition: 0.2s; }
    .checkin-card:hover { border-color: #b6d4fe; box-shadow: 0 6px 20px rgba(13, 110, 253, 0.08); }
    
    .ship-title { font-weight: 800; font-size: 1.25rem; color: #0d6efd; text-transform: capitalize; margin-bottom: 5px; }
    .booking-id { font-size: 0.85rem; font-weight: 700; color: #6c757d; margin-bottom: 15px; }
    
    .info-group { margin-bottom: 10px; font-size: 0.95rem; color: #495057; }
    .info-group i { color: #dc3545; margin-right: 8px; width: 16px; text-align: center; }
    .info-group .date-icon { color: #6c757d; }
    
    .status-badge { padding: 8px 16px; border-radius: 50rem; font-weight: 700; font-size: 0.85rem; display: inline-block; margin-bottom: 15px; }
    .status-pending { background: #fff3cd; color: #856404; }
    .status-checkedin { background: #d1e7dd; color: #0f5132; }
    .status-locked { background: #e2e3e5; color: #383d41; }
    
    .btn-action { font-weight: 700; padding: 10px 25px; border-radius: 8px; text-transform: uppercase; letter-spacing: 0.5px; transition: 0.2s; }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <!-- Sidebar -->
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                <a href="profile.php" class="list-group-item"><i class="bi bi-person-circle"></i> My Profile</a>
                <a href="search_cruises.php" class="list-group-item"><i class="bi bi-search"></i> Search & Book Cruises</a>
                <a href="my_bookings.php" class="list-group-item"><i class="bi bi-journal-bookmark-fill"></i> My Bookings</a>
                <a href="check_in.php" class="list-group-item active"><i class="bi bi-person-badge-fill"></i> Check In/Out</a>
                <a href="report_lost_item.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Report Lost Item</a>
                <a href="feedback.php" class="list-group-item"><i class="bi bi-chat-left-text-fill"></i> Leave Feedback</a>
                <a href="logout.php" class="list-group-item text-danger mt-3 border-top"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-9 col-xl-10">
            <h2 class="fw-bold text-dark mb-2"><i class="bi bi-person-badge text-primary me-2"></i> Voyage Check-In & Check-Out</h2>
            <p class="text-muted mb-4">Manage your active boarding status for your booked cruises. Check-in opens exactly 1 hour before departure.</p>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger shadow-sm border-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <h5 class="fw-bold mb-3">Select Active Booking</h5>

            <?php if (count($active_bookings) > 0): ?>
                <?php foreach ($active_bookings as $booking): 
                    
                    // --- TIME LOCK LOGIC ---
                    $departure_timestamp = strtotime($booking['departure_date']);
                    $current_timestamp = time();
                    $seconds_to_departure = $departure_timestamp - $current_timestamp;
                    
                    // Check-in opens exactly 1 hour (3600 seconds) before departure
                    $checkin_open = ($seconds_to_departure <= 3600);
                ?>
                    <div class="checkin-card">
                        <div>
                            <div class="ship-title"><?php echo htmlspecialchars($booking['ship_name']); ?></div>
                            <div class="booking-id">BOOKING ID: #OV-<?php echo htmlspecialchars($booking['real_booking_id']); ?> | SEAT: <?php echo htmlspecialchars($booking['seat_number'] ?? 'N/A'); ?></div>
                            
                            <div class="info-group">
                                <i class="bi bi-geo-alt-fill"></i> <?php echo htmlspecialchars($booking['source']); ?> to <?php echo htmlspecialchars($booking['destination']); ?>
                            </div>
                            <div class="info-group">
                                <i class="bi bi-calendar-event date-icon"></i> <?php echo date('d M Y, h:i A', $departure_timestamp); ?>
                            </div>
                        </div>
                        
                        <div class="text-end">
                            <?php if ($booking['display_status'] === 'Pending'): ?>
                                
                                <?php if (!$checkin_open): ?>
                                    <!-- LOCKED STATE: Too early to check in -->
                                    <div class="status-badge status-locked"><i class="bi bi-lock-fill me-1"></i> Locked</div>
                                    <div class="text-muted small fw-bold mb-2">Opens 1 hr before departure</div>
                                    <button type="button" class="btn btn-secondary btn-action shadow-sm disabled" style="opacity: 0.6;">
                                        <i class="bi bi-clock-history me-2"></i> Too Early
                                    </button>
                                <?php else: ?>
                                    <!-- UNLOCKED STATE: Within 1 hour of departure -->
                                    <div class="status-badge status-pending"><i class="bi bi-hourglass-split me-1"></i> Check-In Open</div>
                                    <form method="POST" action="check_in.php">
                                        <input type="hidden" name="booking_id" value="<?php echo $booking['real_booking_id']; ?>">
                                        <input type="hidden" name="action" value="check_in">
                                        <button type="submit" class="btn btn-success btn-action shadow-sm"><i class="bi bi-check-circle-fill me-2"></i> Check-In Now</button>
                                    </form>
                                <?php endif; ?>

                            <?php elseif ($booking['display_status'] === 'Checked-In'): ?>
                                <!-- ALREADY CHECKED IN: Show Check-Out button -->
                                <div class="status-badge status-checkedin"><i class="bi bi-shield-check me-1"></i> Checked-In / Onboard</div>
                                <form method="POST" action="check_in.php" onsubmit="return confirm('Are you sure you want to Check-Out? This will complete and archive your voyage.');">
                                    <input type="hidden" name="booking_id" value="<?php echo $booking['real_booking_id']; ?>">
                                    <input type="hidden" name="action" value="check_out">
                                    <button type="submit" class="btn btn-danger btn-action shadow-sm"><i class="bi bi-box-arrow-right me-2"></i> Check-Out</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="alert alert-info border-info" style="background-color: #e0f3ff; color: #005a9e;">
                    <i class="bi bi-info-circle-fill me-2"></i> You have no active bookings requiring check-in at this time.
                </div>
            <?php endif; ?>
            
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include '../includes/footer.php'; ?>