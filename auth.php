<?php
// ============================================================
// api/auth.php — Authentication API (login / register / logout / session)
// ============================================================
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? $_GET['action'] ?? '';

// =================== GET SESSION ===================
if ($method === 'GET') {
    if (isset($_SESSION['user_id'])) {
        $id = (int)$_SESSION['user_id'];
        $res = mysqli_query($conn, "SELECT id, name, email, phone, role FROM users WHERE id = $id");
        $user = mysqli_fetch_assoc($res);
        echo json_encode(['success' => true, 'user' => $user]);
    } else {
        echo json_encode(['success' => false, 'user' => null]);
    }
    exit;
}

// =================== POST ACTIONS ===================
if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

switch ($action) {

    // --------- LOGIN ---------
    case 'login':
        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';

        if (empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'error' => 'Email and password are required']);
            exit;
        }

        $stmt = mysqli_prepare($conn, "SELECT id, name, email, password, role FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if (!$user || !password_verify($password, $user['password'])) {
            echo json_encode(['success' => false, 'error' => 'Invalid email or password']);
            exit;
        }

        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];

        unset($user['password']);
        echo json_encode(['success' => true, 'message' => 'Login successful', 'user' => $user]);
        break;

    // --------- REGISTER ---------
    case 'register':
        $name     = trim($input['name'] ?? '');
        $email    = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';
        $phone    = trim($input['phone'] ?? '');
        $role     = in_array($input['role'] ?? '', ['owner', 'tenant']) ? $input['role'] : 'tenant';

        // Validation
        $errors = [];
        if (empty($name))     $errors[] = 'Name is required';
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
        if (strlen($password) < 6)  $errors[] = 'Password must be at least 6 characters';

        if ($errors) {
            echo json_encode(['success' => false, 'error' => implode(', ', $errors)]);
            exit;
        }

        // Check if email exists
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) {
            echo json_encode(['success' => false, 'error' => 'Email already registered']);
            mysqli_stmt_close($stmt);
            exit;
        }
        mysqli_stmt_close($stmt);

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'sssss', $name, $email, $hash, $phone, $role);

        if (!mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => false, 'error' => 'Registration failed. Please try again.']);
            mysqli_stmt_close($stmt);
            exit;
        }

        $newId = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        $_SESSION['user_id'] = $newId;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_role'] = $role;

        echo json_encode(['success' => true, 'message' => 'Account created successfully', 'role' => $role]);
        break;

    // --------- LOGOUT ---------
    case 'logout':
        session_destroy();
        echo json_encode(['success' => true, 'message' => 'Logged out']);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Unknown action']);
}
?>
