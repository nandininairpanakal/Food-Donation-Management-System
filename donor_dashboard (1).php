<?php
// Database configuration and authentication
require_once 'db_connect.php';

// Check if user is logged in as donor
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SESSION['role'] != 'donor') {
    header('Location: unauthorized.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = basename($_SERVER['PHP_SELF']);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['new_donation'])) {
        // Process new donation form
        $food_type = $conn->real_escape_string($_POST['food_type']);
        $quantity = $conn->real_escape_string($_POST['quantity']);
        $expiry_date = $conn->real_escape_string($_POST['expiry_date']);
        $pickup_address = $conn->real_escape_string($_POST['pickup_address']);
        
        $sql = "INSERT INTO donations (user_id, food_type, quantity, expiry_date, pickup_address, status) 
                VALUES ('$user_id', '$food_type', '$quantity', '$expiry_date', '$pickup_address', 'pending')";
        
        if ($conn->query($sql) === TRUE) {
            header('Location: donor_dashboard.php?success=donation_added');
            exit();
        } else {
            $error = "Error: " . $sql . "<br>" . $conn->error;
        }
    }
}

// Get donor stats
$sql = "SELECT 
    COUNT(*) as total_donations,
    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
    FROM donations WHERE user_id = '$user_id'";
$result = $conn->query($sql);
$stats = $result->fetch_assoc();

// Get recent donations
$sql = "SELECT * FROM donations WHERE user_id = '$user_id' ORDER BY created_at DESC LIMIT 3";
$result = $conn->query($sql);
$recentDonations = [];
while ($row = $result->fetch_assoc()) {
    $recentDonations[] = $row;
}

// Get all donations for donations page
$sql = "SELECT d.*, COUNT(r.request_id) as request_count 
       FROM donations d 
       LEFT JOIN donation_requests r ON d.donation_id = r.donation_id
       WHERE d.user_id = '$user_id'
       GROUP BY d.donation_id
       ORDER BY d.created_at DESC";
$result = $conn->query($sql);
$allDonations = [];
while ($row = $result->fetch_assoc()) {
    $allDonations[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donor Dashboard | FoodShare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            color: #333;
            margin: 0;
            padding: 0;
        }
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 250px;
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            color: white;
            padding: 20px 0;
        }
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        .sidebar-nav ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar-nav li a {
            display: block;
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
        }
        .sidebar-nav li a:hover, .sidebar-nav li a.active {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left: 3px solid #4CAF50;
        }
        .sidebar-nav li a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        .main-content {
            flex: 1;
            padding: 30px;
            background-color: #f5f7fa;
        }
        .dashboard-widgets {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .widget {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        .widget:hover {
            transform: translateY(-5px);
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            text-align: center;
        }
        .stat-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 6px;
        }
        .stat-number {
            display: block;
            font-size: 24px;
            font-weight: bold;
            color: #4b6cb7;
        }
        .stat-label {
            font-size: 12px;
            color: #6c757d;
            text-transform: uppercase;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        .status-badge.pending {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-badge.accepted {
            background-color: #cce5ff;
            color: #004085;
        }
        .status-badge.picked_up {
            background-color: #d4edda;
            color: #155724;
        }
        .status-badge.delivered {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        .impact-meter {
            text-align: center;
        }
        .meter-graphic {
            height: 20px;
            background: #e9ecef;
            border-radius: 10px;
            margin: 15px 0;
            overflow: hidden;
        }
        .meter-fill {
            height: 100%;
            background: linear-gradient(90deg, #4b6cb7, #4CAF50);
            width: <?= min(100, $stats['delivered'] * 20) ?>%;
            transition: width 1s ease-in-out;
        }
        .donation-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .dashboard-header {
            margin-bottom: 30px;
        }
        .quick-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        @media (max-width: 768px) {
            .dashboard-container {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
            }
            .dashboard-widgets {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h3>FoodShare</h3>
                <p>Donor Dashboard</p>
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="donor_dashboard.php" class="<?= $current_page == 'donor_dashboard.php' ? 'active' : '' ?>"><i class="fas fa-home"></i> Dashboard</a></li>
                    <li><a href="?view=donations" class="<?= isset($_GET['view']) && $_GET['view'] == 'donations' ? 'active' : '' ?>"><i class="fas fa-donate"></i> My Donations</a></li>
                    <li><a href="?view=new_donation" class="<?= isset($_GET['view']) && $_GET['view'] == 'new_donation' ? 'active' : '' ?>"><i class="fas fa-plus"></i> New Donation</a></li>
                    <li><a href="?view=profile"><i class="fas fa-user"></i> My Profile</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </nav>
        </aside>
        <main class="main-content">
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php 
                    switch($_GET['success']) {
                        case 'donation_added':
                            echo "Your donation has been submitted successfully!";
                            break;
                        default:
                            echo "Action completed successfully!";
                    }
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (!isset($_GET['view']) || $_GET['view'] == 'dashboard'): ?>
                <!-- Dashboard Home -->
                <div class="dashboard-header">
                    <h1>Welcome Back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
                    <p>Track your food donations and make a difference in your community.</p>
                </div>

                <div class="dashboard-widgets">
                    <!-- Donation Stats Widget -->
                    <div class="widget card">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-chart-pie"></i> Donation Stats</h5>
                            <div class="stats-grid">
                                <div class="stat-item">
                                    <span class="stat-number"><?= $stats['total_donations'] ?></span>
                                    <span class="stat-label">Total Donations</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?= $stats['delivered'] ?></span>
                                    <span class="stat-label">Delivered</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?= $stats['pending'] ?></span>
                                    <span class="stat-label">Pending</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Donations Widget -->
                    <div class="widget card">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-history"></i> Recent Donations</h5>
                            <div class="recent-donations">
                                <?php if (empty($recentDonations)): ?>
                                    <p>No recent donations found.</p>
                                <?php else: ?>
                                    <?php foreach ($recentDonations as $donation): ?>
                                        <div class="donation-item">
                                            <span class="food-type"><?= htmlspecialchars($donation['food_type']) ?></span>
                                            <span class="quantity"><?= htmlspecialchars($donation['quantity']) ?></span>
                                            <span class="status-badge <?= htmlspecialchars($donation['status']) ?>">
                                                <?= ucfirst(htmlspecialchars($donation['status'])) ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <a href="?view=donations" class="btn btn-sm btn-outline-primary mt-2">View All Donations</a>
                        </div>
                    </div>

                    <!-- Quick Actions Widget -->
                    <div class="widget card">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-bolt"></i> Quick Actions</h5>
                            <div class="quick-actions">
                                <a href="?view=new_donation" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> New Donation
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Impact Meter Widget -->
                    <div class="widget card">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-heart"></i> Your Impact</h5>
                            <div class="impact-meter">
                                <div class="meter-graphic">
                                    <div class="meter-fill"></div>
                                </div>
                                <p>Your donations have helped feed approximately <?= $stats['delivered'] * 10 ?> people!</p>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif ($_GET['view'] == 'donations'): ?>
                <!-- Donations List -->
                <div class="dashboard-header">
                    <h1>My Donations</h1>
                    <div class="header-actions">
                        <a href="?view=new_donation" class="btn btn-primary">
                            <i class="fas fa-plus"></i> New Donation
                        </a>
                    </div>
                </div>

                <div class="donations-table">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Food Type</th>
                                <th>Quantity</th>
                                <th>Status</th>
                                <th>Requests</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allDonations as $donation): ?>
                            <tr>
                                <td><?= htmlspecialchars($donation['food_type']) ?></td>
                                <td><?= htmlspecialchars($donation['quantity']) ?></td>
                                <td>
                                    <span class="status-badge <?= htmlspecialchars($donation['status']) ?>">
                                        <?= ucfirst(htmlspecialchars($donation['status'])) ?>
                                    </span>
                                </td>
                                <td><?= $donation['request_count'] ?></td>
                                <td><?= date('M d, Y', strtotime($donation['created_at'])) ?></td>
                                <td>
                                    <a href="?view=donation_details&id=<?= $donation['donation_id'] ?>" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($_GET['view'] == 'new_donation'): ?>
                <!-- New Donation Form -->
                <div class="dashboard-header">
                    <h1>New Food Donation</h1>
                    <p>Fill out the form to schedule a food donation pickup</p>
                </div>

                <div class="card">
                    <div class="card-body">
                        <form method="POST" action="donor_dashboard.php">
                            <input type="hidden" name="new_donation" value="1">
                            <div class="mb-3">
                                <label for="food_type" class="form-label">Food Type</label>
                                <input type="text" class="form-control" id="food_type" name="food_type" required>
                            </div>
                            <div class="mb-3">
                                <label for="quantity" class="form-label">Quantity</label>
                                <input type="text" class="form-control" id="quantity" name="quantity" required>
                            </div>
                            <div class="mb-3">
                                <label for="expiry_date" class="form-label">Expiry Date</label>
                                <input type="date" class="form-control" id="expiry_date" name="expiry_date">
                            </div>
                            <div class="mb-3">
                                <label for="pickup_address" class="form-label">Pickup Address</label>
                                <textarea class="form-control" id="pickup_address" name="pickup_address" rows="3" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Submit Donation</button>
                        </form>
                    </div>
                </div>

            <?php elseif ($_GET['view'] == 'donation_details' && isset($_GET['id'])): ?>
                <!-- Donation Details -->
                <?php
                $donation_id = $conn->real_escape_string($_GET['id']);
                $sql = "SELECT * FROM donations WHERE donation_id = '$donation_id' AND user_id = '$user_id'";
                $result = $conn->query($sql);
                $donation = $result->fetch_assoc();
                
                if (!$donation) {
                    echo '<div class="alert alert-danger">Donation not found or you don\'t have permission to view it.</div>';
                } else {
                    // Get tracking info
                    $sql = "SELECT * FROM donation_tracking WHERE donation_id = '$donation_id' ORDER BY updated_at DESC";
                    $result = $conn->query($sql);
                    $tracking = [];
                    while ($row = $result->fetch_assoc()) {
                        $tracking[] = $row;
                    }
                    
                    // Get assigned volunteer
                    $sql = "SELECT v.*, u.username 
                            FROM assigned_volunteers av
                            JOIN volunteers v ON av.volunteer_id = v.volunteer_id
                            JOIN users u ON v.user_id = u.user_id
                            WHERE av.donation_id = '$donation_id'";
                    $result = $conn->query($sql);
                    $volunteer = $result->fetch_assoc();
                    ?>
                    <div class="dashboard-header">
                        <h1>Donation Details</h1>
                        <p>Tracking information for your donation</p>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="card mb-4">
                                <div class="card-body">
                                    <h5 class="card-title">Donation Information</h5>
                                    <ul class="list-group list-group-flush">
                                        <li class="list-group-item">
                                            <strong>Food Type:</strong> <?= htmlspecialchars($donation['food_type']) ?>
                                        </li>
                                        <li class="list-group-item">
                                            <strong>Quantity:</strong> <?= htmlspecialchars($donation['quantity']) ?>
                                        </li>
                                        <li class="list-group-item">
                                            <strong>Expiry Date:</strong> <?= $donation['expiry_date'] ? date('M d, Y', strtotime($donation['expiry_date'])) : 'N/A' ?>
                                        </li>
                                        <li class="list-group-item">
                                            <strong>Pickup Address:</strong> <?= nl2br(htmlspecialchars($donation['pickup_address'])) ?>
                                        </li>
                                        <li class="list-group-item">
                                            <strong>Status:</strong> 
                                            <span class="status-badge <?= htmlspecialchars($donation['status']) ?>">
                                                <?= ucfirst(htmlspecialchars($donation['status'])) ?>
                                            </span>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card mb-4">
                                <div class="card-body">
                                    <h5 class="card-title">Volunteer Information</h5>
                                    <?php if ($volunteer): ?>
                                        <p><strong>Name:</strong> <?= htmlspecialchars($volunteer['username']) ?></p>
                                        <p><strong>Availability:</strong> <?= htmlspecialchars($volunteer['availability']) ?></p>
                                        <p><strong>Skills:</strong> <?= htmlspecialchars($volunteer['skills']) ?></p>
                                    <?php else: ?>
                                        <p>No volunteer assigned yet.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Tracking History</h5>
                            <div class="timeline">
                                <?php if (empty($tracking)): ?>
                                    <p>No tracking information available yet.</p>
                                <?php else: ?>
                                    <?php foreach ($tracking as $track): ?>
                                        <div class="timeline-item">
                                            <div class="timeline-content">
                                                <strong><?= ucfirst(htmlspecialchars($track['current_status'])) ?></strong>
                                                <small class="text-muted"><?= date('M d, Y h:i A', strtotime($track['updated_at'])) ?></small>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>

<?php elseif ($_GET['view'] == 'profile'): ?>
    <?php
    // Fetch user profile data
    $sql = "SELECT email, location FROM users WHERE user_id = '$user_id'";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $profile = $result->fetch_assoc();
    } else {
        $profile = ['email' => 'Not set', 'location' => 'Not set'];
    }
    ?>
    
    <!-- Profile Page -->
    <div class="dashboard-header">
        <h1>My Profile</h1>
        <p>Manage your account information</p>
    </div>


   
    <div class="card">
        <div class="card-body">
            <h5 class="card-title">Account Information</h5>
            <form>
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="username" 
                           value="<?= htmlspecialchars($_SESSION['username']) ?>" disabled>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" 
                           value="<?= isset($profile['email']) ? htmlspecialchars($profile['email']) : 'Not set' ?>">
                </div>
                <div class="mb-3">
                    <label for="location" class="form-label">Location</label>
                    <input type="text" class="form-control" id="location" 
                           value="<?= isset($profile['location']) ? htmlspecialchars($profile['location']) : 'Not set' ?>">
                </div>
                <button type="submit" class="btn btn-primary">Update Profile</button>
            </form>
        </div>
    </div>
<?php endif; ?>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
    <script>
        // Simple animation for the impact meter
        document.addEventListener('DOMContentLoaded', function() {
            const meterFill = document.querySelector('.meter-fill');
            if (meterFill) {
                // Trigger the width animation
                setTimeout(() => {
                    meterFill.style.width = meterFill.style.width;
                }, 100);
            }
            
            // Initialize Bootstrap tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>
</body>
</html>
<?php
// Close the database connection
$conn->close();
?>