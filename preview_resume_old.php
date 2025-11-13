<?php
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'config/database.php';
require_once 'classes/Resume.php';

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

$template = $resume_data['template'];
$template_color = $resume_data['template_color'] ?? 'default';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preview Resume</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/templates.css">
    <link rel="stylesheet" href="css/colors.css">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                margin: 0;
                padding: 0;
            }
            .resume-preview {
                box-shadow: none;
                margin: 0;
                padding: 0;
            }
            .container {
                max-width: 100%;
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark no-print">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-file-earmark-text"></i> Resume Builder
            </a>
            <div class="ms-auto d-flex gap-2">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-arrow-left"></i> Dashboard
                </a>
                <a href="edit_resume.php?id=<?php echo $resume_id; ?>" class="btn btn-outline-warning btn-sm">
                    <i class="bi bi-pencil"></i> Edit
                </a>
                <button onclick="window.print()" class="btn btn-success btn-sm">
                    <i class="bi bi-printer"></i> Print / Save as PDF
                </button>
            </div>
        </div>
    </nav>

    <div class="no-print bg-light py-3">
        <div class="container">
            <div class="alert alert-light border mb-0">
                <i class="bi bi-info-circle"></i> <strong>Instructions:</strong> Click the "Print / Save as PDF" button above, then select "Save as PDF" as your printer destination.
            </div>
        </div>
    </div>

    <div class="container mt-4 mb-5">
        <div class="resume-preview <?php echo $template; ?>-template color-<?php echo $template_color; ?> bg-white">
            <?php if($template == 'classic'): ?>
                <!-- Classic Template -->
                <div class="resume-header">
                    <h1><?php echo htmlspecialchars($personal['full_name'] ?? 'Your Name'); ?></h1>
                    <div class="contact-info">
                        <?php if(!empty($personal['email'])): ?>
                            <span>Email: <?php echo htmlspecialchars($personal['email']); ?></span>
                        <?php endif; ?>
                        <?php if(!empty($personal['phone'])): ?>
                            <span>Phone: <?php echo htmlspecialchars($personal['phone']); ?></span>
                        <?php endif; ?>
                        <?php if(!empty($personal['address'])): ?>
                            <span>Address: <?php echo htmlspecialchars($personal['address']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if(!empty($personal['objective'])): ?>
                    <div class="resume-section">
                        <h2>Professional Objective</h2>
                        <p><?php echo nl2br(htmlspecialchars($personal['objective'])); ?></p>
                    </div>
                <?php endif; ?>

                <?php if(!empty($education)): ?>
                    <div class="resume-section">
                        <h2>Education</h2>
                        <?php foreach($education as $edu): ?>
                            <div class="resume-item">
                                <h3><?php echo htmlspecialchars($edu['degree']); ?></h3>
                                <p><strong><?php echo htmlspecialchars($edu['institution']); ?></strong></p>
                                <p><?php echo htmlspecialchars($edu['year']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if(!empty($experience)): ?>
                    <div class="resume-section">
                        <h2>Work Experience</h2>
                        <?php foreach($experience as $exp): ?>
                            <?php if(!empty($exp['job_title'])): ?>
                                <div class="resume-item">
                                    <h3><?php echo htmlspecialchars($exp['job_title']); ?></h3>
                                    <p><strong><?php echo htmlspecialchars($exp['company']); ?></strong></p>
                                    <p><em><?php echo htmlspecialchars($exp['duration']); ?></em></p>
                                    <p><?php echo nl2br(htmlspecialchars($exp['description'])); ?></p>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if(!empty($skills['skills'])): ?>
                    <div class="resume-section">
                        <h2>Skills</h2>
                        <div class="skills-list">
                            <?php foreach($skills['skills'] as $skill): ?>
                                <?php if(!empty($skill)): ?>
                                    <span class="skill-tag"><?php echo htmlspecialchars($skill); ?></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

            <?php elseif($template == 'modern'): ?>
                <!-- Modern Template -->
                <div class="modern-layout">
                    <div class="modern-sidebar">
                        <div class="profile-section">
                            <h1><?php echo htmlspecialchars($personal['full_name'] ?? 'Your Name'); ?></h1>
                        </div>
                        
                        <div class="sidebar-section">
                            <h2>Contact</h2>
                            <?php if(!empty($personal['email'])): ?>
                                <p><?php echo htmlspecialchars($personal['email']); ?></p>
                            <?php endif; ?>
                            <?php if(!empty($personal['phone'])): ?>
                                <p><?php echo htmlspecialchars($personal['phone']); ?></p>
                            <?php endif; ?>
                            <?php if(!empty($personal['address'])): ?>
                                <p><?php echo htmlspecialchars($personal['address']); ?></p>
                            <?php endif; ?>
                        </div>

                        <?php if(!empty($skills['skills'])): ?>
                            <div class="sidebar-section">
                                <h2>Skills</h2>
                                <?php foreach($skills['skills'] as $skill): ?>
                                    <?php if(!empty($skill)): ?>
                                        <div class="skill-item"><?php echo htmlspecialchars($skill); ?></div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="modern-main">
                        <?php if(!empty($personal['objective'])): ?>
                            <div class="resume-section">
                                <h2>Profile</h2>
                                <p><?php echo nl2br(htmlspecialchars($personal['objective'])); ?></p>
                            </div>
                        <?php endif; ?>

                        <?php if(!empty($experience)): ?>
                            <div class="resume-section">
                                <h2>Experience</h2>
                                <?php foreach($experience as $exp): ?>
                                    <?php if(!empty($exp['job_title'])): ?>
                                        <div class="resume-item">
                                            <h3><?php echo htmlspecialchars($exp['job_title']); ?></h3>
                                            <p class="company"><?php echo htmlspecialchars($exp['company']); ?> | <?php echo htmlspecialchars($exp['duration']); ?></p>
                                            <p><?php echo nl2br(htmlspecialchars($exp['description'])); ?></p>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if(!empty($education)): ?>
                            <div class="resume-section">
                                <h2>Education</h2>
                                <?php foreach($education as $edu): ?>
                                    <div class="resume-item">
                                        <h3><?php echo htmlspecialchars($edu['degree']); ?></h3>
                                        <p><?php echo htmlspecialchars($edu['institution']); ?> | <?php echo htmlspecialchars($edu['year']); ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif($template == 'creative'): ?>
                <!-- Creative Template -->
                <div class="creative-header">
                    <h1><?php echo htmlspecialchars($personal['full_name'] ?? 'Your Name'); ?></h1>
                    <div class="creative-contact">
                        <?php if(!empty($personal['email'])): ?>
                            <span><?php echo htmlspecialchars($personal['email']); ?></span>
                        <?php endif; ?>
                        <?php if(!empty($personal['phone'])): ?>
                            <span><?php echo htmlspecialchars($personal['phone']); ?></span>
                        <?php endif; ?>
                        <?php if(!empty($personal['address'])): ?>
                            <span><?php echo htmlspecialchars($personal['address']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if(!empty($personal['objective'])): ?>
                    <div class="resume-section creative-section">
                        <h2>About Me</h2>
                        <p><?php echo nl2br(htmlspecialchars($personal['objective'])); ?></p>
                    </div>
                <?php endif; ?>

                <?php if(!empty($experience)): ?>
                    <div class="resume-section creative-section">
                        <h2>Experience</h2>
                        <?php foreach($experience as $exp): ?>
                            <?php if(!empty($exp['job_title'])): ?>
                                <div class="resume-item">
                                    <h3><?php echo htmlspecialchars($exp['job_title']); ?></h3>
                                    <p class="meta"><?php echo htmlspecialchars($exp['company']); ?> • <?php echo htmlspecialchars($exp['duration']); ?></p>
                                    <p><?php echo nl2br(htmlspecialchars($exp['description'])); ?></p>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if(!empty($education)): ?>
                    <div class="resume-section creative-section">
                        <h2>Education</h2>
                        <?php foreach($education as $edu): ?>
                            <div class="resume-item">
                                <h3><?php echo htmlspecialchars($edu['degree']); ?></h3>
                                <p class="meta"><?php echo htmlspecialchars($edu['institution']); ?> • <?php echo htmlspecialchars($edu['year']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if(!empty($skills['skills'])): ?>
                    <div class="resume-section creative-section">
                        <h2>Skills</h2>
                        <div class="creative-skills">
                            <?php foreach($skills['skills'] as $skill): ?>
                                <?php if(!empty($skill)): ?>
                                    <span class="creative-skill"><?php echo htmlspecialchars($skill); ?></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
