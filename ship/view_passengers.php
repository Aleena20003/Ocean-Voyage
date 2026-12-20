<?php
// File: operator/view_passengers.php
require_once '../includes/db.php';

if (!isset($_SESSION['operator_id'])) {
    header("Location: operator_login.php");
    exit();
}

$operator_id = $_SESSION['operator_id'];
$error = '';
$passengers = [];

try {
    // FIX: Removed the "WHERE s.operator_id = :op_id" filter.
    // Changed "JOIN ships" to "LEFT JOIN ships" to ensure no bookings are accidentally hidden.
    $stmt = $conn->prepare("
        SELECT 
            b.booking_id, b.check_in_status, b.cabin_type, b.seat_number, b.total_amount, b.booking_date,
            u.name, u.email, u.phone,
            s.ship_name, s.departure_date 
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.user_id
        LEFT JOIN ships s ON b.ship_id = s.ship_id
        ORDER BY b.booking_id DESC
    ");
    
    $stmt->execute();
    $passengers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Database Error: " . $e->getMessage();
}
?>

<?php include '../includes/header.php'; ?>

<style>
    body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    
    .operator-sidebar { background: white; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden; }
    .operator-sidebar .list-group-item { border: none; border-bottom: 1px solid #f1f1f1; padding: 15px 20px; font-weight: 500; color: #495057; text-align: left; }
    .operator-sidebar .list-group-item:hover { background-color: #f8f9fa; }
    .operator-sidebar .list-group-item.active { background: #0d6efd; color: white; border-left: 4px solid #0a58ca; }
    .operator-sidebar .list-group-item i { margin-right: 12px; width: 20px; text-align: center; }

    .manifest-card { background: white; border-radius: 12px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.03); overflow: hidden; }
    .table th { background-color: #f8f9fa; color: #6c757d; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; border-bottom: 2px solid #dee2e6; padding: 15px; }
    .table td { vertical-align: middle; padding: 15px; font-size: 0.95rem; border-bottom: 1px solid #f1f1f1; }
    
    .avatar-circle { width: 45px; height: 45px; border-radius: 50%; background-color: #e9ecef; color: #0d6efd; display: inline-flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1.2rem; margin-right: 15px; flex-shrink: 0; }
    
    .badge-status { padding: 6px 12px; border-radius: 50rem; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.5px; }
    .badge-confirmed { background-color: #d1e7dd; color: #0f5132; }
    .badge-boarded { background-color: #cff4fc; color: #055160; }
    .badge-completed { background-color: #e2e3e5; color: #41464b; }
    
    .btn-action { background-color: white; border: 1px solid #dee2e6; color: #495057; font-size: 0.85rem; font-weight: 600; transition: 0.2s; }
    .btn-action:hover { border-color: #0d6efd; color: #0d6efd; }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <!-- Sidebar -->
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group operator-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                <a href="add_ship.php" class="list-group-item"><i class="bi bi-plus-circle-fill"></i> Add New Ship</a>
                <a href="manage_ships.php" class="list-group-item"><i class="bi bi-view-list"></i> View / Manage Ships</a>
                <a href="view_passengers.php" class="list-group-item active"><i class="bi bi-people-fill"></i> View Passengers</a>
                <a href="manage_checkins.php" class="list-group-item"><i class="bi bi-person-bounding-box"></i> Boarding & Check-In</a>
                <a href="lost_found.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Manage Lost & Found</a>
                <a href="logout.php" class="list-group-item text-danger mt-3 border-top"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-9 col-xl-10">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold text-dark m-0"><i class="bi bi-people text-primary me-2"></i> Passenger Manifests</h2>
                <button class="btn btn-outline-secondary fw-bold rounded-pill shadow-sm" onclick="window.print()">
                    <i class="bi bi-printer-fill me-2"></i> Print Manifest
                </button>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="manifest-card">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Passenger</th>
                                <th>Contact Info</th>
                                <th>Vessel</th>
                                <th>Departure Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($passengers) > 0): ?>
                                <?php foreach ($passengers as $p): 
                                    $full_name = htmlspecialchars(trim($p['name'] ?? 'Guest Passenger'));
                                    if (empty($full_name)) { $full_name = 'Guest Passenger'; }
                                    $initial = strtoupper(substr($full_name, 0, 1));
                                    
                                    $email = htmlspecialchars($p['email'] ?? 'No email on file');
                                    $phone = htmlspecialchars($p['phone'] ?? 'No phone on file');
                                    
                                    $ship_name = htmlspecialchars($p['ship_name'] ?? 'Unknown Ship');
                                    
                                    // Safe date handling in case departure_date is missing
                                    $dep_date_raw = $p['departure_date'] ?? date('Y-m-d H:i:s');
                                    $dep_time = strtotime($dep_date_raw);
                                    $cur_time = time();
                                    
                                    $check_in = $p['check_in_status'] ?? '';
                                    
                                    $status_text = 'CONFIRMED';
                                    $badge_class = 'badge-confirmed';

                                    if ($check_in === 'Checked-out') {
                                        $status_text = 'COMPLETED';
                                        $badge_class = 'badge-completed';
                                    } elseif ($check_in === 'Checked-in') {
                                        $status_text = 'BOARDED';
                                        $badge_class = 'badge-boarded';
                                    } elseif (($dep_time - $cur_time) < -43200) {
                                        $status_text = 'COMPLETED';
                                        $badge_class = 'badge-completed';
                                    }
                                ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-circle"><?php echo $initial; ?></div>
                                                <div>
                                                    <div class="fw-bold text-dark text-capitalize"><?php echo $full_name; ?></div>
                                                    <div class="text-muted small">ID: #OV-<?php echo $p['booking_id']; ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="text-dark mb-1"><i class="bi bi-envelope-fill text-muted me-2"></i> <?php echo $email; ?></div>
                                            <div class="text-dark"><i class="bi bi-telephone-fill text-muted me-2"></i> <?php echo $phone; ?></div>
                                        </td>
                                        <td class="fw-bold text-primary text-capitalize">
                                            <?php echo $ship_name; ?>
                                        </td>
                                        <td>
                                            <div><i class="bi bi-calendar text-muted me-2"></i> <?php echo date('d M Y', $dep_time); ?></div>
                                            <div class="text-muted small ms-4"><?php echo date('h:i A', $dep_time); ?></div>
                                        </td>
                                        <td>
                                            <span class="badge-status <?php echo $badge_class; ?>"><?php echo $status_text; ?></span>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-outline-primary btn-sm px-3 rounded-pill fw-bold" data-bs-toggle="modal" data-bs-target="#contactModal<?php echo $p['booking_id']; ?>">
                                                <i class="bi bi-envelope-fill me-1"></i> Contact
                                            </button>

                                            <!-- Modal -->
                                            <div class="modal fade" id="contactModal<?php echo $p['booking_id']; ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content border-0 shadow">
                                                        <div class="modal-header bg-light border-0">
                                                            <h5 class="modal-title fw-bold text-dark"><i class="bi bi-person-lines-fill text-primary me-2"></i> Passenger Details</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body p-4 text-start">
                                                            
                                                            <div class="d-flex align-items-center mb-4 pb-3 border-bottom">
                                                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 55px; height: 55px; font-size: 1.5rem; font-weight: bold;">
                                                                    <?php echo $initial; ?>
                                                                </div>
                                                                <div>
                                                                    <h4 class="mb-0 fw-bold text-capitalize text-dark"><?php echo $full_name; ?></h4>
                                                                    <span class="text-muted small">Booking Ref: #OV-<?php echo $p['booking_id']; ?></span>
                                                                    <div class="mt-1"><span class="badge-status <?php echo $badge_class; ?>"><?php echo $status_text; ?></span></div>
                                                                </div>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="text-muted small fw-bold mb-1">EMAIL ADDRESS</label>
                                                                <div class="fs-6"><a href="mailto:<?php echo $email; ?>" class="text-decoration-none"><i class="bi bi-envelope me-2"></i><?php echo $email; ?></a></div>
                                                            </div>
                                                            
                                                            <div class="mb-4">
                                                                <label class="text-muted small fw-bold mb-1">PHONE NUMBER</label>
                                                                <div class="fs-6 text-dark"><i class="bi bi-telephone me-2"></i><?php echo $phone; ?></div>
                                                            </div>

                                                            <div class="row g-2 bg-light p-3 rounded">
                                                                <div class="col-6">
                                                                    <small class="text-muted d-block fw-bold">VESSEL</small>
                                                                    <span class="text-dark fw-bold text-capitalize"><?php echo $ship_name; ?></span>
                                                                </div>
                                                                <div class="col-6">
                                                                    <small class="text-muted d-block fw-bold">CABIN & SEAT</small>
                                                                    <span class="text-dark fw-bold"><?php echo htmlspecialchars($p['cabin_type'] ?? 'N/A'); ?> / <?php echo htmlspecialchars($p['seat_number'] ?: 'Unassigned'); ?></span>
                                                                </div>
                                                            </div>

                                                        </div>
                                                        <div class="modal-footer border-0">
                                                            <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                                                            <a href="mailto:<?php echo $email; ?>" class="btn btn-primary rounded-pill px-4">
                                                                <i class="bi bi-envelope-paper-fill me-1"></i> Send Email
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="bi bi-person-x-fill display-4 d-block mb-3 opacity-50"></i>
                                        No passenger bookings exist in the database yet.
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