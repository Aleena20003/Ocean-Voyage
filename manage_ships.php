<?php
// File: admin/manage_ships.php
require_once '../includes/db.php';

// Ensure the admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$error = '';
$current_time = time(); // Capture current time for voyage completion logic

// Handle Approval Status Updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_ship_id']) && isset($_POST['action'])) {
    $ship_id = (int)$_POST['update_ship_id'];
    $action = $_POST['action'];
    
    $new_status = 'Pending';
    if ($action === 'approve') $new_status = 'Approved';
    if ($action === 'reject') $new_status = 'Rejected';
    
    try {
        $stmt = $conn->prepare("UPDATE ships SET approval_status = :status WHERE ship_id = :id");
        $stmt->execute(['status' => $new_status, 'id' => $ship_id]);
        $message = "Ship approval status updated to " . $new_status . "!";
    } catch (PDOException $e) {
        $error = "Database Error: " . $e->getMessage();
    }
}

// Handle Ship Deletion by Admin
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_ship_id'])) {
    $delete_id = (int)$_POST['delete_ship_id'];
    
    try {
        $del_stmt = $conn->prepare("DELETE FROM ships WHERE ship_id = :id");
        $del_stmt->execute(['id' => $delete_id]);
        
        if ($del_stmt->rowCount() > 0) {
            $message = "Vessel successfully removed from the platform.";
        } else {
            $error = "Failed to remove vessel. It may have already been deleted.";
        }
    } catch (PDOException $e) {
        $error = "Database Error: Cannot delete this ship. It may have active bookings tied to it.";
    }
}

// Fetch all ships
$ships = [];
try {
    $stmt = $conn->prepare("SELECT * FROM ships ORDER BY ship_id DESC");
    $stmt->execute();
    $raw_ships = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($raw_ships as $ship) {
        $operator_name = 'Unknown Operator';
        
        // Grab the operator ID from the ship record
        $op_id = (int)($ship['operator_id'] ?? 0);
        
        if ($op_id > 0) {
            try {
                $op_stmt = $conn->prepare("SELECT * FROM ship_operators WHERE operator_id = :oid LIMIT 1");
                $op_stmt->execute(['oid' => $op_id]);
                $operator = $op_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($operator) {
                    $operator_name = $operator['company_name'] ?? 'Unnamed Company';
                } else {
                    $operator_name = "Company Not Found (ID: " . $op_id . ")";
                }
            } catch (PDOException $e) {
                $operator_name = "Database Error: " . $e->getMessage();
            }
        } else {
            $operator_name = "Not Linked to Company";
        }
        
        $ship['operator_name'] = $operator_name;
        $ships[] = $ship;
    }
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
        background: #0a192f; color: white; border-color: #0a192f;
    }
    .dashboard-sidebar .list-group-item i {
        font-size: 1.1rem; margin-right: 12px; vertical-align: text-bottom;
    }
    .dashboard-sidebar .list-group-item.text-danger i { color: inherit; }

    .page-header {
        border-bottom: 2px solid #e9ecef;
        padding-bottom: 15px;
        margin-bottom: 25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .custom-card {
        border: none; border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05); background: white;
        overflow: hidden;
    }
    
    .table-custom { margin-bottom: 0; }
    .table-custom thead th {
        background-color: #f8f9fa; color: #495057; font-weight: 600;
        text-transform: uppercase; font-size: 0.85rem; letter-spacing: 0.5px;
        border-bottom: 2px solid #e9ecef; padding: 15px;
    }
    .table-custom tbody td {
        padding: 15px; vertical-align: middle; color: #495057; border-bottom: 1px solid #f1f1f1;
    }
    .table-custom tbody tr:hover { background-color: #fcfcfc; }
    
    .ship-thumbnail {
        width: 70px; height: 50px; border-radius: 6px;
        object-fit: cover; background-color: #e9ecef; transition: 0.3s;
    }

    .badge-status {
        padding: 6px 12px; border-radius: 20px; font-weight: bold; font-size: 0.75rem; text-transform: uppercase; display: inline-block; text-align: center; width: 100px;
    }
    
    .app-pending { background: #fff3cd; color: #856404; border: 1px solid #ffe69c; }
    .app-approved { background: #d1e7dd; color: #0f5132; border: 1px solid #a3cfbb; }
    .app-rejected { background: #f8d7da; color: #842029; border: 1px solid #f1aeb5; }
    
    .ops-indicator { font-size: 0.75rem; font-weight: 600; margin-top: 5px; display: block; text-align: center; }
    .date-text { font-size: 0.8rem; color: #6c757d; margin-top: 2px; }

    /* Admin specific status badges */
    .admin-msg-badge { border-radius: 6px; padding: 6px 10px; font-size: 0.75rem; font-weight: 600; margin-top: 8px; display: inline-block; width: 100%; max-width: 250px; line-height: 1.4;}
    .msg-completed { background-color: #e2e3e5; color: #41464b; border: 1px solid #d3d6d8; }
    .msg-maintenance { background-color: #f8d7da; color: #842029; border: 1px solid #f1aeb5; }
    .msg-available { background-color: #d1e7dd; color: #0f5132; border: 1px solid #a3cfbb; }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a href="manage_operators.php" class="list-group-item"><i class="bi bi-building-gear"></i> Manage Operators</a>
                <a href="manage_ships.php" class="list-group-item active"><i class="bi bi-water"></i> Manage Ships</a>
                <a href="view_passengers.php" class="list-group-item"><i class="bi bi-people-fill"></i> View Passengers</a>
                <a href="manage_bookings.php" class="list-group-item"><i class="bi bi-journal-check"></i> Manage Bookings</a>
                <a href="manage_lost_found.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Lost & Found</a>
                <a href="generate_report.php" class="list-group-item"><i class="bi bi-bar-chart-line-fill"></i> Generate Report</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <div class="col-md-9 col-lg-9 col-xl-10">
            
            <div class="page-header">
                <h2 class="fw-bold text-dark mb-0"><i class="bi bi-water text-primary me-2"></i> Global Fleet Management</h2>
            </div>

            <?php if($message): ?>
                <div class="alert alert-success shadow-sm rounded-4 p-3"><i class="bi bi-check-circle-fill me-2 fs-5 align-middle"></i> <?php echo $message; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-danger shadow-sm rounded-4 p-3"><i class="bi bi-exclamation-triangle-fill me-2 fs-5 align-middle"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="card custom-card">
                <?php if (empty($ships) && empty($error)): ?>
                    <div class="card-body text-center py-5">
                        <i class="bi bi-ship text-muted" style="font-size: 4rem;"></i>
                        <h4 class="fw-bold text-dark mt-3">No Ships Found</h4>
                        <p class="text-muted">No operators have registered any ships on the platform yet.</p>
                    </div>
                <?php elseif (!empty($ships)): ?>
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>Vessel</th>
                                    <th>Operator</th>
                                    <th>Route & Schedule</th>
                                    <th class="text-center">Approval Status</th>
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
                                    $ops_color = ($ops_status == 'Maintenance') ? 'text-warning' : 'text-muted';
                                    
                                    $operator_display = $ship['operator_name'];
                                    $op_text_color = ($operator_display === 'Not Linked to Company' || strpos($operator_display, 'Error') !== false || strpos($operator_display, 'Not Found') !== false) ? 'text-danger' : 'text-primary';

                                    // Format rescheduled dates
                                    $dep_date = !empty($ship['departure_date']) ? date('d M Y, h:i A', strtotime($ship['departure_date'])) : 'Not Scheduled';
                                    $arr_date = !empty($ship['arrival_date']) ? date('d M Y, h:i A', strtotime($ship['arrival_date'])) : 'Not Scheduled';
                                    
                                    // Auto-detect completed voyages based on arrival time
                                    $arr_timestamp = !empty($ship['arrival_date']) ? strtotime($ship['arrival_date']) : 0;
                                    $is_completed = ($arr_timestamp > 0 && $current_time > $arr_timestamp);
                                ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="<?php echo htmlspecialchars($img_src); ?>" alt="Ship" class="ship-thumbnail shadow-sm <?php echo $is_completed ? 'opacity-50' : ''; ?>" style="<?php echo $is_completed ? 'filter: grayscale(80%);' : ''; ?>">
                                                <div>
                                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($ship['ship_name'] ?? 'N/A'); ?></div>
                                                    <small class="text-muted">Cap: <?php echo htmlspecialchars($ship['capacity'] ?? 'N/A'); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-bold <?php echo $op_text_color; ?>"><i class="bi bi-building me-1"></i> <?php echo htmlspecialchars($operator_display); ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-bold mb-1"><?php echo htmlspecialchars($ship['source'] ?? ''); ?> <i class="bi bi-arrow-right text-muted mx-1"></i> <?php echo htmlspecialchars($ship['destination'] ?? ''); ?></div>
                                            <div class="date-text <?php echo $is_completed ? 'text-decoration-line-through opacity-75' : ''; ?>"><i class="bi bi-calendar-event text-primary"></i> Dep: <?php echo $dep_date; ?></div>
                                            <div class="date-text <?php echo $is_completed ? 'text-decoration-line-through opacity-75' : ''; ?>"><i class="bi bi-calendar-check text-success"></i> Arr: <?php echo $arr_date; ?></div>
                                            <div class="text-success fw-bold small mt-1">₹<?php echo number_format((float)($ship['price'] ?? 0), 2); ?> Base Ticket</div>
                                            
                                            <!-- Dynamic Context Message for Admin -->
                                            <?php if ($is_completed): ?>
                                                <div class="admin-msg-badge msg-completed">
                                                    <i class="bi bi-flag-fill me-1"></i> Travel is completed, new dates are scheduled soon
                                                </div>
                                            <?php elseif ($ops_status === 'Maintenance'): ?>
                                                <div class="admin-msg-badge msg-maintenance">
                                                    <i class="bi bi-tools me-1"></i> Ship is in maintenance
                                                </div>
                                            <?php else: ?>
                                                <div class="admin-msg-badge msg-available">
                                                    <i class="bi bi-check-circle-fill me-1"></i> Ship is available now
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge-status <?php echo $app_class; ?>">
                                                <?php echo htmlspecialchars(ucfirst($raw_app)); ?>
                                            </span>
                                            <span class="ops-indicator <?php echo $ops_color; ?>"><i class="bi bi-gear-fill me-1"></i> Ops: <?php echo htmlspecialchars($ops_status); ?></span>
                                        </td>
                                        <td class="text-end">
                                            <form method="POST" action="" class="d-flex justify-content-end gap-2 align-items-center mb-2">
                                                <input type="hidden" name="update_ship_id" value="<?php echo $ship['ship_id']; ?>">
                                                <select name="action" class="form-select form-select-sm shadow-sm" style="width: 105px;">
                                                    <option value="pending" <?php if($raw_app == 'pending') echo 'selected'; ?>>Pending</option>
                                                    <option value="approve" <?php if($raw_app == 'approved') echo 'selected'; ?>>Approve</option>
                                                    <option value="reject" <?php if($raw_app == 'rejected') echo 'selected'; ?>>Reject</option>
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-primary fw-bold shadow-sm" title="Update Status"><i class="bi bi-check2-circle"></i></button>
                                            </form>
                                            
                                            <form method="POST" action="" class="d-flex justify-content-end" onsubmit="return confirm('WARNING: Are you sure you want to completely remove this ship?');">
                                                <input type="hidden" name="delete_ship_id" value="<?php echo $ship['ship_id'] ?? 0; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger fw-bold w-100" style="max-width: 150px;">
                                                    <i class="bi bi-trash-fill"></i> Remove Ship
                                                </button>
                                            </form>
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