<?php
// File: user/ticket.php

// Turn on error reporting temporarily so we can see if anything crashes
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['booking_id'])) {
    header("Location: my_bookings.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$booking_id = (int)$_GET['booking_id'];
$booking = null;
$ship = null;

try {
    // Attempt 1: Fetch using 'booking_id'
    $stmt = $conn->prepare("SELECT * FROM bookings WHERE booking_id = :bid AND user_id = :uid");
    $stmt->execute(['bid' => $booking_id, 'uid' => $user_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Attempt 2: Fallback if the column is named 'id'
    try {
        $stmt = $conn->prepare("SELECT * FROM bookings WHERE id = :bid AND user_id = :uid");
        $stmt->execute(['bid' => $booking_id, 'uid' => $user_id]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e2) {
        die("<div style='padding:20px; color:red; font-family:sans-serif;'><strong>Database Error:</strong> " . $e2->getMessage() . "</div>");
    }
}

if (!$booking) {
    die("<div style='padding:20px; font-family:sans-serif;'>Ticket not found. It may have been deleted or you don't have permission to view it.</div>");
}

try {
    // Fetch Ship Details safely
    $ship_id = $booking['ship_id'] ?? 0;
    if ($ship_id > 0) {
        $s_stmt = $conn->prepare("SELECT * FROM ships WHERE ship_id = :sid");
        $s_stmt->execute(['sid' => $ship_id]);
        $ship = $s_stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    // Ignore ship lookup failure so the ticket still prints
}

$status = strtoupper($booking['status'] ?? $booking['payment_status'] ?? 'CONFIRMED');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Ticket #OV-<?php echo htmlspecialchars($booking_id); ?> | Ocean Voyage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #f1f3f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding: 40px 20px; }
        
        .ticket-wrapper { max-width: 800px; margin: 0 auto; }
        
        .ticket {
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            display: flex;
            overflow: hidden;
            position: relative;
        }
        
        /* Left Side (Main Ticket Info) */
        .ticket-main { flex: 2; padding: 30px; position: relative; border-right: 2px dashed #e0e0e0; }
        .ticket-main::after, .ticket-main::before {
            content: ''; position: absolute; width: 30px; height: 30px;
            background-color: #f1f3f6; border-radius: 50%; right: -16px;
        }
        .ticket-main::before { top: -15px; }
        .ticket-main::after { bottom: -15px; }
        
        .ticket-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f1f1f1; padding-bottom: 20px; margin-bottom: 20px; }
        .brand { font-size: 1.5rem; font-weight: 800; color: #0a192f; text-transform: uppercase; letter-spacing: 1px; }
        .status-badge { background: #d1e7dd; color: #0f5132; padding: 5px 15px; border-radius: 50rem; font-size: 0.8rem; font-weight: 700; }
        .status-cancelled { background: #f8d7da; color: #842029; }
        
        .route-info { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .port { text-align: center; }
        .port-code { font-size: 2.2rem; font-weight: 800; color: #0d6efd; line-height: 1; }
        .port-name { font-size: 0.85rem; color: #6c757d; text-transform: uppercase; font-weight: 600; letter-spacing: 1px; }
        .ship-icon { font-size: 2rem; color: #adb5bd; }
        
        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .detail-item label { font-size: 0.75rem; text-transform: uppercase; color: #878787; font-weight: 700; display: block; margin-bottom: 2px; }
        .detail-item span { font-size: 1rem; font-weight: 600; color: #212529; }
        
        /* Right Side (Stub / Barcode) */
        .ticket-stub { flex: 1; background-color: #0a192f; color: white; padding: 30px; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; }
        .barcode { width: 100%; height: 60px; background: repeating-linear-gradient(90deg, #fff, #fff 2px, transparent 2px, transparent 4px, #fff 4px, #fff 5px, transparent 5px, transparent 8px); margin: 20px 0; opacity: 0.8; }
        .ticket-num { font-family: monospace; font-size: 1.2rem; letter-spacing: 2px; }
        
        .btn-print { background: #0d6efd; color: white; border: none; padding: 12px 30px; border-radius: 50rem; font-weight: bold; margin-top: 30px; display: inline-flex; align-items: center; gap: 10px; transition: 0.3s; }
        .btn-print:hover { background: #0b5ed7; transform: translateY(-2px); }
        .btn-back { color: #6c757d; text-decoration: none; font-weight: 600; margin-left: 20px; }
        
        @media print {
            body { background: white; padding: 0; }
            .btn-print, .btn-back { display: none !important; }
            .ticket { box-shadow: none; border: 1px solid #ccc; }
        }
    </style>
</head>
<body>

<div class="ticket-wrapper">
    <div class="ticket">
        
        <!-- Main Ticket Area -->
        <div class="ticket-main">
            <div class="ticket-header">
                <div class="brand"><i class="bi bi-water text-primary"></i> Ocean Voyage</div>
                <div class="status-badge <?php echo ($status === 'CANCELLED') ? 'status-cancelled' : ''; ?>">
                    <?php echo htmlspecialchars($status); ?>
                </div>
            </div>
            
            <h5 class="fw-bold mb-4"><?php echo htmlspecialchars($ship['ship_name'] ?? 'Vessel TBD'); ?></h5>
            
            <div class="route-info">
                <div class="port">
                    <div class="port-code"><?php echo strtoupper(substr($ship['source'] ?? 'N/A', 0, 3)); ?></div>
                    <div class="port-name"><?php echo htmlspecialchars($ship['source'] ?? 'Origin'); ?></div>
                </div>
                <i class="bi bi-arrow-right ship-icon"></i>
                <div class="port">
                    <div class="port-code"><?php echo strtoupper(substr($ship['destination'] ?? 'N/A', 0, 3)); ?></div>
                    <div class="port-name"><?php echo htmlspecialchars($ship['destination'] ?? 'Destination'); ?></div>
                </div>
            </div>
            
            <div class="details-grid">
                <div class="detail-item">
                    <label>Passenger / Account ID</label>
                    <span>PID-<?php echo str_pad($user_id, 4, '0', STR_PAD_LEFT); ?></span>
                </div>
                <div class="detail-item">
                    <label>Boarding Time</label>
                    <span><?php echo !empty($ship['departure_date']) ? date('h:i A', strtotime($ship['departure_date'])) : 'TBD'; ?></span>
                </div>
                <div class="detail-item">
                    <label>Departure Date</label>
                    <span><?php echo !empty($ship['departure_date']) ? date('d M Y', strtotime($ship['departure_date'])) : 'TBD'; ?></span>
                </div>
                <div class="detail-item">
                    <label>Cabin Class</label>
                    <span>Standard</span>
                </div>
            </div>
        </div>
        
        <!-- Ticket Stub / Barcode -->
        <div class="ticket-stub">
            <div class="text-uppercase" style="letter-spacing: 2px; font-size: 0.8rem; color: #a8b2d1;">Boarding Pass</div>
            <div class="barcode"></div>
            <div class="ticket-num">OV-<?php echo str_pad($booking_id, 6, '0', STR_PAD_LEFT); ?></div>
            <div class="mt-4" style="font-size: 0.75rem; color: #a8b2d1;">Please present this barcode at the terminal gate.</div>
        </div>
        
    </div>
    
    <div class="text-center">
        <button class="btn-print" onclick="window.print()"><i class="bi bi-printer-fill"></i> Download / Print Ticket</button>
        <a href="my_bookings.php" class="btn-back">Back to Bookings</a>
    </div>
</div>

</body>
</html>