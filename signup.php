<?php
session_start();
require_once 'db_config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getConnection();
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Check if email exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $error = "An account with this email already exists.";
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        // Default role is customer
        $ins = $conn->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, 'customer')");
        $ins->bind_param("sss", $full_name, $email, $hash);
        
        if ($ins->execute()) {
            $_SESSION['user_id'] = $ins->insert_id;
            $_SESSION['role'] = 'customer';
            $_SESSION['full_name'] = $full_name;
            header("Location: index.php");
            exit;
        } else {
            $error = "Registration failed. Please try again.";
        }
        $ins->close();
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | NexBus</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="style.css" />
    <style>
        .auth-container {
            display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 2rem;
        }
        .auth-card {
            background: var(--card-bg); padding: 3rem; border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg); width: 100%; max-width: 450px;
            position: relative; z-index: 10;
        }
        .auth-header { text-align: center; margin-bottom: 2rem; }
        .auth-header i { font-size: 3rem; color: var(--primary); margin-bottom: 0.5rem; }
    </style>
</head>
<body>
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>
    
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <i class="ph-fill ph-bus"></i>
                <h2>Create an Account</h2>
                <p class="text-muted">Join NexBus to book your next adventure</p>
            </div>

            <?php if($error): ?>
                <div style="color: var(--danger); background: #fee2e2; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; font-weight: 500;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label>Full Name</label>
                    <div class="input-wrapper">
                        <i class="ph ph-user"></i>
                        <input type="text" name="full_name" required placeholder="John Doe">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label>Email Address</label>
                    <div class="input-wrapper">
                        <i class="ph ph-envelope"></i>
                        <input type="email" name="email" required placeholder="john@example.com">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 2rem;">
                    <label>Password</label>
                    <div class="input-wrapper">
                        <i class="ph ph-lock"></i>
                        <input type="password" name="password" required placeholder="••••••••" minlength="6">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Create Account</button>
            </form>
            <p style="text-align: center; margin-top: 1.5rem; font-size: 0.875rem; color: var(--text-muted);">
                Already have an account? <a href="login.php" style="color: var(--primary);">Sign in</a>
            </p>
        </div>
    </div>
</body>
</html>
