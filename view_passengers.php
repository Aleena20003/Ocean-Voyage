<?php
// File: admin/view_passengers.php
require_once '../includes/db.php';

// Ensure the admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$error = '';

// Handle Passenger Deletion by Admin
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_user_id'])) {
    $delete_id = (int)$_POST['delete_user_id'];
    
    try {
        // Master admin override to delete a passenger
        $del_stmt = $conn->prepare("DELETE FROM users WHERE user_id = :id");
        $del_stmt->execute(['id' => $delete_id]);
        
        if ($del_stmt->rowCount() > 0) {
            $message = "Passenger successfully removed from the platform.";
        } else {
            $error = "Failed to remove passenger. They may have already been deleted.";
        }
    } catch (PDOException $e) {
        // Fallback in case the primary key is named 'id' instead of 'user_id'
        try {
            $del_stmt = $conn->prepare("DELETE FROM users WHERE id = :id");
            $del_stmt->execute(['id' => $delete_id]);
            $message = "Passenger successfully removed from the platform.";
        } catch (PDOException $e2) {
            $error = "Database Error: Cannot delete this user. They likely have active bookings tied to their account.";
        }
    }
}

// Fetch all registered passengers
$passengers = [];
try {
    $stmt = $conn->prepare("SELECT * FROM users ORDER BY user_id DESC");
    $stmt->execute();
    $passengers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Fallback if column names differ (e.g. id instead of user_id)
    try {
        $stmt = $conn->prepare("SELECT * FROM users ORDER BY id DESC");
        $stmt->execute();
        $passengers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e2) {
        $error = "Database Error: " . $e2->getMessage();
    }
}
?>

<?php include '../includes/header.php'; ?>

<style>
    body { background-color: #f4f7f6; }
    
    /* Premium Sidebar */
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

    /* Form & Card Styling */
    .custom-card {
        border: none; border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05); background: white;
        overflow: hidden;
    }
    
    /* Premium Table Styling */
    .table-custom { margin-bottom: 0; }
    .table-custom thead th {
        background-color: #f8f9fa;
        color: #495057;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.85rem;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #e9ecef;
        padding: 15px;
    }
    .table-custom tbody td {
        padding: 15px;
        vertical-align: middle;
        color: #495057;
        border-bottom: 1px solid #f1f1f1;
    }
    .table-custom tbody tr:hover { background-color: #fcfcfc; }
    .table-custom tbody tr:last-child td { border-bottom: none; }
    
    .avatar-circle {
        width: 40px; height: 40px; border-radius: 50%;
        background-color: #0052D4; color: white;
        display: inline-flex; align-items: center; justify-content: center;
        font-weight: bold; font-size: 1.1rem; margin-right: 10px;
    }

    .badge-status {
        padding: 6px 12px; border-radius: 20px; font-weight: bold; font-size: 0.75rem; text-transform: uppercase;
    }
    .status-active { background: #d1e7dd; color: #0f5132; }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <!-- Premium Sidebar -->
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a href="manage_operators.php" class="list-group-item"><i class="bi bi-building-gear"></i> Manage Operators</a>
                <a href="manage_ships.php" class="list-group-item"><i class="bi bi-water"></i> Manage Ships</a>
                <a href="view_passengers.php" class="list-group-item active"><i class="bi bi-people-fill"></i> View Passengers</a>
                <a href="manage_bookings.php" class="list-group-item"><i class="bi bi-journal-check"></i> Manage Bookings</a>
                <a href="manage_lost_found.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Lost & Found</a>
                <a href="generate_report.php" class="list-group-item"><i class="bi bi-bar-chart-line-fill"></i> Generate Report</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-9 col-xl-10">
            
            <div class="page-header">
                <h2 class="fw-bold text-dark mb-0"><i class="bi bi-people-fill text-primary me-2"></i> Registered Passengers</h2>
            </div>

            <?php if($message): ?>
                <div class="alert alert-success shadow-sm rounded-4 p-3"><i class="bi bi-check-circle-fill me-2 fs-5 align-middle"></i> <?php echo $message; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-danger shadow-sm rounded-4 p-3"><i class="bi bi-exclamation-triangle-fill me-2 fs-5 align-middle"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="card custom-card">
                <?php if (empty($passengers)): ?>
                    <div class="card-body text-center py-5">
                        <i class="bi bi-person-x text-muted" style="font-size: 4rem;"></i>
                        <h4 class="fw-bold text-dark mt-3">No Passengers Found</h4>
                        <p class="text-muted">No users have registered on the platform yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Passenger Details</th>
                                    <th>Email Address</th>
                                    <th>Phone Number</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($passengers as $pax): 
                                    $pax_id = $pax['user_id'] ?? $pax['id'] ?? 'N/A';
                                    $name = $pax['name'] ?? 'Unknown';
                                    $initial = strtoupper(substr($name, 0, 1));
                                ?>
                                    <tr>
                                        <td class="fw-bold text-muted">#<?php echo htmlspecialchars($pax_id); ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-circle"><?php echo $initial; ?></div>
                                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($name); ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <a href="mailto:<?php echo htmlspecialchars($pax['email'] ?? ''); ?>" class="text-decoration-none">
                                                <?php echo htmlspecialchars($pax['email'] ?? 'N/A'); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <i class="bi bi-telephone-fill text-muted me-1"></i> <?php echo htmlspecialchars($pax['phone'] ?? 'N/A'); ?>
                                        </td>
                                        <td>
                                            <span class="badge-status status-active">Active</span>
                                        </td>
                                        <td class="text-end">
                                            <!-- Admin Override Delete Button -->
                                            <form method="POST" action="" class="d-inline" onsubmit="return confirm('WARNING: Are you sure you want to completely remove this passenger? This action cannot be undone.');">
                                                <input type="hidden" name="delete_user_id" value="<?php echo $pax_id; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger fw-bold" title="Remove Passenger">
                                                    <i class="bi bi-trash-fill"></i> Remove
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