<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/db.php';

$error = null;
$success = null;
$services = [];
$eligibleMasters = [];
$availableSlots = [];
$appointmentsList = [];

$selectedServiceId = (int) ($_REQUEST['service_id'] ?? 0);
$selectedMasterId = (int) ($_REQUEST['master_id'] ?? 0);
$scheduledDate = trim((string) ($_REQUEST['scheduled_date'] ?? date('Y-m-d')));
$scheduledTime = trim((string) ($_REQUEST['scheduled_time'] ?? ''));
$clientName = trim((string) ($_POST['client_name'] ?? ''));
$clientPhone = trim((string) ($_POST['client_phone'] ?? ''));
$carModel = trim((string) ($_POST['car_model'] ?? ''));
$licensePlate = trim((string) ($_POST['license_plate'] ?? ''));
$notes = trim((string) ($_POST['notes'] ?? ''));

$isSubmitAction = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_appointment']));

try {
    $pdo = getDbConnection();
    $services = $pdo->query('SELECT id, name, duration_min, price FROM services WHERE is_active = 1 ORDER BY name ASC')->fetchAll();

    $selectedService = null;
    foreach ($services as $srv) {
        if ((int) $srv['id'] === $selectedServiceId) {
            $selectedService = $srv;
            break;
        }
    }

    if ($selectedService !== null) {
        $mStmt = $pdo->prepare(
            'SELECT m.id, m.full_name, m.specialization
             FROM masters m
             INNER JOIN master_services ms ON ms.master_id = m.id
             WHERE ms.service_id = :service_id AND m.is_active = 1
             ORDER BY m.full_name ASC'
        );
        $mStmt->execute([':service_id' => $selectedServiceId]);
        $eligibleMasters = $mStmt->fetchAll();

        $validMaster = false;
        foreach ($eligibleMasters as $em) {
            if ((int) $em['id'] === $selectedMasterId) {
                $validMaster = true;
                break;
            }
        }
        if (!$validMaster) {
            $selectedMasterId = 0;
        }
    } else {
        $selectedServiceId = 0;
        $selectedMasterId = 0;
    }

    if ($selectedService !== null && $selectedMasterId > 0) {
        $availableSlots = getAvailableSlots(
            $pdo,
            $selectedMasterId,
            $scheduledDate,
            (int) $selectedService['duration_min']
        );
        if (!in_array($scheduledTime, $availableSlots, true)) {
            $scheduledTime = $availableSlots[0] ?? '';
        }
    }

    if ($isSubmitAction) {
        if ($selectedService === null) {
            $error = 'Сначала выберите услугу.';
        } elseif ($selectedMasterId <= 0) {
            $error = 'Выберите мастера, оказывающего выбранную услугу.';
        } elseif ($scheduledTime === '' || !in_array($scheduledTime, $availableSlots, true)) {
            $error = 'Выберите доступное время из списка.';
        } elseif ($clientName === '' || $clientPhone === '' || $carModel === '' || $licensePlate === '') {
            $error = 'Заполните имя клиента, телефон, марку автомобиля и госномер.';
        } else {
            $insApp = $pdo->prepare(
                'INSERT INTO appointments (
                    master_id, service_id, client_name, client_phone,
                    car_model, license_plate, scheduled_date, scheduled_time, status, notes
                 ) VALUES (
                    :master_id, :service_id, :client_name, :client_phone,
                    :car_model, :license_plate, :scheduled_date, :scheduled_time, :status, :notes
                 )'
            );
            $insApp->execute([
                ':master_id' => $selectedMasterId,
                ':service_id' => $selectedServiceId,
                ':client_name' => $clientName,
                ':client_phone' => $clientPhone,
                ':car_model' => $carModel,
                ':license_plate' => strtoupper($licensePlate),
                ':scheduled_date' => $scheduledDate,
                ':scheduled_time' => $scheduledTime,
                ':status' => 'booked',
                ':notes' => $notes !== '' ? $notes : null,
            ]);

            $success = "Клиент {$clientName} записан на {$scheduledDate} в {$scheduledTime}.";
            $clientName = '';
            $clientPhone = '';
            $carModel = '';
            $licensePlate = '';
            $notes = '';

            $availableSlots = getAvailableSlots(
                $pdo,
                $selectedMasterId,
                $scheduledDate,
                (int) $selectedService['duration_min']
            );
            $scheduledTime = $availableSlots[0] ?? '';
        }
    }

    $appointmentsList = $pdo->query(
        'SELECT a.id, a.scheduled_date, a.scheduled_time, a.client_name, a.client_phone,
                a.car_model, a.license_plate, m.full_name AS master_name, s.name AS service_name
         FROM appointments a
         INNER JOIN masters m ON m.id = a.master_id
         INNER JOIN services s ON s.id = a.service_id
         ORDER BY a.scheduled_date DESC, a.scheduled_time DESC, a.id DESC'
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
    <title>Предварительная запись к мастеру</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 900px; margin: 32px auto; padding: 0 16px; background: #f5f7fa; color: #1f2937; }
        .card { background: #fff; border: 1px solid #d1d5db; border-radius: 8px; padding: 20px; margin-bottom: 20px; }
        .field { margin-bottom: 14px; }
        label.block { display: block; font-weight: bold; margin-bottom: 6px; }
        select, input[type="text"], input[type="date"] { padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px; width: 100%; max-width: 420px; box-sizing: border-box; }
        button { padding: 10px 18px; background: #2563eb; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        button:hover { background: #1d4ed8; }
        .alert-err { background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 10px 14px; border-radius: 6px; margin-bottom: 14px; }
        .alert-ok { background: #f0fdf4; border: 1px solid #86efac; color: #166534; padding: 10px 14px; border-radius: 6px; margin-bottom: 14px; }
        .hint { font-size: 13px; color: #6b7280; margin-top: 4px; }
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
        <h1>Предварительная запись к мастеру</h1>

        <?php if ($error !== null): ?>
            <div class="alert-err"><?= h($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== null): ?>
            <div class="alert-ok"><?= h($success) ?></div>
        <?php endif; ?>

        <form method="post" action="">
            <div class="field">
                <label class="block" for="service_id">1. Услуга *</label>
                <select id="service_id" name="service_id" onchange="this.form.submit()" required>
                    <option value="">-- сначала выберите услугу --</option>
                    <?php foreach ($services as $srv): ?>
                        <?php $sid = (int) $srv['id']; ?>
                        <option value="<?= $sid ?>" <?= $selectedServiceId === $sid ? 'selected' : '' ?>>
                            <?= h($srv['name']) ?> (<?= (int) $srv['duration_min'] ?> мин)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label class="block" for="master_id">2. Мастер (оказывает выбранную услугу) *</label>
                <select id="master_id" name="master_id" onchange="this.form.submit()" <?= $selectedServiceId <= 0 ? 'disabled' : '' ?> required>
                    <option value="">-- выберите мастера --</option>
                    <?php foreach ($eligibleMasters as $em): ?>
                        <?php $mid = (int) $em['id']; ?>
                        <option value="<?= $mid ?>" <?= $selectedMasterId === $mid ? 'selected' : '' ?>>
                            <?= h($em['full_name']) ?> (<?= h($em['specialization']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($selectedServiceId > 0 && $eligibleMasters === []): ?>
                    <div class="hint">Для выбранной услуги пока нет привязанных мастеров.</div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label class="block" for="scheduled_date">3. Дата визита *</label>
                <input type="date" id="scheduled_date" name="scheduled_date" value="<?= h($scheduledDate) ?>" onchange="this.form.submit()" <?= $selectedMasterId <= 0 ? 'disabled' : '' ?> required>
            </div>

            <div class="field">
                <label class="block" for="scheduled_time">4. Доступное время *</label>
                <select id="scheduled_time" name="scheduled_time" <?= ($selectedMasterId <= 0 || $availableSlots === []) ? 'disabled' : '' ?> required>
                    <?php if ($availableSlots === []): ?>
                        <option value="">-- нет свободных слотов --</option>
                    <?php else: ?>
                        <?php foreach ($availableSlots as $slot): ?>
                            <option value="<?= h($slot) ?>" <?= $scheduledTime === $slot ? 'selected' : '' ?>><?= h($slot) ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="field">
                <label class="block" for="client_name">ФИО клиента *</label>
                <input type="text" id="client_name" name="client_name" value="<?= h($clientName) ?>" required>
            </div>

            <div class="field">
                <label class="block" for="client_phone">Телефон клиента *</label>
                <input type="text" id="client_phone" name="client_phone" value="<?= h($clientPhone) ?>" required>
            </div>

            <div class="field">
                <label class="block" for="car_model">Марка и модель автомобиля *</label>
                <input type="text" id="car_model" name="car_model" value="<?= h($carModel) ?>" required>
            </div>

            <div class="field">
                <label class="block" for="license_plate">Госномер *</label>
                <input type="text" id="license_plate" name="license_plate" value="<?= h($licensePlate) ?>" required>
            </div>

            <div class="field">
                <label class="block" for="notes">Примечание</label>
                <input type="text" id="notes" name="notes" value="<?= h($notes) ?>">
            </div>

            <button type="submit" name="save_appointment" value="1">Записать клиента</button>
        </form>
    </div>

    <div class="card">
        <h2>Созданные предварительные записи</h2>
        <table>
            <thead>
                <tr>
                    <th>Дата и время</th>
                    <th>Мастер</th>
                    <th>Услуга</th>
                    <th>Клиент</th>
                    <th>Автомобиль</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($appointmentsList as $app): ?>
                    <tr>
                        <td><?= h($app['scheduled_date']) ?> <?= h($app['scheduled_time']) ?></td>
                        <td><?= h($app['master_name']) ?></td>
                        <td><?= h($app['service_name']) ?></td>
                        <td><?= h($app['client_name']) ?> (<?= h($app['client_phone']) ?>)</td>
                        <td><?= h($app['car_model']) ?> [<?= h($app['license_plate']) ?>]</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
