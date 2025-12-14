<?php
/**
 * Simple Web Bootstrap for Event & Shift Manager
 * This provides a minimal web interface without full Symfony setup
 */

require_once __DIR__ . '/../vendor/autoload.php';

// Simple routing
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Database connection
$db = new PDO('sqlite:' . __DIR__ . '/../var/data.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

session_start();

// Simple authentication check
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUser() {
    global $db;
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    $stmt = $db->prepare('SELECT * FROM tl_user WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function hasRole($role) {
    $user = getCurrentUser();
    if (!$user) return false;
    $roles = json_decode($user['roles'], true);
    return in_array($role, $roles) || in_array('ROLE_ADMIN', $roles);
}

// Routes
if ($uri === '/' || $uri === '') {
    if (isLoggedIn()) {
        header('Location: /dashboard');
        exit;
    } else {
        header('Location: /login');
        exit;
    }
}

elseif ($uri === '/login' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    require __DIR__ . '/login.php';
    exit;
}

elseif ($uri === '/login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $stmt = $db->prepare('SELECT * FROM tl_user WHERE email = ? AND active = 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name'] = trim($user['first_name'] . ' ' . $user['last_name']) ?: $user['username'];
        
        // Update last login
        $stmt = $db->prepare('UPDATE tl_user SET last_login = datetime("now") WHERE id = ?');
        $stmt->execute([$user['id']]);
        
        header('Location: /dashboard');
        exit;
    } else {
        $_SESSION['login_error'] = 'Invalid credentials';
        header('Location: /login');
        exit;
    }
}

elseif ($uri === '/logout') {
    session_destroy();
    header('Location: /login');
    exit;
}

elseif ($uri === '/dashboard') {
    if (!isLoggedIn()) {
        header('Location: /login');
        exit;
    }
    require __DIR__ . '/dashboard.php';
    exit;
}

elseif ($uri === '/events' || preg_match('#^/event/\d+$#', $uri)) {
    if (!isLoggedIn()) {
        header('Location: /login');
        exit;
    }
    require __DIR__ . '/events-manage.php';
    exit;
}

elseif ($uri === '/api/notifications/count') {
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    
    $stmt = $db->prepare('SELECT COUNT(*) as count FROM tl_notification WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    header('Content-Type: application/json');
    echo json_encode(['count' => (int)$result['count']]);
    exit;
}

// 404
http_response_code(404);
echo '<!DOCTYPE html>
<html>
<head><title>404 Not Found</title></head>
<body>
<h1>404 - Page Not Found</h1>
<p>The page you are looking for does not exist.</p>
<a href="/">Go to Homepage</a>
</body>
</html>';
