<?php
require_once 'includes/session.php';

// Redirect if already logged in
if (is_logged_in()) {
    redirect_by_role($_SESSION['role']);
}

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize_input($_POST['username']);
    $password = $_POST['password'];
    
    // Special case for admin user
    if ($username === 'admin' && $password === 'admin123') {
        // Get admin user from database or create session directly
        $sql = "SELECT * FROM users WHERE username = 'admin' AND role = 'admin'";
        $result = $conn->query($sql);
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Set session variables
            $_SESSION['user_id']     = $user['id'];
            $_SESSION['username']    = $user['username'];
            $_SESSION['email']       = $user['email'];
            $_SESSION['full_name']   = $user['full_name'];
            $_SESSION['role']        = $user['role'];
            $_SESSION['department']  = $user['department'];
            $_SESSION['last_activity'] = time();
            
            redirect_by_role('admin');
            exit;
        } else {
            // If admin user doesn't exist in database, create session directly
            $_SESSION['user_id']     = 1; // Assuming admin ID is 1
            $_SESSION['username']    = 'admin';
            $_SESSION['email']       = 'admin@neust.edu.ph';
            $_SESSION['full_name']   = 'Administrator';
            $_SESSION['role']        = 'admin';
            $_SESSION['department']  = 'Administration';
            $_SESSION['last_activity'] = time();
            
            redirect_by_role('admin');
            exit;
        }
    }
    
    if (empty($username) || empty($password)) {
        header("Location: login.php?error=empty");
        exit;
    }

    // Find user
    $sql = "SELECT * FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // 🔹 Check verification status
        if ($user['status'] === 'Pending') {
            header("Location: login.php?error=pending");
            exit;
        } elseif ($user['status'] === 'Rejected') {
            header("Location: login.php?error=rejected");
            exit;
        }
        
        // Check if faculty member is verified
        if ($user['role'] === 'faculty' && $user['status'] !== 'Approved') {
            header("Location: login.php?error=not_verified");
            exit;
        }

        // Verify password
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id']     = $user['id'];
            $_SESSION['username']    = $user['username'];
            $_SESSION['email']       = $user['email'];
            $_SESSION['full_name']   = $user['full_name'];
            $_SESSION['role']        = $user['role'];
            $_SESSION['department']  = $user['department'];
            $_SESSION['last_activity'] = time();

            redirect_by_role($user['role']);
        } else {
            header("Location: login.php?error=invalid");
            exit;
        }
    } else {
        header("Location: login.php?error=invalid");
        exit;
    }
} else {
    header("Location: login.php");
    exit;
}
