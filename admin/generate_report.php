<?php
// File: admin/generate_report.php
require_once '../includes/db.php';

// Ensure the admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';
$message = '';

// Handle CSV Exports (Must happen before any HTML is loaded)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['export_type'])) {
    $type = $_POST['export_type'];
    $filename = "ocean_voyage_" . $type . "_report_" . date('Ymd') . ".csv";
    
    // Set headers to force the browser to download the file as a CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    // Create a file pointer connected to the output stream
    $output = fopen('php://output', 'w');
    
    try {
        if ($type === 'bookings') {
            // CSV Column Headers
            fputcsv($output, ['Booking ID', 'Passenger Name', 'Passenger Email', 'Ship Name', 'Route', 'Departure Date']);
            
            // Try standard query
            $sql = "SELECT b.booking_id, u.name as passenger_name, u.email as passenger_email, 
                           s.ship_name, CONCAT(s.source, ' to ', s.destination) as route, s.departure_date 
                    FROM bookings b 
                    LEFT JOIN users u ON b.user_id = u.user_id 
                    LEFT JOIN ships s ON b.ship_id = s.ship_id 
                    ORDER BY b.booking_id DESC";
            
            try {
                $stmt = $conn->prepare($sql);
                $stmt->execute();
            } catch (PDOException $e) {
                // Fallback for different primary keys
                $sql = "SELECT b.id as booking_id, u.name as passenger_name, u.email as passenger_email, 
                               s.ship_name, CONCAT(s.source, ' to ', s.destination) as route, s.departure_date 
                        FROM bookings b 
                        LEFT JOIN users u ON b.user_id = u.id 
                        LEFT JOIN ships s ON b.ship_id = s.ship_id 
                        ORDER BY b.id DESC";
                $stmt = $conn->prepare($sql);
                $stmt->execute();
            }
            
            // Write rows to CSV
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($output, $row);
            }
            
        } elseif ($type === 'passengers') {
            fputcsv($output, ['Passenger ID', 'Full Name', 'Email Address', 'Phone Number']);
            
            try {
                $stmt = $conn->prepare("SELECT user_id, name, email, phone FROM users ORDER BY user_id DESC");
                $stmt->execute();
            } catch (PDOException $e) {
                $stmt = $conn->prepare("SELECT id as user_id, name, email, phone FROM users ORDER BY id DESC");
                $stmt->execute();
            }
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($output, $row);
            }
            
        } elseif ($type === 'ships') {
            fputcsv($output, ['Ship ID', 'Ship Name', 'Class/Type', 'Capacity', 'Route', 'Base Price']);
            
            $stmt = $conn->prepare("SELECT ship_id, ship_name, ship_type, capacity, CONCAT(source, ' to ', destination) as route, price FROM ships ORDER BY ship_id DESC");
            $stmt->execute();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($output, $row);
            }
        }
        
    } catch (PDOException $e) {
        // Output error gracefully inside the CSV if it fails
        fputcsv($output, ['Database Error', $e->getMessage()]);
    }
    
    fclose($output);
    exit(); // Stop PHP rendering so the user only gets the file, not the HTML page!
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

    /* Export Card Styling */
    .export-card {
        border: none; border-radius: 15px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05); background: white;
        transition: transform 0.2s, box-shadow 0.2s;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .export-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    }
    .export-icon-box {
        width: 60px; height: 60px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.8rem; color: white; margin-bottom: 20px;
    }
    .bg-gradient-bookings { background: linear-gradient(135deg, #0052D4, #4364F7); }
    .bg-gradient-passengers { background: linear-gradient(135deg, #198754, #20c997); }
    .bg-gradient-ships { background: linear-gradient(135deg, #f5af19, #f12711); }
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
                <a href="manage_lost_found.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Lost & Found</a>
                <a href="generate_report.php" class="list-group-item active"><i class="bi bi-bar-chart-line-fill"></i> Generate Report</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-9 col-xl-10">
            
            <div class="page-header">
                <h2 class="fw-bold text-dark mb-0"><i class="bi bi-cloud-arrow-down-fill text-primary me-2"></i> Data & Report Center</h2>
            </div>

            <p class="text-muted mb-4">Generate and download full spreadsheet reports for system data analytics. All files are exported in standard CSV format.</p>

            <div class="row g-4">
                
                <!-- Bookings Report -->
                <div class="col-md-6 col-xl-4">
                    <div class="card export-card p-4">
                        <div class="export-icon-box bg-gradient-bookings shadow-sm">
                            <i class="bi bi-journal-text"></i>
                        </div>
                        <h5 class="fw-bold text-dark">Bookings Ledger</h5>
                        <p class="text-muted small flex-grow-1">Download a full list of all passenger cruise bookings, including routes and vessel names.</p>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="export_type" value="bookings">
                            <button type="submit" class="btn btn-outline-primary w-100 fw-bold rounded-pill">
                                <i class="bi bi-filetype-csv me-1"></i> Export Data
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Passengers Report -->
                <div class="col-md-6 col-xl-4">
                    <div class="card export-card p-4">
                        <div class="export-icon-box bg-gradient-passengers shadow-sm">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <h5 class="fw-bold text-dark">Passenger Manifest</h5>
                        <p class="text-muted small flex-grow-1">Export a master list of all registered users, including their contact emails and phone numbers.</p>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="export_type" value="passengers">
                            <button type="submit" class="btn btn-outline-success w-100 fw-bold rounded-pill">
                                <i class="bi bi-filetype-csv me-1"></i> Export Data
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Ships Report -->
                <div class="col-md-6 col-xl-4">
                    <div class="card export-card p-4">
                        <div class="export-icon-box bg-gradient-ships shadow-sm">
                            <i class="bi bi-ship"></i>
                        </div>
                        <h5 class="fw-bold text-dark">Global Fleet Registry</h5>
                        <p class="text-muted small flex-grow-1">Download details of all registered ships on the platform, including capacity and pricing.</p>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="export_type" value="ships">
                            <button type="submit" class="btn btn-outline-danger w-100 fw-bold rounded-pill">
                                <i class="bi bi-filetype-csv me-1"></i> Export Data
                            </button>
                        </form>
                    </div>
                </div>

            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>