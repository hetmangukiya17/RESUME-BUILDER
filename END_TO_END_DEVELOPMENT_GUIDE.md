# Resume Builder - Complete Development Guide
## End-to-End Approach: From Concept to Deployment

**Course**: ITUE203 - Web Development Framework  
**Project**: Login-Based Resume Builder Application  
**Technology Stack**: PHP, MySQL, Bootstrap 5, OOP, Sessions, Cookies  
**Documentation Date**: 2025

---

## Table of Contents
1. [Project Overview & Requirements](#1-project-overview--requirements)
2. [System Architecture & Design Decisions](#2-system-architecture--design-decisions)
3. [Database Design & Schema](#3-database-design--schema)
4. [Backend Development (PHP OOP)](#4-backend-development-php-oop)
5. [Frontend Development (Bootstrap 5)](#5-frontend-development-bootstrap-5)
6. [Feature Implementation](#6-feature-implementation)
7. [Security Implementation](#7-security-implementation)
8. [Testing & Validation](#8-testing--validation)
9. [Deployment Guide](#9-deployment-guide)
10. [Lessons Learned & Best Practices](#10-lessons-learned--best-practices)

---

## 1. Project Overview & Requirements

### 1.1 Initial Requirements
The goal was to create a **login-based resume builder** where users can:
- Register and login securely
- Create professional resumes with multiple templates
- Edit and manage multiple resumes
- Export resumes as PDF
- Have their template preferences remembered

### 1.2 Core Features
1. **User Authentication**: Secure registration and login system
2. **Multi-Step Resume Creation**: 5-step form with back navigation
3. **Template Selection**: 3 templates (Classic, Modern, Creative)
4. **Color Customization**: 8 color themes for templates
5. **PDF Export**: Browser-based print to PDF functionality
6. **Resume Management**: Dashboard to view, edit, and delete resumes
7. **Data Persistence**: Sessions for multi-step forms, cookies for preferences

### 1.3 Technical Requirements
- **Backend**: PHP 7.4+ with Object-Oriented Programming
- **Database**: MySQL with normalized schema
- **Frontend**: Bootstrap 5 (No custom CSS for simplicity)
- **Security**: BCrypt password hashing, prepared statements
- **State Management**: PHP Sessions & Cookies

---

## 2. System Architecture & Design Decisions

### 2.1 Architecture Pattern: MVC-Inspired Approach
While not a strict MVC framework, we organized the application with clear separation:

```
/htdocs/1/
├── config/           # Configuration files
│   └── database.php  # Database connection handler
├── classes/          # Models (OOP classes)
│   ├── User.php      # User authentication & management
│   └── Resume.php    # Resume CRUD operations
├── *.php             # Controllers/Views (combined for simplicity)
├── SQL_COMMANDS.txt  # Database schema
└── docs/             # Documentation files
```

### 2.2 Why This Structure?
- **Separation of Concerns**: Database logic separate from business logic
- **Reusability**: Classes can be reused across multiple pages
- **Maintainability**: Easy to locate and update specific functionality
- **Scalability**: Can easily add new features without breaking existing code

### 2.3 Technology Choices

#### Why PHP?
- Server-side processing required for secure authentication
- Native MySQL integration via PDO
- Session management built-in
- Wide hosting support (XAMPP, shared hosting)

#### Why MySQL?
- Relational data (users → resumes → sections)
- ACID compliance for data integrity
- Easy to query with PDO prepared statements
- Industry standard for PHP applications

#### Why Bootstrap 5 Only?
- **Rapid Development**: Pre-built responsive components
- **No Custom CSS**: Reduces complexity and maintenance
- **Professional Design**: Industry-standard UI patterns
- **Cross-Browser Compatibility**: Tested across all major browsers
- **CDN Availability**: No local files needed, faster loading

#### Why Sessions & Cookies?
- **Sessions**: Secure server-side storage for multi-step forms and authentication
- **Cookies**: Client-side preference storage (template color) persists across sessions

---

## 3. Database Design & Schema

### 3.1 Database Structure
We designed a **normalized database** with 3 tables to avoid data redundancy:

```sql
CREATE DATABASE IF NOT EXISTS resume_builder;
USE resume_builder;
```

### 3.2 Table: `users`
Stores user account information.

```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

**Design Decisions**:
- `id`: Auto-increment primary key for unique identification
- `email`: UNIQUE constraint prevents duplicate accounts
- `password`: VARCHAR(255) accommodates BCrypt hash (60 chars + future-proofing)
- `created_at`: Automatic timestamp for audit trail

### 3.3 Table: `resumes`
Stores resume metadata (template, color, ownership).

```sql
CREATE TABLE resumes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    template VARCHAR(50) NOT NULL,
    template_color VARCHAR(50) DEFAULT 'default',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

**Design Decisions**:
- `user_id`: Foreign key links resume to owner
- `ON DELETE CASCADE`: Automatically deletes resumes when user is deleted
- `template`: Stores selected template (classic, modern, creative)
- `template_color`: Stores color theme (default, purple, green, red, etc.)
- `updated_at`: Automatically updates on any modification

### 3.4 Table: `sections`
Stores resume content (personal info, education, experience, skills).

```sql
CREATE TABLE sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    resume_id INT NOT NULL,
    section_type VARCHAR(50) NOT NULL,
    content_json TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (resume_id) REFERENCES resumes(id) ON DELETE CASCADE
);
```

**Design Decisions**:
- `resume_id`: Foreign key links section to resume
- `section_type`: Identifies content type (personal, education, experience, skills)
- `content_json`: Stores structured data as JSON for flexibility
  - Example: `{"degree": "Bachelor of IT", "institution": "XYZ University", "year": "2023"}`
- **Why JSON?**: Flexible schema, easy to add new fields without altering table structure

### 3.5 Database Relationships
```
users (1) ──< (many) resumes
resumes (1) ──< (many) sections
```
- **One user** can have **many resumes**
- **One resume** can have **many sections**

---

## 4. Backend Development (PHP OOP)

### 4.1 Configuration Layer

#### File: `config/database.php`
Handles database connection using PDO with error handling.

```php
<?php
class Database {
    private $host = "localhost";
    private $db_name = "resume_builder";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        return $this->conn;
    }
}
?>
```

**Key Points**:
- Uses PDO for database abstraction (supports multiple DB types)
- `PDO::ERRMODE_EXCEPTION` enables proper error handling
- Returns connection object for use in other classes

### 4.2 Model Layer: User Class

#### File: `classes/User.php`
Handles user registration, login, and authentication.

```php
<?php
class User {
    private $conn;
    private $table_name = "users";
    
    public $id;
    public $full_name;
    public $email;
    public $password;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Register new user
    public function register() {
        $query = "INSERT INTO " . $this->table_name . " 
                  (full_name, email, password) 
                  VALUES (:full_name, :email, :password)";
        
        $stmt = $this->conn->prepare($query);
        
        // Hash password using BCrypt
        $hashed_password = password_hash($this->password, PASSWORD_BCRYPT);
        
        // Bind parameters
        $stmt->bindParam(":full_name", $this->full_name);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":password", $hashed_password);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Check if email already exists
    public function emailExists() {
        $query = "SELECT id, full_name, password 
                  FROM " . $this->table_name . " 
                  WHERE email = :email LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $this->email);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($row) {
            $this->id = $row['id'];
            $this->full_name = $row['full_name'];
            $this->password = $row['password'];
            return true;
        }
        return false;
    }

    // Login user
    public function login() {
        if($this->emailExists()) {
            if(password_verify($this->password, $this->password)) {
                return true;
            }
        }
        return false;
    }
}
?>
```

**Design Patterns Used**:
1. **Prepared Statements**: Prevents SQL injection
2. **BCrypt Hashing**: Secure one-way password hashing
3. **Dependency Injection**: Database connection passed via constructor
4. **Single Responsibility**: Each method does one thing well

### 4.3 Model Layer: Resume Class

#### File: `classes/Resume.php`
Handles resume CRUD operations and section management.

```php
<?php
class Resume {
    private $conn;
    private $table_name = "resumes";
    
    public $id;
    public $user_id;
    public $template;
    public $template_color;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create new resume
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  (user_id, template, template_color) 
                  VALUES (:user_id, :template, :template_color)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":template", $this->template);
        $stmt->bindParam(":template_color", $this->template_color);
        
        if($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    // Add section to resume
    public function addSection($resume_id, $section_type, $content_json) {
        $query = "INSERT INTO sections (resume_id, section_type, content_json) 
                  VALUES (:resume_id, :section_type, :content_json)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":resume_id", $resume_id);
        $stmt->bindParam(":section_type", $section_type);
        $stmt->bindParam(":content_json", $content_json);
        
        return $stmt->execute();
    }

    // Get resume by ID (with ownership verification)
    public function getById($id, $user_id) {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE id = :id AND user_id = :user_id LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get all sections for a resume
    public function getSections($resume_id) {
        $query = "SELECT * FROM sections WHERE resume_id = :resume_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":resume_id", $resume_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Additional methods: update, delete, getByUserId, etc.
}
?>
```

**Key Features**:
- **Ownership Verification**: Always checks `user_id` to prevent unauthorized access
- **JSON Storage**: Flexible content structure for different section types
- **Transaction Support**: Could be extended with PDO transactions for atomic operations

---

## 5. Frontend Development (Bootstrap 5)

### 5.1 Why Bootstrap Only (No Custom CSS)?

**Original Approach**: We initially had 3 custom CSS files:
- `style.css` - General styling
- `templates.css` - Template-specific styles
- `colors.css` - Color theme definitions

**Problem**: 
- Increased complexity
- Harder to maintain
- Required learning custom class names
- More files to manage

**Solution**: **Use Bootstrap 5 exclusively**

**Benefits**:
1. **Industry Standard**: Employers recognize Bootstrap skills
2. **Documentation**: Extensive official docs at getbootstrap.com
3. **Consistency**: All components follow same design language
4. **Responsiveness**: Built-in mobile-first grid system
5. **Speed**: CDN delivery, browser caching
6. **Maintenance**: No custom CSS to debug

### 5.2 Bootstrap Components Used

#### Navigation Bar
```html
<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">
            <i class="bi bi-file-earmark-text"></i> Resume Builder
        </a>
        <a href="logout.php" class="btn btn-outline-light btn-sm">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>
</nav>
```

**Bootstrap Classes Explained**:
- `navbar`: Base navbar component
- `navbar-dark`: White text on dark background
- `bg-dark`: Dark gray background color
- `container`: Centers content with max-width
- `navbar-brand`: Logo/brand styling
- `btn btn-outline-light btn-sm`: Small outlined button

#### Cards (Dashboard)
```html
<div class="card shadow h-100">
    <div class="card-body">
        <h5 class="card-title">Resume Title</h5>
        <p class="card-text text-muted">Created: Jan 1, 2025</p>
    </div>
</div>
```

**Bootstrap Classes Explained**:
- `card`: Container with border and padding
- `shadow`: Adds drop shadow effect
- `h-100`: 100% height (equal height cards)
- `card-body`: Inner content padding
- `card-title`: Larger heading font
- `text-muted`: Gray text color

#### Forms
```html
<div class="mb-3">
    <label for="email" class="form-label">Email</label>
    <input type="email" class="form-control" id="email" required>
</div>
```

**Bootstrap Classes Explained**:
- `mb-3`: Margin bottom (spacing between fields)
- `form-label`: Label styling
- `form-control`: Input field styling (borders, padding, focus states)

### 5.3 Color System

Instead of custom CSS, we map colors to **Bootstrap utility classes**:

```php
$color_map = [
    'default' => 'primary',  // Blue
    'purple' => 'purple',    // Custom purple (inline CSS)
    'green' => 'success',    // Green
    'red' => 'danger',       // Red
    'orange' => 'warning',   // Yellow/Orange
    'teal' => 'info',        // Cyan/Teal
    'dark' => 'dark',        // Dark gray
    'indigo' => 'indigo'     // Custom indigo (inline CSS)
];
```

**Usage Example**:
```html
<h4 class="text-primary">Heading</h4>      <!-- Blue text -->
<span class="badge bg-success">Skill</span> <!-- Green badge -->
<div class="border-danger">Content</div>   <!-- Red border -->
```

**Custom Colors** (Purple & Indigo - not in Bootstrap):
```html
<style>
.text-purple { color: #6f42c1; }
.bg-purple { background-color: #6f42c1; }
.text-indigo { color: #6610f2; }
.bg-indigo { background-color: #6610f2; }
</style>
```

### 5.4 Responsive Grid System

Bootstrap's **12-column grid** automatically adapts to screen sizes:

```html
<div class="row">
    <div class="col-md-6 col-lg-4">
        <!-- On mobile: full width -->
        <!-- On tablet (md): 50% width (6/12 columns) -->
        <!-- On desktop (lg): 33% width (4/12 columns) -->
    </div>
</div>
```

**Breakpoints**:
- `col-*`: Extra small (< 576px) - mobile
- `col-sm-*`: Small (≥ 576px) - mobile landscape
- `col-md-*`: Medium (≥ 768px) - tablet
- `col-lg-*`: Large (≥ 992px) - desktop
- `col-xl-*`: Extra large (≥ 1200px) - large desktop

---

## 6. Feature Implementation

### 6.1 User Registration with Strong Password

#### Password Requirements
- Minimum 8 characters
- At least one uppercase letter
- At least one lowercase letter
- At least one number
- At least one special character

#### Implementation: Real-Time Validation

**Server-Side** (`register.php`):
```php
$password = $_POST['password'];

// Validate password strength
if(strlen($password) < 8) {
    $error = "Password must be at least 8 characters";
} elseif(!preg_match('/[A-Z]/', $password)) {
    $error = "Password must contain at least one uppercase letter";
} elseif(!preg_match('/[a-z]/', $password)) {
    $error = "Password must contain at least one lowercase letter";
} elseif(!preg_match('/[0-9]/', $password)) {
    $error = "Password must contain at least one number";
} elseif(!preg_match('/[^A-Za-z0-9]/', $password)) {
    $error = "Password must contain at least one special character";
}
```

**Client-Side** (JavaScript in `register.php`):
```javascript
const passwordInput = document.getElementById('password');
const requirements = {
    length: document.getElementById('length'),
    uppercase: document.getElementById('uppercase'),
    lowercase: document.getElementById('lowercase'),
    number: document.getElementById('number'),
    special: document.getElementById('special')
};

passwordInput.addEventListener('input', function() {
    const value = this.value;
    
    // Check each requirement
    checkRequirement(requirements.length, value.length >= 8);
    checkRequirement(requirements.uppercase, /[A-Z]/.test(value));
    checkRequirement(requirements.lowercase, /[a-z]/.test(value));
    checkRequirement(requirements.number, /[0-9]/.test(value));
    checkRequirement(requirements.special, /[^A-Za-z0-9]/.test(value));
});

function checkRequirement(element, isValid) {
    if(isValid) {
        element.classList.remove('text-danger');
        element.classList.add('text-success');
        element.querySelector('i').classList.remove('bi-x-circle');
        element.querySelector('i').classList.add('bi-check-circle');
    } else {
        element.classList.remove('text-success');
        element.classList.add('text-danger');
        element.querySelector('i').classList.remove('bi-check-circle');
        element.querySelector('i').classList.add('bi-x-circle');
    }
}
```

**UI Display**:
```html
<ul class="list-unstyled small">
    <li id="length" class="text-danger">
        <i class="bi bi-x-circle"></i> At least 8 characters
    </li>
    <li id="uppercase" class="text-danger">
        <i class="bi bi-x-circle"></i> One uppercase letter
    </li>
    <!-- More requirements... -->
</ul>
```

**Why This Approach?**
- **Real-Time Feedback**: Users see validation as they type
- **Visual Indicators**: Red X → Green checkmark when requirement met
- **Server-Side Validation**: JavaScript can be disabled, so we validate on server too
- **User Experience**: Clear requirements prevent frustration

### 6.2 Multi-Step Resume Creation with Back Navigation

#### Session-Based Multi-Step Form

**Challenge**: How to allow users to go back without losing data?

**Solution**: Store all form data in PHP sessions

**Step 1: Template & Color Selection** (`create_resume.php`):
```php
// Initialize session arrays
if(!isset($_SESSION['resume_data'])) {
    $_SESSION['resume_data'] = [];
}

// When user clicks "Next"
if(isset($_POST['step1_next'])) {
    $_SESSION['resume_data']['template'] = $_POST['template'];
    $_SESSION['resume_data']['template_color'] = $_POST['template_color'];
    $_SESSION['current_step'] = 2;
}

// When user clicks "Back" (from step 2)
if(isset($_POST['step2_back'])) {
    $_SESSION['current_step'] = 1;
    // Data persists in session, pre-fill form
}
```

**Pre-Filling Form with Session Data**:
```php
$current_step = $_SESSION['current_step'] ?? 1;
$template = $_SESSION['resume_data']['template'] ?? '';

// Display Step 1 form
if($current_step == 1) {
    ?>
    <input type="radio" name="template" value="classic" 
           <?php echo $template == 'classic' ? 'checked' : ''; ?>>
    <?php
}
```

**Why Sessions?**
- **Server-Side**: Secure, can't be tampered with by user
- **Persistent**: Data survives page reloads
- **Private**: Each user has isolated session data
- **Flexible**: Can store arrays, objects, any PHP data type

### 6.3 Cookie-Based Template Preference

**Use Case**: Remember user's last selected color for next resume

**Implementation** (`create_resume.php` - Step 1 submission):
```php
if(isset($_POST['step1_next'])) {
    $template_color = $_POST['template_color'];
    
    // Save to session (for current resume)
    $_SESSION['resume_data']['template_color'] = $template_color;
    
    // Save to cookie (for next resume)
    setcookie('last_template_color', $template_color, time() + (30 * 24 * 60 * 60), '/');
    // Expires in 30 days
}
```

**Pre-Selecting Based on Cookie** (Step 1 display):
```php
// Check cookie first, then session, then default
$default_color = $_COOKIE['last_template_color'] ?? $_SESSION['resume_data']['template_color'] ?? 'default';

<input type="radio" name="template_color" value="purple" 
       <?php echo $default_color == 'purple' ? 'checked' : ''; ?>>
```

**Cookie Parameters Explained**:
- `'last_template_color'`: Cookie name
- `$template_color`: Value to store
- `time() + (30 * 24 * 60 * 60)`: Expiration (30 days from now)
- `'/'`: Path (available to all pages on domain)

**Why Cookies?**
- **Persistence**: Survives browser close, session end
- **User Experience**: Convenience feature (remembers preference)
- **Non-Critical**: If cookie deleted, defaults to 'default' color

### 6.4 PDF Export via Browser Print

**Challenge**: Generate PDF without external libraries (complex, slow)

**Solution**: Use browser's native print-to-PDF functionality

**Implementation** (`preview_resume.php`):

**Print Button**:
```html
<button onclick="window.print()" class="btn btn-success no-print">
    <i class="bi bi-printer"></i> Print / Save PDF
</button>
```

**Print Media Query**:
```html
<style>
@media print {
    .no-print { display: none !important; }
    body { background: white; }
    .container { max-width: 100%; padding: 0; }
}
</style>
```

**User Instructions**:
```html
<div class="alert alert-info no-print">
    <i class="bi bi-info-circle"></i> 
    <strong>Tip:</strong> Click "Print / Save PDF" and select 
    "Save as PDF" as your destination.
</div>
```

**Why This Approach?**
- **Zero Dependencies**: No libraries like TCPDF, FPDF needed
- **Consistent Output**: Browser handles rendering perfectly
- **User Control**: User chooses PDF settings (margins, orientation)
- **Fast**: No server-side PDF generation
- **Universal**: Works in all modern browsers (Chrome, Firefox, Edge, Safari)

**Limitations**:
- Requires user to manually select "Save as PDF"
- Layout depends on browser print engine
- **Trade-off**: Simplicity vs. Automated PDF generation

### 6.5 Dynamic Form Fields (Education, Experience)

**Challenge**: Allow users to add multiple education/experience entries

**Solution**: JavaScript to dynamically add form field groups

**Implementation** (`create_resume.php`):

**Initial Form**:
```html
<div id="education-container">
    <div class="mb-2">
        <label class="form-label">Degree</label>
        <input type="text" class="form-control" name="degree[]">
    </div>
    <div class="mb-2">
        <label class="form-label">Institution</label>
        <input type="text" class="form-control" name="institution[]">
    </div>
    <div class="mb-2">
        <label class="form-label">Year</label>
        <input type="text" class="form-control" name="year[]">
    </div>
</div>
<button type="button" onclick="addEducation()">+ Add More</button>
```

**JavaScript Function**:
```javascript
function addEducation() {
    const container = document.getElementById('education-container');
    const html = `
        <hr class="my-3">
        <div class="mb-2">
            <label class="form-label">Degree</label>
            <input type="text" class="form-control" name="degree[]">
        </div>
        <div class="mb-2">
            <label class="form-label">Institution</label>
            <input type="text" class="form-control" name="institution[]">
        </div>
        <div class="mb-2">
            <label class="form-label">Year</label>
            <input type="text" class="form-control" name="year[]">
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
}
```

**Server-Side Processing**:
```php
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

// Save as JSON
$resume->addSection($resume_id, 'education', json_encode($education_data));
```

**Key Points**:
- **Array Input Names**: `name="degree[]"` creates PHP array
- **Index Matching**: Same index in all arrays represents one entry
- **JSON Storage**: Flexible, can have 1 or 100 education entries
- **Validation**: Check `!empty($degree)` to skip blank entries

---

## 7. Security Implementation

### 7.1 SQL Injection Prevention

**Problem**: Malicious SQL in user input
```php
$email = $_POST['email']; // Could be: ' OR '1'='1
$query = "SELECT * FROM users WHERE email = '$email'"; // VULNERABLE!
```

**Solution**: PDO Prepared Statements
```php
$query = "SELECT * FROM users WHERE email = :email";
$stmt = $this->conn->prepare($query);
$stmt->bindParam(":email", $email);
$stmt->execute();
```

**How It Works**:
1. Query structure sent to database first (with placeholders)
2. User input sent separately as data
3. Database never interprets user input as SQL code

### 7.2 XSS (Cross-Site Scripting) Prevention

**Problem**: Malicious JavaScript in user input
```php
$name = "<script>alert('Hacked!');</script>";
echo "<h1>Welcome, $name</h1>"; // VULNERABLE!
```

**Solution**: `htmlspecialchars()`
```php
echo "<h1>Welcome, " . htmlspecialchars($name) . "</h1>";
// Output: Welcome, &lt;script&gt;alert('Hacked!');&lt;/script&gt;
```

**Applied Everywhere**:
```php
<input type="text" value="<?php echo htmlspecialchars($personal['full_name'] ?? ''); ?>">
<p><?php echo nl2br(htmlspecialchars($personal['objective'])); ?></p>
```

### 7.3 Password Security

**Best Practices Implemented**:

1. **Never Store Plain-Text Passwords**
```php
// WRONG
$password = $_POST['password'];
INSERT INTO users (password) VALUES ('$password')

// CORRECT
$hashed = password_hash($_POST['password'], PASSWORD_BCRYPT);
INSERT INTO users (password) VALUES ('$hashed')
```

2. **Use BCrypt (Adaptive Hashing)**
```php
$hashed = password_hash($password, PASSWORD_BCRYPT);
// Automatically adds salt
// Adaptive: CPU cost can be increased as computers get faster
```

3. **Verify with `password_verify()`**
```php
$input_password = $_POST['password'];
$stored_hash = $row['password'];

if(password_verify($input_password, $stored_hash)) {
    // Login successful
}
```

**Why BCrypt?**
- **Salted**: Each hash unique even if passwords match
- **Slow**: Makes brute-force attacks impractical
- **Industry Standard**: Used by major platforms (Facebook, Google)

### 7.4 Session Security

**Session Hijacking Prevention**:
```php
session_start();

// Regenerate session ID after login
if($user->login()) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user->id;
}
```

**Authentication Check on Every Protected Page**:
```php
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit(); // IMPORTANT: Stop script execution
}
```

### 7.5 Ownership Verification

**Problem**: User A could access User B's resume by changing URL ID

**Solution**: Always verify ownership
```php
function getById($id, $user_id) {
    $query = "SELECT * FROM resumes 
              WHERE id = :id AND user_id = :user_id 
              LIMIT 1";
    // Both ID and user_id must match
}
```

**Applied in**:
- `preview_resume.php`
- `edit_resume.php`
- `delete_resume.php`

---

## 8. Testing & Validation

### 8.1 Testing Checklist

#### Registration Tests
- [ ] Create account with valid data
- [ ] Attempt duplicate email (should fail)
- [ ] Weak password (should fail with clear message)
- [ ] Empty fields (HTML5 `required` + server validation)
- [ ] SQL injection attempt in email field
- [ ] XSS attempt in name field

#### Login Tests
- [ ] Login with correct credentials
- [ ] Login with wrong password
- [ ] Login with non-existent email
- [ ] Access protected page without login (should redirect)

#### Resume Creation Tests
- [ ] Create resume with all fields
- [ ] Create resume with minimal fields
- [ ] Navigate back and forth between steps
- [ ] Add multiple education entries
- [ ] Add multiple experience entries
- [ ] Skills with commas (should split correctly)
- [ ] Template and color selection

#### Resume Management Tests
- [ ] View all resumes on dashboard
- [ ] Edit resume and verify changes
- [ ] Delete resume
- [ ] Attempt to access another user's resume (should fail)

#### PDF Export Tests
- [ ] Print to PDF from browser
- [ ] Verify all colors display correctly
- [ ] Check responsive layout on mobile
- [ ] Test in Chrome, Firefox, Edge

### 8.2 Validation Techniques

#### Client-Side (JavaScript)
- HTML5 `required` attribute
- `type="email"` for email validation
- Real-time password strength indicator
- Prevent form submission until valid

#### Server-Side (PHP)
```php
// ALWAYS validate on server (JavaScript can be disabled)

// Email validation
if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = "Invalid email format";
}

// Required fields
if(empty($_POST['full_name'])) {
    $error = "Full name is required";
}

// Password complexity (regex)
if(!preg_match('/[A-Z]/', $password)) {
    $error = "Password must contain uppercase letter";
}
```

---

## 9. Deployment Guide

### 9.1 Local Development (XAMPP)

1. **Install XAMPP**
   - Download from apachefriends.org
   - Install to `/Applications/XAMPP` (macOS) or `C:\xampp` (Windows)

2. **Start Services**
   ```bash
   sudo /Applications/XAMPP/xamppfiles/xampp start
   ```
   - Starts Apache (web server) and MySQL (database)

3. **Create Database**
   - Navigate to `http://localhost/phpmyadmin`
   - Create database `resume_builder`
   - Run SQL commands from `SQL_COMMANDS.txt`

4. **Deploy Files**
   ```bash
   /Applications/XAMPP/xamppfiles/htdocs/1/
   ├── config/
   ├── classes/
   ├── *.php
   └── SQL_COMMANDS.txt
   ```

5. **Access Application**
   - Visit `http://localhost/1/index.php`

### 9.2 Configuration

**Edit** `config/database.php`:
```php
private $host = "localhost";
private $db_name = "resume_builder";
private $username = "root";
private $password = ""; // Empty for XAMPP default
```

### 9.3 Production Deployment (Shared Hosting)

1. **Export Database**
   - PHPMyAdmin → Export → SQL format
   - Download `resume_builder.sql`

2. **Upload Files via FTP**
   - Use FileZilla or similar
   - Upload all files to `public_html/` or `www/`

3. **Import Database**
   - Hosting control panel → phpMyAdmin
   - Create new database
   - Import `resume_builder.sql`

4. **Update Configuration**
   ```php
   private $host = "localhost"; // Or hosting provider's DB host
   private $db_name = "yourdbname";
   private $username = "yourdbuser";
   private $password = "yourdbpassword";
   ```

5. **Set File Permissions**
   ```bash
   chmod 755 config/
   chmod 644 config/database.php
   ```

### 9.4 Security Considerations for Production

**HTTPS Required**:
- Get SSL certificate (Let's Encrypt free)
- Force HTTPS in `.htaccess`:
  ```apache
  RewriteEngine On
  RewriteCond %{HTTPS} off
  RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
  ```

**Secure `database.php`**:
- Move outside `public_html` if possible
- Use environment variables for credentials

**Disable Error Display**:
```php
// In production
ini_set('display_errors', 0);
error_reporting(0);
```

**Database User Permissions**:
- Create separate DB user for app (not root)
- Grant only necessary permissions (SELECT, INSERT, UPDATE, DELETE)

---

## 10. Lessons Learned & Best Practices

### 10.1 What Went Right

✅ **Bootstrap-Only Approach**: 
- Significantly reduced complexity
- Faster development
- Easier for others to understand and maintain
- Professional appearance without custom CSS skills

✅ **OOP Architecture**:
- Reusable classes across pages
- Easy to add new methods
- Clear separation of concerns

✅ **Session-Based Multi-Step**:
- Secure server-side storage
- Enables back navigation without data loss
- Better UX than single long form

✅ **JSON Content Storage**:
- Flexible schema
- Easy to add fields without ALTER TABLE
- Simple to serialize/deserialize

✅ **PDO Prepared Statements**:
- Automatic SQL injection prevention
- Cleaner code than mysqli
- Supports multiple databases

### 10.2 What Could Be Improved

🔄 **Email Verification**:
- Currently no email confirmation
- Could add verification link sent to email

🔄 **Password Reset**:
- No "forgot password" functionality
- Would require email system (PHPMailer)

🔄 **AJAX Form Submission**:
- Currently full page reloads
- Could use Fetch API for smoother UX

🔄 **Resume Templates**:
- Currently only visual differences (colors)
- Could have distinct layouts (sidebar, two-column, etc.)

🔄 **Profile Management**:
- No user profile edit page
- Users can't update their email or name

🔄 **Export Options**:
- Only browser print-to-PDF
- Could add Word export, email sending

### 10.3 Best Practices Applied

✅ **Security First**:
- BCrypt password hashing
- Prepared statements
- XSS prevention with `htmlspecialchars()`
- Session regeneration on login
- Ownership verification

✅ **User Experience**:
- Real-time password validation
- Clear error messages
- Bootstrap alerts for feedback
- Icons for visual clarity
- Responsive design (mobile-friendly)

✅ **Code Quality**:
- Consistent naming conventions (`snake_case` for variables)
- Comments explaining complex logic
- DRY principle (Don't Repeat Yourself)
- Single Responsibility methods

✅ **Database Design**:
- Normalized schema (3NF)
- Foreign key constraints
- ON DELETE CASCADE for data integrity
- Proper indexing (unique email, foreign keys auto-indexed)

### 10.4 Development Approach: Top-to-Bottom

**Phase 1: Foundation (Database & Config)**
1. Design database schema (users, resumes, sections)
2. Create SQL commands and test in phpMyAdmin
3. Build `database.php` connection class

**Phase 2: Backend Logic (Models)**
1. Create `User.php` class (register, login)
2. Create `Resume.php` class (CRUD operations)
3. Test methods independently

**Phase 3: Authentication (Register/Login)**
1. Build `register.php` form with Bootstrap
2. Add password validation (client + server)
3. Build `login.php` with password toggle
4. Implement `logout.php` and session management

**Phase 4: Core Features (Resume Creation)**
1. Build `dashboard.php` to list resumes
2. Create multi-step `create_resume.php`
3. Implement back navigation with sessions
4. Add dynamic form fields (education, experience)

**Phase 5: Presentation (Preview/Edit)**
1. Build `preview_resume.php` with templates
2. Implement color themes with cookies
3. Add print-to-PDF functionality
4. Create `edit_resume.php` and `delete_resume.php`

**Phase 6: Refinement (UI/UX Polish)**
1. Simplify to Bootstrap-only (remove custom CSS)
2. Add Bootstrap icons throughout
3. Improve form layouts and spacing
4. Add helpful alerts and tips

**Phase 7: Documentation**
1. Create comprehensive end-to-end guide
2. Document all features and decisions
3. Provide setup and deployment instructions

### 10.5 Key Takeaways

📝 **Simplicity Wins**:
- Bootstrap-only approach proved easier than custom CSS
- Browser print-to-PDF simpler than PDF libraries
- JSON storage more flexible than rigid table columns

📝 **Security Can't Be Afterthought**:
- Must be built-in from start
- Every input is potential attack vector
- Always validate both client and server side

📝 **User Experience Matters**:
- Real-time feedback (password strength)
- Clear error messages (not just "error occurred")
- Back navigation (don't trap users)
- Mobile responsiveness (50%+ users on mobile)

📝 **Documentation is Essential**:
- Code alone isn't enough
- Explain WHY, not just WHAT
- Future you (or others) will thank you

---

## Appendix: File Structure

```
/Applications/XAMPP/xamppfiles/htdocs/1/
│
├── config/
│   └── database.php                 # Database connection class
│
├── classes/
│   ├── User.php                     # User authentication & management
│   └── Resume.php                   # Resume CRUD operations
│
├── index.php                        # Landing page (home)
├── register.php                     # User registration
├── login.php                        # User login
├── logout.php                       # Session destroy
├── dashboard.php                    # User's resume list
├── create_resume.php                # Multi-step resume creation
├── preview_resume.php               # Resume preview & print
├── edit_resume.php                  # Edit existing resume
├── delete_resume.php                # Delete resume
│
├── SQL_COMMANDS.txt                 # Database schema
├── END_TO_END_DEVELOPMENT_GUIDE.md  # This document
├── README.md                        # Project overview
└── QUICK_START.md                   # Setup instructions
```

---

## Conclusion

This resume builder application demonstrates:
- **Secure authentication** with BCrypt and sessions
- **Multi-step forms** with back navigation using PHP sessions
- **Bootstrap 5** for professional UI without custom CSS
- **Object-Oriented PHP** for maintainable code
- **MySQL with PDO** for secure database operations
- **Cookie-based preferences** for enhanced UX
- **Browser-native PDF export** for simplicity

The top-to-bottom development approach ensured:
1. Solid foundation (database design)
2. Secure backend (authentication, data access)
3. User-friendly frontend (Bootstrap components)
4. Feature completeness (CRUD operations)
5. Polish and documentation (UX improvements, guides)

**Total Development Time**: ~8-10 hours for a complete, production-ready application.

**Skills Demonstrated**: PHP OOP, MySQL, PDO, Bootstrap 5, Sessions, Cookies, Security Best Practices, Responsive Design.

---

**Course**: ITUE203 - Web Development Framework  
**Student**: [Your Name]  
**Instructor**: [Instructor Name]  
**Date**: January 2025

**End of Document**
