<?php
// File: admin/manage_lost_found.php
require_once '../includes/db.php';

// Ensure the admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$error = '';

// Handle Status Updates (Marking an item as Resolved)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['resolve_item_id'])) {
    $item_id = (int)$_POST['resolve_item_id'];
    
    try {
        // Assuming table name is 'lost_items' and has a 'status' column
        $stmt = $conn->prepare("UPDATE lost_items SET status = 'Resolved' WHERE item_id = :id");
        $stmt->execute(['id' => $item_id]);
        
        // Fallback for different primary key name
        if ($stmt->rowCount() == 0) {
            $stmt_fallback = $conn->prepare("UPDATE lost_items SET status = 'Resolved' WHERE id = :id");
            $stmt_fallback->execute(['id' => $item_id]);
        }
        
        $message = "Item successfully marked as Resolved!";
    } catch (PDOException $e) {
        $error = "Database Error: Ensure your lost_items table has a 'status' column. (" . $e->getMessage() . ")";
    }
}

// Handle Item Deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_item_id'])) {
    $delete_id = (int)$_POST['delete_item_id'];
    try {
        $del_stmt = $conn->prepare("DELETE FROM lost_items WHERE item_id = :id");
        $del_stmt->execute(['id' => $delete_id]);
        
        if ($del_stmt->rowCount() == 0) {
            $del_stmt_fallback = $conn->prepare("DELETE FROM lost_items WHERE id = :id");
            $del_stmt_fallback->execute(['id' => $delete_id]);
        }
        $message = "Report deleted successfully.";
    } catch (PDOException $e) {
        $error = "Database Error: " . $e->getMessage();
    }
}

// Fetch all reported items
$lost_items = [];
try {
    // Join with users to see who reported it
    $sql = "SELECT l.*, u.name as passenger_name, u.email as passenger_email 
            FROM lost_items l 
            LEFT JOIN users u ON l.user_id = u.user_id 
            ORDER BY l.item_id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $lost_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Fallback if column names differ
    try {
        $sql = "SELECT l.*, u.name as passenger_name, u.email as passenger_email 
                FROM lost_items l 
                LEFT JOIN users u ON l.user_id = u.id 
                ORDER BY l.id DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $lost_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e2) {
        // If table doesn't exist yet, we just leave the array empty to prevent a crash
        $error = "Notice: The 'lost_items' table might not exist in your database yet. Please create it to use this feature.";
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

    .badge-status {
        padding: 6px 12px; border-radius: 20px; font-weight: bold; font-size: 0.75rem; text-transform: uppercase;
    }
    .status-missing { background: #f8d7da; color: #842029; }
    .status-resolved { background: #d1e7dd; color: #0f5132; }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <!-- Premium Sidebar -->
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a href="manage_operators.php" class="list-group-item"><i class="bi bi-building-gear"></i> Manage Operators</a>
                <a href="manage_ships.php" class="list-group-item"><i class="bi bi-water"></i> Manage Ships</a>
                <a href="view_passengers.php" class="list-group-item"><i class="bi bi-people-fill"></i> View Passengers</a>
                <a href="manage_bookings.php" class="list-group-item"><i class="bi bi-journal-check"></i> Manage Bookings</a>
                <a href="view_lost_found.php" class="list-group-item active"><i class="bi bi-bag-x-fill"></i> Lost & Found</a>
                <a href="generate_report.php" class="list-group-item"><i class="bi bi-bar-chart-line-fill"></i> Generate Report</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-9 col-xl-10">
            
            <div class="page-header">
                <h2 class="fw-bold text-dark mb-0"><i class="bi bi-bag-x-fill text-primary me-2"></i> Lost & Found Reports</h2>
            </div>

            <?php if($message): ?>
                <div class="alert alert-success shadow-sm rounded-4 p-3"><i class="bi bi-check-circle-fill me-2 fs-5 align-middle"></i> <?php echo $message; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-warning shadow-sm rounded-4 p-3"><i class="bi bi-exclamation-triangle-fill me-2 fs-5 align-middle"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="card custom-card">
                <?php if (empty($lost_items) && empty($error)): ?>
                    <div class="card-body text-center py-5">
                        <i class="bi bi-box2-heart text-muted" style="font-size: 4rem;"></i>
                        <h4 class="fw-bold text-dark mt-3">All Clear!</h4>
                        <p class="text-muted">There are currently no lost item reports from passengers.</p>
                    </div>
                <?php elseif (!empty($lost_items)): ?>
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>Item Details</th>
                                    <th>Reported By</th>
                                    <th>Date Reported</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lost_items as $item): 
                                    $item_id = $item['item_id'] ?? $item['id'] ?? 0;
                                    $raw_status = strtolower($item['status'] ?? 'missing');
                                    $status_class = ($raw_status === 'resolved') ? 'status-resolved' : 'status-missing';
                                ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><i class="bi bi-search me-1 text-primary"></i> <?php echo htmlspecialchars($item['item_name'] ?? 'Unknown Item'); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($item['description'] ?? 'No description provided.'); ?></small>
                                        </td>
                                        <td>
                                            <div class="fw-bold"><?php echo htmlspecialchars($item['passenger_name'] ?? 'Guest'); ?></div>
                                            <small class="text-muted"><a href="mailto:<?php echo htmlspecialchars($item['passenger_email'] ?? ''); ?>" class="text-decoration-none text-muted"><?php echo htmlspecialchars($item['passenger_email'] ?? 'N/A'); ?></a></small>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark">
                                                <?php echo !empty($item['report_date']) ? date('d M Y', strtotime($item['report_date'])) : 'N/A'; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge-status <?php echo $status_class; ?>">
                                                <?php echo htmlspecialchars(ucfirst($raw_status)); ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <?php if ($raw_status !== 'resolved'): ?>
                                                <form method="POST" action="" class="d-inline">
                                                    <input type="hidden" name="resolve_item_id" value="<?php echo $item_id; ?>">
                                                    <button type="submit" class="btn btn-sm btn-success fw-bold shadow-sm mb-1" onclick="return confirm('Mark this item as successfully found/resolved?');">
                                                        <i class="bi bi-check2-circle"></i> Resolve
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <form method="POST" action="" class="d-inline">
                                                <input type="hidden" name="delete_item_id" value="<?php echo $item_id; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger fw-bold mb-1" onclick="return confirm('Delete this report?');">
                                                    <i class="bi bi-trash"></i>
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