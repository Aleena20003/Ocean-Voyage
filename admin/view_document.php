<?php
// File: admin/view_document.php
require_once '../includes/db.php';

// Ensure the admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$file = $_GET['file'] ?? '';

// Basic security check: ensure the file is from the uploads directory
if (empty($file) || strpos($file, 'uploads/') !== 0) {
    die("<div style='padding: 50px; text-align: center; font-family: sans-serif;'><h3>Invalid Document Access.</h3><a href='manage_operators.php'>Go Back</a></div>");
}

$filepath = '../' . $file;
$file_ext = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid py-4" style="background-color: #f4f7f6; min-height: 100vh;">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            
            <!-- The Top Bar with Back Arrow -->
            <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 rounded-4 shadow-sm">
                <a href="manage_operators.php" class="btn btn-outline-dark fw-bold rounded-pill px-4">
                    <i class="bi bi-arrow-left me-2"></i> Back to Operators
                </a>
                <h4 class="fw-bold mb-0 text-primary"><i class="bi bi-file-earmark-text"></i> Document Viewer</h4>
                <a href="<?php echo htmlspecialchars($filepath); ?>" download class="btn btn-success fw-bold rounded-pill px-4">
                    <i class="bi bi-download me-2"></i> Download File
                </a>
            </div>

            <!-- The Document Container -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden text-center p-4 bg-white">
                <?php if (!file_exists($filepath)): ?>
                    <div class="py-5">
                        <i class="bi bi-exclamation-circle text-danger" style="font-size: 4rem;"></i>
                        <h4 class="mt-3">File Not Found</h4>
                        <p class="text-muted">The requested document has been moved or deleted from the server.</p>
                    </div>
                <?php elseif (in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                    <img src="<?php echo htmlspecialchars($filepath); ?>" alt="Document" class="img-fluid rounded border" style="max-height: 75vh; object-fit: contain;">
                <?php elseif ($file_ext === 'pdf'): ?>
                    <iframe src="<?php echo htmlspecialchars($filepath); ?>" width="100%" height="800px" style="border: 1px solid #dee2e6; border-radius: 8px;"></iframe>
                <?php else: ?>
                    <div class="py-5">
                        <i class="bi bi-file-earmark-check text-success" style="font-size: 4rem;"></i>
                        <h4 class="mt-3">Document Ready</h4>
                        <p class="text-muted">This file type cannot be previewed directly in the browser.</p>
                        <a href="<?php echo htmlspecialchars($filepath); ?>" download class="btn btn-primary mt-2">Download to View</a>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>