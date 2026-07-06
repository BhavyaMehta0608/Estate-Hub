<?php
// ============================================================
// EstateHub — Database Configuration
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'estatehub');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    // Return JSON error if called from API context
    if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database connection failed']);
        exit;
    }
    die('<div style="text-align:center;padding:50px;font-family:sans-serif">
        <h2>⚠️ Database Error</h2>
        <p>Could not connect to MySQL. Please ensure XAMPP is running and run 
        <a href="/setup.php">setup.php</a> first.</p>
        <small>' . mysqli_connect_error() . '</small>
    </div>');
}

mysqli_set_charset($conn, 'utf8mb4');

// ===================== HELPER FUNCTIONS =====================

/**
 * Format amount in Indian Rupee notation
 */
function formatINR(int $amount): string {
    $str = (string)$amount;
    if (strlen($str) <= 3) return '₹' . $str;
    $lastThree = substr($str, -3);
    $remaining = substr($str, 0, -3);
    $formatted = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining);
    return '₹' . $formatted . ',' . $lastThree;
}

/**
 * Get current logged-in user from session
 */
function getCurrentUser(): ?array {
    if (!isset($_SESSION)) session_start();
    if (!isset($_SESSION['user_id'])) return null;
    global $conn;
    $id = (int)$_SESSION['user_id'];
    $res = mysqli_query($conn, "SELECT id, name, email, phone, role FROM users WHERE id = $id");
    return $res ? mysqli_fetch_assoc($res) : null;
}

/**
 * Require login — redirect to login page if not authenticated
 */
function requireLogin(string $redirect = '/login.php'): array {
    $user = getCurrentUser();
    if (!$user) {
        header('Location: ' . $redirect . '?next=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
    return $user;
}

/**
 * Require owner role
 */
function requireOwner(): array {
    $user = requireLogin();
    if ($user['role'] !== 'owner') {
        header('Location: /?error=access_denied');
        exit;
    }
    return $user;
}

/**
 * Safe escape for HTML output
 */
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * Get property type badge color
 */
function getTypeBadgeClass(string $type): string {
    $map = [
        'PG' => 'warning',
        'Apartment' => 'primary',
        'Villa' => 'success',
        'Office' => 'info',
        'Builder Floor' => 'secondary',
        'Studio Apartment' => 'danger',
        'Co-living Space' => 'purple',
        'Independent House' => 'success',
        'Commercial Shop' => 'warning',
    ];
    return $map[$type] ?? 'secondary';
}

/**
 * Format date to Indian style: 15 Jul 2026
 */
function formatDate(string $date): string {
    return date('d M Y', strtotime($date));
}
?>
