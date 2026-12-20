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

// Dynamically determine primary key for lost_item table
$pk = 'item_id';
try { $conn->query("SELECT item_id FROM lost_item LIMIT 1"); } 
catch(Exception $e) { $pk = 'id'; }

// Fetch user's booked ships or all active ships for selection
$ships = [];
try {
    $stmt = $conn->prepare("
        SELECT DISTINCT s.ship_id, s.ship_name, s.source, s.destination 
        FROM bookings b
        JOIN ships s ON b.ship_id = s.ship_id
        WHERE b.user_id = :uid
    ");
    $stmt->execute(['uid' => $user_id]);
    $ships = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($ships)) {
        $all_s = $conn->query("SELECT ship_id, ship_name, source, destination FROM ships");
        $ships = $all_s->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {}

// Configuration for file uploads
$upload_dir = '../uploads/';
if (!is_dir($upload_dir)) {
    @mkdir($upload_dir, 0777, true);
}

// ---------------------------------------------------------
// Handle New Lost Item Submission
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_item'])) {
    $item_name = trim($_POST['item_name'] ?? '');
    $ship_id = (int)($_POST['ship_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');

    if (!empty($item_name) && $ship_id > 0) {
        $attachments = '';

        // Process Ticket Proof
        if (isset($_FILES['ticket_proof']) && $_FILES['ticket_proof']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['ticket_proof']['name'], PATHINFO_EXTENSION);
            $filename = 'TP_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            if (move_uploaded_file($_FILES['ticket_proof']['tmp_name'], $upload_dir . $filename)) {
                $attachments .= " [Ticket Proof: $filename]";
            }
        }

        // Process Item Photo
        if (isset($_FILES['item_photo']) && $_FILES['item_photo']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['item_photo']['name'], PATHINFO_EXTENSION);
            $filename = 'IP_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            if (move_uploaded_file($_FILES['item_photo']['tmp_name'], $upload_dir . $filename)) {
                $attachments .= " [Item Photo: $filename]";
            }
        }

        try {
            $formatted_desc = "[Ship ID: $ship_id] " . $description . $attachments;
            
            $date_col = 'report_date';
            try { $conn->query("SELECT report_date FROM lost_item LIMIT 1"); } 
            catch(Exception $e) { $date_col = 'created_at'; } 

            $stmt = $conn->prepare("
                INSERT INTO lost_item (user_id, item_name, description, status, $date_col) 
                VALUES (:uid, :iname, :desc, 'Missing', NOW())
            ");
            $stmt->execute([
                'uid' => $user_id,
                'iname' => $item_name,
                'desc' => trim($formatted_desc)
            ]);

            $message = "Lost item successfully reported. You can track its status below.";
        } catch (PDOException $e) {
            $error = "Error reporting item: " . $e->getMessage();
        }
    } else {
        $error = "Please provide an item name and select the vessel.";
    }
}

// ---------------------------------------------------------
// Handle Editing Existing Report (Including Documents)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_item'])) {
    $edit_id = (int)$_POST['edit_id'];
    $item_name = trim($_POST['item_name'] ?? '');
    $ship_id = (int)($_POST['ship_id'] ?? 0);
    $clean_desc = trim($_POST['description'] ?? '');

    if (!empty($item_name) && $ship_id > 0) {
        try {
            // Fetch old description to extract existing documents
            $fetch_stmt = $conn->prepare("SELECT description FROM lost_item WHERE $pk = :id AND user_id = :uid");
            $fetch_stmt->execute(['id' => $edit_id, 'uid' => $user_id]);
            $old_row = $fetch_stmt->fetch(PDO::FETCH_ASSOC);
            
            $existing_ticket = '';
            $existing_photo = '';

            if ($old_row) {
                if (preg_match('/\[Ticket Proof:\s*(.*?)\]/i', $old_row['description'], $matches)) {
                    $existing_ticket = $matches[0];
                }
                if (preg_match('/\[Item Photo:\s*(.*?)\]/i', $old_row['description'], $matches)) {
                    $existing_photo = $matches[0];
                }
            }

            // Process New Ticket Proof (Replaces old if uploaded)
            if (isset($_FILES['edit_ticket_proof']) && $_FILES['edit_ticket_proof']['error'] === UPLOAD_ERR_OK) {
                $ext = pathinfo($_FILES['edit_ticket_proof']['name'], PATHINFO_EXTENSION);
                $filename = 'TP_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                if (move_uploaded_file($_FILES['edit_ticket_proof']['tmp_name'], $upload_dir . $filename)) {
                    $existing_ticket = "[Ticket Proof: $filename]";
                }
            }

            // Process New Item Photo (Replaces old if uploaded)
            if (isset($_FILES['edit_item_photo']) && $_FILES['edit_item_photo']['error'] === UPLOAD_ERR_OK) {
                $ext = pathinfo($_FILES['edit_item_photo']['name'], PATHINFO_EXTENSION);
                $filename = 'IP_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                if (move_uploaded_file($_FILES['edit_item_photo']['tmp_name'], $upload_dir . $filename)) {
                    $existing_photo = "[Item Photo: $filename]";
                }
            }

            // Rebuild description with new ship, text, and preserved/updated attachments
            $final_desc = trim("[Ship ID: $ship_id] " . $clean_desc . " " . $existing_ticket . " " . $existing_photo);
            $final_desc = preg_replace('/\s+/', ' ', $final_desc); // Clean up extra spaces

            $up_stmt = $conn->prepare("UPDATE lost_item SET item_name = :iname, description = :desc WHERE $pk = :id AND user_id = :uid");
            $up_stmt->execute([
                'iname' => $item_name,
                'desc' => $final_desc,
                'id' => $edit_id,
                'uid' => $user_id
            ]);
            $message = "Report successfully updated.";
        } catch (PDOException $e) {
            $error = "Error updating report: " . $e->getMessage();
        }
    } else {
        $error = "Please fill all required fields to update.";
    }
}

// Fetch user's previously reported items
$my_reports = [];
try {
    $stmt = $conn->prepare("SELECT * FROM lost_item WHERE user_id = :uid ORDER BY $pk DESC");
    $stmt->execute(['uid' => $user_id]);
    $my_reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}
?>

<?php include '../includes/header.php'; ?>

<style>
    body { background-color: #f4f7f6; }
    .dashboard-sidebar { background: white; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden; }
    .dashboard-sidebar .list-group-item { border: none; border-bottom: 1px solid #f1f1f1; padding: 15px 20px; font-weight: 500; color: #495057; text-align: left; }
    .dashboard-sidebar .list-group-item:hover { background-color: #f8f9fa; }
    .dashboard-sidebar .list-group-item.active { background: #0d6efd; color: white; }
    .dashboard-sidebar .list-group-item i { margin-right: 12px; }
    
    .form-card { background: white; border-radius: 15px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); margin-bottom: 30px; }
    
    .history-card { background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden; }
    .table th { font-size: 0.8rem; letter-spacing: 0.5px; color: #6c757d; padding: 15px 20px; background-color: #f8f9fa; border-bottom: 2px solid #dee2e6; text-transform: uppercase; }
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
                <a href="profile.php" class="list-group-item"><i class="bi bi-person-circle"></i> My Profile</a>
                <a href="search_cruises.php" class="list-group-item"><i class="bi bi-search"></i> Search & Book Cruises</a>
                <a href="my_bookings.php" class="list-group-item"><i class="bi bi-journal-bookmark-fill"></i> My Bookings</a>
                <a href="travel_history.php" class="list-group-item"><i class="bi bi-clock-history"></i> Travel History</a>
                <a href="check_in.php" class="list-group-item"><i class="bi bi-person-bounding-box"></i> Check In/Out</a>
                <a href="report_lost_item.php" class="list-group-item active"><i class="bi bi-bag-x-fill"></i> Report Lost Item</a>
                <a href="feedback.php" class="list-group-item"><i class="bi bi-chat-left-text-fill"></i> Leave Feedback</a>
                <a href="logout.php" class="list-group-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
        
        <div class="col-md-9 col-lg-9 col-xl-10">
            <div class="row justify-content-center">
                <div class="col-lg-12">
                    
                    <div class="form-card">
                        <h3 class="fw-bold text-dark mb-3"><i class="bi bi-bag-x-fill text-primary me-2"></i> Report a Lost Item</h3>
                        <p class="text-muted mb-4">Provide details regarding your misplaced item so vessel staff can locate it.</p>

                        <?php if($message): ?>
                            <div class="alert alert-success"><i class="bi bi-check-circle-fill me-2"></i><?php echo htmlspecialchars($message); ?></div>
                        <?php endif; ?>
                        <?php if($error): ?>
                            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>

                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Item Name *</label>
                                    <input type="text" name="item_name" class="form-control" placeholder="e.g., iPhone 15, Black Wallet" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Select Vessel / Ship *</label>
                                    <select name="ship_id" class="form-select" required>
                                        <option value="">-- Choose Vessel --</option>
                                        <?php foreach ($ships as $s): ?>
                                            <option value="<?php echo $s['ship_id']; ?>">
                                                <?php echo htmlspecialchars($s['ship_name']); ?> (<?php echo htmlspecialchars($s['source']); ?> &rarr; <?php echo htmlspecialchars($s['destination']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Detailed Description & Last Seen Location</label>
                                <textarea name="description" class="form-control" rows="3" placeholder="Color, serial number, distinguishing marks, or where you last saw it (e.g., Main Dining Hall)..."></textarea>
                            </div>
                            
                            <div class="row bg-light p-3 rounded mb-4 mx-0 border">
                                <div class="col-md-6 mb-3 mb-md-0">
                                    <label class="form-label fw-bold small text-secondary">Upload Ticket Proof (Optional)</label>
                                    <input type="file" name="ticket_proof" class="form-control form-control-sm" accept="image/*,.pdf">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-secondary">Upload Item Photo (Optional)</label>
                                    <input type="file" name="item_photo" class="form-control form-control-sm" accept="image/*">
                                </div>
                            </div>

                            <button type="submit" name="report_item" class="btn btn-primary fw-bold rounded-pill px-5 py-2 text-uppercase shadow-sm w-100">Submit Lost Item Report <i class="bi bi-send-fill ms-1"></i></button>
                        </form>
                    </div>

                    <h4 class="fw-bold text-dark mb-3">My Reported Items</h4>
                    <?php if (empty($my_reports)): ?>
                        <div class="alert alert-light border text-center py-4 text-muted rounded-3">
                            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                            You have not reported any lost items yet.
                        </div>
                    <?php else: ?>
                        <div class="history-card">
                            <div class="table-responsive">
                                <table class="table mb-0 align-middle">
                                    <thead>
                                        <tr>
                                            <th>Item Details</th>
                                            <th>Vessel Info</th>
                                            <th>Date Reported</th>
                                            <th>Status</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($my_reports as $report): 
                                            $report_id = $report[$pk] ?? $report['id'];
                                            $st = trim($report['status'] ?? 'Missing');
                                            
                                            $badge_class = 'badge-missing';
                                            $can_edit = true;
                                            if (strcasecmp($st, 'Found') === 0) { $badge_class = 'badge-found'; $can_edit = false; }
                                            if (strcasecmp($st, 'Returned') === 0 || strcasecmp($st, 'Claimed') === 0) { $badge_class = 'badge-returned'; $can_edit = false; }
                                            if (strcasecmp($st, 'Resolved') === 0) { $badge_class = 'badge-resolved'; $can_edit = false; }

                                            $date_display = !empty($report['report_date']) ? date('d M Y', strtotime($report['report_date'])) : (!empty($report['created_at']) ? date('d M Y', strtotime($report['created_at'])) : 'Unknown Date');
                                            
                                            $desc_raw = $report['description'] ?? '';
                                            $ship_name_display = 'Unknown Vessel';
                                            $current_ship_id = '';

                                            if (preg_match('/\[Ship ID: (\d+)\]/', $desc_raw, $matches)) {
                                                $current_ship_id = (int)$matches[1];
                                                $desc_raw = trim(str_replace($matches[0], '', $desc_raw));
                                                foreach ($ships as $s) {
                                                    if ($s['ship_id'] == $current_ship_id) {
                                                        $ship_name_display = $s['ship_name'];
                                                        break;
                                                    }
                                                }
                                            } elseif (preg_match('/\[Ship: (.*?) \(Operator: .*?\)\]/i', $desc_raw, $matches)) {
                                                $ship_name_display = trim($matches[1]);
                                                $desc_raw = trim(str_replace($matches[0], '', $desc_raw));
                                            }

                                            $attachments = [];
                                            $desc_clean = preg_replace_callback('/\[(Ticket Proof|Item Photo):\s*(.*?)\]/i', function($m) use (&$attachments) {
                                                $attachments[] = ['type' => trim($m[1]), 'filename' => trim($m[2])];
                                                return '';
                                            }, $desc_raw);
                                            $desc_clean = trim($desc_clean);
                                        ?>
                                            <tr>
                                                <td>
                                                    <strong class="text-dark d-block"><?php echo htmlspecialchars($report['item_name']); ?></strong>
                                                    <small class="text-muted d-block text-truncate" style="max-width: 250px;" title="<?php echo htmlspecialchars($desc_clean); ?>">
                                                        <?php echo htmlspecialchars($desc_clean); ?>
                                                    </small>

                                                    <?php if (!empty($attachments)): ?>
                                                        <div class="mt-2 d-flex flex-wrap gap-2">
                                                            <?php foreach ($attachments as $att): 
                                                                $fname = trim($att['filename']);
                                                                $underscored = str_replace(' ', '_', $fname); 
                                                                
                                                                $search_dirs = ['../uploads/', '../user/uploads/', '../'];
                                                                $file_exists = false;
                                                                $final_url = '#';

                                                                foreach ($search_dirs as $dir) {
                                                                    if (file_exists($dir . $fname)) { 
                                                                        $final_url = $dir . rawurlencode($fname); 
                                                                        $file_exists = true; break; 
                                                                    } elseif (file_exists($dir . $underscored)) { 
                                                                        $final_url = $dir . rawurlencode($underscored); 
                                                                        $file_exists = true; break; 
                                                                    }
                                                                }

                                                                $icon = ($att['type'] == 'Ticket Proof') ? 'bi-ticket-detailed' : 'bi-image';
                                                            ?>
                                                                <?php if ($file_exists): ?>
                                                                    <a href="<?php echo htmlspecialchars($final_url); ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-1 px-2" style="font-size: 0.7rem; border-radius: 4px;">
                                                                        <i class="bi <?php echo $icon; ?>"></i> View <?php echo htmlspecialchars($att['type']); ?>
                                                                    </a>
                                                                <?php else: ?>
                                                                    <span class="btn btn-sm btn-light text-muted py-1 px-2 border" style="font-size: 0.7rem; border-radius: 4px; cursor: not-allowed;" title="File Not Found on Server">
                                                                        <i class="bi bi-file-earmark-x"></i> File Not Found
                                                                    </span>
                                                                <?php endif; ?>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="text-secondary fw-medium"><i class="bi bi-ship me-1"></i> <?php echo htmlspecialchars(ucwords($ship_name_display)); ?></span>
                                                </td>
                                                <td>
                                                    <small class="text-muted fw-bold"><?php echo htmlspecialchars($date_display); ?></small>
                                                </td>
                                                <td>
                                                    <span class="status-badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars(strtoupper($st)); ?></span>
                                                </td>
                                                <td class="text-end">
                                                    <?php if ($can_edit): ?>
                                                        <button class="btn btn-sm btn-outline-primary fw-bold" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $report_id; ?>"><i class="bi bi-pencil-square"></i> Edit</button>
                                                    <?php else: ?>
                                                        <button class="btn btn-sm btn-light text-muted" disabled><i class="bi bi-lock-fill"></i> Locked</button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>

                                            <!-- Edit Modal (Now With File Uploads) -->
                                            <?php if ($can_edit): ?>
                                            <div class="modal fade" id="editModal<?php echo $report_id; ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title fw-bold">Edit Lost Item Report</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <form method="POST" action="" enctype="multipart/form-data">
                                                            <div class="modal-body text-start">
                                                                <input type="hidden" name="edit_id" value="<?php echo $report_id; ?>">
                                                                
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-bold small">Item Name</label>
                                                                    <input type="text" name="item_name" class="form-control" value="<?php echo htmlspecialchars($report['item_name']); ?>" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-bold small">Vessel / Ship</label>
                                                                    <select name="ship_id" class="form-select" required>
                                                                        <?php foreach ($ships as $s): ?>
                                                                            <option value="<?php echo $s['ship_id']; ?>" <?php if($s['ship_id'] == $current_ship_id) echo 'selected'; ?>>
                                                                                <?php echo htmlspecialchars($s['ship_name']); ?>
                                                                            </option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-bold small">Description</label>
                                                                    <textarea name="description" class="form-control" rows="3" required><?php echo htmlspecialchars($desc_clean); ?></textarea>
                                                                </div>
                                                                
                                                                <div class="row bg-light p-2 mx-0 border rounded">
                                                                    <div class="col-12 mb-2">
                                                                        <label class="form-label fw-bold small text-secondary">Update Ticket Proof (Leave blank to keep existing)</label>
                                                                        <input type="file" name="edit_ticket_proof" class="form-control form-control-sm" accept="image/*,.pdf">
                                                                    </div>
                                                                    <div class="col-12">
                                                                        <label class="form-label fw-bold small text-secondary">Update Item Photo (Leave blank to keep existing)</label>
                                                                        <input type="file" name="edit_item_photo" class="form-control form-control-sm" accept="image/*">
                                                                    </div>
                                                                </div>
                                                                
                                                            </div>
                                                            <div class="modal-footer border-0">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" name="edit_item" class="btn btn-primary fw-bold">Save Changes</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>