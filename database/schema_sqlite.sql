-- SQLite Schema for Event & Shift Manager
-- Simplified for quick start

-- Users table
CREATE TABLE IF NOT EXISTS tl_user (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT UNIQUE NOT NULL,
    username TEXT NOT NULL,
    roles TEXT NOT NULL,
    password TEXT NOT NULL,
    first_name TEXT,
    last_name TEXT,
    active INTEGER DEFAULT 1,
    last_login TEXT,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_user_email ON tl_user(email);
CREATE INDEX IF NOT EXISTS idx_user_active ON tl_user(active);

-- Events table
CREATE TABLE IF NOT EXISTS tl_event (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    start_date TEXT NOT NULL,
    end_date TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'draft',
    location TEXT,
    description TEXT,
    created_by INTEGER,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    FOREIGN KEY (created_by) REFERENCES tl_user(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_event_status ON tl_event(status);

-- Shifts table
CREATE TABLE IF NOT EXISTS tl_shift (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    event_id INTEGER NOT NULL,
    start_time TEXT NOT NULL,
    end_time TEXT NOT NULL,
    required_crew INTEGER NOT NULL DEFAULT 0,
    description TEXT,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    FOREIGN KEY (event_id) REFERENCES tl_event(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_shift_event ON tl_shift(event_id);

-- Assignments table
CREATE TABLE IF NOT EXISTS tl_assignment (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    shift_id INTEGER NOT NULL,
    crew_member TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'planned',
    notes TEXT,
    assigned_by INTEGER,
    confirmed_at TEXT,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    FOREIGN KEY (shift_id) REFERENCES tl_shift(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_by) REFERENCES tl_user(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_assignment_shift ON tl_assignment(shift_id);

-- Audit log table
CREATE TABLE IF NOT EXISTS tl_audit_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    entity_type TEXT NOT NULL,
    entity_id INTEGER NOT NULL,
    action TEXT NOT NULL,
    user_id INTEGER,
    old_values TEXT,
    new_values TEXT,
    ip_address TEXT,
    user_agent TEXT,
    created_at TEXT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES tl_user(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_audit_entity ON tl_audit_log(entity_type, entity_id);

-- Notifications table
CREATE TABLE IF NOT EXISTS tl_notification (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    type TEXT NOT NULL,
    title TEXT NOT NULL,
    message TEXT NOT NULL,
    metadata TEXT,
    is_read INTEGER DEFAULT 0,
    read_at TEXT,
    created_at TEXT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES tl_user(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_notification_user ON tl_notification(user_id, is_read);

-- Insert demo users
INSERT OR IGNORE INTO tl_user (email, username, roles, password, first_name, last_name, created_at, updated_at) VALUES
('admin@example.com', 'admin', '["ROLE_ADMIN"]', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/LewY5lOZNxp9tgK4W', 'Admin', 'User', datetime('now'), datetime('now')),
('manager@example.com', 'manager', '["ROLE_EVENT_MANAGER", "ROLE_CREW_MANAGER"]', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/LewY5lOZNxp9tgK4W', 'Event', 'Manager', datetime('now'), datetime('now')),
('crew@example.com', 'crew', '["ROLE_USER"]', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/LewY5lOZNxp9tgK4W', 'Crew', 'Member', datetime('now'), datetime('now'));

-- Insert sample event
INSERT OR IGNORE INTO tl_event (name, start_date, end_date, status, location, created_by, created_at, updated_at) VALUES
('Summer Music Festival', '2025-08-01 10:00:00', '2025-08-03 23:00:00', 'active', 'Central Park', 1, datetime('now'), datetime('now'));

-- Insert sample shifts
INSERT OR IGNORE INTO tl_shift (event_id, start_time, end_time, required_crew, created_at, updated_at) VALUES
(1, '2025-08-01 10:00:00', '2025-08-01 18:00:00', 5, datetime('now'), datetime('now')),
(1, '2025-08-01 18:00:00', '2025-08-02 02:00:00', 3, datetime('now'), datetime('now')),
(1, '2025-08-02 10:00:00', '2025-08-02 18:00:00', 5, datetime('now'), datetime('now'));

-- Insert sample assignments
INSERT OR IGNORE INTO tl_assignment (shift_id, crew_member, status, assigned_by, created_at, updated_at) VALUES
(1, 'Alice Johnson', 'confirmed', 1, datetime('now'), datetime('now')),
(1, 'Bob Smith', 'planned', 1, datetime('now'), datetime('now')),
(1, 'Charlie Brown', 'confirmed', 1, datetime('now'), datetime('now')),
(2, 'David Lee', 'confirmed', 1, datetime('now'), datetime('now')),
(2, 'Emma Wilson', 'confirmed', 1, datetime('now'), datetime('now')),
(2, 'Frank Miller', 'confirmed', 1, datetime('now'), datetime('now'));
