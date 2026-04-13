<?php
session_start();
// require_once 'db_connect.php'; // Uncomment this in your actual file

// Database connection
require_once 'db_connect.php';

// Initialize variables
$errors = [];
$username = $email = $role = $address = $city = $state = $pincode = '';

// Process registration form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect and trim all inputs
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? '';
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $pincode = trim($_POST['pincode'] ?? '');

    // Validation
    if (empty($username)) { $errors['username'] = 'Username is required'; }
    elseif (strlen($username) < 4) { $errors['username'] = 'Username must be at least 4 characters'; }

    if (empty($email)) { $errors['email'] = 'Email is required'; }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors['email'] = 'Invalid email format'; }

    if (empty($password)) { $errors['password'] = 'Password is required'; }
    elseif (strlen($password) < 6) { $errors['password'] = 'Password must be at least 6 characters'; }

    if ($password !== $confirm_password) { $errors['confirm_password'] = 'Passwords do not match'; }

    if (empty($role)) { $errors['role'] = 'Please select a role'; }

    if (empty($address) || empty($city) || empty($state) || empty($pincode)) {
        $errors['address'] = 'Please fill all address fields';
    }

    // Check if username or email already exists
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors['general'] = 'Username or email already exists';
        }
        $stmt->close();
    }

    // Register user if no errors
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert into main users table
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $username, $email, $hashed_password, $role);

        if ($stmt->execute()) {
            $user_id = $stmt->insert_id;
            $stmt->close();

            // Create user profile
            $stmt2 = $conn->prepare("INSERT INTO user_profiles (user_id, full_name, address, city, state, pincode) VALUES (?, ?, ?, ?, ?, ?)");
            $full_name = $username;
            $stmt2->bind_param("isssss", $user_id, $full_name, $address, $city, $state, $pincode);
            $stmt2->execute();
            $stmt2->close();

            // Create role-specific entries
            switch ($role) {
                case 'ngo':
                    $stmt3 = $conn->prepare("INSERT INTO ngos (user_id, organization_name, is_verified, city, state) VALUES (?, ?, 0, ?, ?)");
                    $org_name = $username;
                    $stmt3->bind_param("isss", $user_id, $org_name, $city, $state);
                    $stmt3->execute(); $stmt3->close();
                    $_SESSION['success'] = 'Registration successful! NGO pending admin approval.';
                    break;
                case 'volunteer':
                    $stmt4 = $conn->prepare("INSERT INTO volunteers (user_id, full_name, city, state, availability) VALUES (?, ?, ?, ?, 'Available')");
                    $stmt4->bind_param("isss", $user_id, $username, $city, $state);
                    $stmt4->execute(); $stmt4->close();
                    $_SESSION['success'] = 'Registration successful! You can now login.';
                    break;
                case 'donor':
                default:
                    $_SESSION['success'] = 'Registration successful! Please login.';
                    break;
            }
            header('Location: login.php');
            exit();
        } else {
            $errors['general'] = 'Registration failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register | FoodShare</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    :root {
        --primary: #4CAF50;
        --primary-dark: #388E3C;
        --primary-light: #E8F5E9;
        --secondary: #FFC107;
        --light: #F1F8E9;
        --dark: #2E7D32;
        --white: #FFFFFF;
        --gray: #F5F5F5;
        --text: #333333;
        --error: #F44336;
        --border: #e0e0e0;
    }
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    body { background-color: var(--gray); color: var(--text); }
    .auth-container { display:flex; align-items:center; justify-content:center; min-height:100vh; padding: 20px; }
    .auth-card {
        background:var(--white); border-radius:12px; box-shadow:0 5px 25px rgba(0,0,0,0.1);
        width:100%; max-width:550px; padding:40px;
    }
    .auth-title { text-align:center; margin-bottom:20px; color:var(--dark); font-size:2rem; }
    .form-group { margin-bottom:20px; }
    label { display:block; margin-bottom:8px; font-weight:600; color: var(--text); }
    .form-control { 
        width:100%; padding:12px; border:1px solid var(--border); border-radius:8px; 
        font-size: 1rem; transition: 0.3s;
    }
    .form-control:focus { border-color: var(--primary); outline: none; box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.2); }
    
    .btn { 
        width:100%; padding:14px; background:var(--primary); color:var(--white); 
        border:none; border-radius:8px; cursor:pointer; font-weight:600; font-size: 1.1rem;
        transition: background 0.3s;
    }
    .btn:hover { background:var(--primary-dark); }
    .error { color:var(--error); font-size:0.85rem; margin-top:5px; }
    .success { color:var(--primary-dark); text-align:center; margin-bottom:10px; background: var(--primary-light); padding: 10px; border-radius: 6px;}

    /* --- New Role Selection Styles --- */
    .role-selection-title { text-align: center; margin-bottom: 15px; font-size: 1.1rem; color: #666; }
    
    .role-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr); /* 3 equal columns */
        gap: 15px;
    }

    /* Hide the actual radio button circle */
    .role-input { display: none; }

    /* The visual card */
    .role-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 15px 10px;
        border: 2px solid var(--border);
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.3s ease;
        background: #fff;
        text-align: center;
    }

    .role-card i {
        font-size: 24px;
        margin-bottom: 8px;
        color: #999;
        transition: color 0.3s ease;
    }

    .role-card span {
        font-weight: 600;
        font-size: 0.9rem;
        color: #666;
    }

    /* Hover State */
    .role-card:hover {
        border-color: var(--primary-dark);
        background: #fafafa;
    }

    /* Checked State (When User Selects) */
    .role-input:checked + .role-card {
        border-color: var(--primary);
        background-color: var(--primary-light);
        box-shadow: 0 4px 10px rgba(76, 175, 80, 0.2);
    }

    .role-input:checked + .role-card i { color: var(--primary-dark); }
    .role-input:checked + .role-card span { color: var(--primary-dark); }

    /* Mobile Responsive */
    @media (max-width: 500px) {
        .role-grid { grid-template-columns: 1fr; } /* Stack vertically on small screens */
        .role-card { flex-direction: row; gap: 15px; justify-content: flex-start; padding: 15px; }
        .role-card i { margin-bottom: 0; }
    }
</style>
</head>
<body>
<div class="auth-container">
    <div class="auth-card">
        <h1 class="auth-title"><i class="fas fa-user-plus"></i> Register</h1>

        <?php if (!empty($errors['general'])): ?>
            <div class="error"><?= $errors['general']; ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['success'])): ?>
            <div class="success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            
            <div class="form-group">
                <div class="role-selection-title">I want to join as a:</div>
                <div class="role-grid">
                    <div>
                        <input type="radio" id="role_donor" name="role" value="donor" class="role-input" <?= ($role === 'donor') ? 'checked' : ''; ?>>
                        <label for="role_donor" class="role-card">
                            <i class="fas fa-hand-holding-heart"></i>
                            <span>Donor</span>
                        </label>
                    </div>

                    <div>
                        <input type="radio" id="role_ngo" name="role" value="ngo" class="role-input" <?= ($role === 'ngo') ? 'checked' : ''; ?>>
                        <label for="role_ngo" class="role-card">
                            <i class="fas fa-building"></i>
                            <span>NGO</span>
                        </label>
                    </div>

                    <div>
                        <input type="radio" id="role_volunteer" name="role" value="volunteer" class="role-input" <?= ($role === 'volunteer') ? 'checked' : ''; ?>>
                        <label for="role_volunteer" class="role-card">
                            <i class="fas fa-bicycle"></i>
                            <span>Volunteer</span>
                        </label>
                    </div>
                </div>
                <?php if (isset($errors['role'])): ?>
                    <div class="error" style="text-align:center; margin-top:5px;"><?= $errors['role']; ?></div>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="form-control" required value="<?= htmlspecialchars($username); ?>" placeholder="Choose a username">
                <?php if (isset($errors['username'])): ?> <div class="error"><?= $errors['username']; ?></div> <?php endif; ?>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($email); ?>" placeholder="Enter your email">
                <?php if (isset($errors['email'])): ?> <div class="error"><?= $errors['email']; ?></div> <?php endif; ?>
            </div>

            <div class="form-group">
                <label>Address</label>
                <input type="text" name="address" class="form-control" required value="<?= htmlspecialchars($address); ?>" placeholder="Street address">
                <?php if (isset($errors['address'])): ?> <div class="error"><?= $errors['address']; ?></div> <?php endif; ?>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px;">
                <div class="form-group">
                    <label>City</label>
                    <input type="text" name="city" class="form-control" required value="<?= htmlspecialchars($city); ?>">
                </div>
                <div class="form-group">
                    <label>State</label>
                    <input type="text" name="state" class="form-control" required value="<?= htmlspecialchars($state); ?>">
                </div>
                <div class="form-group">
                    <label>Pincode</label>
                    <input type="text" name="pincode" class="form-control" required value="<?= htmlspecialchars($pincode); ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required placeholder="Min 6 characters">
                <?php if (isset($errors['password'])): ?> <div class="error"><?= $errors['password']; ?></div> <?php endif; ?>
            </div>

            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" required placeholder="Re-enter password">
                <?php if (isset($errors['confirm_password'])): ?> <div class="error"><?= $errors['confirm_password']; ?></div> <?php endif; ?>
            </div>

            <button type="submit" class="btn">Create Account</button>
        </form>

        <div style="text-align:center;margin-top:20px; font-size: 0.9rem;">
            <p>Already have an account? <a href="login.php" style="color:var(--primary); font-weight:600; text-decoration:none;">Login here</a></p>
            <a href="index.php" style="color:#666; text-decoration:none; display:block; margin-top:10px;">&larr; Back to Home</a>
        </div>
    </div>
</div>
</body>
</html>