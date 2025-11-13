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

$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$resume_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Check for last used template in cookie
$last_template = isset($_COOKIE['last_template']) ? $_COOKIE['last_template'] : 'classic';

$error = "";
$success = "";

// Handle form submissions
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if($step == 1) {
        // Template selection
        $template = htmlspecialchars($_POST['template']);
        
        // Save template to cookie (30 days)
        setcookie('last_template', $template, time() + (30 * 24 * 60 * 60), '/');
        
        // Create resume
        $resume->user_id = $_SESSION['user_id'];
        $resume->template = $template;
        
        if($resume->create()) {
            header("Location: create_resume.php?step=2&id=" . $resume->id);
            exit();
        } else {
            $error = "Failed to create resume.";
        }
    } elseif($step == 2 && $resume_id > 0) {
        // Personal information
        $personal_data = [
            'full_name' => htmlspecialchars($_POST['full_name']),
            'email' => htmlspecialchars($_POST['email']),
            'phone' => htmlspecialchars($_POST['phone']),
            'address' => htmlspecialchars($_POST['address']),
            'objective' => htmlspecialchars($_POST['objective'])
        ];
        
        $resume->addSection($resume_id, 'personal', json_encode($personal_data));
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
        
        $resume->addSection($resume_id, 'experience', json_encode($experience_data));
        header("Location: create_resume.php?step=5&id=" . $resume_id);
        exit();
    } elseif($step == 5 && $resume_id > 0) {
        // Skills
        $skills_data = [
            'skills' => array_map('htmlspecialchars', array_filter(explode(',', $_POST['skills'])))
        ];
        
        $resume->addSection($resume_id, 'skills', json_encode($skills_data));
        header("Location: preview_resume.php?id=" . $resume_id);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Resume - Step <?php echo $step; ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">Resume Builder</div>
            <div class="nav-menu">
                <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="form-container">
            <div class="progress-bar">
                <div class="progress-step <?php echo $step >= 1 ? 'active' : ''; ?>">1. Template</div>
                <div class="progress-step <?php echo $step >= 2 ? 'active' : ''; ?>">2. Personal Info</div>
                <div class="progress-step <?php echo $step >= 3 ? 'active' : ''; ?>">3. Education</div>
                <div class="progress-step <?php echo $step >= 4 ? 'active' : ''; ?>">4. Experience</div>
                <div class="progress-step <?php echo $step >= 5 ? 'active' : ''; ?>">5. Skills</div>
            </div>

            <?php if(!empty($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if($step == 1): ?>
                <!-- Step 1: Template Selection -->
                <h2>Choose a Template</h2>
                <form method="POST" action="">
                    <div class="template-grid">
                        <div class="template-option">
                            <input type="radio" id="classic" name="template" value="classic" 
                                   <?php echo $last_template == 'classic' ? 'checked' : ''; ?> required>
                            <label for="classic">
                                <div class="template-preview classic-preview">
                                    <h4>Classic</h4>
                                    <p>Traditional professional layout</p>
                                </div>
                            </label>
                        </div>
                        <div class="template-option">
                            <input type="radio" id="modern" name="template" value="modern"
                                   <?php echo $last_template == 'modern' ? 'checked' : ''; ?>>
                            <label for="modern">
                                <div class="template-preview modern-preview">
                                    <h4>Modern</h4>
                                    <p>Clean and contemporary design</p>
                                </div>
                            </label>
                        </div>
                        <div class="template-option">
                            <input type="radio" id="creative" name="template" value="creative"
                                   <?php echo $last_template == 'creative' ? 'checked' : ''; ?>>
                            <label for="creative">
                                <div class="template-preview creative-preview">
                                    <h4>Creative</h4>
                                    <p>Bold and colorful style</p>
                                </div>
                            </label>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Next Step</button>
                </form>

            <?php elseif($step == 2): ?>
                <!-- Step 2: Personal Information -->
                <h2>Personal Information</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone *</label>
                        <input type="tel" id="phone" name="phone" required>
                    </div>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <input type="text" id="address" name="address">
                    </div>
                    <div class="form-group">
                        <label for="objective">Professional Objective</label>
                        <textarea id="objective" name="objective" rows="4"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Next Step</button>
                </form>

            <?php elseif($step == 3): ?>
                <!-- Step 3: Education -->
                <h2>Education</h2>
                <form method="POST" action="">
                    <div id="education-container">
                        <div class="form-section">
                            <h3>Education Entry 1</h3>
                            <div class="form-group">
                                <label>Degree/Qualification *</label>
                                <input type="text" name="degree[]" required>
                            </div>
                            <div class="form-group">
                                <label>Institution *</label>
                                <input type="text" name="institution[]" required>
                            </div>
                            <div class="form-group">
                                <label>Year *</label>
                                <input type="text" name="year[]" placeholder="e.g., 2020-2024" required>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="addEducation()">+ Add More Education</button>
                    <button type="submit" class="btn btn-primary">Next Step</button>
                </form>

            <?php elseif($step == 4): ?>
                <!-- Step 4: Experience -->
                <h2>Work Experience</h2>
                <form method="POST" action="">
                    <div id="experience-container">
                        <div class="form-section">
                            <h3>Experience Entry 1</h3>
                            <div class="form-group">
                                <label>Job Title</label>
                                <input type="text" name="job_title[]">
                            </div>
                            <div class="form-group">
                                <label>Company</label>
                                <input type="text" name="company[]">
                            </div>
                            <div class="form-group">
                                <label>Duration</label>
                                <input type="text" name="duration[]" placeholder="e.g., Jan 2020 - Dec 2022">
                            </div>
                            <div class="form-group">
                                <label>Description</label>
                                <textarea name="description[]" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="addExperience()">+ Add More Experience</button>
                    <button type="submit" class="btn btn-primary">Next Step</button>
                </form>

            <?php elseif($step == 5): ?>
                <!-- Step 5: Skills -->
                <h2>Skills</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="skills">Skills (comma-separated) *</label>
                        <textarea id="skills" name="skills" rows="4" 
                                  placeholder="e.g., PHP, MySQL, JavaScript, HTML, CSS" required></textarea>
                        <small>Separate each skill with a comma</small>
                    </div>
                    <button type="submit" class="btn btn-primary">Complete & Preview</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        let educationCount = 1;
        let experienceCount = 1;

        function addEducation() {
            educationCount++;
            const container = document.getElementById('education-container');
            const html = `
                <div class="form-section">
                    <h3>Education Entry ${educationCount}</h3>
                    <div class="form-group">
                        <label>Degree/Qualification</label>
                        <input type="text" name="degree[]">
                    </div>
                    <div class="form-group">
                        <label>Institution</label>
                        <input type="text" name="institution[]">
                    </div>
                    <div class="form-group">
                        <label>Year</label>
                        <input type="text" name="year[]" placeholder="e.g., 2020-2024">
                    </div>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', html);
        }

        function addExperience() {
            experienceCount++;
            const container = document.getElementById('experience-container');
            const html = `
                <div class="form-section">
                    <h3>Experience Entry ${experienceCount}</h3>
                    <div class="form-group">
                        <label>Job Title</label>
                        <input type="text" name="job_title[]">
                    </div>
                    <div class="form-group">
                        <label>Company</label>
                        <input type="text" name="company[]">
                    </div>
                    <div class="form-group">
                        <label>Duration</label>
                        <input type="text" name="duration[]" placeholder="e.g., Jan 2020 - Dec 2022">
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description[]" rows="3"></textarea>
                    </div>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', html);
        }
    </script>
</body>
</html>
