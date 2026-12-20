<?php
// File: ship/manage_lost_items.php
require_once '../includes/db.php';

if (!isset($_SESSION['operator_id'])) {
    header("Location: login.php");
    exit();
}

$operator_id = $_SESSION['operator_id'];
$message = '';
$error = '';

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $item_id = (int)$_POST['item_id'];
    $new_status = trim($_POST['status']);
    try {
        $up_stmt = $conn->prepare("UPDATE lost_item SET status = :st WHERE item_id = :id");
        $up_stmt->execute(['st' => $new_status, 'id' => $item_id]);
        $message = "Lost item status successfully updated to " . htmlspecialchars($new_status) . ".";
    } catch (PDOException $e) {
        $error = "Update Error: " . $e->getMessage();
    }
}

// Filter handling
$status_filter = trim($_GET['status_filter'] ?? 'all');

// 1. Fetch operator details for filtering
$op_username = '';
$op_company = '';
try {
    $op_stmt = $conn->prepare("SELECT username, company_name FROM ship_operators WHERE operator_id = :id");
    $op_stmt->execute(['id' => $operator_id]);
    if ($row = $op_stmt->fetch(PDO::FETCH_ASSOC)) {
        $op_username = strtolower(trim($row['username'] ?? ''));
        $op_company = strtolower(trim($row['company_name'] ?? ''));
    }
} catch (Exception $e) {}

// 2. Fetch all ships belonging strictly to this operator
$my_ships = [];
try {
    $ship_stmt = $conn->prepare("SELECT ship_id, ship_name FROM ships WHERE operator_id = :id");
    $ship_stmt->execute(['id' => $operator_id]);
    $my_ships = $ship_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// 3. Fetch all items and filter them dynamically
$items = [];
try {
    $sql = "
        SELECT li.*, u.name AS passenger_name, u.email, u.phone 
        FROM lost_item li
        LEFT JOIN users u ON li.user_id = u.user_id
    ";
    
    if ($status_filter !== 'all' && !empty($status_filter)) {
        $sql .= " WHERE LOWER(li.status) = LOWER(:st_filter)";
    }
    
    $sql .= " ORDER BY li.item_id DESC";
    
    $stmt = $conn->prepare($sql);
    if ($status_filter !== 'all' && !empty($status_filter)) {
        $stmt->execute(['st_filter' => $status_filter]);
    } else {
        $stmt->execute();
    }
    $all_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Filter array strictly to this operator's ships and identity
    foreach ($all_items as $item) {
        $desc = strtolower($item['description'] ?? '');
        $is_mine = false;
        
        foreach ($my_ships as $ship) {
            $sid = $ship['ship_id'];
            $sname = strtolower(trim($ship['ship_name']));
            
            if (strpos($desc, "[ship id: $sid]") !== false || 
                (!empty($sname) && strpos($desc, "[ship: $sname") !== false)) {
                $is_mine = true;
                break;
            }
        }
        
        if (!$is_mine) {
            if (!empty($op_username) && strpos($desc, "(operator: $op_username)") !== false) {
                $is_mine = true;
            } elseif (!empty($op_company) && strpos($desc, "(operator: $op_company)") !== false) {
                $is_mine = true;
            }
        }
        
        if ($is_mine) {
            $items[] = $item;
        }
    }
} catch (PDOException $e) {
    $error = "Fetch Error: " . $e->getMessage();
}
?>

<?php include '../includes/header.php'; ?>

<style>
    body { background-color: #f4f7f6; }
    .dashboard-sidebar { background: white; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden; }
    .dashboard-sidebar .list-group-item { border: none; border-bottom: 1px solid #f1f1f1; padding: 15px 20px; font-weight: 500; color: #495057; text-align: left; }
    .dashboard-sidebar .list-group-item:hover { background-color: #f8f9fa; }
    .dashboard-sidebar .list-group-item.active { background: #0d6efd; color: white; }
    .dashboard-sidebar .list-group-item i { margin-right: 12px; }

    .table-card { background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); border: 1px solid #eaeaea; overflow: hidden; }
    .table th { font-size: 0.8rem; letter-spacing: 0.5px; color: #6c757d; padding: 15px 20px; background-color: #f8f9fa; border-bottom: 2px solid #dee2e6; }
    .table td { padding: 15px 20px; vertical-align: middle; border-bottom: 1px solid #f8f9fa; }

    .status-badge { font-size: 0.75rem; font-weight: 700; padding: 6px 14px; border-radius: 50rem; text-transform: uppercase; display: inline-block; }
    .badge-missing { background-color: #fef08a; color: #854d0e; }
    .badge-found { background-color: #bbf7d0; color: #166534; }
    .badge-returned { background-color: #cffafe; color: #155e75; }
    .badge-resolved { background-color: #e2e8f0; color: #475569; }
</style>

<div class="container-fluid py-4">
    <div class="row">
        
        <div class="col-md-3 col-lg-3 col-xl-2 mb-4">
            <div class="list-group dashboard-sidebar">
                <a href="dashboard.php" class="list-group-item"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                <a href="add_ship.php" class="list-group-item"><i class="bi bi-plus-circle-fill"></i> Add New Ship</a>
                <a href="manage_ships.php" class="list-group-item"><i class="bi bi-water"></i> View / Manage Ships</a>
                <a href="view_passengers.php" class="list-group-item"><i class="bi bi-people-fill"></i> View Passengers</a>
                <a href="manage_checkins.php" class="list-group-item"><i class="bi bi-person-bounding-box"></i> Boarding & Check-In</a>
                <a href="manage_lost_items.php" class="list-group-item active"><i class="bi bi-bag-x-fill"></i> Manage Lost & Found</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <div class="col-md-9 col-lg-9 col-xl-10">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                <div>
                    <h2 class="fw-bold text-dark mb-1"><i class="bi bi-bag-x-fill text-primary me-2"></i> Manage Lost & Found Logs</h2>
                    <p class="text-muted mb-0">Track and update missing items reported across your fleet.</p>
                </div>

                <form method="GET" action="" class="d-flex align-items-center gap-2">
                    <label class="text-muted small fw-bold mb-0">Filter Status:</label>
                    <select name="status_filter" class="form-select form-select-sm fw-bold border-secondary shadow-sm" style="width: 150px;" onchange="this.form.submit()">
                        <option value="all" <?php if($status_filter === 'all') echo 'selected'; ?>>All Reports</option>
                        <option value="missing" <?php if($status_filter === 'missing') echo 'selected'; ?>>Missing</option>
                        <option value="found" <?php if($status_filter === 'found') echo 'selected'; ?>>Found</option>
                        <option value="returned" <?php if($status_filter === 'returned') echo 'selected'; ?>>Returned</option>
                        <option value="resolved" <?php if($status_filter === 'resolved') echo 'selected'; ?>>Resolved</option>
                    </select>
                </form>
            </div>

            <?php if($message): ?>
                <div class="alert alert-success shadow-sm rounded-3 p-3 mb-4"><i class="bi bi-check-circle-fill me-2"></i><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-danger shadow-sm rounded-3 p-3 mb-4"><i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if (empty($items)): ?>
                <div class="card border-0 shadow-sm rounded-4 text-center py-5">
                    <div class="card-body">
                        <i class="bi bi-check2-all text-muted display-4 mb-3 d-block"></i>
                        <h4 class="fw-bold text-dark">No Lost Items Reported</h4>
                        <p class="text-muted mb-0">No lost items have been reported for vessels in your fleet.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="table-card">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead class="text-uppercase fw-bold">
                                <tr>
                                    <th>Item Details</th>
                                    <th>Passenger Info</th>
                                    <th>Date Reported</th>
                                    <th>Status</th>
                                    <th class="text-end">Update Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): 
                                    $item_row_id = $item['item_id'];
                                    $st = trim($item['status'] ?? 'Missing');
                                    
                                    $badge_class = 'badge-missing';
                                    if (strcasecmp($st, 'Found') === 0) $badge_class = 'badge-found';
                                    if (strcasecmp($st, 'Returned') === 0 || strcasecmp($st, 'Claimed') === 0) $badge_class = 'badge-returned';
                                    if (strcasecmp($st, 'Resolved') === 0) $badge_class = 'badge-resolved';

                                    $date_display = !empty($item['report_date']) ? date('d M Y', strtotime($item['report_date'])) : 'Reported';

                                    // Extract and clean up the ship name from the description
                                    $desc_clean = $item['description'] ?? '';
                                    $ship_name_display = '';

                                    if (preg_match('/\[Ship ID: (\d+)\]/', $desc_clean, $matches)) {
                                        $s_id = (int)$matches[1];
                                        $desc_clean = trim(str_replace($matches[0], '', $desc_clean));
                                        foreach ($my_ships as $ms) {
                                            if ($ms['ship_id'] == $s_id) {
                                                $ship_name_display = $ms['ship_name'];
                                                break;
                                            }
                                        }
                                    } elseif (preg_match('/\[Ship: (.*?) \(Operator: .*?\)\]/i', $desc_clean, $matches)) {
                                        $ship_name_display = trim($matches[1]);
                                        $desc_clean = trim(str_replace($matches[0], '', $desc_clean));
                                    }

                                    // Extract Document/Photo Links from the description
                                    $attachments = [];
                                    $desc_clean = preg_replace_callback('/\[(Ticket Proof|Item Photo):\s*(.*?)\]/i', function($m) use (&$attachments) {
                                        $attachments[] = [
                                            'type' => trim($m[1]),
                                            'filename' => trim($m[2])
                                        ];
                                        return ''; // Removes bracket text from visible description
                                    }, $desc_clean);
                                ?>
                                    <tr>
                                        <td>
                                            <h6 class="fw-bold text-primary mb-1"><?php echo htmlspecialchars($item['item_name']); ?></h6>
                                            <?php if ($ship_name_display): ?>
                                                <small class="text-dark fw-bold d-block mb-1"><i class="bi bi-ship me-1"></i> Vessel: <?php echo htmlspecialchars(ucwords($ship_name_display)); ?></small>
                                            <?php endif; ?>
                                            <small class="text-secondary d-block"><?php echo htmlspecialchars(trim($desc_clean)); ?></small>
                                            
                                            <!-- Render Attachment Buttons -->
                                            <?php if (!empty($attachments)): ?>
                                                <div class="mt-2 d-flex flex-wrap gap-2">
                                                    <?php foreach ($attachments as $att): 
                                                        $fname = trim($att['filename']);
                                                        $fname_underscored = str_replace(' ', '_', $fname); // Check for server-sanitized names
                                                        
                                                        // Array of potential directories where the passenger portal uploads files
                                                        $search_directories = [
                                                            '../uploads/', 
                                                            '../uploads/lost_items/', 
                                                            '../user/uploads/', 
                                                            '../'
                                                        ];
                                                        
                                                        $final_url = '../uploads/' . rawurlencode($fname); // Default fallback

                                                        // Check if exact file or underscored file exists
                                                        foreach ($search_directories as $dir) {
                                                            if (file_exists($dir . $fname)) {
                                                                $final_url = $dir . rawurlencode($fname);
                                                                break;
                                                            } elseif (file_exists($dir . $fname_underscored)) {
                                                                $final_url = $dir . rawurlencode($fname_underscored);
                                                                break;
                                                            }
                                                        }

                                                        $icon = ($att['type'] == 'Ticket Proof') ? 'bi-ticket-detailed' : 'bi-image';
                                                    ?>
                                                        <a href="<?php echo htmlspecialchars($final_url); ?>" target="_blank" class="btn btn-sm btn-outline-primary py-1 px-2" style="font-size: 0.75rem; border-radius: 6px;">
                                                            <i class="bi <?php echo $icon; ?>"></i> View <?php echo htmlspecialchars($att['type']); ?>
                                                        </a>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($item['passenger_name'] ?? 'Passenger'); ?></div>
                                            <small class="text-muted"><i class="bi bi-telephone-fill me-1"></i> <?php echo htmlspecialchars($item['phone'] ?? $item['email'] ?? 'N/A'); ?></small>
                                        </td>
                                        <td>
                                            <small class="text-muted fw-bold"><i class="bi bi-calendar3 me-1"></i> <?php echo htmlspecialchars($date_display); ?></small>
                                        </td>
                                        <td>
                                            <span class="status-badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars(strtoupper($st)); ?></span>
                                        </td>
                                        <td class="text-end">
                                            <form method="POST" action="" class="d-inline-flex gap-2 align-items-center m-0">
                                                <input type="hidden" name="item_id" value="<?php echo $item_row_id; ?>">
                                                
                                                <select name="status" class="form-select form-select-sm fw-bold border-secondary shadow-sm" style="width: 130px;">
                                                    <option value="Missing" <?php if (strcasecmp($st, 'Missing') === 0 || strcasecmp($st, 'Pending') === 0) echo 'selected'; ?>>Missing</option>
                                                    <option value="Found" <?php if (strcasecmp($st, 'Found') === 0) echo 'selected'; ?>>Found</option>
                                                    <option value="Returned" <?php if (strcasecmp($st, 'Returned') === 0 || strcasecmp($st, 'Claimed') === 0) echo 'selected'; ?>>Returned</option>
                                                    <option value="Resolved" <?php if (strcasecmp($st, 'Resolved') === 0) echo 'selected'; ?>>Resolved</option>
                                                </select>
                                                
                                                <button type="submit" name="update_status" class="btn btn-primary btn-sm rounded px-3 fw-bold shadow-sm">Update</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>