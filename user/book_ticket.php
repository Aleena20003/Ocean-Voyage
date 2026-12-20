<?php
// File: user/book_ticket.php
require_once '../includes/db.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$ship_id = isset($_GET['ship_id']) ? (int)$_GET['ship_id'] : 0;

if ($ship_id <= 0) {
    die("<div style='font-family:sans-serif; padding:40px; text-align:center;'><h3>Ship not found!</h3><a href='search_cruises.php'>Back to Search</a></div>");
}

// Fetch Ship Details safely
$ship = null;
try {
    $stmt = $conn->prepare("SELECT * FROM ships WHERE ship_id = :sid LIMIT 1");
    $stmt->execute(['sid' => $ship_id]);
    $ship = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

if (!$ship) {
    die("<div style='font-family:sans-serif; padding:40px; text-align:center;'><h3>Ship not found!</h3><a href='search_cruises.php'>Back to Search</a></div>");
}

$base_price = (float)($ship['price'] ?? 0);
$capacity = (int)($ship['capacity'] ?? 100); 
$error = '';

// Fetch already booked seats for this ship to disable them
$booked_seats = [];
try {
    $b_stmt = $conn->prepare("SELECT * FROM bookings WHERE ship_id = :sid");
    $b_stmt->execute(['sid' => $ship_id]);
    
    while ($row = $b_stmt->fetch(PDO::FETCH_ASSOC)) {
        foreach ($row as $val) {
            if (is_string($val) && preg_match_all('/[A-Za-z]+[0-9]+/i', $val, $matches)) {
                foreach ($matches[0] as $seat) {
                    $seat = strtoupper(trim($seat)); 
                    if (!in_array($seat, $booked_seats)) {
                        $booked_seats[] = $seat;
                    }
                }
            }
        }
    }
} catch (PDOException $e) {
    echo "<script>console.error('Database Error Fetching Bookings: " . addslashes($e->getMessage()) . "');</script>";
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proceed_to_payment'])) {
    $passengers = max(1, (int)($_POST['passengers'] ?? 1));
    $cabin_type = trim($_POST['cabin_type'] ?? 'Standard');
    $seat_number = trim($_POST['seat_number'] ?? '');
    
    $multiplier = 1.0;
    if ($cabin_type === 'Deluxe') $multiplier = 1.3;
    if ($cabin_type === 'Suite') $multiplier = 1.6;
    if ($cabin_type === 'Luxury VIP') $multiplier = 2.0;

    $total_fare = $base_price * $passengers * $multiplier;

    if (!empty($seat_number)) {
        $_SESSION['pending_booking'] = [
            'ship_id' => $ship_id,
            'passengers' => $passengers,
            'cabin_type' => $cabin_type,
            'seat_number' => $seat_number,
            'total_fare' => $total_fare
        ];

        header("Location: payment.php?ship_id=" . $ship_id);
        exit();
    } else {
        $error = "Please select your seat(s) from the seat map before proceeding.";
    }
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
    
    .booking-card { background: white; border-radius: 15px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
    .form-label { font-weight: 700; color: #495057; font-size: 0.9rem; }
    .form-control, .form-select { background-color: #fcfcfc; border: 1px solid #dee2e6; padding: 10px 15px; border-radius: 8px; }
    .btn-confirm { background: #0d6efd; color: white; font-weight: 800; padding: 12px 30px; border-radius: 50rem; width: 100%; border: none; text-transform: uppercase; }
    .btn-confirm:hover { background: #0b5ed7; color: white; }

    /* Back Button Hover Animation */
    .back-link { display: inline-block; transition: 0.2s ease-in-out; }
    .back-link:hover { color: #0d6efd !important; transform: translateX(-5px); }

    /* Scrollable Deck Map Styles */
    .seat-map-container { 
        background: #f8f9fa; 
        border: 1px solid #dee2e6; 
        border-radius: 12px; 
        padding: 20px; 
        text-align: center; 
        max-height: 400px; 
        overflow-y: auto;
    }
    .deck-label { font-size: 0.8rem; font-weight: 700; text-transform: uppercase; color: #6c757d; margin-bottom: 15px; letter-spacing: 1px; border-bottom: 2px dashed #dee2e6; padding-bottom: 5px; }
    .seat-grid { display: grid; grid-template-columns: repeat(4, 55px); gap: 10px; justify-content: center; margin-bottom: 15px; }
    .seat { width: 55px; height: 45px; background: #e9ecef; border: 1px solid #ced4da; border-radius: 8px; font-weight: 700; font-size: 0.85rem; color: #495057; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: 0.2s; }
    .seat:hover:not(.booked):not(.selected) { background: #0d6efd; color: white; border-color: #0d6efd; }
    .seat.selected { background: #198754 !important; color: white !important; border-color: #146c43 !important; }
    .seat.booked { background: #dc3545 !important; color: white !important; border-color: #b02a37 !important; cursor: not-allowed; opacity: 0.6; }
    .seat-legend { display: flex; justify-content: center; gap: 20px; font-size: 0.75rem; font-weight: 600; color: #6c757d; margin-top: 15px; }
    .legend-box { width: 15px; height: 15px; border-radius: 4px; display: inline-block; vertical-align: middle; margin-right: 5px; }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                <a href="profile.php" class="list-group-item"><i class="bi bi-person-circle"></i> My Profile</a>
                <a href="search_cruises.php" class="list-group-item active"><i class="bi bi-search"></i> Search & Book Cruises</a>
                <a href="my_bookings.php" class="list-group-item"><i class="bi bi-journal-bookmark-fill"></i> My Bookings</a>
                <a href="report_lost_item.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Report Lost Item</a>
                <a href="feedback.php" class="list-group-item"><i class="bi bi-chat-left-text-fill"></i> Leave Feedback</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <div class="col-md-9 col-lg-9 col-xl-10">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    
                    <!-- Back Arrow Option Added Here -->
                    <div class="mb-3">
                        <a href="search_cruises.php" class="text-decoration-none text-secondary fw-bold back-link">
                            <i class="bi bi-arrow-left me-1"></i> Back to Search
                        </a>
                    </div>

                    <div class="booking-card">
                        <h3 class="fw-bold text-dark mb-4"><i class="bi bi-ticket-perforated text-primary me-2"></i> Book Voyage & Select Seats</h3>
                        
                        <?php if($error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>

                        <div class="p-3 bg-light rounded-4 mb-4 border">
                            <h4 class="fw-bold text-primary mb-2"><?php echo htmlspecialchars($ship['ship_name']); ?></h4>
                            <p class="text-muted mb-1"><strong>Type:</strong> <?php echo htmlspecialchars($ship['ship_type'] ?? 'Standard'); ?></p>
                            <p class="text-muted mb-1"><strong>Route:</strong> <?php echo htmlspecialchars($ship['source']); ?> <i class="bi bi-arrow-right mx-1"></i> <?php echo htmlspecialchars($ship['destination']); ?></p>
                            <p class="text-muted mb-0"><strong>Departure:</strong> <?php echo date('d M Y, h:i A', strtotime($ship['departure_date'])); ?></p>
                        </div>

                        <form method="POST" action="" id="bookingForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Number of Passengers *</label>
                                    <input type="number" name="passengers" id="passengers" class="form-control" value="1" min="1" max="10" required oninput="updatePassengerLimit()">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Cabin Type *</label>
                                    <select name="cabin_type" id="cabin_type" class="form-select" required onchange="calculateTotal()">
                                        <option value="Standard">Standard Cabin (Base Fare)</option>
                                        <option value="Deluxe">Deluxe Cabin (+30%)</option>
                                        <option value="Suite">Suite (+60%)</option>
                                        <option value="Luxury VIP">Luxury VIP (+100%)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label mb-2">Select Your Seat(s) from Deck Map *</label>
                                <div class="seat-map-container">
                                    <div class="deck-label"><i class="bi bi-water me-1"></i> Main Deck Front (Bow)</div>
                                    <div class="seat-grid" id="seatGrid"></div>
                                </div>
                                <div class="seat-legend">
                                    <span><span class="legend-box" style="background:#e9ecef; border:1px solid #ced4da;"></span> Available</span>
                                    <span><span class="legend-box" style="background:#198754;"></span> Selected</span>
                                    <span><span class="legend-box" style="background:#dc3545;"></span> Booked</span>
                                </div>
                                <input type="hidden" name="seat_number" id="seat_number" required>
                                <div class="mt-3 text-muted small">Selected Seats: <strong id="selectedSeatsDisplay" class="text-primary">None</strong></div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-4 p-3 border rounded-4 bg-light">
                                <span class="fw-bold text-muted text-uppercase">Total Calculated Fare:</span>
                                <span class="fw-bold text-success fs-3" id="displayTotal">₹<?php echo number_format($base_price, 2); ?></span>
                            </div>

                            <input type="hidden" name="proceed_to_payment" value="1">
                            <button type="submit" class="btn btn-confirm shadow-sm">Proceed to Payment <i class="bi bi-arrow-right-circle-fill ms-2"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
const basePrice = <?php echo $base_price; ?>;
const shipCapacity = <?php echo $capacity; ?>;
const bookedSeats = <?php echo json_encode($booked_seats); ?>;

let selectedSeats = [];
const seatGrid = document.getElementById('seatGrid');
const columnsPerRow = 4;

function getRowLetter(index) {
    let letter = '';
    while (index >= 0) {
        letter = String.fromCharCode((index % 26) + 65) + letter;
        index = Math.floor(index / 26) - 1;
    }
    return letter;
}

let currentSeatCount = 0;
let currentRowIndex = 0;

while (currentSeatCount < shipCapacity) {
    let rowLetter = getRowLetter(currentRowIndex);
    
    for (let c = 1; c <= columnsPerRow; c++) {
        if (currentSeatCount >= shipCapacity) break;
        
        const seatName = rowLetter + c;
        const seatDiv = document.createElement('div');
        seatDiv.className = 'seat';
        seatDiv.innerText = seatName;
        
        if (bookedSeats.includes(seatName)) {
            seatDiv.classList.add('booked');
        } else {
            seatDiv.onclick = () => toggleSeat(seatName, seatDiv);
        }
        seatGrid.appendChild(seatDiv);
        currentSeatCount++;
    }
    currentRowIndex++;
}

function toggleSeat(seatName, element) {
    const maxPassengers = parseInt(document.getElementById('passengers').value) || 1;
    
    if (element.classList.contains('selected')) {
        element.classList.remove('selected');
        selectedSeats = selectedSeats.filter(s => s !== seatName);
    } else {
        if (selectedSeats.length >= maxPassengers) {
            alert('You can only select ' + maxPassengers + ' seat(s) for ' + maxPassengers + ' passenger(s).');
            return;
        }
        element.classList.add('selected');
        selectedSeats.push(seatName);
    }
    
    document.getElementById('seat_number').value = selectedSeats.join(', ');
    document.getElementById('selectedSeatsDisplay').innerText = selectedSeats.length > 0 ? selectedSeats.join(', ') : 'None';
}

function updatePassengerLimit() {
    const maxPassengers = parseInt(document.getElementById('passengers').value) || 1;
    if (selectedSeats.length > maxPassengers) {
        selectedSeats = [];
        document.querySelectorAll('.seat.selected').forEach(s => s.classList.remove('selected'));
        document.getElementById('seat_number').value = '';
        document.getElementById('selectedSeatsDisplay').innerText = 'None';
    }
    calculateTotal();
}

function calculateTotal() {
    const passengers = parseInt(document.getElementById('passengers').value) || 1;
    const cabinType = document.getElementById('cabin_type').value;
    
    let multiplier = 1.0;
    if (cabinType === 'Deluxe') multiplier = 1.3;
    if (cabinType === 'Suite') multiplier = 1.6;
    if (cabinType === 'Luxury VIP') multiplier = 2.0;

    const total = basePrice * passengers * multiplier;
    document.getElementById('displayTotal').innerText = '₹' + total.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}
</script>

<?php include '../includes/footer.php'; ?>