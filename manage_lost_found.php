<?php
// File: admin/manage_lost_found.php
require_once '../includes/db.php';

// Ensure the admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$error = '';$current_time = time(); // Capture current time for voyage completion logic

// Fetch all lost items and map the Ship/Operator via their booking history
$lost_items = [];
try {
    $stmt =$conn->prepare("
        SELECT l.*, u.name as user_name, u.email as user_email, u.phone as user_phone 
        FROM lost_item l 
        LEFT JOIN users u ON l.user_id = u.user_id 
        ORDER BY l.item_id DESC
    ");
    $stmt->execute();
    $raw_items =$stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($raw_items as$item) {
        $op_email = '';$op_phone = 'N/A';
        $op_name = 'Unknown Operator';$ship_name = 'Ship Not Found';
        
        if (!empty($item['user_id'])) {
            try {
                // Find user's latest booking to determine the ship
                $b_stmt =$conn->prepare("SELECT ship_id FROM bookings WHERE user_id = :uid ORDER BY booking_id DESC LIMIT 1");
                $b_stmt->execute(['uid' =>$item['user_id']]);
                $booking =$b_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($booking && !empty($booking['ship_id'])) {
                    $s_stmt =$conn->prepare("SELECT ship_name, operator_id FROM ships WHERE ship_id = :sid LIMIT 1");
                    $s_stmt->execute(['sid' =>$booking['ship_id']]);
                    $ship =$s_stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($ship) {
                        $ship_name =$ship['ship_name'];
                        
                        if (!empty($ship['operator_id'])) {
                            // Added 'phone' to the select query to show in the popup
                            $o_stmt =$conn->prepare("SELECT company_name, email, phone FROM ship_operators WHERE operator_id = :oid LIMIT 1");
                            $o_stmt->execute(['oid' =>$ship['operator_id']]);
                            $op =$o_stmt->fetch(PDO::FETCH_ASSOC);
                            
                            if ($op) {$op_name = $op['company_name'];$op_email = $op['email'];$op_phone = !empty($op['phone']) ?$op['phone'] : 'N/A';
                            }
                        }
                    }
                }
            } catch (PDOException $e) {}
        }
        
        $item['ship_name'] =$ship_name;
        $item['operator_name'] =$op_name;
        $item['operator_email'] =$op_email;
        $item['operator_phone'] =$op_phone;
        $lost_items[] =$item;
    }

} catch (PDOException $e) {$error = "MySQL Error: " . $e->getMessage();
}
?>

<?php include '../includes/header.php'; ?>

<!-- Include SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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
    .dashboard-sidebar .list-group-item i { font-size: 1.1rem; margin-right: 12px; vertical-align: text-bottom; }

    .page-header { border-bottom: 2px solid #e9ecef; padding-bottom: 15px; margin-bottom: 25px; }
    .custom-card { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); background: white; overflow: hidden; }
    
    .table-custom { margin-bottom: 0; }
    .table-custom thead th { background-color: #f8f9fa; color: #495057; font-weight: 600; text-transform: uppercase; font-size: 0.85rem; letter-spacing: 0.5px; border-bottom: 2px solid #e9ecef; padding: 15px; }
    .table-custom tbody td { padding: 15px; vertical-align: middle; color: #495057; border-bottom: 1px solid #f1f1f1; }
    .table-custom tbody tr:hover { background-color: #fcfcfc; }
    
    .status-badge { padding: 6px 12px; border-radius: 20px; font-weight: bold; font-size: 0.75rem; text-transform: uppercase; display: inline-block; text-align: center; width: 90px; }
    .status-missing { background: #f8d7da; color: #842029; border: 1px solid #f1aeb5; }
    .status-found { background: #fff3cd; color: #856404; border: 1px solid #ffe69c; }
    .status-returned { background: #d1e7dd; color: #0f5132; border: 1px solid #a3cfbb; }

    .btn-contact { background-color: #0d6efd; color: white; border: none; font-size: 0.8rem; font-weight: 600; padding: 8px 16px; border-radius: 50rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 4px 10px rgba(13, 110, 253, 0.2); transition: 0.2s; cursor: pointer; }
    .btn-contact:hover { background-color: #0b5ed7; color: white; transform: translateY(-1px); }
    
    .btn-ticket { color: #0d6efd; text-decoration: none; font-weight: 600; font-size: 0.8rem; display: inline-flex; align-items: center; margin-top: 5px; }
    .btn-ticket:hover { text-decoration: underline; }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a href="manage_operators.php" class="list-group-item"><i class="bi bi-building-gear"></i> Manage Operators</a>
                <a href="manage_ships.php" class="list-group-item"><i class="bi bi-water"></i> Manage Ships</a>
                <a href="view_passengers.php" class="list-group-item"><i class="bi bi-people-fill"></i> View Passengers</a>
                <a href="manage_bookings.php" class="list-group-item"><i class="bi bi-journal-check"></i> Manage Bookings</a>
                <a href="manage_lost_found.php" class="list-group-item active"><i class="bi bi-bag-x-fill"></i> Lost & Found</a>
                <a href="generate_report.php" class="list-group-item"><i class="bi bi-bar-chart-line-fill"></i> Generate Report</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <div class="col-md-9 col-lg-9 col-xl-10">
            
            <div class="page-header">
                <h2 class="fw-bold text-dark mb-0"><i class="bi bi-bag-x-fill text-primary me-2"></i> Lost & Found Reports (Oversight View)</h2>
            </div>

            <?php if($error): ?>
                <div class="alert alert-danger shadow-sm rounded-4 p-3"><i class="bi bi-exclamation-triangle-fill me-2 fs-5 align-middle"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="card custom-card">
                <?php if (empty($lost_items)): ?>
                    <div class="card-body text-center py-5">
                        <i class="bi bi-emoji-smile text-muted" style="font-size: 4rem;"></i>
                        <h4 class="fw-bold text-dark mt-3">All Clear!</h4>
                        <p class="text-muted">No lost items have been reported yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>Item Details</th>
                                    <th>Passenger Info</th>
                                    <th>Ship & Operator</th>
                                    <th>Date Reported</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lost_items as $item):$raw_status = ucfirst(strtolower($item['status'] ?? 'Missing'));$badge_class = 'status-missing';
                                    if ($raw_status == 'Found')$badge_class = 'status-found';
                                    if ($raw_status == 'Returned')$badge_class = 'status-returned';
                                    
                                    $report_date = !empty($item['report_date']) ? date('d M Y, h:i A', strtotime($item['report_date'])) : 'N/A';
                                    $ticket_file =$item['ticket_file'] ?? ''; 
                                ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark fs-6"><i class="bi bi-search text-primary me-1"></i> <?php echo htmlspecialchars($item['item_name']); ?></div>
                                            <div class="text-muted small text-truncate mt-1" style="max-width: 200px;" title="<?php echo htmlspecialchars($item['description']); ?>">
                                                <?php echo htmlspecialchars($item['description']); ?>
                                            </div>
                                            <?php if (!empty($ticket_file)): ?>
                                                <a href="../<?php echo htmlspecialchars($ticket_file); ?>" target="_blank" class="btn-ticket">
                                                    <i class="bi bi-paperclip me-1"></i> View Ticket/Proof
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($item['user_name'] ?? 'Unknown User'); ?></div>
                                            <div class="text-muted small"><i class="bi bi-envelope-fill me-1"></i> <?php echo htmlspecialchars($item['user_email'] ?? 'N/A'); ?></div>
                                            <div class="text-muted small"><i class="bi bi-telephone-fill me-1"></i> <?php echo htmlspecialchars($item['user_phone'] ?? 'N/A'); ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-primary"><?php echo htmlspecialchars($item['ship_name']); ?></div>
                                            <div class="text-muted small"><?php echo htmlspecialchars($item['operator_name']); ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-medium text-dark"><?php echo $report_date; ?></div>
                                        </td>
                                        <td class="text-center">
                                            <span class="status-badge <?php echo $badge_class; ?>">
                                                <?php echo htmlspecialchars($raw_status); ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <?php if (!empty($item['operator_email'])): ?>
                                                <!-- Converted to a button with data attributes for SweetAlert2 -->
                                                <button type="button" class="btn-contact contact-op-btn"
                                                    data-op-name="<?php echo htmlspecialchars($item['operator_name']); ?>"
                                                    data-op-email="<?php echo htmlspecialchars($item['operator_email']); ?>"
                                                    data-op-phone="<?php echo htmlspecialchars($item['operator_phone']); ?>"
                                                    data-ship-name="<?php echo htmlspecialchars($item['ship_name']); ?>"
                                                    data-item="<?php echo htmlspecialchars($item['item_name']); ?>">
                                                    <i class="bi bi-envelope-at-fill"></i> Contact Operator
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted small fst-italic">No Operator Email</span>
                                            <?php endif; ?>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- SweetAlert2 Popup Logic -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // Attach click event to all Contact Operator buttons
    const contactButtons = document.querySelectorAll('.contact-op-btn');
    
    contactButtons.forEach(button => {
        button.addEventListener('click', function() {
            
            // Extract data from the clicked button
            const opName = this.getAttribute('data-op-name');
            const opEmail = this.getAttribute('data-op-email');
            const opPhone = this.getAttribute('data-op-phone');
            const shipName = this.getAttribute('data-ship-name');
            const itemName = this.getAttribute('data-item');

            // Fire SweetAlert2 Modal
            Swal.fire({
                title: 'Contact Operator',
                html: `
                    <div style="text-align: left; background: #f8f9fa; padding: 20px; border-radius: 8px; border: 1px solid #dee2e6; margin-top: 15px;">
                        
                        <h6 class="text-primary fw-bold border-bottom pb-2 mb-3">
                            <i class="bi bi-building me-2"></i> Operator Details
                        </h6>
                        <p class="mb-1"><b>Company:</b> ${opName}</p>
                        <p class="mb-1"><b>Email:</b> <a href="mailto:${opEmail}?subject=Lost Item: ${itemName} on ${shipName}" class="text-decoration-none">${opEmail}</a></p>
                        <p class="mb-3"><b>Phone:</b> <a href="tel:${opPhone}" class="text-decoration-none">${opPhone}</a></p>
                        
                        <h6 class="text-info fw-bold border-bottom pb-2 mb-3">
                            <i class="bi bi-water me-2"></i> Vessel Details
                        </h6>
                        <p class="mb-0"><b>Ship Name:</b> ${shipName}</p>
                    </div>
                `,
                icon: 'info',
                showCancelButton: true,
                confirmButtonText: '<i class="bi bi-envelope-arrow-up"></i> Send Email Now',
                cancelButtonText: 'Close',
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d'
            }).then((result) => {
                // If the user clicks "Send Email Now", open their default mail client
                if (result.isConfirmed && opEmail) {
                    window.location.href = `mailto:${opEmail}?subject=Regarding Lost Item: ${itemName} on ${shipName}&body=Hello ${opName} Team,%0D%0A%0D%0AWe are reaching out regarding a lost item reported on your vessel (${shipName}).%0D%0A%0D%0AItem: ${itemName}`;
                }
            });
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>