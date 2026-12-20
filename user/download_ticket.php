
<?php
// File: user/download_ticket.php
require_once '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

$ticket = null;
$passenger_name = $_SESSION['username'] ?? 'Valued Passenger';
$payment_amount = 0.00;
$payment_status = "CONFIRMED";
$seat_display = "Standard Seating";
$passengers_count = 1;
$cabin_type = "Standard";

try {
    // Fetch booking and ship details
    $stmt = $conn->prepare("
        SELECT b.booking_id, b.ship_id, b.booking_date, b.user_id,
               s.ship_name, s.source, s.destination, s.departure_date, s.ship_type, s.price
        FROM bookings b
        LEFT JOIN ships s ON b.ship_id = s.ship_id
        WHERE b.booking_id = :bid
        LIMIT 1
    ");
    $stmt->execute(['bid' => $booking_id]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($ticket) {
        // Fetch correct user name checking multiple common column names
        if (!empty($ticket['user_id'])) {
            try {
                $u_stmt = $conn->prepare("SELECT * FROM users WHERE user_id = :uid LIMIT 1");
                $u_stmt->execute(['uid' => $ticket['user_id']]);
                $u_res = $u_stmt->fetch(PDO::FETCH_ASSOC);
                if ($u_res) {
                    if (!empty($u_res['username'])) $passenger_name = $u_res['username'];
                    elseif (!empty($u_res['full_name'])) $passenger_name = $u_res['full_name'];
                    elseif (!empty($u_res['name'])) $passenger_name = $u_res['name'];
                }
            } catch (PDOException $ex) {}
        }

        // Fetch payment amount and status
        try {
            $p_stmt = $conn->prepare("SELECT amount, payment_status FROM payments WHERE booking_id = :bid LIMIT 1");
            $p_stmt->execute(['bid' => $booking_id]);
            $p_res = $p_stmt->fetch(PDO::FETCH_ASSOC);
            if ($p_res) {
                $payment_amount = $p_res['amount'];
                $payment_status = $p_res['payment_status'] ?? 'CONFIRMED';
            } else {
                $payment_amount = $ticket['price'] ?? 0.00;
            }
        } catch (PDOException $ex) {
            $payment_amount = $ticket['price'] ?? 0.00;
        }

        // Determine passenger count and seats from payment amount or database records if available
        if ($ticket['price'] > 0) {
            $calculated_pax = round($payment_amount / $ticket['price']);
            if ($calculated_pax > 1) {
                $passengers_count = $calculated_pax;
            }
        }

        // Check if seat_number column exists in bookings table
        try {
            $s_check = $conn->prepare("SELECT seat_number FROM bookings WHERE booking_id = :bid LIMIT 1");
            $s_check->execute(['bid' => $booking_id]);
            $s_res = $s_check->fetch(PDO::FETCH_ASSOC);
            if ($s_res && !empty($s_res['seat_number'])) {
                $seat_display = $s_res['seat_number'];
                $passengers_count = max(1, count(explode(',', $s_res['seat_number'])));
            }
        } catch (PDOException $ex) {}
    }
} catch (PDOException $e) {}

if (!$ticket) {
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'><h3>Booking ID #$booking_id not found in database.</h3><a href='my_bookings.php'>Back to Bookings</a></div>");
}

$passenger_name_upper = strtoupper($passenger_name);
$amount_paid_formatted = number_format((float)$payment_amount, 2);
$cabin_display = strtoupper($ticket['ship_type'] ?? 'Standard');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Ticket #<?php echo $ticket['booking_id']; ?> | Ocean Voyage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; font-family: sans-serif; padding: 40px; }
        .ticket-box { max-width: 700px; background: white; margin: 0 auto; border: 2px dashed #ccc; border-radius: 12px; padding: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .no-print { margin-bottom: 20px; text-align: center; }
        @media print { .no-print { display: none; } body { background: white; padding: 0; } .ticket-box { border: 1px solid #000; } }
    </style>
</head>
<body>
<div class="no-print">
    <button onclick="window.print()" class="btn btn-primary fw-bold px-4 rounded-pill">Print / Save as PDF</button>
    <a href="my_bookings.php" class="btn btn-secondary fw-bold px-4 rounded-pill ms-2">Back to Bookings</a>
</div>

<div class="ticket-box">
    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
        <div>
            <h3 class="fw-bold text-primary mb-0">OCEAN VOYAGE</h3>
            <small class="text-muted">Booking Reference: #OV-<?php echo $ticket['booking_id']; ?> | Date: <?php echo date('d M Y'); ?></small>
        </div>
        <div>
            <span class="badge bg-success px-3 py-2 fs-6 text-uppercase"><?php echo htmlspecialchars($payment_status); ?></span>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-6">
            <span class="text-muted small text-uppercase fw-bold">Passenger Name</span>
            <h5 class="fw-bold text-dark"><?php echo htmlspecialchars($passenger_name_upper); ?></h5>
        </div>
        <div class="col-6">
            <span class="text-muted small text-uppercase fw-bold">Vessel Name</span>
            <h5 class="fw-bold text-dark text-uppercase"><?php echo htmlspecialchars($ticket['ship_name']); ?></h5>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-6">
            <span class="text-muted small text-uppercase fw-bold">Route</span>
            <div class="fw-bold text-dark"><?php echo htmlspecialchars($ticket['source']); ?> &rarr; <?php echo htmlspecialchars($ticket['destination']); ?></div>
        </div>
        <div class="col-6">
            <span class="text-muted small text-uppercase fw-bold">Departure</span>
            <div class="fw-bold text-dark"><?php echo !empty($ticket['departure_date']) ? date('d M Y, h:i A', strtotime($ticket['departure_date'])) : 'N/A'; ?></div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-6">
            <span class="text-muted small text-uppercase fw-bold">Cabin & Seating Details</span>
            <div class="text-dark">Type: <strong><?php echo htmlspecialchars($cabin_display); ?></strong></div>
            <div class="text-dark">Passengers: <strong><?php echo $passengers_count; ?></strong></div>
            <div class="text-dark">Seat(s): <strong class="text-primary"><?php echo htmlspecialchars($seat_display); ?></strong></div>
        </div>
        <div class="col-6">
            <span class="text-muted small text-uppercase fw-bold">Amount Paid</span>
            <h4 class="fw-bold text-success">₹<?php echo $amount_paid_formatted; ?></h4>
        </div>
    </div>

    <div class="text-center text-muted small border-top pt-3">
        Please arrive at the port at least 2 hours before departure. This ticket is required for boarding.
    </div>
</div>
</body>
</html>