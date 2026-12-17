<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/db.php';

$error = null;
$mastersCount = 0;
$schedulesCount = 0;
$appointmentsCount = 0;

try {
    $pdo = getDbConnection();
    $mastersCount = (int) $pdo->query('SELECT COUNT(*) FROM masters')->fetchColumn();
    $schedulesCount = (int) $pdo->query('SELECT COUNT(*) FROM work_schedules')->fetchColumn();
    $appointmentsCount = (int) $pdo->query('SELECT COUNT(*) FROM appointments')->fetchColumn();
} catch (Throwable $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>СТО — Лабораторная работа 8</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 820px; margin: 36px auto; padding: 0 16px; background: #f5f7fa; color: #1f2937; }
        .card { background: #fff; border: 1px solid #d1d5db; border-radius: 8px; padding: 20px; margin-bottom: 20px; }
        ul.nav-links { list-style: none; padding: 0; margin: 12px 0 0; display: grid; gap: 12px; }
        ul.nav-links a { display: block; padding: 12px 16px; background: #eff6ff; border: 1px solid #93c5fd; border-radius: 6px; color: #1d4ed8; text-decoration: none; font-weight: bold; }
        ul.nav-links a:hover { background: #dbeafe; }
        .stats { display: flex; gap: 24px; color: #4b5563; font-size: 14px; }
        .error { background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 12px; border-radius: 6px; margin-bottom: 16px; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Автосервис (СТО) — формы ввода данных</h1>
        <p>Выберите нужную форму для добавления записей в базу данных:</p>

        <?php if ($error !== null): ?>
            <div class="error"><?= h($error) ?></div>
        <?php endif; ?>

        <ul class="nav-links">
            <li><a href="master_form.php">1. Добавление мастера и привязка выполняемых работ (услуг)</a></li>
            <li><a href="schedule_form.php">2. Настройка графика работы мастера</a></li>
            <li><a href="appointment_form.php">3. Предварительная запись к мастеру</a></li>
        </ul>
    </div>

    <div class="card stats">
        <span>Мастеров в БД: <strong><?= $mastersCount ?></strong></span>
        <span>Записей графика: <strong><?= $schedulesCount ?></strong></span>
        <span>Предварительных записей: <strong><?= $appointmentsCount ?></strong></span>
    </div>
</body>
</html>
