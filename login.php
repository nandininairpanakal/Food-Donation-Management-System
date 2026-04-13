
<?php
session_start();

// DB connection
require_once 'db_connect.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        // Check credentials
        $stmt = $conn->prepare("SELECT user_id, username, password, role FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password'])) {
                // Set session
                $_SESSION['user_id']  = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role']     = $user['role'];

                switch ($user['role']) {
                    case 'ngo':
                        // Check NGO approval
                        $stmtNgo = $conn->prepare(
                            "SELECT ngo_id, organization_name, is_verified 
                             FROM ngos 
                             WHERE user_id = ?"
                        );
                        $stmtNgo->bind_param("i", $user['user_id']);
                        $stmtNgo->execute();
                        $ngo = $stmtNgo->get_result()->fetch_assoc();

                        if ($ngo && $ngo['is_verified'] == 1) {
                            $_SESSION['ngo_id'] = $ngo['ngo_id'];
                            $_SESSION['organization_name'] = $ngo['organization_name'];
                            header("Location: NGO2/ngo_dashboard.php");
                            exit;
                        } else {
                            $error = 'Your NGO account is pending approval by the admin.';
                        }
                        break;

                    case 'volunteer':
                        header("Location: volunteer/dashboard.php");
                        exit;

                    case 'donor':
                        header("Location: donor/dashboard.php");
                        exit;

                    case 'admin':  // optional if you have an admin role
                        header("Location: admin/admin_dashboard.php");
                        exit;

                    default:
                        $error = 'Role not recognized. Contact support.';
                        break;
                }
            } else {
                $error = 'Invalid username or password';
            }
        } else {
            $error = 'Invalid username or password';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | FoodShare</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4CAF50;
            --primary-dark: #388E3C;
            --secondary: #FFC107;
            --light: #F1F8E9;
            --dark: #2E7D32;
            --white: #FFFFFF;
            --gray: #F5F5F5;
            --text: #333333;
            --error: #F44336;
        }
        * {margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif;}
        body {background-color:var(--gray);color:var(--text);}
        .auth-container {display:flex;min-height:100vh;align-items:center;justify-content:center;padding:40px 0;}
        .auth-card {background:var(--white);border-radius:8px;box-shadow:0 5px 15px rgba(0,0,0,0.1);width:100%;max-width:500px;padding:40px;}
        .auth-title {text-align:center;margin-bottom:30px;color:var(--dark);font-size:2rem;}
        .auth-title i {color:var(--secondary);margin-right:10px;}
        .form-group {margin-bottom:20px;}
        .form-group label {display:block;margin-bottom:8px;font-weight:600;}
        .form-control {width:100%;padding:12px;border:1px solid #ddd;border-radius:4px;font-size:1rem;}
        .form-control:focus {border-color:var(--primary);}
        .btn {display:inline-block;width:100%;padding:12px;background:var(--primary);color:var(--white);border:none;border-radius:4px;font-size:1rem;font-weight:600;cursor:pointer;}
        .btn:hover {background:var(--primary-dark);}
        .error {color:var(--error);font-size:0.9rem;margin-bottom:20px;text-align:center;}
        .success {color:var(--primary);font-size:1rem;margin-bottom:20px;text-align:center;}
        .text-center {text-align:center;}
        .mt-3 {margin-top:15px;}
        .password-toggle {position:relative;}
        .password-toggle i {position:absolute;right:15px;top:42px;cursor:pointer;color:#777;}
        @media(max-width:576px){.auth-card{padding:30px 20px;}}
    </style>
</head>
<body>
<div class="auth-container">
    <div class="auth-card">
        <h1 class="auth-title"><i class="fas fa-sign-in-alt"></i> Login</h1>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" required>
            </div>

            <div class="form-group password-toggle">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" required>
                <i class="fas fa-eye" id="togglePassword"></i>
            </div>

            <button type="submit" class="btn">Login</button>
        </form>

        <div class="text-center mt-3">
            <p>Don't have an account? <a href="register.php" style="color: var(--primary); text-decoration: underline;">Register here</a></p>
            <p><a href="index.php" style="color: var(--primary); text-decoration: underline;">&larr; Back to Home</a></p>
        </div>
    </div>
</div>

<script>
    // Toggle password visibility
    const togglePassword = document.getElementById('togglePassword');
    const password = document.getElementById('password');
    togglePassword.addEventListener('click', function() {
        const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
        password.setAttribute('type', type);
        this.classList.toggle('fa-eye-slash');
    });
</script>
</body>
</html>
