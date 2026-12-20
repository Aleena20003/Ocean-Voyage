<?php
// File: admin/view_bookings.php
require_once '../includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Fetch all bookings with user and ship details
$stmt = $conn->query("
    SELECT b.booking_id, b.booking_date, b.total_amount, b.cabin_type,
           u.name AS passenger_name, u.email,
           s.ship_name, s.departure_date, o.company_name
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    JOIN ships s ON b.ship_id = s.ship_id
    JOIN ship_operators o ON s.operator_id = o.operator_id
    ORDER BY b.booking_date DESC
");
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include '../includes/header.php'; ?>

<div class="row mt-4">
    <div class="col-md-3">
        <div class="list-group shadow-sm mb-4">
            <a href="dashboard.php" class="list-group-item list-group-item-action">Dashboard</a>
            <a href="manage_operators.php" class="list-group-item list-group-item-action">Manage Operators</a>
            <a href="manage_ships.php" class="list-group-item list-group-item-action">Manage Ships</a>
            <a href="view_passengers.php" class="list-group-item list-group-item-action">View Passengers</a>
            <a href="view_bookings.php" class="list-group-item list-group-item-action active bg-danger border-danger">Manage Bookings</a>
            <a href="view_lost_found.php" class="list-group-item list-group-item-action">Lost & Found</a>
            <a href="generate_report.php" class="list-group-item list-group-item-action">Generate Report</a>
            <a href="logout.php" class="list-group-item list-group-item-action text-danger">Logout</a>
        </div>
    </div>
    <div class="col-md-9">
        <h2>Global Booking Report</h2>
        <hr>
        
        <div class="table-responsive">
            <table class="table table-bordered table-striped shadow-sm" style="font-size: 0.9em;">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Date Booked</th>
                        <th>Passenger</th>
                        <th>Ship & Operator</th>
                        <th>Cabin</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($bookings) > 0): ?>
                        <?php foreach($bookings as $b): ?>
                        <tr>
                            <td>#<?php echo $b['booking_id']; ?></td>
                            <td><?php echo date('d M Y', strtotime($b['booking_date'])); ?></td>
                            <td><?php echo htmlspecialchars($b['passenger_name']); ?><br><small><?php echo htmlspecialchars($b['email']); ?></small></td>
                            <td><strong><?php echo htmlspecialchars($b['ship_name']); ?></strong><br><small><?php echo htmlspecialchars($b['company_name']); ?></small></td>
                            <td><?php echo htmlspecialchars($b['cabin_type']); ?></td>
                            <td>$<?php echo number_format($b['total_amount'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center">No bookings found in the system.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>