PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- 1. Справочник мастеров (кадровый учет; при увольнении fired_at заполняется, is_active = 0, история сохраняется)
CREATE TABLE masters (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL CHECK (length(trim(full_name)) > 0),
    specialization TEXT NOT NULL DEFAULT 'Механик-универсал' CHECK (length(trim(specialization)) > 0),
    phone TEXT NOT NULL UNIQUE CHECK (length(trim(phone)) >= 6),
    commission_rate REAL NOT NULL DEFAULT 30.0 CHECK (commission_rate >= 0.0 AND commission_rate <= 100.0),
    hired_at TEXT NOT NULL DEFAULT (date('now')),
    fired_at TEXT DEFAULT NULL,
    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    CHECK (fired_at IS NULL OR fired_at >= hired_at),
    CHECK ((is_active = 1 AND fired_at IS NULL) OR (is_active = 0 AND fired_at IS NOT NULL))
);

-- 2. Индивидуальный график работы мастеров (1 = Пн ... 7 = Вс)
CREATE TABLE work_schedules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    master_id INTEGER NOT NULL,
    day_of_week INTEGER NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
    start_time TEXT NOT NULL CHECK (length(trim(start_time)) = 5),
    end_time TEXT NOT NULL CHECK (length(trim(end_time)) = 5),
    is_working INTEGER NOT NULL DEFAULT 1 CHECK (is_working IN (0, 1)),
    UNIQUE (master_id, day_of_week),
    CHECK (end_time > start_time),
    FOREIGN KEY (master_id) REFERENCES masters(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- 3. Справочник услуг СТО
CREATE TABLE services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE CHECK (length(trim(name)) > 0),
    duration_min INTEGER NOT NULL DEFAULT 60 CHECK (duration_min > 0 AND duration_min <= 1440),
    price REAL NOT NULL CHECK (price >= 0.0),
    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1))
);

-- 4. Предварительная запись к мастеру
CREATE TABLE appointments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    master_id INTEGER NOT NULL,
    client_name TEXT NOT NULL CHECK (length(trim(client_name)) > 0),
    client_phone TEXT NOT NULL CHECK (length(trim(client_phone)) >= 6),
    car_model TEXT NOT NULL CHECK (length(trim(car_model)) > 0),
    license_plate TEXT NOT NULL CHECK (length(trim(license_plate)) > 0),
    scheduled_start TEXT NOT NULL CHECK (length(trim(scheduled_start)) > 0),
    scheduled_end TEXT NOT NULL CHECK (length(trim(scheduled_end)) > 0),
    status TEXT NOT NULL DEFAULT 'scheduled' CHECK (status IN ('scheduled', 'completed', 'cancelled', 'no_show')),
    notes TEXT DEFAULT '',
    CHECK (scheduled_end > scheduled_start),
    FOREIGN KEY (master_id) REFERENCES masters(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- 5. Выбранные услуги в рамках предварительной записи
CREATE TABLE appointment_services (
    appointment_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    price_at_booking REAL NOT NULL CHECK (price_at_booking >= 0.0),
    duration_min INTEGER NOT NULL CHECK (duration_min > 0 AND duration_min <= 1440),
    PRIMARY KEY (appointment_id, service_id),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- 6. Фактически выполненные работы (основа для расчета зарплаты и статистики)
CREATE TABLE completed_works (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    master_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    appointment_id INTEGER DEFAULT NULL,
    performed_at TEXT NOT NULL DEFAULT (datetime('now')),
    actual_price REAL NOT NULL CHECK (actual_price >= 0.0),
    commission_rate_snapshot REAL NOT NULL CHECK (commission_rate_snapshot >= 0.0 AND commission_rate_snapshot <= 100.0),
    notes TEXT DEFAULT '',
    FOREIGN KEY (master_id) REFERENCES masters(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (service_id) REFERENCES services(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON UPDATE CASCADE ON DELETE SET NULL
);

-- Индексы для ускорения отчетов и проверки занятости
CREATE INDEX idx_appointments_master_time ON appointments(master_id, scheduled_start, scheduled_end);
CREATE INDEX idx_completed_works_master_date ON completed_works(master_id, performed_at);
CREATE INDEX idx_completed_works_service ON completed_works(service_id);

-- Тестовые данные: мастера (включая уволенного мастера)
INSERT INTO masters (full_name, specialization, phone, commission_rate, hired_at, fired_at, is_active) VALUES
    ('Иванов Сергей Петрович', 'Моторист / ходовая', '+79001110001', 35.0, '2024-03-01', NULL, 1),
    ('Смирнов Алексей Викторович', 'Электрик / диагностика', '+79001110002', 40.0, '2024-05-15', NULL, 1),
    ('Петров Дмитрий Андреевич', 'Шиномонтаж / ТО', '+79001110003', 30.0, '2024-01-10', '2025-10-31', 0);

-- Индивидуальный график работы
INSERT INTO work_schedules (master_id, day_of_week, start_time, end_time, is_working) VALUES
    (1, 1, '09:00', '18:00', 1),
    (1, 2, '09:00', '18:00', 1),
    (1, 3, '09:00', '18:00', 1),
    (1, 4, '09:00', '18:00', 1),
    (1, 5, '09:00', '18:00', 1),
    (2, 2, '10:00', '19:00', 1),
    (2, 3, '10:00', '19:00', 1),
    (2, 4, '10:00', '19:00', 1),
    (2, 6, '10:00', '17:00', 1),
    (3, 1, '08:00', '16:00', 0),
    (3, 2, '08:00', '16:00', 0);

-- Справочник услуг
INSERT INTO services (name, duration_min, price, is_active) VALUES
    ('Замена масла и масляного фильтра', 45, 2500.0, 1),
    ('Компьютерная диагностика ЭБУ', 60, 2200.0, 1),
    ('Замена тормозных колодок (ось)', 90, 3800.0, 1),
    ('Сезонный шиномонтаж (4 колеса)', 60, 3200.0, 1),
    ('Диагностика подвески', 45, 1800.0, 1);

-- Предварительные записи
INSERT INTO appointments (master_id, client_name, client_phone, car_model, license_plate, scheduled_start, scheduled_end, status, notes) VALUES
    (1, 'Орлов Павел Николаевич', '+79002220001', 'Toyota Camry', 'А123ВС77', '2026-12-14 10:00', '2026-12-14 11:30', 'scheduled', 'Шум спереди слева'),
    (2, 'Соколова Елена Сергеевна', '+79002220002', 'Kia Rio', 'Е456КМ13', '2026-12-15 11:00', '2026-12-15 12:00', 'scheduled', 'Ошибка ABS'),
    (1, 'Морозов Виктор Иванович', '+79002220003', 'Hyundai Solaris', 'М789ТХ52', '2026-12-05 09:30', '2026-12-05 10:15', 'completed', 'Плановое ТО');

-- Услуги в записях
INSERT INTO appointment_services (appointment_id, service_id, price_at_booking, duration_min) VALUES
    (1, 3, 3800.0, 90),
    (2, 2, 2200.0, 60),
    (3, 1, 2500.0, 45);

-- Фактически выполненные работы (включая работы уволенного мастера №3)
INSERT INTO completed_works (master_id, service_id, appointment_id, performed_at, actual_price, commission_rate_snapshot, notes) VALUES
    (1, 1, 3, '2026-12-05 10:15:00', 2500.0, 35.0, 'Выполнено по записи #3'),
    (1, 5, NULL, '2026-12-07 14:20:00', 1800.0, 35.0, 'Внеплановый осмотр'),
    (2, 2, NULL, '2026-12-08 16:00:00', 2200.0, 40.0, 'Чтение ошибок'),
    (3, 4, NULL, '2025-10-15 12:30:00', 3200.0, 30.0, 'Работа выполнена до увольнения мастера');

COMMIT;
