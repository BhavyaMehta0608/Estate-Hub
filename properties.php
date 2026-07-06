<?php
// ============================================================
// api/properties.php — Properties CRUD API
// ============================================================
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];

// =================== GET ===================
if ($method === 'GET') {

    // Single property by ID
    if (!empty($_GET['id'])) {
        $id = (int)$_GET['id'];
        $sql = "SELECT p.*, u.name AS owner_name, u.phone AS owner_phone, u.role AS owner_role,
                       a.parking, a.wifi, a.power_backup, a.lift, a.ac, a.geyser,
                       n.metro, n.college, n.market, n.hospital
                FROM properties p
                JOIN users u ON p.owner_id = u.id
                LEFT JOIN amenities a ON a.property_id = p.id
                LEFT JOIN nearby n ON n.property_id = p.id
                WHERE p.id = ? AND p.status != 'Inactive'";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $prop = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if (!$prop) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Property not found']);
            exit;
        }
        // Increment views
        mysqli_query($conn, "UPDATE properties SET views = views + 1 WHERE id = $id");
        echo json_encode(['success' => true, 'data' => $prop]);
        exit;
    }

    // Owner's properties
    if (!empty($_GET['owner_id'])) {
        $owner_id = (int)$_GET['owner_id'];
        if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] !== $owner_id) {
            http_response_code(403); echo json_encode(['success' => false, 'error' => 'Forbidden']); exit;
        }
        $sql = "SELECT p.*, a.parking, a.wifi, a.power_backup, a.lift, a.ac, a.geyser
                FROM properties p
                LEFT JOIN amenities a ON a.property_id = p.id
                WHERE p.owner_id = ?
                ORDER BY p.created_at DESC";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $owner_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $props = [];
        while ($row = mysqli_fetch_assoc($res)) $props[] = $row;
        echo json_encode(['success' => true, 'data' => $props]);
        exit;
    }

    // --- FILTERED LIST ---
    $where = ["p.status = 'Active'"];
    $params = [];
    $types = '';

    if (!empty($_GET['city'])) {
        $where[] = "p.city = ?"; $params[] = $_GET['city']; $types .= 's';
    }
    if (!empty($_GET['locality'])) {
        $where[] = "p.locality = ?"; $params[] = $_GET['locality']; $types .= 's';
    }
    if (!empty($_GET['type'])) {
        $where[] = "p.type = ?"; $params[] = $_GET['type']; $types .= 's';
    }
    if (!empty($_GET['bhk'])) {
        $where[] = "p.bhk = ?"; $params[] = (int)$_GET['bhk']; $types .= 'i';
    }
    if (!empty($_GET['budget'])) {
        $where[] = "p.rent <= ?"; $params[] = (int)$_GET['budget']; $types .= 'i';
    }
    if (!empty($_GET['furnishing'])) {
        $where[] = "p.furnishing = ?"; $params[] = $_GET['furnishing']; $types .= 's';
    }
    if (!empty($_GET['sub_type'])) {
        $where[] = "p.sub_type = ?"; $params[] = $_GET['sub_type']; $types .= 's';
    }
    if (!empty($_GET['q'])) {
        $q = '%' . $_GET['q'] . '%';
        $where[] = "(p.title LIKE ? OR p.locality LIKE ? OR p.city LIKE ? OR p.description LIKE ?)";
        $params = array_merge($params, [$q, $q, $q, $q]); $types .= 'ssss';
    }
    // Amenity filters
    $amenityFields = ['parking','wifi','power_backup','lift','ac','geyser'];
    foreach ($amenityFields as $af) {
        if (!empty($_GET[$af])) {
            $where[] = "a.$af = 1";
        }
    }

    // Sorting
    $sortMap = [
        'price_asc'  => 'p.rent ASC',
        'price_desc' => 'p.rent DESC',
        'rating'     => 'p.rating DESC',
        'newest'     => 'p.created_at DESC',
        'views'      => 'p.views DESC',
        'default'    => 'p.featured DESC, p.rating DESC'
    ];
    $sort = $sortMap[$_GET['sort'] ?? 'default'] ?? $sortMap['default'];

    // Pagination
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(20, (int)($_GET['per_page'] ?? 9));
    $offset = ($page - 1) * $perPage;

    $whereSQL = implode(' AND ', $where);
    $sql = "SELECT p.*, a.parking, a.wifi, a.power_backup, a.lift, a.ac, a.geyser
            FROM properties p
            LEFT JOIN amenities a ON a.property_id = p.id
            WHERE $whereSQL
            ORDER BY $sort
            LIMIT ? OFFSET ?";

    // Count query
    $countSQL = "SELECT COUNT(*) AS total FROM properties p LEFT JOIN amenities a ON a.property_id = p.id WHERE $whereSQL";

    if (!empty($params)) {
        $stmt = mysqli_prepare($conn, $countSQL);
        $countTypes = $types;
        $countParams = $params;
        mysqli_stmt_bind_param($stmt, $countTypes, ...$countParams);
        mysqli_stmt_execute($stmt);
        $countRes = mysqli_stmt_get_result($stmt);
        $total = mysqli_fetch_assoc($countRes)['total'];
    } else {
        $total = mysqli_fetch_assoc(mysqli_query($conn, $countSQL))['total'];
    }

    $params[] = $perPage;
    $params[] = $offset;
    $types .= 'ii';

    $stmt = mysqli_prepare($conn, $sql);
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $props = [];
    while ($row = mysqli_fetch_assoc($res)) $props[] = $row;

    echo json_encode([
        'success' => true,
        'data' => $props,
        'meta' => ['total' => (int)$total, 'page' => $page, 'per_page' => $perPage, 'pages' => ceil($total / $perPage)]
    ]);
    exit;
}

// =================== POST (Create) ===================
if ($method === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401); echo json_encode(['success' => false, 'error' => 'Not authenticated']); exit;
    }
    if ($_SESSION['user_role'] !== 'owner') {
        http_response_code(403); echo json_encode(['success' => false, 'error' => 'Owner account required']); exit;
    }

    $required = ['title','type','city','locality','address','rent','deposit','furnishing','available_from'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            echo json_encode(['success' => false, 'error' => "Field '$field' is required"]); exit;
        }
    }

    $owner_id = (int)$_SESSION['user_id'];
    $gradients = [
        'Apartment'       => 'linear-gradient(135deg, #1a1a3e 0%, #0d4a6b 50%, #1a3a5c 100%)',
        'Builder Floor'   => 'linear-gradient(135deg, #1a1a00 0%, #827717 50%, #f9a825 100%)',
        'PG'              => 'linear-gradient(135deg, #3d0a4f 0%, #7b1fa2 50%, #e91e8c 100%)',
        'Studio Apartment'=> 'linear-gradient(135deg, #0d3b1a 0%, #1b5e20 50%, #2e7d32 100%)',
        'Villa'           => 'linear-gradient(135deg, #003300 0%, #00695c 50%, #26a69a 100%)',
        'Office'          => 'linear-gradient(135deg, #0d1a2a 0%, #1a3a5c 50%, #2196F3 100%)',
        'Co-living Space' => 'linear-gradient(135deg, #2a0a3a 0%, #6a1b9a 50%, #ab47bc 100%)',
    ];
    $icons = [
        'Apartment'=>'🏢','Builder Floor'=>'🏗️','PG'=>'🏠','Studio Apartment'=>'🛋️',
        'Villa'=>'🏰','Office'=>'🏬','Co-living Space'=>'🏙️','Independent House'=>'🏡'
    ];

    $gradient = $gradients[$input['type']] ?? $gradients['Apartment'];
    $icon = $icons[$input['type']] ?? '🏢';
    $bhk = !empty($input['bhk']) ? (int)$input['bhk'] : null;
    $area = !empty($input['area']) ? (int)$input['area'] : null;
    $floor_no = !empty($input['floor_no']) ? (int)$input['floor_no'] : null;
    $total_floors = !empty($input['total_floors']) ? (int)$input['total_floors'] : null;

    $stmt = mysqli_prepare($conn,
        "INSERT INTO properties (owner_id,title,type,sub_type,bhk,city,locality,address,rent,deposit,area,floor_no,total_floors,furnishing,available_from,description,gradient,icon)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
    );
    mysqli_stmt_bind_param($stmt, 'isssissssiiissssss',
        $owner_id, $input['title'], $input['type'], $input['sub_type'] ?? '',
        $bhk, $input['city'], $input['locality'], $input['address'],
        (int)$input['rent'], (int)$input['deposit'], $area, $floor_no, $total_floors,
        $input['furnishing'], $input['available_from'], $input['description'] ?? '',
        $gradient, $icon
    );

    if (!mysqli_stmt_execute($stmt)) {
        echo json_encode(['success' => false, 'error' => mysqli_error($conn)]); exit;
    }
    $pid = mysqli_insert_id($conn);

    // Insert amenities
    $a = $input['amenities'] ?? [];
    $parking = !empty($a['parking']) ? 1 : 0;
    $wifi = !empty($a['wifi']) ? 1 : 0;
    $power = !empty($a['power_backup']) ? 1 : 0;
    $lift = !empty($a['lift']) ? 1 : 0;
    $ac = !empty($a['ac']) ? 1 : 0;
    $geyser = !empty($a['geyser']) ? 1 : 0;
    $astmt = mysqli_prepare($conn, "INSERT INTO amenities (property_id,parking,wifi,power_backup,lift,ac,geyser) VALUES (?,?,?,?,?,?,?)");
    mysqli_stmt_bind_param($astmt, 'iiiiiii', $pid, $parking, $wifi, $power, $lift, $ac, $geyser);
    mysqli_stmt_execute($astmt);

    // Insert nearby
    $nb = $input['nearby'] ?? [];
    $metro = $nb['metro'] ?? null; $college = $nb['college'] ?? null;
    $market = $nb['market'] ?? null; $hospital = $nb['hospital'] ?? null;
    $nstmt = mysqli_prepare($conn, "INSERT INTO nearby (property_id,metro,college,market,hospital) VALUES (?,?,?,?,?)");
    mysqli_stmt_bind_param($nstmt, 'issss', $pid, $metro, $college, $market, $hospital);
    mysqli_stmt_execute($nstmt);

    echo json_encode(['success' => true, 'id' => $pid, 'message' => 'Property listed successfully!']);
    exit;
}

// =================== PUT (Update) ===================
if ($method === 'PUT') {
    if (!isset($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Not authenticated']); exit; }

    $id = (int)($input['id'] ?? 0);
    if (!$id) { echo json_encode(['success'=>false,'error'=>'Property ID required']); exit; }

    // Verify ownership
    $check = mysqli_query($conn, "SELECT owner_id FROM properties WHERE id = $id");
    $prop = mysqli_fetch_assoc($check);
    if (!$prop || (int)$prop['owner_id'] !== (int)$_SESSION['user_id']) {
        http_response_code(403); echo json_encode(['success'=>false,'error'=>'Forbidden']); exit;
    }

    // Status-only update
    if (isset($input['status'])) {
        $status = $input['status'];
        if (!in_array($status, ['Active','Inactive','Rented'])) {
            echo json_encode(['success'=>false,'error'=>'Invalid status']); exit;
        }
        $stmt = mysqli_prepare($conn, "UPDATE properties SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'si', $status, $id);
        mysqli_stmt_execute($stmt);
        echo json_encode(['success'=>true,'message'=>'Status updated']);
        exit;
    }

    // Full update
    $bhk = !empty($input['bhk']) ? (int)$input['bhk'] : null;
    $area = !empty($input['area']) ? (int)$input['area'] : null;
    $floor_no = !empty($input['floor_no']) ? (int)$input['floor_no'] : null;
    $total_floors = !empty($input['total_floors']) ? (int)$input['total_floors'] : null;

    $stmt = mysqli_prepare($conn,
        "UPDATE properties SET title=?,type=?,sub_type=?,bhk=?,city=?,locality=?,address=?,rent=?,deposit=?,area=?,floor_no=?,total_floors=?,furnishing=?,available_from=?,description=? WHERE id=?"
    );
    mysqli_stmt_bind_param($stmt, 'ssssisssiiisssi',
        $input['title'],$input['type'],$input['sub_type']??'',$bhk,
        $input['city'],$input['locality'],$input['address'],
        (int)$input['rent'],(int)$input['deposit'],$area,$floor_no,$total_floors,
        $input['furnishing'],$input['available_from'],$input['description']??'',$id
    );
    mysqli_stmt_execute($stmt);

    // Update amenities
    if (!empty($input['amenities'])) {
        $a = $input['amenities'];
        $p=$a['parking']?1:0; $w=$a['wifi']?1:0; $pb=$a['power_backup']?1:0;
        $l=$a['lift']?1:0; $ac=$a['ac']?1:0; $g=$a['geyser']?1:0;
        $as = mysqli_prepare($conn, "UPDATE amenities SET parking=?,wifi=?,power_backup=?,lift=?,ac=?,geyser=? WHERE property_id=?");
        mysqli_stmt_bind_param($as,'iiiiiii',$p,$w,$pb,$l,$ac,$g,$id);
        mysqli_stmt_execute($as);
    }

    // Update nearby
    if (!empty($input['nearby'])) {
        $nb = $input['nearby'];
        $metro=$nb['metro']??null; $college=$nb['college']??null;
        $market=$nb['market']??null; $hospital=$nb['hospital']??null;
        $ns = mysqli_prepare($conn,"UPDATE nearby SET metro=?,college=?,market=?,hospital=? WHERE property_id=?");
        mysqli_stmt_bind_param($ns,'ssssi',$metro,$college,$market,$hospital,$id);
        mysqli_stmt_execute($ns);
    }

    echo json_encode(['success'=>true,'message'=>'Property updated successfully']);
    exit;
}

// =================== DELETE ===================
if ($method === 'DELETE') {
    if (!isset($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Not authenticated']); exit; }

    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { echo json_encode(['success'=>false,'error'=>'Property ID required']); exit; }

    $check = mysqli_query($conn, "SELECT owner_id FROM properties WHERE id = $id");
    $prop = mysqli_fetch_assoc($check);
    if (!$prop || (int)$prop['owner_id'] !== (int)$_SESSION['user_id']) {
        http_response_code(403); echo json_encode(['success'=>false,'error'=>'Forbidden']); exit;
    }

    $stmt = mysqli_prepare($conn, "DELETE FROM properties WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    echo json_encode(['success' => mysqli_stmt_execute($stmt), 'message' => 'Property deleted']);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);
?>
