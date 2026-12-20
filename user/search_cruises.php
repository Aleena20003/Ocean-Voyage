<?php
// File: user/search_cruises.php
require_once '../includes/db.php';

// Set timezone to ensure the 1-hour departure countdown is completely accurate
date_default_timezone_set('Asia/Kolkata');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$ships = [];

// FORCE database errors to show on screen instead of failing silently
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

try {
    // Using the exact column 'approval_status' as seen in your database
    $sql = "SELECT * FROM ships WHERE approval_status = 'Approved' AND DATE(departure_date) >= CURDATE()";
    $params = [];

    // Apply search filter if the user typed something
    if (!empty($search_query)) {
        $sql .= " AND (ship_name LIKE :search OR source LIKE :search OR destination LIKE :search)";
        $params['search'] = "%{$search_query}%";
    }

    $sql .= " ORDER BY departure_date ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $ships = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("<div style='padding:20px; color:red; font-family:sans-serif;'><b>Database Error:</b> " . htmlspecialchars($e->getMessage()) . "</div>");
}
?>

<?php include '../includes/header.php'; ?>

<style>
    body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    
    /* Sidebar */
    .dashboard-sidebar { background: white; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden; }
    .dashboard-sidebar .list-group-item { border: none; border-bottom: 1px solid #f1f1f1; padding: 15px 20px; font-weight: 500; color: #495057; }
    .dashboard-sidebar .list-group-item:hover { background-color: #f8f9fa; }
    .dashboard-sidebar .list-group-item.active { background: #0d6efd; color: white; border-left: 4px solid #0a58ca; }
    .dashboard-sidebar .list-group-item i { margin-right: 12px; width: 20px; text-align: center; }

    /* Top Search Bar */
    .search-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
    .search-input-group { display: flex; gap: 10px; align-items: center; }
    .currency-select { border-radius: 50rem; padding: 8px 15px; border: 1px solid #dee2e6; outline: none; cursor: pointer; }
    .search-box { border-radius: 50rem; padding: 10px 20px; border: 1px solid #dee2e6; width: 250px; outline: none; }
    .btn-search { border-radius: 50rem; padding: 10px 25px; background: #0d6efd; color: white; font-weight: bold; border: none; }

    /* Ship Cards */
    .cruise-card { background: white; border-radius: 12px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden; display: flex; flex-direction: column; height: 100%; transition: transform 0.2s; }
    .cruise-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
    
    .card-img-wrapper { position: relative; height: 200px; overflow: hidden; background: #e9ecef; }
    .card-img-wrapper img { width: 100%; height: 100%; object-fit: cover; }
    
    .badge-type { position: absolute; top: 15px; right: 15px; background: rgba(0,0,0,0.6); color: white; padding: 5px 12px; border-radius: 50rem; font-size: 0.75rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; }
    .badge-type.luxury { background: #ffc107; color: #000; }
    .badge-type.premium { background: #6f42c1; color: white; }
    
    .card-body-custom { padding: 20px; flex-grow: 1; display: flex; flex-direction: column; }
    .ship-title { font-weight: 800; font-size: 1.25rem; color: #212529; margin-bottom: 10px; text-transform: capitalize; }
    
    .route-info { color: #6c757d; font-size: 0.9rem; margin-bottom: 8px; display: flex; align-items: center; }
    .route-info i { color: #dc3545; margin-right: 8px; }
    
    .date-info { color: #6c757d; font-size: 0.9rem; margin-bottom: 20px; display: flex; align-items: center; }
    .date-info i { color: #6c757d; margin-right: 8px; }

    .price-row { display: flex; justify-content: space-between; align-items: center; margin-top: auto; padding-top: 15px; border-top: 1px dashed #dee2e6; margin-bottom: 15px; }
    .price-label { font-size: 0.75rem; font-weight: 700; color: #6c757d; text-transform: uppercase; }
    .price-value { font-size: 1.3rem; font-weight: 800; color: #198754; transition: color 0.3s ease; }

    .btn-book { background: #198754; color: white; border: none; border-radius: 8px; padding: 12px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; transition: 0.2s; text-align: center; text-decoration: none; display: block; width: 100%; }
    .btn-book:hover:not(.disabled) { background: #146c43; color: white; }
    .btn-closed { background: #dc3545; color: white; pointer-events: none; opacity: 0.9; }
    .btn-departed { background: #6c757d; color: white; pointer-events: none; opacity: 0.8; }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <!-- Sidebar -->
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                <a href="profile.php" class="list-group-item"><i class="bi bi-person-circle"></i> My Profile</a>
                <a href="search_cruises.php" class="list-group-item active"><i class="bi bi-search"></i> Search & Book Cruises</a>
                <a href="my_bookings.php" class="list-group-item"><i class="bi bi-journal-bookmark-fill"></i> My Bookings</a>
                <a href="travel_history.php" class="list-group-item <?php echo basename($_SERVER['PHP_SELF']) == 'travel_history.php' ? 'active' : ''; ?>"><i class="bi bi-clock-history"></i> Travel History</a>
                <a href="check_in.php" class="list-group-item <?php echo basename($_SERVER['PHP_SELF']) == 'check_in.php' ? 'active' : ''; ?>"><i class="bi bi-person-bounding-box"></i> Check In/Out</a>
                <a href="report_lost_item.php" class="list-group-item"><i class="bi bi-bag-x-fill"></i> Report Lost Item</a>
                <a href="feedback.php" class="list-group-item"><i class="bi bi-chat-left-text-fill"></i> Leave Feedback</a>
                <a href="logout.php" class="list-group-item text-danger mt-3 border-top"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-9 col-xl-10">
            
            <!-- Header & Search -->
            <div class="search-header">
                <div>
                    <h2 class="fw-bold text-dark m-0"><i class="bi bi-search text-primary me-2"></i> Find Your Perfect Voyage</h2>
                    <p class="text-muted m-0 mt-1">Explore active upcoming cruise departures and browse vessel schedules.</p>
                </div>
                
                <div class="search-input-group">
                    <!-- Live Currency Converter Dropdown -->
                    <select class="currency-select shadow-sm" id="currencySelect" onchange="convertCurrency()">
                        <option value="INR">INR (₹)</option>
                        <option value="USD">USD ($)</option>
                        <option value="EUR">EUR (€)</option>
                        <option value="GBP">GBP (£)</option>
                        <option value="AED">AED (د.إ)</option>
                    </select>

                    <form method="GET" action="search_cruises.php" class="d-flex gap-2 m-0">
                        <input type="text" name="q" class="search-box shadow-sm" placeholder="Search route or ship..." value="<?php echo htmlspecialchars($search_query); ?>">
                        <button type="submit" class="btn-search shadow-sm">Search</button>
                    </form>
                </div>
            </div>

            <!-- Ship Grid -->
            <div class="row g-4">
                <?php if (count($ships) > 0): ?>
                    <?php foreach ($ships as $ship): 
                        // Badge Styling
                        $ship_type = htmlspecialchars($ship['ship_type'] ?? 'Standard');
                        $type_class = strtolower($ship_type);
                        
                        // Image Path
                        $img_path = !empty($ship['image_path']) ? '../' . htmlspecialchars($ship['image_path']) : 'https://images.unsplash.com/photo-1599640842225-85d111c60e6b?auto=format&fit=crop&q=80&w=800';
                        
                        // --- BOOKING LOGIC: 1 HOUR LOCKOUT ---
                        $departure_timestamp = strtotime($ship['departure_date']);
                        $current_timestamp = time(); // Uses Asia/Kolkata set at top
                        $seconds_to_departure = $departure_timestamp - $current_timestamp;
                        
                        $btn_class = "btn-book";
                        $btn_text = "BOOK THIS CRUISE &rarr;";
                        $btn_href = "book_ticket.php?ship_id=" . ($ship['ship_id'] ?? $ship['id']);
                        $is_locked = false;

                        if ($seconds_to_departure < 0) {
                            $btn_text = "<i class='bi bi-sign-stop-fill'></i> DEPARTED";
                            $btn_class .= " btn-departed disabled";
                            $is_locked = true;
                        } elseif ($seconds_to_departure <= 3600) { // 3600 seconds = 1 hour
                            $btn_text = "<i class='bi bi-door-closed-fill'></i> BOOKING CLOSED (DEPARTING SOON)";
                            $btn_class .= " btn-closed disabled";
                            $is_locked = true;
                        }

                        $base_price = (float)($ship['price'] ?? 0);
                    ?>
                        <div class="col-md-6 col-xl-4">
                            <div class="cruise-card">
                                
                                <div class="card-img-wrapper">
                                    <span class="badge-type <?php echo $type_class; ?>">
                                        <?php echo $ship_type; ?>
                                    </span>
                                    
                                    <img 
                                        src="<?php echo $img_path; ?>" 
                                        onerror="this.src='https://images.unsplash.com/photo-1599640842225-85d111c60e6b?auto=format&fit=crop&q=80&w=800'; this.onerror=null;" 
                                        alt="<?php echo htmlspecialchars($ship['ship_name']); ?> Image"
                                    >
                                </div>
                                
                                <div class="card-body-custom">
                                    <h4 class="ship-title"><?php echo htmlspecialchars($ship['ship_name']); ?></h4>
                                    
                                    <div class="route-info">
                                        <i class="bi bi-geo-alt-fill"></i> Route: <?php echo htmlspecialchars($ship['source']); ?> &rarr; <?php echo htmlspecialchars($ship['destination']); ?>
                                    </div>
                                    
                                    <div class="date-info">
                                        <i class="bi bi-calendar-event"></i> Departure: <?php echo date('d M Y, h:i A', $departure_timestamp); ?>
                                    </div>
                                    
                                    <div class="price-row">
                                        <span class="price-label">Base Ticket</span>
                                        <!-- Storing the base INR price in a data attribute for JS calculation -->
                                        <span class="price-value" data-inr-price="<?php echo $base_price; ?>">₹<?php echo number_format($base_price, 2); ?></span>
                                    </div>
                                    
                                    <?php if ($is_locked): ?>
                                        <div class="<?php echo $btn_class; ?>"><?php echo $btn_text; ?></div>
                                    <?php else: ?>
                                        <a href="<?php echo $btn_href; ?>" class="<?php echo $btn_class; ?>"><?php echo $btn_text; ?></a>
                                    <?php endif; ?>
                                </div>

                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5">
                        <i class="bi bi-search display-1 text-muted opacity-25 mb-3 d-block"></i>
                        <h3 class="fw-bold text-muted">No Voyages Found</h3>
                        <p class="text-muted">We couldn't find any approved upcoming cruises matching your search.</p>
                        <?php if ($search_query): ?>
                            <a href="search_cruises.php" class="btn btn-outline-primary rounded-pill px-4 mt-3">Clear Search</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Live Currency Conversion Logic -->
<script>
    // Conversion rates based on INR (₹)
    const exchangeRates = {
        'INR': { symbol: '₹', rate: 1 },
        'USD': { symbol: '$', rate: 0.012 },    // Approx: ₹1 = $0.012
        'EUR': { symbol: '€', rate: 0.011 },    // Approx: ₹1 = €0.011
        'GBP': { symbol: '£', rate: 0.0095 },   // Approx: ₹1 = £0.0095
        'AED': { symbol: 'د.إ', rate: 0.044 }   // Approx: ₹1 = 0.044 AED
    };

    function convertCurrency() {
        const selectedCurrency = document.getElementById('currencySelect').value;
        const targetConfig = exchangeRates[selectedCurrency];
        
        const priceElements = document.querySelectorAll('.price-value');
        
        priceElements.forEach(el => {
            // Get original INR price
            const basePrice = parseFloat(el.getAttribute('data-inr-price'));
            
            // Calculate new price
            const convertedPrice = basePrice * targetConfig.rate;
            
            // Format number with commas and exactly 2 decimal places
            const formattedPrice = new Intl.NumberFormat('en-US', { 
                minimumFractionDigits: 2, 
                maximumFractionDigits: 2 
            }).format(convertedPrice);
            
            // Add a small fade effect for visual feedback
            el.style.opacity = '0.3';
            setTimeout(() => {
                el.innerText = targetConfig.symbol + formattedPrice;
                el.style.opacity = '1';
            }, 150);
        });
    }
</script>

<?php include '../includes/footer.php'; ?>