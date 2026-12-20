<?php
// File: ship/manage_ships.php
require_once '../includes/db.php';

// Ensure the operator is logged in
if (!isset($_SESSION['operator_id'])) {
    header("Location: login.php");
    exit();
}

$operator_id = $_SESSION['operator_id'];
$message = '';
$error = '';
$current_time = time(); // Get the current server time for comparison

// Handle Operational Status Update (Available vs Maintenance)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $ship_id = (int)$_POST['ship_id'];
    $new_status = $_POST['status'];
    
    try {
        $stmt = $conn->prepare("UPDATE ships SET status = :status WHERE ship_id = :sid AND operator_id = :oid");
        $stmt->execute(['status' => $new_status, 'sid' => $ship_id, 'oid' => $operator_id]);
        $message = "Operational status updated to " . htmlspecialchars($new_status) . ".";
    } catch (PDOException $e) {
        $error = "Database Error: " . $e->getMessage();
    }
}

// Handle Ship Deletion by Operator
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_ship'])) {
    $delete_id = (int)$_POST['ship_id'];
    
    try {
        $del_stmt = $conn->prepare("DELETE FROM ships WHERE ship_id = :sid AND operator_id = :oid");
        $del_stmt->execute(['sid' => $delete_id, 'oid' => $operator_id]);
        
        if ($del_stmt->rowCount() > 0) {
            $message = "Vessel successfully removed from your fleet.";
        } else {
            $error = "Failed to remove vessel.";
        }
    } catch (PDOException $e) {
        $error = "Cannot delete this ship. It likely has active passenger bookings tied to it.";
    }
}

// Fetch ships belonging ONLY to this operator
$ships = [];
try {
    $stmt = $conn->prepare("SELECT * FROM ships WHERE operator_id = :oid ORDER BY ship_id DESC");
    $stmt->execute(['oid' => $operator_id]);
    $ships = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "MySQL Error: " . $e->getMessage();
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
        transition: background-color 0.2s ease, padding-left 0.2s ease; text-align: left;
    }
    .dashboard-sidebar .list-group-item:last-child { border-bottom: none; }
    .dashboard-sidebar .list-group-item:hover { background-color: #f8f9fa; padding-left: 25px; }
    .dashboard-sidebar .list-group-item.active {
        background: #0d6efd; color: white; border-color: #0d6efd;
    }
    .dashboard-sidebar .list-group-item i { font-size: 1.1rem; margin-right: 12px; vertical-align: text-bottom; }
    .dashboard-sidebar .list-group-item.text-danger i { color: inherit; }

    .page-header { border-bottom: 2px solid #e9ecef; padding-bottom: 15px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }

    .custom-card { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); background: white; overflow: hidden; }
    
    .table-custom { margin-bottom: 0; }
    .table-custom thead th { background-color: #f8f9fa; color: #495057; font-weight: 600; text-transform: uppercase; font-size: 0.85rem; letter-spacing: 0.5px; border-bottom: 2px solid #e9ecef; padding: 15px; }
    .table-custom tbody td { padding: 15px; vertical-align: middle; color: #495057; border-bottom: 1px solid #f1f1f1; }
    .table-custom tbody tr:hover { background-color: #fcfcfc; }
    
    .ship-thumbnail { width: 70px; height: 50px; border-radius: 6px; object-fit: cover; background-color: #e9ecef; }
    .badge-admin { padding: 6px 12px; border-radius: 20px; font-weight: bold; font-size: 0.75rem; text-transform: uppercase; display: inline-block; text-align: center; }
    .app-pending { background: #fff3cd; color: #856404; border: 1px solid #ffe69c; }
    .app-approved { background: #d1e7dd; color: #0f5132; border: 1px solid #a3cfbb; }
    .app-rejected { background: #f8d7da; color: #842029; border: 1px solid #f1aeb5; }
    
    .date-text { font-size: 0.8rem; color: #6c757d; margin-top: 2px; }
    .completed-badge { background-color: #fff3cd; border: 1px solid #ffe69c; border-radius: 6px; padding: 8px 10px; font-size: 0.75rem; font-weight: 600; color: #856404; margin-top: 8px; line-height: 1.4; }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                <a href="add_ship.php" class="list-group-item"><i class="bi bi-plus-circle-fill"></i> Add New Ship</a>
                <a href="manage_ships.php" class="list-group-item active"><i class="bi bi-view-list"></i> View / Manage Ships</a>
                <a href="view_passengers.php" class="list-group-item"><i class="bi bi-people-fill"></i> View Passengers</a>
                <a href="manage_checkins.php" class="list-group-item"><i class="bi bi-person-bounding-box"></i> Boarding & Check-In</a>
                <a href="manage_lost_items.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Manage Lost & Found</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <div class="col-md-9 col-lg-9 col-xl-10">
            
            <div class="page-header">
                <h2 class="fw-bold text-dark mb-0"><i class="bi bi-compass text-primary me-2"></i> My Fleet</h2>
                <a href="add_ship.php" class="btn btn-primary fw-bold shadow-sm"><i class="bi bi-plus-lg me-1"></i> Add New Vessel</a>
            </div>

            <?php if($message): ?>
                <div class="alert alert-success shadow-sm rounded-4 p-3"><i class="bi bi-check-circle-fill me-2 fs-5 align-middle"></i> <?php echo $message; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-danger shadow-sm rounded-4 p-3"><i class="bi bi-exclamation-triangle-fill me-2 fs-5 align-middle"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="card custom-card">
                <?php if (empty($ships)): ?>
                    <div class="card-body text-center py-5">
                        <i class="bi bi-ship text-muted" style="font-size: 4rem;"></i>
                        <h4 class="fw-bold text-dark mt-3">No Ships Found</h4>
                        <p class="text-muted">You haven't added any ships to your fleet yet.</p>
                        <a href="add_ship.php" class="btn btn-outline-primary rounded-pill px-4 mt-2 fw-bold">Add Your First Ship</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>Vessel Details</th>
                                    <th>Route & Schedule</th>
                                    <th class="text-center">Admin Approval</th>
                                    <th class="text-center">Daily Status</th>
                                    <th class="text-end">Manage Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ships as $ship): 
                                    $raw_img = $ship['image_path'] ?? '';
                                    $img_src = !empty($raw_img) ? '../' . $raw_img : 'https://images.unsplash.com/photo-1548574505-12caf0050b5b?q=80&w=150&auto=format&fit=crop';
                                    
                                    $raw_app = strtolower($ship['approval_status'] ?? 'pending');
                                    $app_class = 'app-pending';
                                    if ($raw_app == 'approved') $app_class = 'app-approved';
                                    if ($raw_app == 'rejected') $app_class = 'app-rejected';
                                    
                                    $ops_status = ucfirst(strtolower($ship['status'] ?? 'Available'));
                                    
                                    // Format Dates safely
                                    $dep_date = !empty($ship['departure_date']) ? date('d M Y, h:i A', strtotime($ship['departure_date'])) : 'Not Scheduled';
                                    $arr_date = !empty($ship['arrival_date']) ? date('d M Y, h:i A', strtotime($ship['arrival_date'])) : 'Not Scheduled';
                                    
                                    // Auto-detect completed voyages
                                    $arr_timestamp = !empty($ship['arrival_date']) ? strtotime($ship['arrival_date']) : 0;
                                    $is_completed = ($arr_timestamp > 0 && $current_time > $arr_timestamp);
                                ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="<?php echo htmlspecialchars($img_src); ?>" alt="Ship" class="ship-thumbnail shadow-sm <?php echo $is_completed ? 'opacity-50' : ''; ?>">
                                                <div>
                                                    <div class="fw-bold text-dark fs-5"><?php echo htmlspecialchars($ship['ship_name'] ?? 'N/A'); ?></div>
                                                    <small class="text-muted"><i class="bi bi-people-fill"></i> Cap: <?php echo htmlspecialchars($ship['capacity'] ?? 'N/A'); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($ship['source'] ?? ''); ?> <i class="bi bi-arrow-right text-muted mx-1"></i> <?php echo htmlspecialchars($ship['destination'] ?? ''); ?></div>
                                            
                                            <div class="date-text <?php echo $is_completed ? 'text-decoration-line-through opacity-75' : ''; ?>">
                                                <i class="bi bi-calendar-event text-primary"></i> Dep: <?php echo $dep_date; ?>
                                            </div>
                                            <div class="date-text <?php echo $is_completed ? 'text-decoration-line-through opacity-75' : ''; ?>">
                                                <i class="bi bi-calendar-check text-success"></i> Arr: <?php echo $arr_date; ?>
                                            </div>
                                            <div class="text-success fw-bold small mt-1">₹<?php echo number_format((float)($ship['price'] ?? 0), 2); ?> Base Ticket</div>

                                            <?php if ($is_completed): ?>
                                                <div class="completed-badge">
                                                    <i class="bi bi-flag-fill me-1"></i> Travel Completed<br>
                                                    <span class="text-muted" style="font-weight: 500;">Please <strong>Edit</strong> to schedule next voyage.</span>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge-admin <?php echo $app_class; ?>">
                                                <i class="bi bi-shield-check me-1"></i> <?php echo htmlspecialchars(ucfirst($raw_app)); ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <form method="POST" action="">
                                                <input type="hidden" name="ship_id" value="<?php echo $ship['ship_id']; ?>">
                                                <select name="status" class="form-select form-select-sm shadow-sm d-inline-block w-auto" onchange="this.form.submit()">
                                                    <option value="Available" <?php if($ops_status == 'Available') echo 'selected'; ?>>✅ Available</option>
                                                    <option value="Maintenance" <?php if($ops_status == 'Maintenance') echo 'selected'; ?>>🔧 Maintenance</option>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-flex justify-content-end gap-2">
                                                <a href="edit_ship.php?id=<?php echo $ship['ship_id']; ?>" class="btn btn-sm <?php echo $is_completed ? 'btn-primary' : 'btn-outline-primary'; ?> fw-bold rounded-pill px-3">
                                                    <i class="bi bi-pencil-square"></i> Edit
                                                </a>
                                                <form method="POST" action="" onsubmit="return confirm('WARNING: Are you sure you want to completely delete this vessel? This cannot be undone.');">
                                                    <input type="hidden" name="ship_id" value="<?php echo $ship['ship_id']; ?>">
                                                    <button type="submit" name="delete_ship" class="btn btn-sm btn-outline-danger fw-bold rounded-pill px-3">
                                                        <i class="bi bi-trash-fill"></i> Remove
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>