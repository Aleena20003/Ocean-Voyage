<?php
// File: user/dashboard.php
require_once '../includes/db.php';

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Passenger';
?>

<?php include '../includes/header.php'; ?>

<!-- Custom Styles for the Expressive Dashboard -->
<style>
    body {
        background-color: #f4f7f6;
    }
    
    /* Beautified Sidebar matching the required list */
    .dashboard-sidebar {
        background: white;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        overflow: hidden;
    }
    .dashboard-sidebar .list-group-item {
        border: none;
        border-bottom: 1px solid #f1f1f1;
        padding: 15px 20px;
        font-weight: 500;
        color: #495057;
        transition: all 0.2s ease;
    }
    .dashboard-sidebar .list-group-item:last-child {
        border-bottom: none;
    }
    .dashboard-sidebar .list-group-item:hover {
        background-color: #f8f9fa;
        padding-left: 25px; /* Slight indent on hover */
    }
    .dashboard-sidebar .list-group-item.active {
        background: #0052D4; /* Solid blue matching your screenshot */
        color: white;
        border-color: #0052D4;
    }
    .dashboard-sidebar .list-group-item i {
        font-size: 1.1rem;
        margin-right: 12px;
        vertical-align: text-bottom;
    }

    /* Welcome Banner */
    .welcome-banner {
        background: linear-gradient(rgba(0, 15, 36, 0.6), rgba(0, 15, 36, 0.8)), 
                    url('https://images.unsplash.com/photo-1599640842225-85d111c60e6b?q=80&w=1920&auto=format&fit=crop') no-repeat center center;
        background-size: cover;
        border-radius: 15px;
        color: white;
        padding: 40px 40px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        margin-bottom: 30px;
    }
    
    /* Quick Action Cards */
    .action-card {
        border: none;
        border-radius: 12px;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        background: white;
        text-align: center;
        padding: 30px 20px;
        height: 100%;
        text-decoration: none;
        color: inherit;
        display: block;
    }
    .action-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        color: inherit;
    }
    .action-icon {
        width: 70px;
        height: 70px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        margin: 0 auto 20px auto;
        color: white;
        box-shadow: 0 8px 15px rgba(0,0,0,0.1);
    }
    .icon-blue { background: linear-gradient(135deg, #0052D4, #4364F7); }
    .icon-green { background: linear-gradient(135deg, #11998e, #38ef7d); }
    .icon-orange { background: linear-gradient(135deg, #FF8008, #FFC837); }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <!-- Left Sidebar Navigation exactly matching "dashboard.jpeg" -->
            <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item active"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                <a href="profile.php" class="list-group-item"><i class="bi bi-person-circle"></i> My Profile</a>
                <a href="search_cruises.php" class="list-group-item"><i class="bi bi-search"></i> Search & Book Cruises</a>
                <a href="my_bookings.php" class="list-group-item"><i class="bi bi-journal-bookmark-fill"></i> My Bookings</a>
                <a href="travel_history.php" class="list-group-item"><i class="bi bi-clock-history"></i> Travel History</a>
                <a href="check_in.php" class="list-group-item"><i class="bi bi-person-bounding-box"></i>check in/out</a>
                <a href="report_lost_item.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Report Lost Item</a>
                <a href="feedback.php" class="list-group-item"><i class="bi bi-chat-left-text-fill"></i> Leave Feedback</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <!-- Main Dashboard Content -->
        <div class="col-md-9 col-lg-9 col-xl-10">
            
            <!-- Beautiful Welcome Banner -->
            <div class="welcome-banner animate__animated animate__fadeIn">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="fw-bold mb-2">Welcome aboard, <?php echo htmlspecialchars($user_name); ?>! 🌊</h2>
                        <p class="fs-6 mb-0 text-white-50">Where would you like to sail today? Your next great adventure awaits.</p>
                    </div>
                </div>
            </div>

            <h5 class="fw-bold mb-4 text-dark">Quick Actions</h5>

            <!-- Expressive Action Cards Grid -->
            <div class="row g-4 mb-5">
                
                <!-- Action 1: Search & Book -->
                <div class="col-md-4">
                    <a href="search_cruises.php" class="card action-card shadow-sm">
                        <div class="action-icon icon-blue">
                            <i class="bi bi-compass-fill"></i>
                        </div>
                        <h5 class="fw-bold">Find a Cruise</h5>
                        <p class="text-muted small mb-0">Search our luxury fleet by destination and book your cabin today.</p>
                    </a>
                </div>

                <!-- Action 2: My Bookings -->
                <div class="col-md-4">
                    <a href="my_bookings.php" class="card action-card shadow-sm">
                        <div class="action-icon icon-green">
                            <i class="bi bi-wallet2"></i>
                        </div>
                        <h5 class="fw-bold">My Bookings</h5>
                        <p class="text-muted small mb-0">View your upcoming trips, download tickets, and manage reservations.</p>
                    </a>
                </div>

                <!-- Action 3: Report Lost Item -->
                <div class="col-md-4">
                    <a href="report_lost_item.php" class="card action-card shadow-sm">
                        <div class="action-icon icon-orange">
                            <i class="bi bi-search"></i>
                        </div>
                        <h5 class="fw-bold">Lost Something?</h5>
                        <p class="text-muted small mb-0">Report an item lost on board so our crew can help track it down.</p>
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>