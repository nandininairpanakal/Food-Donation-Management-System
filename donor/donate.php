<?php
session_start();
require_once "../db_connect.php"; 

// Check if donor is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$success_msg = $error_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $food_type = trim($_POST['food_type']);
    $quantity = trim($_POST['quantity']);
    $expiry_date = $_POST['expiry_date'];
    $pickup_address = trim($_POST['pickup_address']);

    if (!empty($food_type) && !empty($quantity) && !empty($expiry_date) && !empty($pickup_address)) {
        $stmt = $conn->prepare("INSERT INTO donations (user_id, food_type, quantity, expiry_date, pickup_address, status) 
                                VALUES (?, ?, ?, ?, ?, 'pending')");
        $stmt->bind_param("issss", $user_id, $food_type, $quantity, $expiry_date, $pickup_address);

        if ($stmt->execute()) {
            $success_msg = "✅ Donation added successfully! Thank you for your generosity.";
        } else {
            $error_msg = "❌ Error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_msg = "⚠️ Please fill in all fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Donate Food</title>
    <!-- Google Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #fff; /* White background for iframe content */
            color: #333;
            margin: 0;
            padding: 40px;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
        }

        h2 {
            color: #2E7D32;
            font-weight: 600;
            margin-bottom: 10px;
            text-align: center;
        }
        
        p.subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .form-card {
            background: #fff;
            padding: 0; /* Padding handled by body in simple iframe view */
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #444;
        }

        input[type="text"],
        input[type="date"],
        textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            box-sizing: border-box; /* Ensures padding doesn't affect width */
            transition: border 0.3s ease;
        }

        input[type="text"]:focus,
        input[type="date"]:focus,
        textarea:focus {
            border-color: #2E7D32;
            outline: none;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        .btn-submit {
            width: 100%;
            padding: 14px;
            background-color: #2E7D32;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            margin-top: 10px;
        }

        .btn-submit:hover {
            background-color: #1B5E20;
            transform: translateY(-1px);
        }

        .alert {
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 8px;
            text-align: center;
            font-size: 14px;
        }
        .alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>

    <div class="container">
        <div class="form-card">
            <h2><i class="fas fa-hand-holding-heart"></i> Donate Food</h2>
            <p class="subtitle">Fill in the details below so a volunteer can pick up your donation.</p>

            <?php if ($success_msg): ?>
                <div class="alert alert-success"><?= $success_msg ?></div>
            <?php endif; ?>

            <?php if ($error_msg): ?>
                <div class="alert alert-error"><?= $error_msg ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label><i class="fas fa-utensils"></i> Food Type (e.g., Rice, Meals)</label>
                    <input type="text" name="food_type" placeholder="What are you donating?" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-weight-hanging"></i> Quantity</label>
                    <input type="text" name="quantity" placeholder="e.g., 5 kg, 10 packets" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i> Expiry Date</label>
                    <input type="date" name="expiry_date" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Pickup Address</label>
                    <textarea name="pickup_address" placeholder="Enter full address for pickup..." required></textarea>
                </div>

                <button type="submit" class="btn-submit">Confirm Donation</button>
            </form>
        </div>
    </div>

</body>
</html>