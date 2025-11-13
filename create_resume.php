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

$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$resume_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Check for last used template in cookie
$last_template = isset($_COOKIE['last_template']) ? $_COOKIE['last_template'] : 'classic';
$last_color = isset($_COOKIE['last_color']) ? $_COOKIE['last_color'] : 'default';

// Initialize session data if not exists
if(!isset($_SESSION['resume_data'])) {
    $_SESSION['resume_data'] = [];
}

$error = "";
$success = "";

// Handle form submissions
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if($step == 1) {
        // Template selection
        $template = htmlspecialchars($_POST['template']);
        $template_color = htmlspecialchars($_POST['template_color']);
        
        // Save template to cookie (30 days)
        setcookie('last_template', $template, time() + (30 * 24 * 60 * 60), '/');
        setcookie('last_color', $template_color, time() + (30 * 24 * 60 * 60), '/');
        
        // Store in session
        $_SESSION['resume_data']['template'] = $template;
        $_SESSION['resume_data']['template_color'] = $template_color;
        
        // Create resume
        $resume->user_id = $_SESSION['user_id'];
        $resume->template = $template;
        $resume->template_color = $template_color;
        
        if($resume->create()) {
            $_SESSION['resume_data']['resume_id'] = $resume->id;
            header("Location: create_resume.php?step=2&id=" . $resume->id);
            exit();
        } else {
            $error = "Failed to create resume.";
        }
    } elseif($step == 2 && $resume_id > 0) {
        // Personal information
        $_SESSION['resume_data']['personal'] = [
            'full_name' => htmlspecialchars($_POST['full_name']),
            'email' => htmlspecialchars($_POST['email']),
            'phone' => htmlspecialchars($_POST['phone']),
            'address' => htmlspecialchars($_POST['address']),
            'objective' => htmlspecialchars($_POST['objective'])
        ];
        
        $resume->addSection($resume_id, 'personal', json_encode($_SESSION['resume_data']['personal']));
        header("Location: create_resume.php?step=3&id=" . $resume_id);
        exit();
    } elseif($step == 3 && $resume_id > 0) {
        // Education
        $education_data = [];
        if(isset($_POST['degree']) && is_array($_POST['degree'])) {
            foreach($_POST['degree'] as $index => $degree) {
                if(!empty($degree)) {
                    $education_data[] = [
                        'degree' => htmlspecialchars($degree),
                        'institution' => htmlspecialchars($_POST['institution'][$index]),
                        'year' => htmlspecialchars($_POST['year'][$index])
                    ];
                }
            }
        }
        
        $_SESSION['resume_data']['education'] = $education_data;
        $resume->addSection($resume_id, 'education', json_encode($education_data));
        header("Location: create_resume.php?step=4&id=" . $resume_id);
        exit();
    } elseif($step == 4 && $resume_id > 0) {
        // Experience
        $experience_data = [];
        if(isset($_POST['job_title']) && is_array($_POST['job_title'])) {
            foreach($_POST['job_title'] as $index => $job_title) {
                if(!empty($job_title)) {
                    $experience_data[] = [
                        'job_title' => htmlspecialchars($job_title),
                        'company' => htmlspecialchars($_POST['company'][$index]),
                        'duration' => htmlspecialchars($_POST['duration'][$index]),
                        'description' => htmlspecialchars($_POST['description'][$index])
                    ];
                }
            }
        }
        
        $_SESSION['resume_data']['experience'] = $experience_data;
        $resume->addSection($resume_id, 'experience', json_encode($experience_data));
        header("Location: create_resume.php?step=5&id=" . $resume_id);
        exit();
    } elseif($step == 5 && $resume_id > 0) {
        // Skills
        $skills_data = [
            'skills' => array_map('htmlspecialchars', array_filter(explode(',', $_POST['skills'])))
        ];
        
        $resume->addSection($resume_id, 'skills', json_encode($skills_data));
        
        // Clear session data
        unset($_SESSION['resume_data']);
        
        header("Location: preview_resume.php?id=" . $resume_id);
        exit();
    }
}

// Load session data for back navigation
$personal = $_SESSION['resume_data']['personal'] ?? [];
$education = $_SESSION['resume_data']['education'] ?? [];
$experience = $_SESSION['resume_data']['experience'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Resume - Step <?php echo $step; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-file-earmark-text"></i> Resume Builder
            </a>
            <div class="ms-auto">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4 mb-5">
        <!-- Progress Steps -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <?php 
                    $steps = [
                        1 => ['icon' => 'bi-palette', 'name' => 'Template'],
                        2 => ['icon' => 'bi-person', 'name' => 'Personal'],
                        3 => ['icon' => 'bi-mortarboard', 'name' => 'Education'],
                        4 => ['icon' => 'bi-briefcase', 'name' => 'Experience'],
                        5 => ['icon' => 'bi-star', 'name' => 'Skills']
                    ];
                    
                    foreach($steps as $num => $stepInfo):
                        $active = $step == $num ? 'bg-primary text-white' : ($step > $num ? 'bg-success text-white' : 'bg-light text-muted');
                    ?>
                        <div class="text-center flex-fill">
                            <div class="badge <?php echo $active; ?> rounded-circle p-3 mb-2" style="width: 50px; height: 50px;">
                                <i class="<?php echo $stepInfo['icon']; ?> fs-5"></i>
                            </div>
                            <div class="small"><?php echo $stepInfo['name']; ?></div>
                        </div>
                        <?php if($num < 5): ?>
                            <div class="flex-grow-1">
                                <hr class="<?php echo $step > $num ? 'border-success border-3' : ''; ?>">
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <?php if(!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if($step == 1): ?>
            <!-- Step 1: Template Selection -->
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="bi bi-palette"></i> Choose Your Template & Color</h4>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="" id="step1Form">
                        <h5 class="mb-3">Select Template Style</h5>
                        <div class="row g-4 mb-4">
                            <div class="col-md-4">
                                <input type="radio" class="btn-check" name="template" value="classic" id="classic" 
                                       <?php echo $last_template == 'classic' ? 'checked' : ''; ?> required>
                                <label class="btn btn-outline-primary w-100 p-4" for="classic">
                                    <i class="bi bi-file-earmark-text fs-1 d-block mb-2"></i>
                                    <h5>Classic</h5>
                                    <p class="small mb-0">Traditional professional layout</p>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <input type="radio" class="btn-check" name="template" value="modern" id="modern"
                                       <?php echo $last_template == 'modern' ? 'checked' : ''; ?>>
                                <label class="btn btn-outline-primary w-100 p-4" for="modern">
                                    <i class="bi bi-columns-gap fs-1 d-block mb-2"></i>
                                    <h5>Modern</h5>
                                    <p class="small mb-0">Clean contemporary design</p>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <input type="radio" class="btn-check" name="template" value="creative" id="creative"
                                       <?php echo $last_template == 'creative' ? 'checked' : ''; ?>>
                                <label class="btn btn-outline-primary w-100 p-4" for="creative">
                                    <i class="bi bi-stars fs-1 d-block mb-2"></i>
                                    <h5>Creative</h5>
                                    <p class="small mb-0">Bold and colorful style</p>
                                </label>
                            </div>
                        </div>

                        <hr class="my-4">

                        <h5 class="mb-3">Select Color Theme</h5>
                        <div class="row g-3">
                            <div class="col-6 col-md-3">
                                <input type="radio" class="btn-check" name="template_color" value="default" id="color-default" 
                                       <?php echo $last_color == 'default' ? 'checked' : ''; ?> required>
                                <label class="btn btn-outline-secondary w-100" for="color-default">
                                    <div class="color-preview bg-primary rounded mb-2" style="height: 40px;"></div>
                                    Default Blue
                                </label>
                            </div>
                            <div class="col-6 col-md-3">
                                <input type="radio" class="btn-check" name="template_color" value="purple" id="color-purple"
                                       <?php echo $last_color == 'purple' ? 'checked' : ''; ?>>
                                <label class="btn btn-outline-secondary w-100" for="color-purple">
                                    <div class="color-preview rounded mb-2" style="height: 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);"></div>
                                    Purple
                                </label>
                            </div>
                            <div class="col-6 col-md-3">
                                <input type="radio" class="btn-check" name="template_color" value="green" id="color-green"
                                       <?php echo $last_color == 'green' ? 'checked' : ''; ?>>
                                <label class="btn btn-outline-secondary w-100" for="color-green">
                                    <div class="color-preview bg-success rounded mb-2" style="height: 40px;"></div>
                                    Green
                                </label>
                            </div>
                            <div class="col-6 col-md-3">
                                <input type="radio" class="btn-check" name="template_color" value="red" id="color-red"
                                       <?php echo $last_color == 'red' ? 'checked' : ''; ?>>
                                <label class="btn btn-outline-secondary w-100" for="color-red">
                                    <div class="color-preview rounded mb-2" style="height: 40px; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);"></div>
                                    Red/Pink
                                </label>
                            </div>
                            <div class="col-6 col-md-3">
                                <input type="radio" class="btn-check" name="template_color" value="orange" id="color-orange"
                                       <?php echo $last_color == 'orange' ? 'checked' : ''; ?>>
                                <label class="btn btn-outline-secondary w-100" for="color-orange">
                                    <div class="color-preview bg-warning rounded mb-2" style="height: 40px;"></div>
                                    Orange
                                </label>
                            </div>
                            <div class="col-6 col-md-3">
                                <input type="radio" class="btn-check" name="template_color" value="teal" id="color-teal"
                                       <?php echo $last_color == 'teal' ? 'checked' : ''; ?>>
                                <label class="btn btn-outline-secondary w-100" for="color-teal">
                                    <div class="color-preview bg-info rounded mb-2" style="height: 40px;"></div>
                                    Teal
                                </label>
                            </div>
                            <div class="col-6 col-md-3">
                                <input type="radio" class="btn-check" name="template_color" value="dark" id="color-dark"
                                       <?php echo $last_color == 'dark' ? 'checked' : ''; ?>>
                                <label class="btn btn-outline-secondary w-100" for="color-dark">
                                    <div class="color-preview bg-dark rounded mb-2" style="height: 40px;"></div>
                                    Dark
                                </label>
                            </div>
                            <div class="col-6 col-md-3">
                                <input type="radio" class="btn-check" name="template_color" value="indigo" id="color-indigo"
                                       <?php echo $last_color == 'indigo' ? 'checked' : ''; ?>>
                                <label class="btn btn-outline-secondary w-100" for="color-indigo">
                                    <div class="color-preview rounded mb-2" style="height: 40px; background: #6610f2;"></div>
                                    Indigo
                                </label>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between mt-4">
                            <a href="dashboard.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-dark btn-lg">
                                Next Step <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        <?php elseif($step == 2): ?>
            <!-- Step 2: Personal Information -->
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="bi bi-person"></i> Personal Information</h4>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="full_name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo htmlspecialchars($personal['full_name'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($personal['email'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Phone *</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($personal['phone'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="address" class="form-label">Address</label>
                                <input type="text" class="form-control" id="address" name="address" 
                                       value="<?php echo htmlspecialchars($personal['address'] ?? ''); ?>">
                            </div>
                            <div class="col-12">
                                <label for="objective" class="form-label">Professional Objective</label>
                                <textarea class="form-control" id="objective" name="objective" rows="4"><?php echo htmlspecialchars($personal['objective'] ?? ''); ?></textarea>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between mt-4">
                            <a href="create_resume.php?step=1&id=<?php echo $resume_id; ?>" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Previous Step
                            </a>
                            <button type="submit" class="btn btn-dark btn-lg">
                                Next Step <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        <?php elseif($step == 3): ?>
            <!-- Step 3: Education -->
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="bi bi-mortarboard"></i> Education</h4>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="">
                        <div id="education-container">
                            <?php if(!empty($education)): ?>
                                <?php foreach($education as $index => $edu): ?>
                                    <div class="education-entry card mb-3">
                                        <div class="card-body">
                                            <h6 class="card-title">Education Entry <?php echo $index + 1; ?></h6>
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label">Degree/Qualification *</label>
                                                    <input type="text" class="form-control" name="degree[]" 
                                                           value="<?php echo htmlspecialchars($edu['degree']); ?>" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Institution *</label>
                                                    <input type="text" class="form-control" name="institution[]" 
                                                           value="<?php echo htmlspecialchars($edu['institution']); ?>" required>
                                                </div>
                                                <div class="col-md-12">
                                                    <label class="form-label">Year *</label>
                                                    <input type="text" class="form-control" name="year[]" 
                                                           value="<?php echo htmlspecialchars($edu['year']); ?>" 
                                                           placeholder="e.g., 2020-2024" required>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="education-entry card mb-3">
                                    <div class="card-body">
                                        <h6 class="card-title">Education Entry 1</h6>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Degree/Qualification *</label>
                                                <input type="text" class="form-control" name="degree[]" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Institution *</label>
                                                <input type="text" class="form-control" name="institution[]" required>
                                            </div>
                                            <div class="col-md-12">
                                                <label class="form-label">Year *</label>
                                                <input type="text" class="form-control" name="year[]" placeholder="e.g., 2020-2024" required>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <button type="button" class="btn btn-outline-primary mb-3" onclick="addEducation()">
                            <i class="bi bi-plus-circle"></i> Add More Education
                        </button>

                        <div class="d-flex justify-content-between mt-4">
                            <a href="create_resume.php?step=2&id=<?php echo $resume_id; ?>" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Previous Step
                            </a>
                            <button type="submit" class="btn btn-dark btn-lg">
                                Next Step <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        <?php elseif($step == 4): ?>
            <!-- Step 4: Experience -->
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="bi bi-briefcase"></i> Work Experience</h4>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="">
                        <div id="experience-container">
                            <?php if(!empty($experience)): ?>
                                <?php foreach($experience as $index => $exp): ?>
                                    <div class="experience-entry card mb-3">
                                        <div class="card-body">
                                            <h6 class="card-title">Experience Entry <?php echo $index + 1; ?></h6>
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label">Job Title</label>
                                                    <input type="text" class="form-control" name="job_title[]" 
                                                           value="<?php echo htmlspecialchars($exp['job_title']); ?>">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Company</label>
                                                    <input type="text" class="form-control" name="company[]" 
                                                           value="<?php echo htmlspecialchars($exp['company']); ?>">
                                                </div>
                                                <div class="col-md-12">
                                                    <label class="form-label">Duration</label>
                                                    <input type="text" class="form-control" name="duration[]" 
                                                           value="<?php echo htmlspecialchars($exp['duration']); ?>" 
                                                           placeholder="e.g., Jan 2020 - Dec 2022">
                                                </div>
                                                <div class="col-md-12">
                                                    <label class="form-label">Description</label>
                                                    <textarea class="form-control" name="description[]" rows="3"><?php echo htmlspecialchars($exp['description']); ?></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="experience-entry card mb-3">
                                    <div class="card-body">
                                        <h6 class="card-title">Experience Entry 1</h6>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Job Title</label>
                                                <input type="text" class="form-control" name="job_title[]">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Company</label>
                                                <input type="text" class="form-control" name="company[]">
                                            </div>
                                            <div class="col-md-12">
                                                <label class="form-label">Duration</label>
                                                <input type="text" class="form-control" name="duration[]" placeholder="e.g., Jan 2020 - Dec 2022">
                                            </div>
                                            <div class="col-md-12">
                                                <label class="form-label">Description</label>
                                                <textarea class="form-control" name="description[]" rows="3"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <button type="button" class="btn btn-outline-primary mb-3" onclick="addExperience()">
                            <i class="bi bi-plus-circle"></i> Add More Experience
                        </button>

                        <div class="d-flex justify-content-between mt-4">
                            <a href="create_resume.php?step=3&id=<?php echo $resume_id; ?>" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Previous Step
                            </a>
                            <button type="submit" class="btn btn-dark btn-lg">
                                Next Step <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        <?php elseif($step == 5): ?>
            <!-- Step 5: Skills -->
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="bi bi-star"></i> Skills</h4>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="skills" class="form-label">Enter Your Skills (comma-separated) *</label>
                            <textarea class="form-control" id="skills" name="skills" rows="6" 
                                      placeholder="e.g., PHP, MySQL, JavaScript, HTML, CSS, Bootstrap" required></textarea>
                            <div class="form-text">Separate each skill with a comma</div>
                        </div>

                        <div class="d-flex justify-content-between mt-4">
                            <a href="create_resume.php?step=4&id=<?php echo $resume_id; ?>" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Previous Step
                            </a>
                            <button type="submit" class="btn btn-dark btn-lg">
                                <i class="bi bi-check-circle"></i> Complete & Preview
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let educationCount = <?php echo !empty($education) ? count($education) : 1; ?>;
        let experienceCount = <?php echo !empty($experience) ? count($experience) : 1; ?>;

        function addEducation() {
            educationCount++;
            const container = document.getElementById('education-container');
            const html = `
                <div class="education-entry card mb-3">
                    <div class="card-body">
                        <h6 class="card-title">Education Entry ${educationCount}</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Degree/Qualification</label>
                                <input type="text" class="form-control" name="degree[]">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Institution</label>
                                <input type="text" class="form-control" name="institution[]">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Year</label>
                                <input type="text" class="form-control" name="year[]" placeholder="e.g., 2020-2024">
                            </div>
                        </div>
                    </div>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', html);
        }

        function addExperience() {
            experienceCount++;
            const container = document.getElementById('experience-container');
            const html = `
                <div class="experience-entry card mb-3">
                    <div class="card-body">
                        <h6 class="card-title">Experience Entry ${experienceCount}</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Job Title</label>
                                <input type="text" class="form-control" name="job_title[]">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Company</label>
                                <input type="text" class="form-control" name="company[]">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Duration</label>
                                <input type="text" class="form-control" name="duration[]" placeholder="e.g., Jan 2020 - Dec 2022">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description[]" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', html);
        }
    </script>
</body>
</html>
