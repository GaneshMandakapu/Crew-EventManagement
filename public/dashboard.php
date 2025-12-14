<?php
$user = getCurrentUser();
$userRoles = json_decode($user['roles'], true);

// Get statistics
$stmt = $db->query('SELECT COUNT(*) as count FROM tl_event WHERE status = "active"');
$activeEvents = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $db->query('SELECT COUNT(*) as count FROM tl_shift');
$totalShifts = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $db->query('SELECT COUNT(*) as count FROM tl_assignment');
$totalAssignments = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $db->prepare('SELECT COUNT(*) as count FROM tl_notification WHERE user_id = ? AND is_read = 0');
$stmt->execute([$user['id']]);
$unreadNotifications = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Get recent notifications
$stmt = $db->prepare('
    SELECT * FROM tl_notification 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
');
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('M d, Y', $timestamp);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Event & Shift Manager</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f5f7fa;
        }
        .header {
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 {
            color: #667eea;
            font-size: 24px;
        }
        .user-menu {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .notifications {
            position: relative;
            cursor: pointer;
            font-size: 24px;
        }
        .notifications-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            min-width: 20px;
            height: 20px;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            padding: 0 5px;
        }
        .main-content {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 30px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        .stat-card .value {
            font-size: 32px;
            font-weight: bold;
            color: #333;
        }
        .notifications-panel {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            padding: 25px;
        }
        .notifications-panel h2 {
            margin-bottom: 20px;
            color: #333;
        }
        .notification-item {
            padding: 15px;
            border-left: 4px solid #667eea;
            background: #f8f9fa;
            margin-bottom: 15px;
            border-radius: 6px;
        }
        .notification-item.unread {
            background: #e8f0ff;
            border-left-color: #667eea;
        }
        .notification-item.read {
            opacity: 0.7;
            border-left-color: #ccc;
        }
        .notification-item .title {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        .notification-item .message {
            color: #666;
            font-size: 14px;
            margin-bottom: 5px;
        }
        .notification-item .time {
            color: #999;
            font-size: 12px;
        }
        .btn {
            padding: 10px 20px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn:hover {
            background: #5568d3;
        }
        .role-badges {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        .role-badge {
            background: #667eea;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🎪 Event & Shift Manager</h1>
        <div class="user-menu">
            <div class="notifications" id="notificationsIcon">
                🔔
                <span class="notifications-badge" id="notificationCount"><?php echo $unreadNotifications; ?></span>
            </div>
            <div>
                <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong>
                <div class="role-badges">
                    <?php foreach ($userRoles as $role): ?>
                        <span class="role-badge"><?php echo htmlspecialchars($role); ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <a href="/logout" class="btn">Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Active Events</h3>
                <div class="value"><?php echo $activeEvents; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Shifts</h3>
                <div class="value"><?php echo $totalShifts; ?></div>
            </div>
            <div class="stat-card">
                <h3>Crew Assigned</h3>
                <div class="value"><?php echo $totalAssignments; ?></div>
            </div>
            <div class="stat-card">
                <h3>Unread Notifications</h3>
                <div class="value"><?php echo $unreadNotifications; ?></div>
            </div>
        </div>

        <div class="notifications-panel">
            <h2>Recent Notifications</h2>
            <?php if (empty($notifications)): ?>
                <p style="color: #999;">No notifications yet</p>
            <?php else: ?>
                <?php foreach ($notifications as $notification): ?>
                    <div class="notification-item <?php echo $notification['is_read'] ? 'read' : 'unread'; ?>">
                        <div class="title"><?php echo htmlspecialchars($notification['title']); ?></div>
                        <div class="message"><?php echo htmlspecialchars($notification['message']); ?></div>
                        <div class="time"><?php echo timeAgo($notification['created_at']); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <a href="/events" class="btn" style="margin-top: 15px;">View Events</a>
        </div>
    </div>

    <script>
        // Poll for new notifications every 10 seconds
        setInterval(function() {
            fetch('/api/notifications/count')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('notificationCount').textContent = data.count;
                })
                .catch(err => console.error('Error fetching notifications:', err));
        }, 10000);
    </script>
</body>
</html>
