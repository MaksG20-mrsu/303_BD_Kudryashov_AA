<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/db.php';

$error = null;
$success = null;
$services = [];
$mastersList = [];

$fullName = '';
$specialization = 'Универсальный мастер';
$phone = '';
$commissionRate = '0.30';
$hiredAt = date('Y-m-d');
$selectedServiceIds = [];

try {
    $pdo = getDbConnection();
    $services = $pdo->query('SELECT id, name, duration_min, price FROM services WHERE is_active = 1 ORDER BY name ASC')->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $specialization = trim((string) ($_POST['specialization'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $commissionRate = trim((string) ($_POST['commission_rate'] ?? '0.30'));
        $hiredAt = trim((string) ($_POST['hired_at'] ?? date('Y-m-d')));
        $rawServices = $_POST['service_ids'] ?? [];

        if (is_array($rawServices)) {
            foreach ($rawServices as $sid) {
                if (filter_var($sid, FILTER_VALIDATE_INT) !== false && (int) $sid > 0) {
                    $selectedServiceIds[] = (int) $sid;
                }
            }
            $selectedServiceIds = array_values(array_unique($selectedServiceIds));
        }

        $rateFloat = filter_var($commissionRate, FILTER_VALIDATE_FLOAT);

        if ($fullName === '') {
            $error = 'Укажите ФИО мастера.';
        } elseif ($phone === '') {
            $error = 'Укажите контактный телефон.';
        } elseif ($rateFloat === false || $rateFloat < 0 || $rateFloat > 1) {
            $error = 'Ставка комиссии должна быть числом от 0 до 1 (например, 0.30).';
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hiredAt)) {
            $error = 'Укажите корректную дату приёма (ГГГГ-ММ-ДД).';
        } elseif ($selectedServiceIds === []) {
            $error = 'Выберите хотя бы одну услугу, которую может выполнять мастер.';
        } else {
            $pdo->beginTransaction();
            try {
                $insertMaster = $pdo->prepare(
                    'INSERT INTO masters (full_name, specialization, phone, commission_rate, hired_at, is_active)
                     VALUES (:full_name, :specialization, :phone, :commission_rate, :hired_at, 1)'
                );
                $insertMaster->execute([
                    ':full_name' => $fullName,
                    ':specialization' => $specialization !== '' ? $specialization : 'Универсальный мастер',
                    ':phone' => $phone,
                    ':commission_rate' => (float) $rateFloat,
                    ':hired_at' => $hiredAt,
                ]);

                $newMasterId = (int) $pdo->lastInsertId();

                $insertLink = $pdo->prepare(
                    'INSERT OR IGNORE INTO master_services (master_id, service_id) VALUES (:master_id, :service_id)'
                );
                foreach ($selectedServiceIds as $serviceId) {
                    $insertLink->execute([
                        ':master_id' => $newMasterId,
                        ':service_id' => $serviceId,
                    ]);
                }

                $pdo->commit();
                $success = "Мастер «{$fullName}» (ID #{$newMasterId}) добавлен и привязан к выбранным услугам.";
                $fullName = '';
                $phone = '';
                $selectedServiceIds = [];
            } catch (Throwable $txErr) {
                $pdo->rollBack();
                throw $txErr;
            }
        }
    }

    $mastersList = $pdo->query(
        "SELECT m.id, m.full_name, m.specialization, m.phone, GROUP_CONCAT(s.name, ', ') AS services_list
         FROM masters m
         LEFT JOIN master_services ms ON ms.master_id = m.id
         LEFT JOIN services s ON s.id = ms.service_id
         GROUP BY m.id
         ORDER BY m.id DESC"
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
    <title>Мастер и выполняемые работы</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 820px; margin: 32px auto; padding: 0 16px; background: #f5f7fa; color: #1f2937; }
        .card { background: #fff; border: 1px solid #d1d5db; border-radius: 8px; padding: 20px; margin-bottom: 20px; }
        .field { margin-bottom: 14px; }
        label.block { display: block; font-weight: bold; margin-bottom: 6px; }
        input[type="text"], input[type="date"], input[type="number"] { width: 100%; max-width: 420px; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px; box-sizing: border-box; }
        .checkbox-group { display: grid; gap: 6px; padding: 10px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; max-width: 420px; }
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
        <h1>Добавление мастера и привязка работ</h1>

        <?php if ($error !== null): ?>
            <div class="alert-err"><?= h($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== null): ?>
            <div class="alert-ok"><?= h($success) ?></div>
        <?php endif; ?>

        <form method="post" action="">
            <div class="field">
                <label class="block" for="full_name">ФИО мастера *</label>
                <input type="text" id="full_name" name="full_name" value="<?= h($fullName) ?>" required>
            </div>

            <div class="field">
                <label class="block" for="specialization">Специализация</label>
                <input type="text" id="specialization" name="specialization" value="<?= h($specialization) ?>">
            </div>

            <div class="field">
                <label class="block" for="phone">Телефон *</label>
                <input type="text" id="phone" name="phone" value="<?= h($phone) ?>" required>
            </div>

            <div class="field">
                <label class="block" for="commission_rate">Ставка комиссии (0..1) *</label>
                <input type="number" step="0.01" min="0" max="1" id="commission_rate" name="commission_rate" value="<?= h($commissionRate) ?>" required>
            </div>

            <div class="field">
                <label class="block" for="hired_at">Дата приёма на работу *</label>
                <input type="date" id="hired_at" name="hired_at" value="<?= h($hiredAt) ?>" required>
            </div>

            <div class="field">
                <label class="block">Выполняемые работы (услуги) *</label>
                <div class="checkbox-group">
                    <?php foreach ($services as $srv): ?>
                        <?php $sid = (int) $srv['id']; ?>
                        <label>
                            <input type="checkbox" name="service_ids[]" value="<?= $sid ?>" <?= in_array($sid, $selectedServiceIds, true) ? 'checked' : '' ?>>
                            <?= h($srv['name']) ?> (<?= (int) $srv['duration_min'] ?> мин, <?= number_format((float) $srv['price'], 0, '.', ' ') ?> руб.)
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <button type="submit">Сохранить мастера</button>
        </form>
    </div>

    <div class="card">
        <h2>Текущие мастера и их услуги</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>ФИО</th>
                    <th>Специализация</th>
                    <th>Телефон</th>
                    <th>Доступные услуги</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($mastersList as $m): ?>
                    <tr>
                        <td><?= (int) $m['id'] ?></td>
                        <td><?= h($m['full_name']) ?></td>
                        <td><?= h($m['specialization']) ?></td>
                        <td><?= h($m['phone']) ?></td>
                        <td><?= h($m['services_list'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
