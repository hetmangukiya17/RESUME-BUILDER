<?php
session_start();
require_once 'db_classes.php';

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

$error = "";
$success = "";

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user->name = htmlspecialchars(strip_tags($_POST['name']));
    $user->email = htmlspecialchars(strip_tags($_POST['email']));
    $user->password = $_POST['password'];
    $user->role = 'user';

    // Enhanced password validation
    $password_errors = [];
    if(strlen($user->password) < 8) {
        $password_errors[] = "at least 8 characters";
    }
    if(!preg_match('/[A-Z]/', $user->password)) {
        $password_errors[] = "one uppercase letter";
    }
    if(!preg_match('/[a-z]/', $user->password)) {
        $password_errors[] = "one lowercase letter";
    }
    if(!preg_match('/[0-9]/', $user->password)) {
        $password_errors[] = "one number";
    }
    if(!preg_match('/[^A-Za-z0-9]/', $user->password)) {
        $password_errors[] = "one special character (!@#$%^&*)";
    }
    
    // Validate inputs
    if(empty($user->name) || empty($user->email) || empty($user->password)) {
        $error = "All fields are required!";
    } elseif(!filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format!";
    } elseif(!empty($password_errors)) {
        $error = "Password must contain " . implode(', ', $password_errors) . ".";
    } elseif($user->emailExists()) {
        $error = "Email already registered!";
    } else {
        if($user->register()) {
            $success = "Registration successful! Please login.";
        } else {
            $error = "Registration failed. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Resume Builder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-body p-5">
                        <h1 class="text-center mb-4">Register</h1>
            
                        <?php if(!empty($error)): ?>
                            <div class="alert alert-dark alert-dismissible fade show" role="alert">
                                <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if(!empty($success)): ?>
                            <div class="alert alert-light border alert-dismissible fade show" role="alert">
                                <i class="bi bi-check-circle-fill"></i> <?php echo $success; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" id="registerForm">
                            <div class="mb-3">
                                <label for="name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="name" name="name" required 
                                       value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" required 
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                        <i class="bi bi-eye" id="eyeIcon"></i>
                                    </button>
                                </div>
                                <div class="form-text">
                                    <small>Password must contain:</small>
                                    <ul class="list-unstyled small mt-2" id="passwordRequirements">
                                        <li id="req-length"><i class="bi bi-x-circle text-danger"></i> At least 8 characters</li>
                                        <li id="req-upper"><i class="bi bi-x-circle text-danger"></i> One uppercase letter</li>
                                        <li id="req-lower"><i class="bi bi-x-circle text-danger"></i> One lowercase letter</li>
                                        <li id="req-number"><i class="bi bi-x-circle text-danger"></i> One number</li>
                                        <li id="req-special"><i class="bi bi-x-circle text-danger"></i> One special character (!@#$%^&*)</li>
                                    </ul>
                                </div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-dark btn-lg">
                                    <i class="bi bi-person-plus"></i> Register
                                </button>
                            </div>
                        </form>

                        <p class="text-center mt-3">
                            Already have an account? <a href="login.php">Login here</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password visibility toggle
        document.getElementById('togglePassword').addEventListener('click', function() {
            const password = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (password.type === 'password') {
                password.type = 'text';
                eyeIcon.className = 'bi bi-eye-slash';
            } else {
                password.type = 'password';
                eyeIcon.className = 'bi bi-eye';
            }
        });

        // Real-time password validation
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            
            // Check length
            updateRequirement('req-length', password.length >= 8);
            
            // Check uppercase
            updateRequirement('req-upper', /[A-Z]/.test(password));
            
            // Check lowercase
            updateRequirement('req-lower', /[a-z]/.test(password));
            
            // Check number
            updateRequirement('req-number', /[0-9]/.test(password));
            
            // Check special character
            updateRequirement('req-special', /[^A-Za-z0-9]/.test(password));
        });

        function updateRequirement(id, isValid) {
            const element = document.getElementById(id);
            const icon = element.querySelector('i');
            
            if (isValid) {
                icon.className = 'bi bi-check-circle text-success';
                element.classList.add('text-success');
                element.classList.remove('text-danger');
            } else {
                icon.className = 'bi bi-x-circle text-danger';
                element.classList.add('text-danger');
                element.classList.remove('text-success');
            }
        }
    </script>
</body>
</html>
