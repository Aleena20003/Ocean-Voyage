<?php
// File: ship/add_ship.php
require_once '../includes/db.php';

// Ensure the operator is logged in
if (!isset($_SESSION['operator_id'])) {
    header("Location: login.php");
    exit();
}

$operator_id = $_SESSION['operator_id'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ship_name = trim($_POST['ship_name']);
    $ship_type = trim($_POST['ship_type']);
    $capacity = (int)$_POST['capacity'];
    $price = (float)$_POST['price']; // Now expected to be in INR
    $source = trim($_POST['source']);
    $destination = trim($_POST['destination']);
    $departure_date = $_POST['departure_date'];
    $arrival_date = $_POST['arrival_date'];
    $status = $_POST['status'];
    
    $image_path = '';

    // Handle Image Upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $upload_dir = '../uploads/ships/';
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array($file_extension, $allowed_ext)) {
            $new_filename = 'ship_' . uniqid() . '.' . $file_extension;
            $target_file = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image_path = 'uploads/ships/' . $new_filename;
            } else {
                $error = "Failed to move uploaded file. Check folder permissions.";
            }
        } else {
            $error = "Invalid image format. Only JPG, PNG, and WEBP are allowed.";
        }
    }

    if (empty($error)) {
        try {
            $sql = "INSERT INTO ships (operator_id, ship_name, ship_type, capacity, price, source, destination, departure_date, arrival_date, status, image_path) 
                    VALUES (:oid, :sname, :stype, :cap, :price, :src, :dest, :ddate, :adate, :status, :img)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                'oid' => $operator_id,
                'sname' => $ship_name,
                'stype' => $ship_type,
                'cap' => $capacity,
                'price' => $price,
                'src' => $source,
                'dest' => $destination,
                'ddate' => $departure_date,
                'adate' => $arrival_date,
                'status' => $status,
                'img' => $image_path
            ]);
            $message = "Success! Your ship has been added to the fleet.";
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}
?>

<?php include '../includes/header.php'; ?>

<style>
    body { background-color: #f4f7f6; }
    
    .dashboard-sidebar {
        background: white; border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden;
    }
    .dashboard-sidebar .list-group-item {
        border: none; border-bottom: 1px solid #f1f1f1;
        padding: 15px 20px; font-weight: 500; color: #495057;
        transition: background-color 0.2s ease; text-align: left;
    }
    .dashboard-sidebar .list-group-item:last-child { border-bottom: none; }
    .dashboard-sidebar .list-group-item:hover { background-color: #f8f9fa; }
    .dashboard-sidebar .list-group-item.active {
        background: #0d6efd; color: white; border-color: #0d6efd;
    }
    .dashboard-sidebar .list-group-item i {
        font-size: 1.1rem; margin-right: 12px; vertical-align: text-bottom;
    }
    .dashboard-sidebar .list-group-item.text-danger i { color: inherit; }

    .page-header {
        border-bottom: 2px solid #e9ecef;
        padding-bottom: 15px;
        margin-bottom: 25px;
    }

    .custom-card {
        border: none; border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05); background: white;
    }
    .form-control, .form-select {
        background-color: #f8f9fa; border: 1px solid #e9ecef;
        padding: 12px 15px; border-radius: 8px;
    }
    .form-control:focus, .form-select:focus {
        background-color: #fff; border-color: #0d6efd;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15);
    }
    .form-label { font-weight: 600; color: #495057; margin-bottom: 8px; font-size: 0.95rem; }
    .section-title { font-size: 1.1rem; font-weight: 700; color: #0d6efd; margin-bottom: 20px; text-transform: uppercase; letter-spacing: 1px; }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                <a href="add_ship.php" class="list-group-item active"><i class="bi bi-plus-circle-fill"></i> Add New Ship</a>
                <a href="manage_ships.php" class="list-group-item"><i class="bi bi-view-list"></i> View /Manage Ships</a>
                <a href="view_passengers.php" class="list-group-item"><i class="bi bi-people-fill"></i> View Passengers</a>
                <a href="manage_checkins.php" class="list-group-item"><i class="bi bi-person-bounding-box"></i> Boarding & Check-In</a>
                <a href="manage_lost_items.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Manage Lost & Found</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <div class="col-md-9 col-lg-9 col-xl-10">
            
            <div class="page-header">
                <h2 class="fw-bold text-dark mb-0"><i class="bi bi-plus-circle text-primary me-2"></i> Register New Vessel</h2>
            </div>

            <?php if($message): ?>
                <div class="alert alert-success shadow-sm fw-bold rounded-4 p-3"><i class="bi bi-check-circle-fill me-2 fs-5 align-middle"></i> <?php echo $message; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-danger shadow-sm rounded-4 p-3"><i class="bi bi-exclamation-triangle-fill me-2 fs-5 align-middle"></i> <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card custom-card">
                <div class="card-body p-4 p-lg-5">
                    
                    <form method="POST" action="" enctype="multipart/form-data">
                        
                        <div class="section-title border-bottom pb-2"><i class="bi bi-info-circle-fill me-2"></i> Vessel Details</div>
                        <div class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ship Name <span class="text-danger">*</span></label>
                                <input type="text" name="ship_name" class="form-control" placeholder="e.g. Ocean Explorer" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ship Type <span class="text-danger">*</span></label>
                                <select name="ship_type" class="form-select" required>
                                    <option value="" disabled selected>Select category...</option>
                                    <option value="Standard">Standard Cruise</option>
                                    <option value="Premium">Premium Cruise</option>
                                    <option value="Luxury">Luxury Yacht / Cruise</option>
                                    <option value="Expedition">Expedition Ship</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Passenger Capacity <span class="text-danger">*</span></label>
                                <input type="number" name="capacity" class="form-control" placeholder="e.g. 500" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <!-- CHANGED TO INR -->
                                <label class="form-label">Ticket Base Price (₹ INR) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="price" class="form-control" placeholder="e.g. 150000" required>
                            </div>
                        </div>

                        <div class="section-title border-bottom pb-2 mt-2"><i class="bi bi-geo-alt-fill me-2"></i> Route & Schedule</div>
                        <div class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Source Port <span class="text-danger">*</span></label>
                                <input type="text" name="source" class="form-control" placeholder="e.g. Kochi, Kerala" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Destination Port <span class="text-danger">*</span></label>
                                <input type="text" name="destination" class="form-control" placeholder="e.g. Lakshadweep" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Departure Date & Time <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="departure_date" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Arrival Date & Time <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="arrival_date" class="form-control" required>
                            </div>
                        </div>

                        <div class="section-title border-bottom pb-2 mt-2"><i class="bi bi-image-fill me-2"></i> Media & Status</div>
                        <div class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ship Cover Image <span class="text-danger">*</span></label>
                                <input type="file" name="image" class="form-control" accept="image/png, image/jpeg, image/webp" required>
                                <small class="text-muted">High quality JPG or PNG (Max 5MB)</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Current Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select" required>
                                    <option value="Available" selected>Available (Ready for booking)</option>
                                    <option value="Maintenance">Under Maintenance</option>
                                    <option value="Full">Fully Booked</option>
                                </select>
                            </div>
                        </div>

                        <div class="text-end border-top pt-4 mt-2">
                            <button type="reset" class="btn btn-light px-4 py-2 me-2 fw-bold text-muted">Clear Form</button>
                            <button type="submit" class="btn btn-primary px-5 py-2 fw-bold rounded-pill shadow-sm">
                                <i class="bi bi-plus-circle me-1"></i> Register Ship
                            </button>
                        </div>
                    </form>
                    
                </div>
            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>