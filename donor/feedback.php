<?php
session_start();
require_once '../db_connect.php';

// 1. Check if user is logged in as Donor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$msg_success = "";
$msg_error = "";

// 2. Fetch Volunteers the donor has interacted with (for specific feedback)
$volunteers = [];
$sql_vols = "SELECT DISTINCT v.full_name 
             FROM volunteers v
             JOIN assigned_volunteers av ON v.volunteer_id = av.volunteer_id
             JOIN donations d ON av.donation_id = d.donation_id
             WHERE d.user_id = ?";
$stmt_v = $conn->prepare($sql_vols);
if ($stmt_v) {
    $stmt_v->bind_param("i", $user_id);
    $stmt_v->execute();
    $res_v = $stmt_v->get_result();
    while ($row = $res_v->fetch_assoc()) {
        $volunteers[] = $row['full_name'];
    }
    $stmt_v->close();
}

// 3. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $subject = trim($_POST['subject'] ?? '');
    $raw_message = trim($_POST['message']);
    
    // Combine subject (Volunteer Name) and message if specific volunteer selected
    $final_message = $raw_message;
    if (!empty($subject) && $subject !== 'General') {
        $final_message = "[Ref: " . $subject . "] - " . $raw_message;
    }

    if (!empty($final_message)) {
        $sql = "INSERT INTO feedback (user_id, message) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("is", $user_id, $final_message);
            if ($stmt->execute()) {
                $msg_success = "Thank you! Your feedback has been submitted.";
            } else {
                $msg_error = "Error submitting feedback.";
            }
            $stmt->close();
        } else {
            $msg_error = "Database error: " . $conn->error;
        }
    } else {
        $msg_error = "Message cannot be empty.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Donor Feedback</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: #f4f6f9; /* Matches dashboard iframe background */
            margin: 0;
            padding: 30px;
        }

        .feedback-card {
            background: #ffffff;
            max-width: 700px;
            margin: 0 auto;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        .feedback-card h2 {
            color: #2E7D32;
            margin-top: 0;
            margin-bottom: 10px;
            font-size: 24px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 15px;
        }
        
        .subtitle {
            color: #666;
            font-size: 14px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #444;
        }

        select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
            font-family: inherit;
            box-sizing: border-box;
            transition: border-color 0.3s;
            background-color: #fafafa;
        }

        select:focus, textarea:focus {
            border-color: #2E7D32;
            outline: none;
            background-color: #fff;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }

        .btn-submit {
            background-color: #2E7D32;
            color: white;
            padding: 14px 20px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: background-color 0.3s;
        }

        .btn-submit:hover {
            background-color: #1B5E20;
        }

        /* Message Alerts */
        .msg {
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 8px;
            text-align: center;
            font-weight: 500;
        }
        .msg-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .msg-error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

        .icon-header { margin-right: 10px; }
    </style>
</head>
<body>

    <div class="feedback-card">
        <h2><i class="fas fa-comments icon-header"></i> Service Feedback</h2>
        <p class="subtitle">We value your input! Let us know about your experience with our volunteers or the donation process.</p>

        <?php if($msg_success): ?>
            <div class="msg msg-success"><?= htmlspecialchars($msg_success) ?></div>
        <?php endif; ?>
        
        <?php if($msg_error): ?>
            <div class="msg msg-error"><?= htmlspecialchars($msg_error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="subject">Regarding (Optional):</label>
                <select name="subject" id="subject">
                    <option value="General">General Service</option>
                    <?php if (!empty($volunteers)): ?>
                        <optgroup label="Specific Volunteer">
                            <?php foreach ($volunteers as $vol_name): ?>
                                <option value="Volunteer: <?= htmlspecialchars($vol_name) ?>">Volunteer: <?= htmlspecialchars($vol_name) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endif; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="message">Your Comments:</label>
                <textarea name="message" id="message" rows="6" placeholder="How was the pickup service? Is there anything we can improve?" required></textarea>
            </div>

            <button type="submit" class="btn-submit">Submit Feedback</button>
        </form>
    </div>

</body>
</html>