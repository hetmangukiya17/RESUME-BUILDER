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

// Verify ownership
$resume_data = $resume->getById($resume_id, $_SESSION['user_id']);

if(!$resume_data) {
    header("Location: dashboard.php");
    exit();
}

// Delete the resume
if($resume->delete($resume_id, $_SESSION['user_id'])) {
    header("Location: dashboard.php?deleted=1");
} else {
    header("Location: dashboard.php?error=1");
}
exit();
?>
