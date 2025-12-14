<?php
$user = getCurrentUser();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create_event':
                $name = $_POST['name'] ?? '';
                $startDate = $_POST['start_date'] ?? '';
                $endDate = $_POST['end_date'] ?? '';
                $location = $_POST['location'] ?? '';
                $status = $_POST['status'] ?? 'draft';
                
                $stmt = $db->prepare('
                    INSERT INTO tl_event (name, start_date, end_date, location, status, created_by, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, datetime("now"), datetime("now"))
                ');
                $stmt->execute([$name, $startDate, $endDate, $location, $status, $user['id']]);
                
                $_SESSION['success'] = 'Event created successfully!';
                header('Location: /events');
                exit;
                break;
                
            case 'create_shift':
                $eventId = $_POST['event_id'] ?? 0;
                $startTime = $_POST['start_time'] ?? '';
                $endTime = $_POST['end_time'] ?? '';
                $requiredCrew = $_POST['required_crew'] ?? 0;
                
                $stmt = $db->prepare('
                    INSERT INTO tl_shift (event_id, start_time, end_time, required_crew, created_at, updated_at)
                    VALUES (?, ?, ?, ?, datetime("now"), datetime("now"))
                ');
                $stmt->execute([$eventId, $startTime, $endTime, $requiredCrew]);
                
                $_SESSION['success'] = 'Shift created successfully!';
                header('Location: /event/' . $eventId);
                exit;
                break;
                
            case 'create_assignment':
                $shiftId = $_POST['shift_id'] ?? 0;
                $crewMember = $_POST['crew_member'] ?? '';
                $status = $_POST['status'] ?? 'planned';
                
                $stmt = $db->prepare('
                    INSERT INTO tl_assignment (shift_id, crew_member, status, assigned_by, created_at, updated_at)
                    VALUES (?, ?, ?, ?, datetime("now"), datetime("now"))
                ');
                $stmt->execute([$shiftId, $crewMember, $status, $user['id']]);
                
                // Create notification for managers
                $stmt = $db->prepare('
                    INSERT INTO tl_notification (user_id, type, title, message, created_at)
                    SELECT id, "assignment_created", "New Assignment Created", ?, datetime("now")
                    FROM tl_user 
                    WHERE roles LIKE "%ROLE_EVENT_MANAGER%" OR roles LIKE "%ROLE_ADMIN%"
                ');
                $stmt->execute(["$crewMember has been assigned"]);
                
                $_SESSION['success'] = 'Assignment created successfully!';
                header('Location: /event/' . ($_POST['event_id'] ?? ''));
                exit;
                break;
                
            case 'delete_event':
                $eventId = $_POST['event_id'] ?? 0;
                $stmt = $db->prepare('DELETE FROM tl_event WHERE id = ?');
                $stmt->execute([$eventId]);
                
                $_SESSION['success'] = 'Event deleted successfully!';
                header('Location: /events');
                exit;
                break;
        }
    }
}

// Get event details if viewing a specific event
$eventId = null;
$event = null;
$shifts = [];

if (preg_match('#^/event/(\d+)$#', $uri, $matches)) {
    $eventId = $matches[1];
    
    $stmt = $db->prepare('SELECT * FROM tl_event WHERE id = ?');
    $stmt->execute([$eventId]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($event) {
        // Get shifts for this event
        $stmt = $db->prepare('
            SELECT s.*, COUNT(a.id) as assignment_count
            FROM tl_shift s
            LEFT JOIN tl_assignment a ON a.shift_id = s.id
            WHERE s.event_id = ?
            GROUP BY s.id
            ORDER BY s.start_time
        ');
        $stmt->execute([$eventId]);
        $shifts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get assignments for each shift
        foreach ($shifts as &$shift) {
            $stmt = $db->prepare('SELECT * FROM tl_assignment WHERE shift_id = ? ORDER BY created_at');
            $stmt->execute([$shift['id']]);
            $shift['assignments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
}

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
    <title><?php echo $event ? htmlspecialchars($event['name']) : 'Events'; ?> - Event & Shift Manager</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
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
        .header h1 { color: #667eea; font-size: 24px; }
        .user-menu { display: flex; align-items: center; gap: 20px; }
        .main-content { max-width: 1200px; margin: 30px auto; padding: 0 30px; }
        .page-title { margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        .page-title h2 { font-size: 28px; color: #333; }
        
        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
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
            cursor: pointer;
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
        .event-name { font-size: 20px; font-weight: 600; color: #333; flex: 1; }
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-active { background: #d4edda; color: #155724; }
        .status-draft { background: #fff3cd; color: #856404; }
        .status-archived { background: #f8d7da; color: #721c24; }
        .event-dates { color: #666; font-size: 14px; margin-bottom: 10px; }
        .event-location { color: #999; font-size: 13px; margin-bottom: 15px; }
        .event-stats {
            display: flex;
            gap: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        .stat { flex: 1; }
        .stat-label { font-size: 12px; color: #999; margin-bottom: 5px; }
        .stat-value { font-size: 20px; font-weight: 600; color: #667eea; }
        
        .btn {
            padding: 10px 20px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }
        .btn:hover { background: #5568d3; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #5a6268; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .btn-small { padding: 6px 12px; font-size: 12px; }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: white;
            border-radius: 12px;
            padding: 30px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        .modal-header { margin-bottom: 20px; }
        .modal-header h3 { font-size: 24px; color: #333; }
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .shift-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        .shift-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .shift-time { font-weight: 600; color: #333; }
        .capacity { font-size: 12px; color: #666; }
        .capacity.full { color: #dc3545; font-weight: 600; }
        
        .assignment-list { margin-top: 10px; }
        .assignment-item {
            padding: 8px;
            background: white;
            border-radius: 4px;
            margin-bottom: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .assignment-name { font-size: 14px; }
        .assignment-status {
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .assignment-status.confirmed { background: #d4edda; color: #155724; }
        .assignment-status.planned { background: #fff3cd; color: #856404; }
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
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($_SESSION['success']); ?>
                <?php unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if ($event): ?>
            <!-- Event Detail View -->
            <div class="page-title">
                <h2><?php echo htmlspecialchars($event['name']); ?></h2>
                <div>
                    <button class="btn" onclick="showModal('shiftModal')">+ Add Shift</button>
                    <a href="/events" class="btn btn-secondary">← Back to Events</a>
                </div>
            </div>
            
            <div class="event-card" style="margin-bottom: 30px;">
                <div class="event-header">
                    <div class="event-name"><?php echo htmlspecialchars($event['name']); ?></div>
                    <span class="status-badge status-<?php echo $event['status']; ?>">
                        <?php echo htmlspecialchars($event['status']); ?>
                    </span>
                </div>
                <div class="event-dates">
                    📅 <?php echo date('M d, Y H:i', strtotime($event['start_date'])); ?> 
                    → <?php echo date('M d, Y H:i', strtotime($event['end_date'])); ?>
                </div>
                <?php if ($event['location']): ?>
                    <div class="event-location">📍 <?php echo htmlspecialchars($event['location']); ?></div>
                <?php endif; ?>
            </div>

            <h3 style="margin-bottom: 20px;">Shifts (<?php echo count($shifts); ?>)</h3>
            
            <?php foreach ($shifts as $shift): ?>
                <div class="shift-card">
                    <div class="shift-header">
                        <div>
                            <div class="shift-time">
                                🕐 <?php echo date('H:i', strtotime($shift['start_time'])); ?> - 
                                <?php echo date('H:i', strtotime($shift['end_time'])); ?>
                            </div>
                            <div class="capacity <?php echo $shift['assignment_count'] >= $shift['required_crew'] ? 'full' : ''; ?>">
                                Capacity: <?php echo $shift['assignment_count']; ?> / <?php echo $shift['required_crew']; ?>
                                <?php if ($shift['assignment_count'] >= $shift['required_crew']): ?>
                                    (FULL)
                                <?php endif; ?>
                            </div>
                        </div>
                        <button class="btn btn-small" onclick="showAssignmentModal(<?php echo $shift['id']; ?>, <?php echo $eventId; ?>)">
                            + Assign Crew
                        </button>
                    </div>
                    
                    <?php if (!empty($shift['assignments'])): ?>
                        <div class="assignment-list">
                            <?php foreach ($shift['assignments'] as $assignment): ?>
                                <div class="assignment-item">
                                    <span class="assignment-name">👤 <?php echo htmlspecialchars($assignment['crew_member']); ?></span>
                                    <span class="assignment-status <?php echo $assignment['status']; ?>">
                                        <?php echo strtoupper($assignment['status']); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="color: #999; font-size: 13px; margin-top: 10px;">No assignments yet</div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            
            <?php if (empty($shifts)): ?>
                <p style="text-align: center; color: #999; padding: 40px;">
                    No shifts created yet. Click "Add Shift" to create your first shift!
                </p>
            <?php endif; ?>
            
        <?php else: ?>
            <!-- Events List View -->
            <div class="page-title">
                <h2>Events</h2>
                <button class="btn" onclick="showModal('eventModal')">+ Create Event</button>
            </div>

            <div class="events-grid">
                <?php foreach ($events as $ev): ?>
                    <div class="event-card" onclick="window.location='/event/<?php echo $ev['id']; ?>'">
                        <div class="event-header">
                            <div class="event-name"><?php echo htmlspecialchars($ev['name']); ?></div>
                            <span class="status-badge status-<?php echo $ev['status']; ?>">
                                <?php echo htmlspecialchars($ev['status']); ?>
                            </span>
                        </div>
                        <div class="event-dates">
                            📅 <?php echo date('M d, Y', strtotime($ev['start_date'])); ?> 
                            → <?php echo date('M d, Y', strtotime($ev['end_date'])); ?>
                        </div>
                        <?php if ($ev['location']): ?>
                            <div class="event-location">📍 <?php echo htmlspecialchars($ev['location']); ?></div>
                        <?php endif; ?>
                        <div class="event-stats">
                            <div class="stat">
                                <div class="stat-label">Shifts</div>
                                <div class="stat-value"><?php echo $ev['shift_count']; ?></div>
                            </div>
                            <div class="stat">
                                <div class="stat-label">Assignments</div>
                                <div class="stat-value"><?php echo $ev['assignment_count']; ?></div>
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
        <?php endif; ?>
    </div>

    <!-- Create Event Modal -->
    <div id="eventModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create New Event</h3>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create_event">
                <div class="form-group">
                    <label>Event Name</label>
                    <input type="text" name="name" required>
                </div>
                <div class="form-group">
                    <label>Start Date & Time</label>
                    <input type="datetime-local" name="start_date" required>
                </div>
                <div class="form-group">
                    <label>End Date & Time</label>
                    <input type="datetime-local" name="end_date" required>
                </div>
                <div class="form-group">
                    <label>Location</label>
                    <input type="text" name="location">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="draft">Draft</option>
                        <option value="active">Active</option>
                    </select>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn">Create Event</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('eventModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create Shift Modal -->
    <div id="shiftModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create New Shift</h3>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create_shift">
                <input type="hidden" name="event_id" value="<?php echo $eventId; ?>">
                <div class="form-group">
                    <label>Start Time</label>
                    <input type="datetime-local" name="start_time" required>
                </div>
                <div class="form-group">
                    <label>End Time</label>
                    <input type="datetime-local" name="end_time" required>
                </div>
                <div class="form-group">
                    <label>Required Crew Members</label>
                    <input type="number" name="required_crew" min="1" value="5" required>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn">Create Shift</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('shiftModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create Assignment Modal -->
    <div id="assignmentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Assign Crew Member</h3>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create_assignment">
                <input type="hidden" name="shift_id" id="assignment_shift_id">
                <input type="hidden" name="event_id" id="assignment_event_id">
                <div class="form-group">
                    <label>Crew Member Name</label>
                    <input type="text" name="crew_member" required placeholder="Enter name...">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="planned">Planned</option>
                        <option value="confirmed">Confirmed</option>
                    </select>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn">Assign</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('assignmentModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }
        function hideModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
        function showAssignmentModal(shiftId, eventId) {
            document.getElementById('assignment_shift_id').value = shiftId;
            document.getElementById('assignment_event_id').value = eventId;
            showModal('assignmentModal');
        }
        // Close modal when clicking outside
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    hideModal(this.id);
                }
            });
        });
    </script>
</body>
</html>
