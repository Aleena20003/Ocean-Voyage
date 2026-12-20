<?php
// File: admin/manage_bookings.php
require_once '../includes/db.php';

// Set timezone to ensure "Completed" status syncs perfectly with departure times
date_default_timezone_set('Asia/Kolkata');

// Ensure the admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$error = '';
$success = '';

// Handle Status Update from the Admin Dropdown
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $b_id = (int)$_POST['booking_id'];
    $new_status = $_POST['new_status'];
    
    try {
        // Update the primary status column
        $stmt = $conn->prepare("UPDATE bookings SET status = :st WHERE booking_id = :id");
        $stmt->execute(['st' => $new_status, 'id' => $b_id]);
        $success = "Booking #OV-{$b_id} successfully updated to {$new_status}.";
    } catch (PDOException $e) {
        // Failsafe in case your column is named 'booking_status'
        try {
            $stmt = $conn->prepare("UPDATE bookings SET booking_status = :st WHERE booking_id = :id");
            $stmt->execute(['st' => $new_status, 'id' => $b_id]);
            $success = "Booking #OV-{$b_id} successfully updated to {$new_status}.";
        } catch (PDOException $e2) {
            $error = "Update Error: Database status column not found.";
        }
    }
}

$bookings = [];
try {
    // 1. Fetch Bookings, Users, Ships, and directly JOIN the Ship Operators table using 'company_name'
    $sql = "
        SELECT b.*,
               u.name AS u_name, u.email AS u_email, u.phone AS u_phone,
               s.ship_name, s.source, s.destination, s.departure_date,
               o.company_name
        FROM bookings b
        JOIN users u ON b.user_id = u.user_id
        JOIN ships s ON b.ship_id = s.ship_id
        LEFT JOIN ship_operators o ON s.operator_id = o.operator_id
        ORDER BY s.departure_date DESC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $raw_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Process and Filter Bookings
    foreach ($raw_bookings as $b) {
        $pass_name = !empty($b['u_name']) ? $b['u_name'] : 'Unknown Passenger';
        
        // Map the operator name from the LEFT JOIN
        $op_name = !empty($b['company_name']) ? $b['company_name'] : 'Unknown Operator';

        // Read raw DB status
        $db_status = $b['status'] ?? $b['booking_status'] ?? '';
        
        // AUTO-CONFIRM: If empty or pending, assume Confirmed because payment was completed
        if (empty($db_status) || strtolower($db_status) === 'pending') {
            $db_status = 'Confirmed';
        }

        // AUTO-COMPLETE: If the departure time has passed, mark it as Completed
        $dep_timestamp = strtotime($b['departure_date']);
        if ($dep_timestamp < time() && strtolower($db_status) !== 'cancelled') {
            $display_status = 'Completed';
        } else {
            $display_status = ucfirst(strtolower($db_status));
        }

        // FILTER: Hide cancelled bookings to ONLY show active/completed booked ships
        if (strtolower($display_status) === 'cancelled' || strtolower($display_status) === 'canceled') {
            continue; 
        }

        $b['display_status'] = $display_status;
        $b['passenger_name'] = $pass_name;
        $b['operator_name'] = $op_name;
        
        $bookings[] = $b;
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
    .dashboard-sidebar .list-group-item.active { background: #0d2136; color: white; border-left: 4px solid #0d6efd; }
    .dashboard-sidebar .list-group-item i { margin-right: 12px; width: 20px; text-align: center; }

    .admin-container { background: white; border-radius: 12px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); }
    .page-title { color: #0d2136; font-weight: 800; margin-bottom: 25px; display: flex; align-items: center; }
    .page-title i { background: #0d6efd; color: white; padding: 8px; border-radius: 8px; font-size: 1.2rem; margin-right: 12px; }
    
    .table thead th { background: #fdfdfd; color: #6c757d; font-size: 0.85rem; font-weight: 700; text-transform: uppercase; border-bottom: 2px solid #dee2e6; padding: 15px; }
    .table tbody td { padding: 15px; vertical-align: middle; border-bottom: 1px solid #f1f1f1; }
    
    .ref-badge { background: #e9ecef; color: #495057; font-weight: 700; padding: 6px 12px; border-radius: 6px; font-size: 0.85rem; }
    
    .passenger-name { font-weight: 700; color: #0d6efd; font-size: 1.05rem; margin-bottom: 4px; }
    .sub-text { font-size: 0.85rem; color: #6c757d; margin-bottom: 2px; }
    
    .ship-name { font-weight: 800; color: #212529; font-size: 1.05rem; }
    .dep-text { color: #0d6efd; font-size: 0.85rem; margin-top: 4px; }
    
    .status-badge { padding: 6px 15px; border-radius: 50rem; font-weight: 700; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; display: inline-block; }
    .status-confirmed { background: #d1e7dd; color: #0f5132; }
    .status-completed { background: #e2e3e5; color: #383d41; }
    .status-pending { background: #fff3cd; color: #856404; }
    
    .action-group { display: flex; gap: 8px; align-items: center; }
    .form-select-sm { width: 130px; font-weight: 600; font-size: 0.85rem; color: #495057; border-color: #ced4da; }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <!-- Sidebar -->
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a href="manage_operators.php" class="list-group-item"><i class="bi bi-building"></i> Manage Operators</a>
                <a href="manage_ships.php" class="list-group-item"><i class="bi bi-tsunami"></i> Manage Ships</a>
                <a href="view_passengers.php" class="list-group-item"><i class="bi bi-people-fill"></i> View Passengers</a>
                <a href="manage_bookings.php" class="list-group-item active"><i class="bi bi-journal-check"></i> Manage Bookings</a>
                <a href="manage_lost_found.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Lost & Found</a>
                <a href="generate_report.php" class="list-group-item"><i class="bi bi-bar-chart-fill"></i> Generate Report</a>
                <a href="logout.php" class="list-group-item text-danger mt-3 border-top"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-9 col-xl-10">
            <div class="admin-container">
                <h3 class="page-title"><i class="bi bi-journal-check"></i> Global Bookings Management</h3>
                <p class="text-muted mb-4">View and manage all active, upcoming passenger bookings.</p>
                
                <?php if ($success): ?>
                    <div class="alert alert-success shadow-sm border-success"><i class="bi bi-check-circle-fill me-2"></i> <?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger shadow-sm border-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Booking Ref</th>
                                <th>Passenger Details</th>
                                <th>Voyage Information</th>
                                <th>Status</th>
                                
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($bookings) > 0): ?>
                                <?php foreach ($bookings as $b): 
                                    // Assign Badge Colors
                                    $badge_class = 'status-pending';
                                    if ($b['display_status'] === 'Confirmed') $badge_class = 'status-confirmed';
                                    if ($b['display_status'] === 'Completed') $badge_class = 'status-completed';
                                ?>
                                    <tr>
                                        <!-- Booking Ref -->
                                        <td>
                                            <span class="ref-badge">#OV-<?php echo htmlspecialchars($b['booking_id'] ?? $b['id']); ?></span>
                                        </td>
                                        
                                        <!-- Passenger Details -->
                                        <td>
                                            <div class="passenger-name"><i class="bi bi-person-fill me-1"></i> <?php echo htmlspecialchars($b['passenger_name']); ?></div>
                                            <div class="sub-text"><i class="bi bi-envelope-fill me-1"></i> <?php echo htmlspecialchars($b['u_email']); ?></div>
                                            <div class="sub-text"><i class="bi bi-telephone-fill me-1"></i> <?php echo htmlspecialchars($b['u_phone'] ?? 'N/A'); ?></div>
                                        </td>
                                        
                                        <!-- Voyage Info -->
                                        <td>
                                            <div class="ship-name"><?php echo htmlspecialchars($b['ship_name']); ?></div>
                                            <div class="sub-text mb-2"><i class="bi bi-building me-1"></i> <?php echo htmlspecialchars($b['operator_name']); ?></div>
                                            <div class="sub-text fw-medium text-dark"><?php echo htmlspecialchars($b['source']); ?> &rarr; <?php echo htmlspecialchars($b['destination']); ?></div>
                                            <div class="dep-text"><i class="bi bi-calendar3 me-1"></i> Dep: <?php echo date('d M Y, h:i A', strtotime($b['departure_date'])); ?></div>
                                        </td>
                                        
                                        <!-- Status Badge -->
                                        <td>
                                            <span class="status-badge <?php echo $badge_class; ?>">
                                                <?php echo htmlspecialchars($b['display_status']); ?>
                                            </span>
                                        </td>
                                        
                    
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        <i class="bi bi-journal-x display-4 d-block mb-3 opacity-50"></i>
                                        <h5>No Active Bookings</h5>
                                        <p>There are no active or completed passenger bookings to display.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include '../includes/footer.php'; ?>