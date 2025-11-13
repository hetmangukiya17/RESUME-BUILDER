<?php
session_start();

// Redirect to dashboard if already logged in
if(isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resume Builder - Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
    <!-- Hero Section -->
    <div class="bg-dark">
        <div class="container py-5">
            <div class="row align-items-center min-vh-50 text-white text-center py-5">
                <div class="col-lg-12">
                    <h1 class="display-3 fw-bold mb-4">Professional Resume Builder</h1>
                    <p class="lead fs-4 mb-4">Create beautiful resumes in minutes with our easy-to-use builder</p>
                    <div class="d-flex gap-3 justify-content-center flex-wrap">
                        <a href="register.php" class="btn btn-light btn-lg px-5">
                            <i class="bi bi-rocket-takeoff"></i> Get Started Free
                        </a>
                        <a href="login.php" class="btn btn-outline-light btn-lg px-5">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Features Section -->
    <div class="container my-5 py-5">
        <h2 class="text-center mb-5 display-5 fw-bold">Why Choose Our Resume Builder?</h2>
        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body text-center p-4">
                        <div class="display-1 text-dark mb-3">
                            <i class="bi bi-palette"></i>
                        </div>
                        <h4 class="card-title mb-3">Multiple Templates & Colors</h4>
                        <p class="card-text">Choose from Classic, Modern, and Creative templates with 8+ color themes</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body text-center p-4">
                        <div class="display-1 text-dark mb-3">
                            <i class="bi bi-shield-lock"></i>
                        </div>
                        <h4 class="card-title mb-3">Secure & Private</h4>
                        <p class="card-text">Your data is encrypted and stored securely with strong password protection</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body text-center p-4">
                        <div class="display-1 text-dark mb-3">
                            <i class="bi bi-file-earmark-pdf"></i>
                        </div>
                        <h4 class="card-title mb-3">Easy PDF Export</h4>
                        <p class="card-text">Download your resume as PDF with just one click using browser print</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body text-center p-4">
                        <div class="display-1 text-dark mb-3">
                            <i class="bi bi-pencil-square"></i>
                        </div>
                        <h4 class="card-title mb-3">Easy to Edit</h4>
                        <p class="card-text">Multi-step form with back navigation makes it simple to create and update</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body text-center p-4">
                        <div class="display-1 text-dark mb-3">
                            <i class="bi bi-folder-check"></i>
                        </div>
                        <h4 class="card-title mb-3">Save Multiple Resumes</h4>
                        <p class="card-text">Create and manage multiple versions of your resume for different jobs</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body text-center p-4">
                        <div class="display-1 text-dark mb-3">
                            <i class="bi bi-stars"></i>
                        </div>
                        <h4 class="card-title mb-3">Professional Design</h4>
                        <p class="card-text">All templates are professionally designed to impress employers</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- CTA Section -->
    <div class="bg-light py-5">
        <div class="container text-center">
            <h2 class="display-5 fw-bold mb-4">Ready to build your professional resume?</h2>
            <p class="lead mb-4">Join thousands of job seekers who trust our platform</p>
            <a href="register.php" class="btn btn-dark btn-lg px-5">
                <i class="bi bi-person-plus"></i> Create Your Free Account
            </a>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container text-center">
            <p class="mb-0">
                <i class="bi bi-file-earmark-text"></i> Resume Builder &copy; 2025 | ITUE203 - Web Development Framework
            </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
