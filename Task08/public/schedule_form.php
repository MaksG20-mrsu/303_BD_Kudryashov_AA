<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/db.php';

$error = null;
$success = null;
$masters = [];
$schedules = [];
$dayNames = dayNamesMap();

$masterId = 0;
$dayOfWeek = 1;
$startTime = '09:00';
$endTime = '18:00';
$isWorking = 1;

try {
    $pdo = getDbConnection();
    $masters = $pdo->query('SELECT id, full_name FROM masters WHERE is_active = 1 ORDER BY full_name ASC')->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $masterId = (int) ($_POST['master_id'] ?? 0);
        $dayOfWeek = (int) ($_POST['day_of_week'] ?? 1);
        $startTime = trim((string) ($_POST['start_time'] ?? '09:00'));
        $endTime = trim((string) ($_POST['end_time'] ?? '18:00'));
        $isWorking = isset($_POST['is_working']) ? 1 : 0;

        $checkMaster = $pdo->prepare('SELECT id FROM masters WHERE id = :id AND is_active = 1');
        $checkMaster->execute([':id' => $masterId]);

        if ($checkMaster->fetch() === false) {
            $error = 'Выберите корректного мастера из списка.';
        } elseif (!isset($dayNames[$dayOfWeek])) {
            $error = 'Выберите корректный день недели.';
        } elseif (!preg_match('/^\d{2}:\d{2}$/', $startTime) || !preg_match('/^\d{2}:\d{2}$/', $endTime)) {
            $error = 'Время должно быть указано в формате ЧЧ:ММ.';
        } elseif ($isWorking === 1 && strcmp($startTime, $endTime) >= 0) {
            $error = 'Время окончания смены должно быть позже времени начала.';
        } else {
            $existingStmt = $pdo->prepare(
                'SELECT id FROM work_schedules WHERE master_id = :master_id AND day_of_week = :day_of_week LIMIT 1'
            );
            $existingStmt->execute([
                ':master_id' => $masterId,
                ':day_of_week' => $dayOfWeek,
            ]);
            $existingId = $existingStmt->fetchColumn();

            if ($existingId !== false) {
                $upd = $pdo->prepare(
                    'UPDATE work_schedules
                     SET start_time = :start_time, end_time = :end_time, is_working = :is_working
                     WHERE id = :id'
                );
                $upd->execute([
                    ':start_time' => $startTime,
                    ':end_time' => $endTime,
                    ':is_working' => $isWorking,
                    ':id' => (int) $existingId,
                ]);
                $success = 'График мастера обновлён.';
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO work_schedules (master_id, day_of_week, start_time, end_time, is_working)
                     VALUES (:master_id, :day_of_week, :start_time, :end_time, :is_working)'
                );
                $ins->execute([
                    ':master_id' => $masterId,
                    ':day_of_week' => $dayOfWeek,
                    ':start_time' => $startTime,
                    ':end_time' => $endTime,
                    ':is_working' => $isWorking,
                ]);
                $success = 'Новая запись графика добавлена.';
            }
        }
    }

    $schedules = $pdo->query(
        'SELECT ws.id, m.full_name, ws.day_of_week, ws.start_time, ws.end_time, ws.is_working
         FROM work_schedules ws
         INNER JOIN masters m ON m.id = ws.master_id
         ORDER BY m.full_name ASC, ws.day_of_week ASC'
    )->fetchAll();
} catch (Throwable $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>График работы мастеров</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 820px; margin: 32px auto; padding: 0 16px; background: #f5f7fa; color: #1f2937; }
        .card { background: #fff; border: 1px solid #d1d5db; border-radius: 8px; padding: 20px; margin-bottom: 20px; }
        .field { margin-bottom: 14px; }
        label.block { display: block; font-weight: bold; margin-bottom: 6px; }
        select, input[type="time"] { padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px; min-width: 240px; }
        button { padding: 10px 18px; background: #2563eb; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        button:hover { background: #1d4ed8; }
        .alert-err { background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 10px 14px; border-radius: 6px; margin-bottom: 14px; }
        .alert-ok { background: #f0fdf4; border: 1px solid #86efac; color: #166534; padding: 10px 14px; border-radius: 6px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #d1d5db; padding: 8px 10px; text-align: left; font-size: 14px; }
        th { background: #f3f4f6; }
        .top-nav { margin-bottom: 14px; }
        .top-nav a { color: #2563eb; text-decoration: none; }
    </style>
</head>
<body>
    <div class="top-nav"><a href="index.php">← На главную</a></div>

    <div class="card">
        <h1>График работы мастера</h1>

        <?php if ($error !== null): ?>
            <div class="alert-err"><?= h($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== null): ?>
            <div class="alert-ok"><?= h($success) ?></div>
        <?php endif; ?>

        <form method="post" action="">
            <div class="field">
                <label class="block" for="master_id">Мастер *</label>
                <select id="master_id" name="master_id" required>
                    <option value="">-- выберите мастера --</option>
                    <?php foreach ($masters as $m): ?>
                        <?php $mid = (int) $m['id']; ?>
                        <option value="<?= $mid ?>" <?= $masterId === $mid ? 'selected' : '' ?>><?= h($m['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label class="block" for="day_of_week">День недели *</label>
                <select id="day_of_week" name="day_of_week" required>
                    <?php foreach ($dayNames as $num => $dName): ?>
                        <option value="<?= $num ?>" <?= $dayOfWeek === $num ? 'selected' : '' ?>><?= h($dName) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label class="block" for="start_time">Начало смены *</label>
                <input type="time" id="start_time" name="start_time" value="<?= h($startTime) ?>" required>
            </div>

            <div class="field">
                <label class="block" for="end_time">Окончание смены *</label>
                <input type="time" id="end_time" name="end_time" value="<?= h($endTime) ?>" required>
            </div>

            <div class="field">
                <label>
                    <input type="checkbox" name="is_working" value="1" <?= $isWorking === 1 ? 'checked' : '' ?>>
                    Рабочий день
                </label>
            </div>

            <button type="submit">Сохранить график</button>
        </form>
    </div>

    <div class="card">
        <h2>Действующие графики</h2>
        <table>
            <thead>
                <tr>
                    <th>Мастер</th>
                    <th>День недели</th>
                    <th>Время работы</th>
                    <th>Статус</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($schedules as $s): ?>
                    <tr>
                        <td><?= h($s['full_name']) ?></td>
                        <td><?= h($dayNames[(int) $s['day_of_week']] ?? (string) $s['day_of_week']) ?></td>
                        <td><?= h($s['start_time']) ?> — <?= h($s['end_time']) ?></td>
                        <td><?= (int) $s['is_working'] === 1 ? 'Рабочий' : 'Выходной' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
