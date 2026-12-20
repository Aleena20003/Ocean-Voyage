<?php
// File: ship/dashboard.php
require_once '../includes/db.php';

// Ensure the operator is logged in
if (!isset($_SESSION['operator_id'])) {
    header("Location: login.php");
    exit();
}

$operator_id = $_SESSION['operator_id'];

// --- DYNAMIC DASHBOARD STATISTICS ---

// 1. Count My Ships
$ship_count = 0;
try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM ships WHERE operator_id = :oid");
    $stmt->execute(['oid' => $operator_id]);
    $ship_count = $stmt->fetchColumn();
} catch (PDOException $e) {}

// 2. Count Total Bookings (for this operator's ships)
$booking_count = 0;
try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM bookings b JOIN ships s ON b.ship_id = s.ship_id WHERE s.operator_id = :oid");
    $stmt->execute(['oid' => $operator_id]);
    $booking_count = $stmt->fetchColumn();
} catch (PDOException $e) {}

// 3. Count Pending Lost Items (for this operator's ships)
$lost_count = 0;
try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM lost_items l JOIN ships s ON l.ship_id = s.ship_id WHERE s.operator_id = :oid AND l.status = 'Pending'");
    $stmt->execute(['oid' => $operator_id]);
    $lost_count = $stmt->fetchColumn();
} catch (PDOException $e) {}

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

    .page-header { border-bottom: 2px solid #e9ecef; padding-bottom: 15px; margin-bottom: 25px; display: flex; align-items: center; }

    .welcome-card {
        background: white; border-radius: 12px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        display: flex; align-items: center; gap: 20px; margin-bottom: 30px; border: 1px solid #f0f0f0;
    }
    .welcome-icon {
        background: #0d6efd; color: white; width: 60px; height: 60px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center; font-size: 1.8rem;
    }

    /* Clickable Stat Cards */
    .stat-card {
        border-radius: 12px; padding: 25px; color: white; position: relative; overflow: hidden;
        box-shadow: 0 6px 15px rgba(0,0,0,0.1); cursor: pointer; transition: all 0.3s ease;
        display: block; text-decoration: none; height: 100%;
    }
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 25px rgba(0,0,0,0.15);
        color: white;
    }
    
    .card-blue { background: linear-gradient(135deg, #2873ff 0%, #0d5be1 100%); }
    .card-green { background: linear-gradient(135deg, #20c997 0%, #17a57a 100%); }
    .card-yellow { background: linear-gradient(135deg, #f6b53e 0%, #e29b1b 100%); }

    .stat-title { font-size: 0.9rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 5px; position: relative; z-index: 2; }
    .stat-number { font-size: 3.5rem; font-weight: 800; line-height: 1; margin: 0; position: relative; z-index: 2; }
    
    /* Background Icons */
    .stat-bg-icon {
        position: absolute; right: -15px; bottom: -20px; font-size: 7rem; opacity: 0.15;
        z-index: 1; transform: rotate(-15deg);
    }
    .stat-bg-wave {
        position: absolute; right: 0; bottom: 0; width: 150px; opacity: 0.2; z-index: 1;
    }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <!-- Sidebar Navigation -->
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item active"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                <a href="add_ship.php" class="list-group-item"><i class="bi bi-plus-circle-fill"></i> Add New Ship</a>
                <a href="manage_ships.php" class="list-group-item"><i class="bi bi-view-list"></i> View / Manage Ships</a>
                <a href="view_passengers.php" class="list-group-item"><i class="bi bi-people-fill"></i> View Passengers</a>
                <a href="manage_checkins.php" class="list-group-item"><i class="bi bi-person-bounding-box"></i> Boarding & Check-In</a>

                <a href="manage_lost_items.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Manage Lost & Found</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-9 col-xl-10">
            
            <div class="page-header">
                <h2 class="fw-bold text-dark mb-0"><i class="bi bi-compass text-primary me-2"></i> Operator Control Panel</h2>
            </div>

            <!-- Welcome Banner -->
            <div class="welcome-card">
                <div class="welcome-icon"><i class="bi bi-building"></i></div>
                <div>
                    <h4 class="fw-bold text-dark mb-1">Welcome back, Operator!</h4>
                    <p class="text-muted mb-0">Use this dashboard to manage your fleet, view passenger manifests, and handle lost item reports.</p>
                </div>
            </div>

            <!-- Clickable Stat Cards -->
            <div class="row">
                
                <!-- My Ships Link -->
                <div class="col-md-4 mb-4">
                    <a href="manage_ships.php" class="stat-card card-blue">
                        <div class="stat-title">My Ships</div>
                        <h2 class="stat-number"><?php echo number_format($ship_count); ?></h2>
                        <!-- Simulated wave background graphic using icon -->
                        <i class="bi bi-water stat-bg-icon" style="right: 10px; bottom: -10px; font-size: 6rem; transform: none;"></i>
                    </a>
                </div>
                
                <!-- Total Bookings Link -->
                <div class="col-md-4 mb-4">
                    <a href="view_passengers.php" class="stat-card card-green">
                        <div class="stat-title">Total Bookings</div>
                        <h2 class="stat-number"><?php echo number_format($booking_count); ?></h2>
                        <i class="bi bi-journal-check stat-bg-icon"></i>
                    </a>
                </div>
                
                <!-- Pending Lost Items Link -->
                <div class="col-md-4 mb-4">
                    <a href="manage_lost_found.php" class="stat-card card-yellow">
                        <div class="stat-title">Pending Lost Items</div>
                        <h2 class="stat-number"><?php echo number_format($lost_count); ?></h2>
                        <i class="bi bi-exclamation-circle stat-bg-icon"></i>
                    </a>
                </div>

            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>