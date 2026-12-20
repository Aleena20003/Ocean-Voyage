<?php
// File: admin/manage_operators.php
require_once '../includes/db.php';

// Ensure admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$error = '';

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $operator_id = (int)$_POST['operator_id'];
    $new_status = $_POST['status'];
    
    try {
        // Fixed: Removed the invalid "OR id = :id" condition
        $stmt = $conn->prepare("UPDATE ship_operators SET approval_status = :status WHERE operator_id = :id");
        $stmt->execute(['status' => $new_status, 'id' => $operator_id]);
        $message = "Operator status successfully updated to " . htmlspecialchars($new_status) . ".";
    } catch (PDOException $e) {
        $error = "Database Error: " . $e->getMessage();
    }
}

// Fetch all operators
$operators = [];
try {
    // Fixed: Changed "ORDER BY id" to "ORDER BY operator_id"
    $stmt = $conn->prepare("SELECT * FROM ship_operators ORDER BY operator_id DESC");
    $stmt->execute();
    $operators = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "System Error: Could not fetch operators. " . $e->getMessage();
}
?>

<?php include '../includes/header.php'; ?>

<style>
    body { background-color: #f4f7f6; }
    
    .dashboard-sidebar { background: white; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden; }
    .dashboard-sidebar .list-group-item { border: none; border-bottom: 1px solid #f1f1f1; padding: 15px 20px; font-weight: 500; color: #495057; transition: all 0.2s ease; }
    .dashboard-sidebar .list-group-item:last-child { border-bottom: none; }
    .dashboard-sidebar .list-group-item:hover { background-color: #f8f9fa; padding-left: 25px; }
    .dashboard-sidebar .list-group-item.active { background: #0a192f; color: white; border-color: #0a192f; }
    .dashboard-sidebar .list-group-item i { margin-right: 12px; font-size: 1.1rem; }

    .page-header { border-bottom: 2px solid #e9ecef; padding-bottom: 15px; margin-bottom: 25px; }
    .custom-card { border: none; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); background: white; overflow: hidden; }
    
    .table-custom { margin-bottom: 0; }
    .table-custom thead th { background-color: #f8f9fa; color: #6c757d; font-weight: 700; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.5px; padding: 18px 15px; border-bottom: 2px solid #e9ecef; }
    .table-custom tbody td { padding: 18px 15px; vertical-align: middle; border-bottom: 1px solid #f1f1f1; color: #495057; }
    .table-custom tbody tr:hover { background-color: #fcfcfc; }
    
    .status-badge { padding: 6px 15px; border-radius: 50rem; font-weight: 800; font-size: 0.75rem; text-transform: uppercase; display: inline-block; text-align: center; width: 100px; }
    .status-approved { background: #d1e7dd; color: #0f5132; }
    .status-pending { background: #fff3cd; color: #856404; }
    .status-rejected { background: #f8d7da; color: #842029; }
    
    .btn-update { background-color: #0d6efd; color: white; font-weight: 700; border-radius: 6px; padding: 6px 15px; border: none; transition: 0.2s; }
    .btn-update:hover { background-color: #0b5ed7; transform: translateY(-1px); }
    
    .btn-view-doc { border: 1px solid #0d6efd; color: #0d6efd; font-weight: 600; padding: 6px 15px; border-radius: 6px; text-decoration: none; font-size: 0.85rem; transition: 0.2s; display: inline-block; }
    .btn-view-doc:hover { background: #0d6efd; color: white; }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a href="manage_operators.php" class="list-group-item active"><i class="bi bi-building-gear"></i> Manage Operators</a>
                <a href="manage_ships.php" class="list-group-item"><i class="bi bi-water"></i> Manage Ships</a>
                <a href="view_passengers.php" class="list-group-item"><i class="bi bi-people-fill"></i> View Passengers</a>
                <a href="manage_bookings.php" class="list-group-item"><i class="bi bi-journal-check"></i> Manage Bookings</a>
                <a href="manage_lost_found.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Lost & Found</a>
                <a href="generate_report.php" class="list-group-item"><i class="bi bi-bar-chart-line-fill"></i> Generate Report</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <div class="col-md-9 col-lg-9 col-xl-10">
            <div class="page-header">
                <h2 class="fw-bold text-dark mb-0"><i class="bi bi-building-gear text-primary me-2"></i> Manage Ship Operators</h2>
            </div>

            <?php if($message): ?>
                <div class="alert alert-success shadow-sm rounded-3 py-2"><i class="bi bi-check-circle-fill me-2"></i> <?php echo $message; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-danger shadow-sm rounded-3 py-2"><i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="card custom-card">
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th>Company Details</th>
                                <th>Contact Info</th>
                                <th>Verification Docs</th>
                                <th class="text-center">Status</th>
                                <th class="text-end">Update Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($operators as $op): 
                                $op_id = $op['operator_id'];
                                $status = strtoupper($op['approval_status'] ?? 'PENDING');
                                $badge_class = 'status-pending';
                                if ($status === 'APPROVED') $badge_class = 'status-approved';
                                if ($status === 'REJECTED') $badge_class = 'status-rejected';

                                // Safely decode the JSON document path
                                $raw_doc = $op['document_path'] ?? '';
                                $doc_file = '';
                                if (!empty($raw_doc)) {
                                    $decoded = json_decode($raw_doc, true);
                                    if (is_array($decoded) && count($decoded) > 0) {
                                        $doc_file = $decoded[0]; // Grab the first uploaded file
                                    } elseif (is_string($raw_doc) && strpos($raw_doc, '[') === false) {
                                        $doc_file = $raw_doc; // Fallback if it wasn't saved as JSON
                                    }
                                }
                            ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark fs-6"><?php echo htmlspecialchars($op['company_name'] ?? 'N/A'); ?></div>
                                        <div class="text-muted small mt-1">Reg No: <?php echo htmlspecialchars($op['registration_number'] ?? 'N/A'); ?></div>
                                    </td>
                                    <td>
                                        <div class="text-primary fw-medium mb-1"><?php echo htmlspecialchars($op['email'] ?? 'N/A'); ?></div>
                                        <div class="text-muted small"><i class="bi bi-telephone-fill me-1"></i> <?php echo htmlspecialchars($op['phone'] ?? 'N/A'); ?></div>
                                    </td>
                                    <td>
                                        <?php if (!empty($doc_file)): ?>
                                            <!-- Points to our new dedicated viewer page -->
                                            <a href="view_document.php?file=<?php echo urlencode($doc_file); ?>" class="btn-view-doc">
                                                <i class="bi bi-file-earmark-text me-1"></i> View Doc
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted fst-italic small">No Document</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="status-badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($status); ?></span>
                                    </td>
                                    <td class="text-end">
                                        <form method="POST" action="" class="d-flex justify-content-end gap-2 align-items-center">
                                            <input type="hidden" name="operator_id" value="<?php echo $op_id; ?>">
                                            <select name="status" class="form-select form-select-sm border-secondary shadow-sm" style="width: 120px;">
                                                <option value="Pending" <?php if($status == 'PENDING') echo 'selected'; ?>>Pending</option>
                                                <option value="Approved" <?php if($status == 'APPROVED') echo 'selected'; ?>>Approve</option>
                                                <option value="Rejected" <?php if($status == 'REJECTED') echo 'selected'; ?>>Reject</option>
                                            </select>
                                            <button type="submit" name="update_status" class="btn-update shadow-sm">Update</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>