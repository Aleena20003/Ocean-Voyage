<?php
// File: user/payment.php
require_once '../includes/db.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$pending_booking = $_SESSION['pending_booking'] ?? null;

// Redirect back if no booking is pending in the session
if (!$pending_booking) {
    header("Location: search_cruises.php");
    exit();
}

$total_fare = (float)$pending_booking['total_fare'];
$formatted_fare = number_format($total_fare, 2);

// Handle the final submission after the simulated payment success
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment'])) {
    
    // FORCE the database to report any errors instead of failing silently
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO bookings 
            (user_id, ship_id, number_of_passengers, cabin_type, seat_number, total_amount, check_in_status, booking_date) 
            VALUES 
            (:uid, :sid, :pass, :cabin, :seat, :total, 'Pending', NOW())
        ");
        
        $stmt->execute([
            ':uid'   => $user_id,
            ':sid'   => $pending_booking['ship_id'],
            ':pass'  => $pending_booking['passengers'],
            ':cabin' => $pending_booking['cabin_type'],
            ':seat'  => $pending_booking['seat_number'],
            ':total' => $total_fare
        ]);

        // Clear the pending booking from session
        unset($_SESSION['pending_booking']);
        
        // Secure redirect to My Bookings
        echo "<script>window.location.href = 'my_bookings.php';</script>";
        exit();

    } catch (PDOException $e) {
        die("
            <div style='background:#ffe6e6; border-left:6px solid #ff0000; padding:25px; margin:40px auto; max-width: 600px; font-family:sans-serif; border-radius: 8px;'>
                <h2 style='color:#ff0000; margin-top:0;'>Booking Failed to Save!</h2>
                <p>The database rejected the booking. Here is the exact error from MySQL:</p>
                <div style='background:#fff; padding:15px; border:1px solid #ccc; font-family:monospace; color:#333;'>
                    " . htmlspecialchars($e->getMessage()) . "
                </div>
                <p style='margin-bottom:0; margin-top:15px;'><a href='search_cruises.php' style='color:#0056b3; font-weight:bold;'>&larr; Go back to search</a></p>
            </div>
        ");
    }
}

// ---------------------------------------------------------
// DYNAMIC UPI URI GENERATION
// ---------------------------------------------------------
$upi_id = "adithyanviju2004@okaxis";
$merchant_name = "Ocean Voyage";
// Create the raw text for the QR code
$upi_uri = "upi://pay?pa={$upi_id}&pn=" . urlencode($merchant_name) . "&am={$total_fare}&cu=INR";
?>

<?php include '../includes/header.php'; ?>

<!-- SweetAlert2 & QRCode Libraries -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<style>
    body { background-color: #f4f7f6; }
    
    .payment-header { background-color: #2b70fa; color: white; padding: 12px 20px; font-weight: 700; border-radius: 4px 4px 0 0; font-size: 0.95rem; }
    .payment-header .step-badge { background: white; color: #2b70fa; padding: 2px 8px; border-radius: 4px; margin-right: 10px; font-size: 0.85rem; }
    
    .payment-options-container { background: white; border: 1px solid #dee2e6; border-top: none; border-radius: 0 0 4px 4px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); }
    .payment-option { border-bottom: 1px solid #f1f1f1; padding: 20px; cursor: pointer; transition: 0.2s; }
    .payment-option.active-option { background-color: #fdfdfd; }
    
    .qr-container { background: white; border: 1px dashed #ced4da; padding: 20px; border-radius: 8px; display: inline-flex; flex-direction: column; align-items: center; justify-content: center; max-width: 250px; }
    #qrcode_display img { margin-bottom: 15px; border-radius: 8px; }
    
    .btn-pay { background-color: #fb641b; border: none; color: white; font-weight: 700; padding: 14px; font-size: 1.1rem; border-radius: 4px; transition: 0.2s; }
    .btn-pay:hover { background-color: #e55311; color: white; }

    .price-details-card { background: white; border: 1px solid #dee2e6; border-radius: 4px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); }
    .price-details-header { color: #878787; font-weight: 600; font-size: 0.9rem; padding: 15px 20px; border-bottom: 1px solid #f1f1f1; text-transform: uppercase; }
    .price-row { display: flex; justify-content: space-between; padding: 12px 20px; color: #212121; font-size: 0.95rem; }
    .price-row.total-row { border-top: 1px dashed #dee2e6; font-weight: 700; font-size: 1.1rem; padding: 20px; }
    
    .secure-badge { text-align: center; color: #878787; font-size: 0.85rem; padding: 20px; border-top: 1px solid #f1f1f1; }
</style>

<div class="container py-5">
    <div class="row justify-content-center">
        
        <!-- Left Column: Payment Options -->
        <div class="col-lg-7 mb-4">
            <div class="payment-header">
                <span class="step-badge">3</span> PAYMENT OPTIONS
            </div>
            
            <div class="payment-options-container">
                
                <!-- UPI Option (Active) -->
                <div class="payment-option active-option">
                    <div class="d-flex align-items-center fw-bold text-dark mb-3">
                        <input type="radio" name="pay_method" checked class="me-3" style="transform: scale(1.3);">
                        <i class="bi bi-phone-fill text-primary me-2 fs-5"></i> UPI (Google Pay, PhonePe)
                    </div>
                    
                    <div class="ms-5 ps-2">
                        <div class="row align-items-center">
                            
                            <!-- Browser-Generated QR Code Section -->
                            <div class="col-md-6 mb-3 text-center">
                                <div class="qr-container shadow-sm">
                                    <div id="qrcode_display"></div>
                                    <div class="small text-muted fw-bold mt-2">Scan to pay with any UPI app</div>
                                </div>
                            </div>
                            
                            <!-- UPI ID Section -->
                            <div class="col-md-6 mb-3">
                                <form method="POST" id="processPaymentForm" action="payment.php">
                                    <p class="text-muted small mb-2">Enter your UPI ID</p>
                                    
                                    <input type="text" id="upiIdInput" name="user_upi_id" class="form-control mb-3 fw-bold" value="<?php echo htmlspecialchars($upi_id); ?>" placeholder="e.g. username@okhdfcbank" required>
                                    
                                    <input type="hidden" name="confirm_payment" value="1">
                                    <button type="button" id="payButton" class="btn btn-pay w-100 shadow-sm mt-2">
                                        PAY ₹<?php echo $formatted_fare; ?> NOW
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card Option -->
                <div class="payment-option text-muted">
                    <div class="d-flex align-items-center fw-bold">
                        <input type="radio" name="pay_method" class="me-3" disabled>
                        <i class="bi bi-credit-card-fill me-2 fs-5"></i> Credit / Debit / ATM Card
                    </div>
                </div>

                <!-- Pay Later Option -->
                <div class="payment-option text-muted border-0">
                    <div class="d-flex align-items-center fw-bold">
                        <input type="radio" name="pay_method" class="me-3" disabled>
                        <i class="bi bi-clock-history me-2 fs-5"></i> Book Now, Pay Later
                    </div>
                </div>

                <div class="secure-badge bg-light">
                    <i class="bi bi-shield-fill-check text-success me-1"></i> Safe and Secure Payments. 100% Authentic.
                </div>
            </div>
        </div>

        <!-- Right Column: Price Details -->
        <div class="col-lg-4">
            <div class="price-details-card">
                <div class="price-details-header">Price Details</div>
                
                <div class="price-row mt-2">
                    <span>Base Ticket (x<?php echo $pending_booking['passengers']; ?>)</span>
                    <span>₹<?php echo $formatted_fare; ?></span>
                </div>
                
                <div class="price-row">
                    <span>Seat(s) Selected</span>
                    <span class="text-primary fw-bold"><?php echo htmlspecialchars($pending_booking['seat_number']); ?></span>
                </div>
                
                <div class="price-row">
                    <span>Cabin Upgrade (<?php echo htmlspecialchars($pending_booking['cabin_type']); ?>)</span>
                    <span class="text-success">Included</span>
                </div>
                
                <div class="price-row mb-2">
                    <span>Port Taxes & Fees</span>
                    <span class="text-success">Free</span>
                </div>
                
                <div class="price-row total-row bg-light">
                    <span>Amount Payable</span>
                    <span>₹<?php echo $formatted_fare; ?></span>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
// 1. Generate the QR Code dynamically in the browser
document.addEventListener('DOMContentLoaded', function() {
    var upiString = "<?php echo $upi_uri; ?>";
    new QRCode(document.getElementById("qrcode_display"), {
        text: upiString,
        width: 170,
        height: 170,
        colorDark : "#000000",
        colorLight : "#ffffff",
        correctLevel : QRCode.CorrectLevel.H
    });
});

// 2. Handle Payment Button Click
document.getElementById('payButton').addEventListener('click', function() {
    // Check if the user entered a UPI ID before allowing them to pay
    const upiInput = document.getElementById('upiIdInput').value.trim();
    if (upiInput === '') {
        Swal.fire({
            icon: 'warning',
            title: 'UPI ID Required',
            text: 'Please enter your UPI ID to proceed with the payment.'
        });
        return;
    }

    // Show processing popup
    Swal.fire({
        title: 'Processing Payment',
        html: 'Waiting for confirmation from your UPI app...<br><br><div class="spinner-border text-primary" role="status"></div>',
        showConfirmButton: false,
        allowOutsideClick: false,
        timer: 3500 
    }).then(() => {
        // Show Success popup
        Swal.fire({
            icon: 'success',
            title: 'Payment Successful!',
            text: 'Your tickets have been confirmed.',
            showConfirmButton: false,
            timer: 2000
        }).then(() => {
            // Submit the form to insert data into DB and redirect
            document.getElementById('processPaymentForm').submit();
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>