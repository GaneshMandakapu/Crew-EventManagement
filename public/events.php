<?php
$user = getCurrentUser();

// Get all events with their shifts and assignments
$stmt = $db->query('
    SELECT e.*, 
           COUNT(DISTINCT s.id) as shift_count,
           COUNT(DISTINCT a.id) as assignment_count
    FROM tl_event e
    LEFT JOIN tl_shift s ON s.event_id = e.id
    LEFT JOIN tl_assignment a ON a.shift_id = s.id
    GROUP BY e.id
    ORDER BY e.start_date DESC
');
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events - Event & Shift Manager</title>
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
        .main-content {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 30px;
        }
        .page-title {
            margin-bottom: 30px;
        }
        .page-title h2 {
            font-size: 28px;
            color: #333;
        }
        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        .event-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            padding: 20px;
            transition: transform 0.2s;
        }
        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 16px rgba(0,0,0,0.15);
        }
        .event-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }
        .event-name {
            font-size: 20px;
            font-weight: 600;
            color: #333;
            flex: 1;
        }
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        .status-draft {
            background: #fff3cd;
            color: #856404;
        }
        .status-archived {
            background: #f8d7da;
            color: #721c24;
        }
        .event-dates {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        .event-location {
            color: #999;
            font-size: 13px;
            margin-bottom: 15px;
        }
        .event-stats {
            display: flex;
            gap: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        .stat {
            flex: 1;
        }
        .stat-label {
            font-size: 12px;
            color: #999;
            margin-bottom: 5px;
        }
        .stat-value {
            font-size: 20px;
            font-weight: 600;
            color: #667eea;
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
        .btn-secondary {
            background: #6c757d;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🎪 Event & Shift Manager</h1>
        <div class="user-menu">
            <span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
            <a href="/dashboard" class="btn btn-secondary">Dashboard</a>
            <a href="/logout" class="btn">Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="page-title">
            <h2>Events</h2>
        </div>

        <div class="events-grid">
            <?php foreach ($events as $event): ?>
                <div class="event-card">
                    <div class="event-header">
                        <div class="event-name"><?php echo htmlspecialchars($event['name']); ?></div>
                        <span class="status-badge status-<?php echo $event['status']; ?>">
                            <?php echo htmlspecialchars($event['status']); ?>
                        </span>
                    </div>
                    <div class="event-dates">
                        📅 <?php echo date('M d, Y', strtotime($event['start_date'])); ?> 
                        → <?php echo date('M d, Y', strtotime($event['end_date'])); ?>
                    </div>
                    <?php if ($event['location']): ?>
                        <div class="event-location">
                            📍 <?php echo htmlspecialchars($event['location']); ?>
                        </div>
                    <?php endif; ?>
                    <div class="event-stats">
                        <div class="stat">
                            <div class="stat-label">Shifts</div>
                            <div class="stat-value"><?php echo $event['shift_count']; ?></div>
                        </div>
                        <div class="stat">
                            <div class="stat-label">Assignments</div>
                            <div class="stat-value"><?php echo $event['assignment_count']; ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($events)): ?>
            <p style="text-align: center; color: #999; padding: 40px;">
                No events found. Create your first event to get started!
            </p>
        <?php endif; ?>
    </div>
</body>
</html>
