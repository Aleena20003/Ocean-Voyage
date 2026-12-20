<?php
// File: user/report_lost_item.php
require_once '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_report'])) {
    $ship_id = $_POST['ship_id'];
    $item_name = trim($_POST['item_name']);
    $description = trim($_POST['description']);

    $stmt = $conn->prepare("INSERT INTO lost_item (user_id, ship_id, item_name, description) VALUES (:uid, :sid, :item, :desc)");
    if ($stmt->execute([
        'uid' => $user_id,
        'sid' => $ship_id,
        'item' => $item_name,
        'desc' => $description
    ])) {
        $message = "Your lost item has been reported successfully. Staff will update the status soon.";
    } else {
        $error = "Failed to submit report. Please try again.";
    }
}

// Fetch ships the user has booked (for the dropdown)
$booked_ships_stmt = $conn->prepare("
    SELECT DISTINCT s.ship_id, s.ship_name 
    FROM bookings b 
    JOIN ships s ON b.ship_id = s.ship_id 
    WHERE b.user_id = :uid
");
$booked_ships_stmt->execute(['uid' => $user_id]);
$booked_ships = $booked_ships_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch previously reported items
$items_stmt = $conn->prepare("
    SELECT l.*, s.ship_name 
    FROM lost_items l 
    JOIN ships s ON l.ship_id = s.ship_id 
    WHERE l.user_id = :uid 
    ORDER BY l.report_date DESC
");
$items_stmt->execute(['uid' => $user_id]);
$reported_items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include '../includes/header.php'; ?>

<div class="row mt-4">
    <div class="col-md-3">
        <div class="list-group shadow-sm mb-4">
            <a href="dashboard.php" class="list-group-item list-group-item-action">Dashboard</a>
            <a href="add_ship.php" class="list-group-item list-group-item-action">Add New Ship</a>
            <a href="manage_ships.php" class="list-group-item list-group-item-action">View / Manage Ships</a>
            <a href="view_passengers.php" class="list-group-item list-group-item-action">View Passengers</a>
            <a href="manage_checkins.php" class="list-group-item"><i class="bi bi-person-bounding-box"></i> Boarding & Check-In</a>
            <a href="manage_lost_items.php" class="list-group-item list-group-item-action active bg-secondary border-secondary">Manage Lost & Found</a>
            <a href="logout.php" class="list-group-item list-group-item-action text-danger">Logout</a>
        </div>
    </div>
    
    <div class="col-md-9">
        <h2>Report a Lost Item</h2>
        <hr>
        
        <?php if($message): ?> <div class="alert alert-success"><?php echo $message; ?></div> <?php endif; ?>
        <?php if($error): ?> <div class="alert alert-danger"><?php echo $error; ?></div> <?php endif; ?>

        <!-- Report Form -->
        <div class="card shadow-sm border-primary mb-5">
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label>Select Ship (Based on your bookings)</label>
                        <select name="ship_id" class="form-control" required>
                            <option value="">-- Choose a Ship --</option>
                            <?php foreach($booked_ships as $ship): ?>
                                <option value="<?php echo $ship['ship_id']; ?>"><?php echo htmlspecialchars($ship['ship_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if(empty($booked_ships)): ?>
                            <small class="text-danger">You must book a cruise before you can report a lost item.</small>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label>Item Name</label>
                        <input type="text" name="item_name" class="form-control" required placeholder="e.g., Blue Wallet, Ray-Ban Sunglasses">
                    </div>
                    <div class="mb-3">
                        <label>Detailed Description</label>
                        <textarea name="description" class="form-control" rows="3" required placeholder="Where did you last see it? What color is it?"></textarea>
                    </div>
                    <button type="submit" name="submit_report" class="btn btn-primary" <?php echo empty($booked_ships) ? 'disabled' : ''; ?>>Submit Report</button>
                </form>
            </div>
        </div>

        <!-- Tracking Table -->
        <h4>My Reported Items</h4>
        <div class="table-responsive shadow-sm">
            <table class="table table-bordered table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>Date Reported</th>
                        <th>Ship</th>
                        <th>Item</th>
                        <th>Description</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($reported_items) > 0): ?>
                        <?php foreach($reported_items as $item): ?>
                            <tr>
                                <td><?php echo date('d M Y', strtotime($item['report_date'])); ?></td>
                                <td><?php echo htmlspecialchars($item['ship_name']); ?></td>
                                <td><strong><?php echo htmlspecialchars($item['item_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($item['description']); ?></td>
                                <td>
                                    <?php 
                                        if($item['status'] == 'Reported') echo '<span class="badge bg-warning text-dark">Reported</span>';
                                        elseif($item['status'] == 'Found') echo '<span class="badge bg-info text-dark">Found</span>';
                                        else echo '<span class="badge bg-success">Returned</span>';
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center">You have no reported lost items.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>