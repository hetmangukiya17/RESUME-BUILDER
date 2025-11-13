<?php
session_start();

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_classes.php';

$database = new Database();
$db = $database->getConnection();
$resume = new Resume($db);

// Get user's resumes
$resumes = $resume->getByUserId($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Resume Builder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-file-earmark-text"></i> Resume Builder
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="nav-link">
                            <i class="bi bi-person-circle"></i> Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a href="logout.php" class="btn btn-outline-light btn-sm ms-2">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="bi bi-folder2-open"></i> My Resumes</h1>
            <a href="create_resume.php" class="btn btn-dark">
                <i class="bi bi-plus-circle"></i> Create New Resume
            </a>
        </div>

        <?php if(count($resumes) > 0): ?>
            <div class="row g-4">
                <?php foreach($resumes as $r): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 shadow-sm">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">
                                    <i class="bi bi-file-earmark-person"></i> Resume #<?php echo $r['id']; ?>
                                </h5>
                            </div>
                            <div class="card-body">
                                <p class="mb-2">
                                    <strong><i class="bi bi-palette"></i> Template:</strong> 
                                    <span class="badge bg-dark text-white"><?php echo ucfirst($r['template']); ?></span>
                                </p>
                                <p class="mb-0">
                                    <strong><i class="bi bi-calendar3"></i> Created:</strong> 
                                    <?php echo date('M d, Y', strtotime($r['created_at'])); ?>
                                </p>
                            </div>
                            <div class="card-footer bg-transparent">
                                <div class="d-flex gap-2">
                                    <a href="preview_resume.php?id=<?php echo $r['id']; ?>" 
                                       class="btn btn-sm btn-dark flex-fill">
                                        <i class="bi bi-eye"></i> View & Print
                                    </a>
                                    <a href="delete_resume.php?id=<?php echo $r['id']; ?>" 
                                       class="btn btn-sm btn-outline-dark"
                                       onclick="return confirm('Are you sure you want to delete this resume?')">
                                        <i class="bi bi-trash"></i> Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox" style="font-size: 4rem; color: #ccc;"></i>
                <h3 class="mt-3 text-muted">No Resumes Yet</h3>
                <p class="text-muted">You haven't created any resumes yet. Get started now!</p>
                <a href="create_resume.php" class="btn btn-dark btn-lg mt-3">
                    <i class="bi bi-plus-circle"></i> Create Your First Resume
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
