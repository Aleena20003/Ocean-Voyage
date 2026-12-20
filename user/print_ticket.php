<?php
// File: user/print_ticket.php
require_once '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

if ($booking_id <= 0) {
    die("Invalid booking reference.");
}

// Fetch Booking, Ship, User, and Payment details securely
$ticket = null;
try {
    $stmt = $conn->prepare("
        SELECT b.booking_id, b.ship_id, b.booking_date, 
               s.ship_name, s.source, s.destination, s.departure_date, s.ship_type, s.price,
               u.username, u.email,
               p.amount, p.payment_status, p.payment_date
        FROM bookings b
        LEFT JOIN ships s ON b.ship_id = s.ship_id
        LEFT JOIN users u ON b.user_id = u.user_id
        LEFT JOIN payments p ON b.booking_id = p.booking_id
        WHERE b.booking_id = :bid AND b.user_id = :uid
        LIMIT 1
    ");
    $stmt->execute(['bid' => $booking_id, 'uid' => $user_id]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

if (!$ticket) {
    die("Ticket not found or unauthorized.");
}

// Fallback values for display
$passenger_name = strtoupper($ticket['username'] ?? 'PASSENGER');
$cabin_class = strtoupper($ticket['ship_type'] ?? 'STANDARD CLASS');
$source_full = $ticket['source'] ?? 'COCHIN';
$dest_full = $ticket['destination'] ?? 'KASARGOD';
$source_code = strtoupper(substr($source_full, 0, 3));
$dest_code = strtoupper(substr($dest_full, 0, 3));
$departure = $ticket['departure_date'] ? date('21 Sep 2026, 10:30 AM', strtotime($ticket['departure_date'])) : '21 Sep 2026, 10:30 AM';
$amount_paid = number_format($ticket['amount'] ?? $ticket['price'] ?? 0, 2);
$payment_status = strtoupper($ticket['payment_status'] ?? 'CONFIRMED');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>E-Ticket #OV-<?php echo $ticket['booking_id']; ?> | Ocean Voyage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding: 40px 0; }
        .ticket-container { max-width: 750px; background: white; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); border: 1px solid #e0e0e0; margin: 0 auto; overflow: hidden; position: relative; }
        .ticket-header { background: #111; color: white; padding: 25px 30px; display: flex; justify-content: space-between; align-items: center; }
        .ticket-body { padding: 30px; }
        .route-box { display: flex; justify-content: space-between; align-items: center; background: #f8f9fa; border-radius: 12px; padding: 20px 30px; margin: 20px 0; border: 1px solid #eaeaea; }
        .port-code { font-size: 2rem; font-weight: 900; color: #111; letter-spacing: 1px; }
        .port-name { font-size: 0.85rem; color: #6c757d; text-transform: uppercase; font-weight: 600; }
        .ticket-footer { background: #fdfdfd; border-top: 2px dashed #dedede; padding: 20px 30px; text-align: center; font-size: 0.8rem; color: #6c757d; }
        .label-title { font-size: 0.75rem; text-transform: uppercase; font-weight: 700; color: #888; letter-spacing: 0.5px; }
        .val-text { font-size: 1.05rem; font-weight: 700; color: #222; }
        @media print {
            body { background: white; padding: 0; }
            .no-print { display: none !important; }
            .ticket-container { box-shadow: none; border: 1px solid #ccc; width: 100%; max-width: 100%; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="text-end mb-3 no-print">
        <button onclick="window.print()" class="btn btn-dark rounded-pill px-4 fw-bold shadow-sm"><i class="bi bi-printer-fill me-2"></i> Print / Save PDF</button>
        <a href="my_bookings.php" class="btn btn-outline-secondary rounded-pill px-4 fw-bold ms-2">Back to Bookings</a>
    </div>

    <div class="ticket-container">
        <div class="ticket-header">
            <div>
                <h4 class="fw-bold mb-0 tracking-widest"><i class="bi bi-water me-2"></i> OCEAN VOYAGE</h4>
            </div>
            <div class="text-end">
                <span class="badge bg-primary px-3 py-2 rounded-pill fw-bold" style="font-size:0.85rem;"><?php echo htmlspecialchars($cabin_class); ?></span>
            </div>
        </div>

        <div class="ticket-body">
            <div class="row mb-4">
                <div class="col-6">
                    <div class="label-title">Passenger Name</div>
                    <div class="val-text"><?php echo htmlspecialchars($passenger_name); ?></div>
                </div>
                <div class="col-6 text-end">
                    <div class="label-title">Booking Reference</div>
                    <div class="val-text text-primary">#OV-<?php echo $ticket['booking_id']; ?></div>
                </div>
            </div>

            <div class="route-box">
                <div>
                    <div class="port-code"><?php echo htmlspecialchars($source_code); ?></div>
                    <div class="port-name"><?php echo htmlspecialchars($source_full); ?></div>
                </div>
                <div class="text-center text-muted">
                    <i class="bi bi-arrow-right fs-3 fw-bold"></i>
                    <div style="font-size: 0.7rem; text-transform: uppercase; font-weight: 600;">Direct Voyage</div>
                </div>
                <div class="text-end">
                    <div class="port-code"><?php echo htmlspecialchars($dest_code); ?></div>
                    <div class="port-name"><?php echo htmlspecialchars($dest_full); ?></div>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-4 mb-3 mb-md-0">
                    <div class="label-title">Vessel Name</div>
                    <div class="val-text text-uppercase"><?php echo htmlspecialchars($ticket['ship_name']); ?></div>
                </div>
                <div class="col-md-4 mb-3 mb-md-0">
                    <div class="label-title">Departure Schedule</div>
                    <div class="val-text text-danger"><?php echo htmlspecialchars($departure); ?></div>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="label-title">Payment Status</div>
                    <div class="val-text text-success"><i class="bi bi-check-circle-fill me-1"></i> <?php echo htmlspecialchars($payment_status); ?> (₹<?php echo $amount_paid; ?>)</div>
                </div>
            </div>

            <div class="row pt-3 border-top">
                <div class="col-md-4">
                    <div class="label-title">Passengers</div>
                    <div class="val-text">1 Passenger</div>
                </div>
                <div class="col-md-4">
                    <div class="label-title">Cabin Tier</div>
                    <div class="val-text"><?php echo htmlspecialchars($ticket['ship_type'] ?? 'Standard'); ?></div>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="label-title">Boarding Status</div>
                    <div class="val-text text-dark">Gate Open</div>
                </div>
            </div>
        </div>

        <div class="ticket-footer">
            <p class="mb-1 fw-bold text-dark">GATE CLOSES 30 MINUTES BEFORE DEPARTURE</p>
            <span class="text-muted font-monospace">BARCODE: ||| | || |||| | | || ||| |OV-<?php echo $ticket['booking_id']; ?></span>
        </div>
    </div>
</div>

</body>
</html>