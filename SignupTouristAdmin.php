<?php
require_once 'dbconnect.php'; 

/**
 * Helper function to handle errors and rollback transactions
 */
function handleError($mysqli, $message) {
    if ($mysqli && $mysqli->connect_errno === 0) {
        // Rollback any changes if a transaction was started
        $mysqli->rollback();
    }
    // Alert the user and send them back to the form
    die("<script>alert('" . addslashes($message) . "'); window.history.back();</script>");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Collect and sanitize inputs
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $contact    = trim($_POST['contact'] ?? '');
    $username   = trim($_POST['username'] ?? '');
    $password   = $_POST['password'] ?? '';
    $role       = $_POST['role'] ?? 'tourist'; 

    // 2. Security: Block any manual 'admin' registration attempts via this script
    if ($role === 'admin') {
        handleError($mysqli, "Unauthorized registration role.");
    }

    // 3. Validation: Ensure required fields are not empty
    if (empty($username) || empty($password) || empty($email)) {
        handleError($mysqli, "Please fill in all required fields.");
    }

    // 4. Check if username exists (Prevention of duplicate accounts)
    $checkUser = $mysqli->prepare("SELECT username FROM users WHERE username = ?");
    $checkUser->bind_param("s", $username);
    $checkUser->execute();
    if ($checkUser->get_result()->num_rows > 0) {
        handleError($mysqli, "Username is already taken.");
    }

    // Hash password for security
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Start Transaction to ensure data is saved in both tables or none at all
    $mysqli->begin_transaction();

    try {
        // 5. Insert into main 'users' table
        $stmt1 = $mysqli->prepare("INSERT INTO users (username, password, role, status) VALUES (?, ?, ?, 'Active')");
        $stmt1->bind_param('sss', $username, $hashed_password, $role);
        $stmt1->execute();
        
        // Retrieve the generated user_id for the profile tables
        $user_id = $mysqli->insert_id;

        // 6. Role-based insertion into specific profile tables
        if ($role === 'guide') {
            // Insert into tour_guides (include status if column exists so admin can add guide to landing page)
            $hasStatus = $mysqli->query("SHOW COLUMNS FROM tour_guides LIKE 'status'");
            $hasStatus = $hasStatus && $hasStatus->num_rows > 0;
            if ($hasStatus) {
                $status = 'Pending';
                $stmt2 = $mysqli->prepare("INSERT INTO tour_guides (user_id, first_name, last_name, email, phone_number, status) VALUES (?, ?, ?, ?, ?, ?)");
                if ($stmt2) {
                    $stmt2->bind_param('isssss', $user_id, $first_name, $last_name, $email, $contact, $status);
                }
            }
            if (!isset($stmt2) || !$stmt2) {
                $stmt2 = $mysqli->prepare("INSERT INTO tour_guides (user_id, first_name, last_name, email, phone_number) VALUES (?, ?, ?, ?, ?)");
                if ($stmt2) {
                    $stmt2->bind_param('issss', $user_id, $first_name, $last_name, $email, $contact);
                }
            }
        } else {
            // Default: Insert into tourists table
            $stmt2 = $mysqli->prepare("INSERT INTO tourists (user_id, first_name, last_name, email, phone_number) VALUES (?, ?, ?, ?, ?)");
            if ($stmt2) {
                $stmt2->bind_param('issss', $user_id, $first_name, $last_name, $email, $contact);
            }
        }

        if (!$stmt2) {
            handleError($mysqli, "Database error. If you added the guide approval feature, run migrate_guide_status.php once.");
        }
        $stmt2->execute();
        
        // 7. Everything worked, save changes to database permanently
        $mysqli->commit();

        // 8. Redirect to the next step: Profile Picture Selection
        echo "<script>
                alert('Registration successful! Let\'s set up your profile picture.');
                window.location.href = 'select_profile_pic.php?user_id=$user_id&role=$role';
              </script>";

    } catch (Exception $e) {
        // If anything fails during the process, undo everything
        $mysqli->rollback();
        handleError($mysqli, "Error during registration: " . $e->getMessage());
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: SignupTouristAdmin.html');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GuideMate | Explore the World</title>
    <script src="https://kit.fontawesome.com/ed5caa5a8f.js" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="SignupTouristAdmin.css">
</head>
<body>

    <div class="signup-wrapper">
        <div class="main-card">
            
            <div class="image-panel">
                <div class="overlay"></div>
                <div class="panel-content">
                    <div class="brand-logo">
                        <i class="fa-solid fa-earth-americas"></i>
                        <span>GuideMate</span>
                    </div>
                    <div class="hero-text">
                        <h1>Your next adventure starts here.</h1>
                        <p>Join 50,000+ travelers discovering hidden gems across the globe.</p>
                    </div>
                </div>
            </div>

            <div class="form-panel">
                <div class="form-header">
                    <h2>Create Account</h2>
                    <p>Enter your details to become a GuideMate explorer.</p>
                </div>

                <div class="role-selector" aria-label="Choose account type">
                    <button type="button" class="role-btn active" data-role="tourist" id="btn-tourist" aria-pressed="true">
                        <span class="role-icon" aria-hidden="true">
                            <i class="fa-regular fa-compass"></i>
                        </span>
                        <span class="role-label">Tourist</span>
                    </button>
                    <button type="button" class="role-btn" data-role="guide" id="btn-guide" aria-pressed="false">
                        <span class="role-icon" aria-hidden="true">
                            <i class="fa-regular fa-map"></i>
                        </span>
                        <span class="role-label">Tour Guide</span>
                    </button>
                </div>

                <form id="signup-form" action="SignupTouristAdmin.php" method="POST">
                    <input type="hidden" name="role" id="user-role" value="tourist">
                    
                    <div class="form-grid">
                        <div class="input-box">
                            <label for="first_name"><i class="fa-regular fa-user"></i> First Name</label>
                            <input type="text" name="first_name" id="first_name" placeholder="" required>
                        </div>

                        <div class="input-box">
                            <label for="last_name">Last Name</label>
                            <input type="text" name="last_name" id="last_name" placeholder="" required>
                        </div>

                        <div class="input-box full-width">
                            <label for="email"><i class="fa-regular fa-envelope"></i> Email Address</label>
                            <input type="email" name="email" id="email" placeholder="" required>
                        </div>

                        <div class="input-box">
                            <label for="contact"><i class="fa-solid fa-phone"></i> Contact</label>
                            <input type="text" name="contact" id="contact" placeholder="+63" required>
                        </div>

                        <div class="input-box">
                            <label for="username"><i class="fa-regular fa-id-badge"></i> Username</label>
                            <input type="text" name="username" id="username" placeholder="" required>
                        </div>

                        <div class="input-box">
                            <label for="password"><i class="fa-solid fa-lock"></i> Password</label>
                            <input type="password" name="password" id="password" placeholder="" required>
                        </div>

                        <div class="input-box">
                            <label for="confirm_password">Confirm Password</label>
                            <input type="password" name="confirm_password" id="confirm_password" placeholder="" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="primary-btn">Begin Adventure</button>
                    
                    <p class="switch-link">
                        Already have an account? <a href="signinTouristAdmin.php">Sign in here</a>
                    </p>
                </form>
            </div>
        </div>
    </div>

    <script src="SignupTouristAdmin.js"></script>
</body>
</html>