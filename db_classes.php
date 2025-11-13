<?php
// ==============================================================================
// DATABASE CONNECTION CLASS
// ==============================================================================
class Database {
    private $host = "localhost";
    private $db_name = "resume_builder";
    private $username = "root";
    private $password = "";
    private $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $e) {
            echo "Connection Error: " . $e->getMessage();
        }
        return $this->conn;
    }
}

// ==============================================================================
// USER CLASS
// ==============================================================================
class User {
    private $conn;
    private $table_name = "users";

    public $id;
    public $name;
    public $email;
    public $password;
    public $password_hash;
    public $role;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Register new user
    public function register() {
        $query = "INSERT INTO " . $this->table_name . " 
                  (name, email, password_hash, role) 
                  VALUES (:name, :email, :password_hash, :role)";

        $stmt = $this->conn->prepare($query);
        $this->password_hash = password_hash($this->password, PASSWORD_BCRYPT);

        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":password_hash", $this->password_hash);
        $stmt->bindParam(":role", $this->role);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Login user
    public function login() {
        $query = "SELECT id, name, email, password_hash, role 
                  FROM " . $this->table_name . " 
                  WHERE email = :email LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $this->email);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if(password_verify($this->password, $row['password_hash'])) {
                $this->id = $row['id'];
                $this->name = $row['name'];
                $this->role = $row['role'];
                return true;
            }
        }
        return false;
    }

    // Check if email exists
    public function emailExists() {
        $query = "SELECT id FROM " . $this->table_name . " 
                  WHERE email = :email LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $this->email);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}

// ==============================================================================
// RESUME CLASS
// ==============================================================================
class Resume {
    private $conn;
    private $table_name = "resumes";
    private $sections_table = "sections";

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
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    // Get all resumes for a user
    public function getByUserId($user_id) {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE user_id = :user_id 
                  ORDER BY created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get single resume
    public function getById($resume_id, $user_id) {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE id = :id AND user_id = :user_id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $resume_id);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return null;
    }

    // Delete resume
    public function delete($resume_id, $user_id) {
        $query = "DELETE FROM " . $this->table_name . " 
                  WHERE id = :id AND user_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $resume_id);
        $stmt->bindParam(":user_id", $user_id);

        return $stmt->execute();
    }

    // Add section to resume
    public function addSection($resume_id, $section_type, $content_json) {
        $query = "INSERT INTO " . $this->sections_table . " 
                  (resume_id, section_type, content_json) 
                  VALUES (:resume_id, :section_type, :content_json)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":resume_id", $resume_id);
        $stmt->bindParam(":section_type", $section_type);
        $stmt->bindParam(":content_json", $content_json);

        return $stmt->execute();
    }

    // Get sections for a resume
    public function getSections($resume_id) {
        $query = "SELECT * FROM " . $this->sections_table . " 
                  WHERE resume_id = :resume_id 
                  ORDER BY id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":resume_id", $resume_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
