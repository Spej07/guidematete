<?php
session_start();
require_once 'dbconnect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request.']);
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

$stmt = $mysqli->prepare("SELECT id, password, role FROM users WHERE username = ? AND status = 'Active'");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($user = $result->fetch_assoc()) {
    $userId = $user['id'];
    $role = $user['role'];
    $hashedPassword = $user['password'];

    if (!password_verify($password, $hashedPassword)) {
        echo json_encode(['success' => false, 'error' => 'Invalid password.']);
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['role'] = $role;

    $specificId = '';
    $profileImage = 'photos/default.jpg';
    $firstName = '';
    $lastName = '';

    if ($role === 'tourist') {
        $tStmt = $mysqli->prepare("SELECT tourist_id, first_name, last_name, profile_image FROM tourists WHERE user_id = ?");
        $tStmt->bind_param("i", $userId);
        $tStmt->execute();
        $tRes = $tStmt->get_result();
        if ($row = $tRes->fetch_assoc()) {
            $specificId = $row['tourist_id'];
            $firstName = trim((string)($row['first_name'] ?? ''));
            $lastName = trim((string)($row['last_name'] ?? ''));
            if (!empty($row['profile_image'])) $profileImage = $row['profile_image'];
        }
        $tStmt->close();
    } elseif ($role === 'guide') {
        $gStmt = $mysqli->prepare("SELECT guide_id, first_name, last_name, profile_image FROM tour_guides WHERE user_id = ?");
        $gStmt->bind_param("i", $userId);
        $gStmt->execute();
        $gRes = $gStmt->get_result();
        if ($row = $gRes->fetch_assoc()) {
            $specificId = $row['guide_id'];
            $firstName = trim((string)($row['first_name'] ?? ''));
            $lastName = trim((string)($row['last_name'] ?? ''));
            if (!empty($row['profile_image'])) $profileImage = $row['profile_image'];
        }
        $gStmt->close();
    } elseif ($role === 'admin') {
        $aStmt = $mysqli->prepare("SELECT admin_id, first_name, last_name, profile_image FROM admins WHERE user_id = ? LIMIT 1");
        $aStmt->bind_param("i", $userId);
        $aStmt->execute();
        $aRes = $aStmt->get_result();
        if ($row = $aRes->fetch_assoc()) {
            $specificId = $row['admin_id'];
            $firstName = trim((string)($row['first_name'] ?? ''));
            $lastName = trim((string)($row['last_name'] ?? ''));
            if (!empty($row['profile_image'])) $profileImage = $row['profile_image'];
        }
        $aStmt->close();
    }

    $fullName = trim($firstName . ' ' . $lastName);
    if ($fullName === '') $fullName = $username;
    $_SESSION['username'] = $fullName;

    $redirect = 'index.html';
    if ($role === 'admin') $redirect = 'adminDashboard.php';
    elseif ($role === 'guide') $redirect = 'tourGuideDashboardNew.php';

    $out = [
        'success' => true,
        'userId' => (string) $userId,
        'role' => $role,
        'firstName' => $firstName,
        'lastName' => $lastName,
        'fullName' => $fullName,
        'profileImage' => $profileImage,
        'redirect' => $redirect
    ];
    if ($role === 'guide') $out['guideId'] = $specificId;
    if ($role === 'tourist') $out['touristId'] = $specificId;

    echo json_encode($out);
} else {
    echo json_encode(['success' => false, 'error' => 'Account not found or inactive.']);
}
