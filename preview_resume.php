<?php
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_classes.php';

$database = new Database();
$db = $database->getConnection();
$resume = new Resume($db);

$resume_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($resume_id == 0) {
    header("Location: dashboard.php");
    exit();
}

// Get resume data
$resume_data = $resume->getById($resume_id, $_SESSION['user_id']);

if(!$resume_data) {
    header("Location: dashboard.php");
    exit();
}

// Get sections
$sections = $resume->getSections($resume_id);

// Organize sections by type
$personal = [];
$education = [];
$experience = [];
$skills = [];

foreach($sections as $section) {
    $content = json_decode($section['content_json'], true);
    
    switch($section['section_type']) {
        case 'personal':
            $personal = $content;
            break;
        case 'education':
            $education = $content;
            break;
        case 'experience':
            $experience = $content;
            break;
        case 'skills':
            $skills = $content;
            break;
    }
}

$template_color = $resume_data['template_color'] ?? 'primary';

// Map colors to Bootstrap classes
$color_map = [
    'default' => 'primary',
    'purple' => 'purple',
    'green' => 'success',
    'red' => 'danger',
    'orange' => 'warning',
    'teal' => 'info',
    'dark' => 'dark',
    'indigo' => 'indigo'
];

$color_class = isset($color_map[$template_color]) ? $color_map[$template_color] : 'primary';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preview Resume</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
            .container { max-width: 100%; padding: 0; }
        }
        .text-purple { color: #6f42c1; }
        .bg-purple { background-color: #6f42c1; }
        .text-indigo { color: #6610f2; }
        .bg-indigo { background-color: #6610f2; }
        .border-purple { border-color: #6f42c1 !important; }
        .border-indigo { border-color: #6610f2 !important; }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark no-print">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-file-earmark-text"></i> Resume Builder
            </a>
            <div class="d-flex gap-2">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
                <button onclick="window.print()" class="btn btn-dark btn-sm">
                    <i class="bi bi-printer"></i> Print / Save PDF
                </button>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <div class="card shadow-lg border-0">
            <div class="card-body p-5" style="min-height: 842px;">
                
                <!-- Header Section -->
                <div class="text-center mb-4 pb-3 border-bottom border-<?php echo $color_class; ?> border-3">
                    <h1 class="display-4 fw-bold text-<?php echo $color_class; ?>">
                        <?php echo htmlspecialchars($personal['full_name'] ?? 'Your Name'); ?>
                    </h1>
                    <p class="lead text-muted">
                        <?php if(!empty($personal['email'])): ?>
                            <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($personal['email']); ?> &nbsp;&nbsp;
                        <?php endif; ?>
                        <?php if(!empty($personal['phone'])): ?>
                            <i class="bi bi-telephone"></i> <?php echo htmlspecialchars($personal['phone']); ?> &nbsp;&nbsp;
                        <?php endif; ?>
                        <?php if(!empty($personal['address'])): ?>
                            <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($personal['address']); ?>
                        <?php endif; ?>
                    </p>
                </div>

                <!-- Objective -->
                <?php if(!empty($personal['objective'])): ?>
                    <div class="mb-4">
                        <h4 class="text-<?php echo $color_class; ?> border-bottom border-2 border-<?php echo $color_class; ?> pb-2 mb-3">
                            <i class="bi bi-bullseye"></i> Professional Objective
                        </h4>
                        <p class="text-secondary"><?php echo nl2br(htmlspecialchars($personal['objective'])); ?></p>
                    </div>
                <?php endif; ?>

                <!-- Education -->
                <?php if(!empty($education)): ?>
                    <div class="mb-4">
                        <h4 class="text-<?php echo $color_class; ?> border-bottom border-2 border-<?php echo $color_class; ?> pb-2 mb-3">
                            <i class="bi bi-mortarboard"></i> Education
                        </h4>
                        <?php foreach($education as $edu): ?>
                            <div class="mb-3">
                                <h5 class="fw-bold"><?php echo htmlspecialchars($edu['degree']); ?></h5>
                                <p class="mb-1 text-<?php echo $color_class; ?>">
                                    <strong><?php echo htmlspecialchars($edu['institution']); ?></strong>
                                </p>
                                <p class="text-muted"><i class="bi bi-calendar"></i> <?php echo htmlspecialchars($edu['year']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Experience -->
                <?php if(!empty($experience)): ?>
                    <div class="mb-4">
                        <h4 class="text-<?php echo $color_class; ?> border-bottom border-2 border-<?php echo $color_class; ?> pb-2 mb-3">
                            <i class="bi bi-briefcase"></i> Work Experience
                        </h4>
                        <?php foreach($experience as $exp): ?>
                            <?php if(!empty($exp['job_title'])): ?>
                                <div class="mb-3">
                                    <h5 class="fw-bold"><?php echo htmlspecialchars($exp['job_title']); ?></h5>
                                    <p class="mb-1 text-<?php echo $color_class; ?>">
                                        <strong><?php echo htmlspecialchars($exp['company']); ?></strong>
                                    </p>
                                    <p class="text-muted mb-2">
                                        <i class="bi bi-calendar-range"></i> <?php echo htmlspecialchars($exp['duration']); ?>
                                    </p>
                                    <p class="text-secondary"><?php echo nl2br(htmlspecialchars($exp['description'])); ?></p>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Skills -->
                <?php if(!empty($skills['skills'])): ?>
                    <div class="mb-4">
                        <h4 class="text-<?php echo $color_class; ?> border-bottom border-2 border-<?php echo $color_class; ?> pb-2 mb-3">
                            <i class="bi bi-star"></i> Skills
                        </h4>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach($skills['skills'] as $skill): ?>
                                <?php if(!empty($skill)): ?>
                                    <span class="badge bg-<?php echo $color_class; ?> fs-6 px-3 py-2">
                                        <?php echo htmlspecialchars($skill); ?>
                                    </span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
