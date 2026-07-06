<?php
// ============================================================
// api/inquiries.php — Inquiries API
// ============================================================
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];

// =================== GET (owner's inquiries) ===================
if ($method === 'GET') {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Not authenticated']);
        exit;
    }
    $owner_id = (int)$_SESSION['user_id'];
    $sql = "SELECT i.*, p.title AS property_title, p.locality, p.city
            FROM inquiries i
            JOIN properties p ON i.property_id = p.id
            WHERE p.owner_id = ?
            ORDER BY i.created_at DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $owner_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $inquiries = [];
    while ($row = mysqli_fetch_assoc($res)) $inquiries[] = $row;
    echo json_encode(['success' => true, 'data' => $inquiries]);
    exit;
}

// =================== POST (submit inquiry) ===================
if ($method === 'POST') {
    $property_id = (int)($input['property_id'] ?? 0);
    $user_name   = trim($input['name'] ?? '');
    $user_email  = trim($input['email'] ?? '');
    $user_phone  = trim($input['phone'] ?? '');
    $message     = trim($input['message'] ?? '');

    if (!$property_id || empty($user_name) || empty($message)) {
        echo json_encode(['success' => false, 'error' => 'Name, message, and property are required']);
        exit;
    }

    $stmt = mysqli_prepare($conn,
        "INSERT INTO inquiries (property_id, user_name, user_email, user_phone, message) VALUES (?,?,?,?,?)"
    );
    mysqli_stmt_bind_param($stmt, 'issss', $property_id, $user_name, $user_email, $user_phone, $message);

    if (mysqli_stmt_execute($stmt)) {
        // Increment count
        mysqli_query($conn, "UPDATE properties SET inquiries_count = inquiries_count + 1 WHERE id = $property_id");
        echo json_encode(['success' => true, 'message' => 'Your inquiry has been sent! The owner will contact you soon.']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to send inquiry']);
    }
    exit;
}

// =================== PUT (update status) ===================
if ($method === 'PUT') {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Not authenticated']);
        exit;
    }
    $id = (int)($input['id'] ?? 0);
    $status = $input['status'] ?? '';
    if (!in_array($status, ['New', 'Replied', 'Closed'])) {
        echo json_encode(['success' => false, 'error' => 'Invalid status']);
        exit;
    }
    $stmt = mysqli_prepare($conn, "UPDATE inquiries SET status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'si', $status, $id);
    echo json_encode(['success' => mysqli_stmt_execute($stmt)]);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);
?>
