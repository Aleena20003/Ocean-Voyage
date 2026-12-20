<?php
// File: ship/manage_checkins.php
require_once '../includes/db.php';

// Ensure Operator is logged in
if (!isset($_SESSION['operator_id'])) {
    header("Location: login.php");
    exit();
}

$operator_id = $_SESSION['operator_id'];
$message = '';
$error = '';

// Dynamically determine exact column names for boarding status, date, and primary key
$chk_col = 'boarding_status';
try { $conn->query("SELECT boarding_status FROM bookings LIMIT 1"); } 
catch (Exception $e) { 
    try { $conn->query("SELECT check_in_status FROM bookings LIMIT 1"); $chk_col = 'check_in_status'; }
    catch (Exception $e2) { $chk_col = 'status'; }
}

$date_col = 'NULL';
try { $conn->query("SELECT departure_date FROM ships LIMIT 1"); $date_col = 's.departure_date'; } catch (Exception $e) {
    try { $conn->query("SELECT travel_date FROM bookings LIMIT 1"); $date_col = 'b.travel_date'; } catch (Exception $e2) {}
}

$pk = 'booking_id';
try { $conn->query("SELECT booking_id FROM bookings LIMIT 1"); } 
catch (Exception $e) { $pk = 'id'; }

// Handle Manual Status Update by Operator
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $target_id = (int)$_POST['booking_id'];
    $new_status = $_POST['boarding_status'];
    
    try {
        // Verify this booking belongs to a ship owned by this operator before updating
        $verify_stmt = $conn->prepare("
            SELECT b.$pk FROM bookings b 
            JOIN ships s ON b.ship_id = s.ship_id 
            WHERE b.$pk = :id AND s.operator_id = :op_id
        ");
        $verify_stmt->execute(['id' => $target_id, 'op_id' => $operator_id]);
        
        if ($verify_stmt->rowCount() > 0) {
            $up_stmt = $conn->prepare("UPDATE bookings SET $chk_col = :st WHERE $pk = :id");
            $up_stmt->execute(['st' => $new_status, 'id' => $target_id]);
            $message = "Passenger boarding status successfully updated to " . htmlspecialchars($new_status) . ".";
        } else {
            $error = "Unauthorized action.";
        }
    } catch (PDOException $e) {
        $error = "Database Error: " . $e->getMessage();
    }
}

// Filter handling
$filter_ship = isset($_GET['ship_id']) ? (int)$_GET['ship_id'] : 0;

// Fetch all ships for this operator (for the filter dropdown)
$my_ships = [];
try {
    $s_stmt = $conn->prepare("SELECT ship_id, ship_name FROM ships WHERE operator_id = :op_id ORDER BY ship_name ASC");
    $s_stmt->execute(['op_id' => $operator_id]);
    $my_ships = $s_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Fetch bookings & boarding statuses
$boardings = [];
try {
    $sql = "
        SELECT b.*, u.name AS passenger_name, u.email, u.phone, 
               s.ship_name, s.source, s.destination, $date_col AS trip_date 
        FROM bookings b
        JOIN ships s ON b.ship_id = s.ship_id
        LEFT JOIN users u ON b.user_id = u.user_id
        WHERE s.operator_id = :op_id
    ";
    
    if ($filter_ship > 0) {
        $sql .= " AND s.ship_id = :sid";
    }
    
    $sql .= " ORDER BY b.$pk DESC";
    
    $stmt = $conn->prepare($sql);
    if ($filter_ship > 0) {
        $stmt->execute(['op_id' => $operator_id, 'sid' => $filter_ship]);
    } else {
        $stmt->execute(['op_id' => $operator_id]);
    }
    $boardings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Could not fetch boarding records: " . $e->getMessage();
}

// Filter out Expired / Completed / Cancelled bookings
$active_boardings = [];
$today = date('Y-m-d');

foreach ($boardings as $b) {
    $gen_status = strtolower($b['status'] ?? 'confirmed');
    $status = trim($b[$chk_col] ?? 'Ready');
    
    // Normalize empty/pending status to 'Ready'
    if (empty($status) || strtolower($status) === 'pending' || strtolower($status) === 'confirmed') {
        $status = 'Ready';
    }
    
    // Skip totally cancelled or explicitly completed/checked-out records
    if (in_array($gen_status, ['cancelled', 'completed']) || strtolower($status) === 'checked-out') {
        continue;
    }

    // Date Validation: Skip expired ships if status is still 'Ready'
    if (strtolower($status) === 'ready' && !empty($b['trip_date'])) {
        $trip_day = date('Y-m-d', strtotime($b['trip_date']));
        if ($trip_day < $today) {
            continue; // Skip expired ships
        }
    }
    
    $b['display_status'] = $status;
    $active_boardings[] = $b;
}
?>

<?php include '../includes/header.php'; ?>

<style>
    body { background-color: #f4f7f6; }
    .dashboard-sidebar { background: white; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden; }
    .dashboard-sidebar .list-group-item { border: none; border-bottom: 1px solid #f1f1f1; padding: 15px 20px; font-weight: 500; color: #495057; text-align: left; transition: 0.2s; }
    .dashboard-sidebar .list-group-item:hover { background-color: #f8f9fa; padding-left: 25px; }
    .dashboard-sidebar .list-group-item.active { background: #0d6efd; color: white; border-color: #0d6efd; }
    .dashboard-sidebar .list-group-item i { margin-right: 12px; }

    .table-card { background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); border: 1px solid #eaeaea; overflow: hidden; }
    .table th { font-size: 0.8rem; letter-spacing: 0.5px; color: #6c757d; padding: 15px 20px; background-color: #f8f9fa; border-bottom: 2px solid #dee2e6; text-transform: uppercase; }
    .table td { padding: 15px 20px; vertical-align: middle; border-bottom: 1px solid #f8f9fa; }

    .badge-ready { background-color: #fef08a; color: #854d0e; font-weight: bold; border-radius: 50rem; padding: 6px 14px; font-size: 0.75rem; text-transform: uppercase; }
    .badge-checkedin { background-color: #10b981; color: white; font-weight: bold; border-radius: 50rem; padding: 6px 14px; font-size: 0.75rem; text-transform: uppercase; }
    .badge-checkedout { background-color: #e2e8f0; color: #475569; font-weight: bold; border-radius: 50rem; padding: 6px 14px; font-size: 0.75rem; text-transform: uppercase; }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <!-- Sidebar -->
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                <a href="add_ship.php" class="list-group-item"><i class="bi bi-plus-circle-fill"></i> Add New Ship</a>
                <a href="manage_ships.php" class="list-group-item"><i class="bi bi-water"></i> View / Manage Ships</a>
                <a href="view_passengers.php" class="list-group-item"><i class="bi bi-people-fill"></i> View Passengers</a>
                <a href="manage_checkins.php" class="list-group-item active"><i class="bi bi-person-bounding-box"></i> Boarding & Check-In</a>
                <a href="manage_lost_items.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Manage Lost & Found</a>
                <a href="logout.php" class="list-group-item text-danger mt-2 border-top"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <div class="col-md-9 col-lg-9 col-xl-10">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                <div>
                    <h2 class="fw-bold text-dark mb-1"><i class="bi bi-person-bounding-box text-primary me-2"></i> Boarding Management</h2>
                    <p class="text-muted mb-0">Monitor live passenger check-ins and check-outs for your fleet.</p>
                </div>

                <!-- Ship Filter -->
                <form method="GET" action="" class="d-flex align-items-center gap-2">
                    <label class="text-muted small fw-bold mb-0 text-nowrap">Filter Vessel:</label>
                    <select name="ship_id" class="form-select form-select-sm fw-bold border-secondary shadow-sm" onchange="this.form.submit()">
                        <option value="0">All My Ships</option>
                        <?php foreach($my_ships as $s): ?>
                            <option value="<?php echo $s['ship_id']; ?>" <?php if($filter_ship == $s['ship_id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($s['ship_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <?php if($message): ?>
                <div class="alert alert-success shadow-sm rounded-3 py-2"><i class="bi bi-check-circle-fill me-2"></i><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-danger shadow-sm rounded-3 py-2"><i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="table-card">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Passenger Name</th>
                                <th>Contact Info</th>
                                <th>Vessel & Route</th>
                                <th>Boarding Status</th>
                                <th class="text-end">Manual Override</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($active_boardings)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        <i class="bi bi-ticket-detailed fs-1 d-block mb-2"></i>
                                        No active boarding passes found for the selected criteria.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($active_boardings as $b): 
                                    $b_id = $b[$pk];
                                    $status = $b['display_status'];
                                    
                                    $badge_class = 'badge-ready';
                                    if (strtolower($status) === 'checked-in') $badge_class = 'badge-checkedin';
                                    if (strtolower($status) === 'checked-out') $badge_class = 'badge-checkedout';
                                ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark text-capitalize"><?php echo htmlspecialchars($b['passenger_name'] ?? 'Unknown'); ?></div>
                                            <small class="text-muted">Ref: #OV-<?php echo $b_id; ?></small>
                                        </td>
                                        <td>
                                            <div class="text-primary fw-medium mb-1"><?php echo htmlspecialchars($b['email']); ?></div>
                                            <small class="text-muted"><i class="bi bi-telephone-fill me-1"></i> <?php echo htmlspecialchars($b['phone'] ?? 'N/A'); ?></small>
                                        </td>
                                        <td>
                                            <h6 class="fw-bold text-dark mb-1 text-capitalize"><i class="bi bi-ship me-1"></i> <?php echo htmlspecialchars($b['ship_name']); ?></h6>
                                            <small class="text-muted"><?php echo htmlspecialchars($b['source']); ?> &rarr; <?php echo htmlspecialchars($b['destination']); ?></small>
                                        </td>
                                        <td>
                                            <span class="<?php echo $badge_class; ?>"><?php echo htmlspecialchars($status); ?></span>
                                        </td>
                                        <td class="text-end">
                                            <form method="POST" action="" class="d-inline-flex gap-2 align-items-center m-0">
                                                <input type="hidden" name="booking_id" value="<?php echo $b_id; ?>">
                                                
                                                <select name="boarding_status" class="form-select form-select-sm fw-bold border-secondary shadow-sm" style="width: 140px;">
                                                    <option value="Ready" <?php if(strtolower($status)=='ready') echo 'selected'; ?>>Ready to Board</option>
                                                    <option value="Checked-In" <?php if(strtolower($status)=='checked-in') echo 'selected'; ?>>Checked-In</option>
                                                    <option value="Checked-Out" <?php if(strtolower($status)=='checked-out') echo 'selected'; ?>>Checked-Out</option>
                                                </select>
                                                
                                                <button type="submit" name="update_status" class="btn btn-primary btn-sm rounded px-3 fw-bold shadow-sm">Update</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>