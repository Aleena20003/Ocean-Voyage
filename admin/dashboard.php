<?php
// File: admin/dashboard.php
require_once '../includes/db.php';

// Ensure the admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// --- DYNAMIC DASHBOARD STATISTICS ---

// 1. Count Registered Passengers (Users)
$passenger_count = 0;
try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM users");
    $stmt->execute();
    $passenger_count = $stmt->fetchColumn();
} catch (PDOException $e) {}

// 2. Count Total Ships
$ship_count = 0;
try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM ships");
    $stmt->execute();
    $ship_count = $stmt->fetchColumn();
} catch (PDOException $e) {}

// 3. Count Total Bookings
$booking_count = 0;
try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM bookings");
    $stmt->execute();
    $booking_count = $stmt->fetchColumn();
} catch (PDOException $e) {}

?>

<?php include '../includes/header.php'; ?>

<style>
    body { background-color: #f4f7f6; }
    
    /* Sidebar Styling */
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
    .dashboard-sidebar .list-group-item i { margin-right: 12px; font-size: 1.1rem; vertical-align: text-bottom; }
    .dashboard-sidebar .list-group-item.text-danger i { color: inherit; }

    .page-header { border-bottom: 2px solid #e9ecef; padding-bottom: 15px; margin-bottom: 25px; display: flex; align-items: center; }

    /* Welcome Card */
    .welcome-card {
        background: #e0f2f1; border-radius: 12px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        display: flex; align-items: center; gap: 20px; margin-bottom: 30px; border: 1px solid #b2dfdb;
    }
    .welcome-icon {
        background: #0dcaf0; color: white; width: 60px; height: 60px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center; font-size: 1.8rem;
    }

    /* Clickable Stat Cards */
    .stat-card {
        border-radius: 12px; padding: 30px 25px; color: white; position: relative; overflow: hidden;
        box-shadow: 0 6px 15px rgba(0,0,0,0.1); cursor: pointer; transition: all 0.3s ease;
        display: flex; flex-direction: column; align-items: center; text-align: center; text-decoration: none; height: 100%;
    }
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 25px rgba(0,0,0,0.15);
        color: white;
    }
    
    .card-blue { background: linear-gradient(135deg, #4e73df 0%, #224abe 100%); }
    .card-green { background: linear-gradient(135deg, #20c997 0%, #128e69 100%); }
    .card-orange { background: linear-gradient(135deg, #fd7e14 0%, #d95304 100%); }

    .stat-number { font-size: 4rem; font-weight: 300; line-height: 1; margin: 0 0 10px 0; position: relative; z-index: 2; }
    .stat-title { font-size: 0.9rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; position: relative; z-index: 2; }
    
    /* Background Icons */
    .stat-bg-icon {
        position: absolute; font-size: 8rem; opacity: 0.15;
        z-index: 1; top: 50%; left: 50%; transform: translate(-50%, -50%);
    }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <!-- Sidebar Navigation -->
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item active"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a href="manage_operators.php" class="list-group-item"><i class="bi bi-building-gear"></i> Manage Operators</a>
                <a href="manage_ships.php" class="list-group-item"><i class="bi bi-water"></i> Manage Ships</a>
                <a href="view_passengers.php" class="list-group-item"><i class="bi bi-people-fill"></i> View Passengers</a>
                <a href="manage_bookings.php" class="list-group-item"><i class="bi bi-journal-check"></i> Manage Bookings</a>
                <a href="manage_lost_found.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Lost & Found</a>
                <a href="generate_report.php" class="list-group-item"><i class="bi bi-bar-chart-line-fill"></i> Generate Report</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-9 col-xl-10">
            
            <div class="page-header">
                <h2 class="fw-bold text-dark mb-0"><i class="bi bi-shield-lock-fill text-primary me-2"></i> Admin Control Panel</h2>
            </div>

            <!-- Welcome Banner -->
            <div class="welcome-card">
                <div class="welcome-icon"><i class="bi bi-person-badge"></i></div>
                <div>
                    <h5 class="fw-bold text-dark mb-1">Welcome to the Master Admin Dashboard.</h5>
                    <p class="text-muted mb-0">Use the sidebar to monitor system activity and manage records based on system requirements.</p>
                </div>
            </div>

            <!-- Clickable Stat Cards -->
            <div class="row">
                
                <!-- Registered Passengers Link -->
                <div class="col-md-4 mb-4">
                    <a href="view_passengers.php" class="stat-card card-blue">
                        <i class="bi bi-people-fill stat-bg-icon"></i>
                        <h2 class="stat-number"><?php echo number_format($passenger_count); ?></h2>
                        <div class="stat-title">Registered Passengers</div>
                    </a>
                </div>
                
                <!-- Total Ships Link -->
                <div class="col-md-4 mb-4">
                    <a href="manage_ships.php" class="stat-card card-green">
                        <h2 class="stat-number"><?php echo number_format($ship_count); ?></h2>
                        <div class="stat-title">Total Ships</div>
                    </a>
                </div>
                
                <!-- Total Bookings Link -->
                <div class="col-md-4 mb-4">
                    <a href="manage_bookings.php" class="stat-card card-orange">
                        <i class="bi bi-ticket-perforated stat-bg-icon"></i>
                        <h2 class="stat-number"><?php echo number_format($booking_count); ?></h2>
                        <div class="stat-title">Total Bookings</div>
                    </a>
                </div>

            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>