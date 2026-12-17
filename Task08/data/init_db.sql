PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS masters (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    specialization TEXT NOT NULL DEFAULT 'Универсальный мастер',
    phone TEXT NOT NULL,
    commission_rate REAL NOT NULL DEFAULT 0.30,
    hired_at TEXT NOT NULL,
    fired_at TEXT,
    is_active INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    duration_min INTEGER NOT NULL DEFAULT 60,
    price REAL NOT NULL DEFAULT 1000.0,
    is_active INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS master_services (
    master_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    PRIMARY KEY (master_id, service_id),
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS work_schedules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    master_id INTEGER NOT NULL,
    day_of_week INTEGER NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
    start_time TEXT NOT NULL,
    end_time TEXT NOT NULL,
    is_working INTEGER NOT NULL DEFAULT 1,
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS appointments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    master_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    client_name TEXT NOT NULL,
    client_phone TEXT NOT NULL,
    car_model TEXT NOT NULL,
    license_plate TEXT NOT NULL,
    scheduled_date TEXT NOT NULL,
    scheduled_time TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'booked',
    notes TEXT,
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE RESTRICT,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
);

INSERT OR IGNORE INTO services (id, name, duration_min, price, is_active) VALUES
    (1, 'Замена масла и фильтра', 45, 2500.0, 1),
    (2, 'Компьютерная диагностика', 40, 1800.0, 1),
    (3, 'Замена тормозных колодок', 90, 4200.0, 1),
    (4, 'Развал-схождение', 60, 3100.0, 1);

INSERT OR IGNORE INTO masters (id, full_name, specialization, phone, commission_rate, hired_at, fired_at, is_active) VALUES
    (1, 'Иванов Сергей Петрович', 'Слесарь-диагност', '+7 (900) 111-22-33', 0.35, '2024-03-01', NULL, 1),
    (2, 'Смирнов Алексей Викторович', 'Мастер ходовой части', '+7 (900) 222-33-44', 0.30, '2024-05-15', NULL, 1);

INSERT OR IGNORE INTO master_services (master_id, service_id) VALUES
    (1, 1),
    (1, 2),
    (2, 1),
    (2, 3),
    (2, 4);

INSERT OR IGNORE INTO work_schedules (id, master_id, day_of_week, start_time, end_time, is_working) VALUES
    (1, 1, 1, '09:00', '18:00', 1),
    (2, 1, 2, '09:00', '18:00', 1),
    (3, 1, 3, '09:00', '18:00', 1),
    (4, 1, 4, '09:00', '18:00', 1),
    (5, 1, 5, '09:00', '17:00', 1),
    (6, 2, 1, '10:00', '19:00', 1),
    (7, 2, 2, '10:00', '19:00', 1),
    (8, 2, 3, '10:00', '19:00', 1),
    (9, 2, 4, '10:00', '19:00', 1),
    (10, 2, 5, '10:00', '18:00', 1);
