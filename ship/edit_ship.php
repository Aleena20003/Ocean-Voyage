<?php
// File: ship/edit_ship.php
require_once '../includes/db.php';

if (!isset($_SESSION['operator_id'])) {
    header("Location: login.php");
    exit();
}

$operator_id = $_SESSION['operator_id'];
$ship_id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['ship_id']) ? (int)$_POST['ship_id'] : 0);

$message = '';
$error = '';

// Handle Update Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_ship'])) {
    $ship_name = trim($_POST['ship_name'] ?? '');
    $ship_type = trim($_POST['ship_type'] ?? '');
    $capacity = (int)($_POST['capacity'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $source = trim($_POST['source'] ?? '');
    $destination = trim($_POST['destination'] ?? '');
    
    // Combine separate Date and Time (with AM/PM) safely into standard MySQL DATETIME format
    $dep_date = $_POST['departure_date'] ?? '';
    $dep_time = $_POST['departure_time'] ?? ''; // e.g., 12:30 PM
    $arr_date = $_POST['arrival_date'] ?? '';
    $arr_time = $_POST['arrival_time'] ?? '';     // e.g., 01:00 PM

    // Convert 12-hour AM/PM time to 24-hour format for MySQL database storage
    $departure_datetime = !empty($dep_date) && !empty($dep_time) ? date('Y-m-d H:i:s', strtotime("$dep_date $dep_time")) : null;
    $arrival_datetime = !empty($arr_date) && !empty($arr_time) ? date('Y-m-d H:i:s', strtotime("$arr_date $arr_time")) : null;

    if (!empty($ship_name) && $capacity > 0 && $price > 0 && $departure_datetime && $arrival_datetime) {
        try {
            $stmt = $conn->prepare("
                UPDATE ships 
                SET ship_name = :sname, ship_type = :stype, capacity = :cap, price = :price, 
                    source = :src, destination = :dest, departure_date = :dep, arrival_date = :arr 
                WHERE ship_id = :sid AND operator_id = :oid
            ");
            $stmt->execute([
                'sname' => $ship_name,
                'stype' => $ship_type,
                'cap' => $capacity,
                'price' => $price,
                'src' => $source,
                'dest' => $destination,
                'dep' => $departure_datetime,
                'arr' => $arrival_datetime,
                'sid' => $ship_id,
                'oid' => $operator_id
            ]);
            
            $message = "Ship schedule and details successfully updated!";
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    } else {
        $error = "Please fill in all required fields with valid dates and times.";
    }
}

// Fetch ship details for editing
$ship = [];
try {
    $stmt = $conn->prepare("SELECT * FROM ships WHERE ship_id = :sid AND operator_id = :oid LIMIT 1");
    $stmt->execute(['sid' => $ship_id, 'oid' => $operator_id]);
    $ship = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$ship) {
        die("<div style='padding:40px; text-align:center;'><h3>Ship not found or unauthorized.</h3><a href='manage_ships.php'>Back to Ships</a></div>");
    }
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

// Separate existing database timestamps into Date and 12-hour Time (with AM/PM) for the form inputs
$dep_date_val = !empty($ship['departure_date']) ? date('Y-m-d', strtotime($ship['departure_date'])) : '';
$dep_time_val = !empty($ship['departure_date']) ? date('h:i A', strtotime($ship['departure_date'])) : ''; // e.g. 12:30 PM

$arr_date_val = !empty($ship['arrival_date']) ? date('Y-m-d', strtotime($ship['arrival_date'])) : '';
$arr_time_val = !empty($ship['arrival_date']) ? date('h:i A', strtotime($ship['arrival_date'])) : '';     // e.g. 01:00 PM
?>

<?php include '../includes/header.php'; ?>

<style>
    body { background-color: #f4f7f6; }
    .form-card { background: white; border-radius: 15px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
    .form-label { font-weight: 700; color: #495057; font-size: 0.9rem; }
    .form-control, .form-select { background-color: #fcfcfc; border: 1px solid #dee2e6; padding: 10px 15px; border-radius: 8px; }
    .btn-save { background: #0d6efd; color: white; font-weight: 800; padding: 12px 30px; border-radius: 50rem; border: none; text-transform: uppercase; }
    .btn-save:hover { background: #0b5ed7; color: white; }
</style>

<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold text-dark mb-0"><i class="bi bi-pencil-square text-primary me-2"></i> Edit Vessel & Schedule</h2>
                <a href="manage_ships.php" class="btn btn-outline-secondary rounded-pill btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Ships</a>
            </div>

            <?php if($message): ?>
                <div class="alert alert-success shadow-sm rounded-4 p-3 mb-4"><i class="bi bi-check-circle-fill me-2"></i> <?php echo $message; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-danger shadow-sm rounded-4 p-3 mb-4"><i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="form-card">
                <form method="POST" action="">
                    <input type="hidden" name="ship_id" value="<?php echo $ship['ship_id']; ?>">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Vessel Name *</label>
                            <input type="text" name="ship_name" class="form-control" value="<?php echo htmlspecialchars($ship['ship_name']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Vessel Type *</label>
                            <select name="ship_type" class="form-select" required>
                                <option value="Standard" <?php if($ship['ship_type']=='Standard') echo 'selected'; ?>>Standard</option>
                                <option value="Premium" <?php if($ship['ship_type']=='Premium') echo 'selected'; ?>>Premium</option>
                                <option value="Luxury" <?php if($ship['ship_type']=='Luxury') echo 'selected'; ?>>Luxury</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Passenger Capacity *</label>
                            <input type="number" name="capacity" class="form-control" value="<?php echo (int)$ship['capacity']; ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Base Ticket Price (₹) *</label>
                            <input type="number" step="0.01" name="price" class="form-control" value="<?php echo (float)$ship['price']; ?>" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Source Port *</label>
                            <input type="text" name="source" class="form-control" value="<?php echo htmlspecialchars($ship['source']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Destination Port *</label>
                            <input type="text" name="destination" class="form-control" value="<?php echo htmlspecialchars($ship['destination']); ?>" required>
                        </div>
                    </div>

                    <!-- Departure Schedule with AM/PM Support -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Departure Date *</label>
                            <input type="date" name="departure_date" class="form-control" value="<?php echo $dep_date_val; ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Departure Time (e.g. 12:30 PM) *</label>
                            <input type="text" name="departure_time" class="form-control" placeholder="12:30 PM" value="<?php echo $dep_time_val; ?>" required>
                        </div>
                    </div>

                    <!-- Arrival Schedule with AM/PM Support -->
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <label class="form-label">Arrival Date *</label>
                            <input type="date" name="arrival_date" class="form-control" value="<?php echo $arr_date_val; ?>" required>
                        </div>
                        <div class="col-md-6 mb-4">
                            <label class="form-label">Arrival Time (e.g. 01:00 PM) *</label>
                            <input type="text" name="arrival_time" class="form-control" placeholder="01:00 PM" value="<?php echo $arr_time_val; ?>" required>
                        </div>
                    </div>

                    <div class="text-end">
                        <input type="hidden" name="update_ship" value="1">
                        <button type="submit" class="btn-save shadow-sm">Save Changes <i class="bi bi-check2-all ms-2"></i></button>
                    </div>

                </form>
            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>