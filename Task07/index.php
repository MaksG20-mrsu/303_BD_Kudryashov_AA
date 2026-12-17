<?php

declare(strict_types=1);

$candidates = [
    __DIR__ . '/sto.db',
    __DIR__ . '/../Task06/sto.db',
    __DIR__ . '/database.sqlite',
];

$dbPath = null;
foreach ($candidates as $candidate) {
    if (is_file($candidate)) {
        $dbPath = $candidate;
        break;
    }
}

$errorMessage = null;
$masters = [];
$completedServices = [];
$selectedMasterId = null;

$rawMasterId = $_GET['master_id'] ?? '';
if (is_string($rawMasterId) && trim($rawMasterId) !== '') {
    if (filter_var(trim($rawMasterId), FILTER_VALIDATE_INT) !== false) {
        $selectedMasterId = (int) trim($rawMasterId);
    } else {
        $errorMessage = 'Некорректный параметр фильтра по мастеру. Показаны все записи.';
    }
}

try {
    if ($dbPath === null) {
        throw new RuntimeException('Файл базы данных SQLite не найден.');
    }

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    $mastersStmt = $pdo->query('SELECT id, full_name, is_active FROM masters ORDER BY id ASC');
    $masters = $mastersStmt->fetchAll();

    $validMasterIds = [];
    foreach ($masters as $master) {
        $validMasterIds[(int) $master['id']] = true;
    }

    if ($selectedMasterId !== null && !isset($validMasterIds[$selectedMasterId])) {
        $errorMessage = 'Выбранный мастер не найден в базе данных. Показаны все записи.';
        $selectedMasterId = null;
    }

    $sql = <<<'SQL'
        SELECT
            m.id AS master_id,
            m.full_name,
            cw.performed_at,
            s.name AS service_name,
            cw.actual_price
        FROM completed_works cw
        INNER JOIN masters m ON m.id = cw.master_id
        INNER JOIN services s ON s.id = cw.service_id
    SQL;

    $params = [];
    if ($selectedMasterId !== null) {
        $sql .= ' WHERE m.id = :master_id';
        $params[':master_id'] = $selectedMasterId;
    }

    $sql .= ' ORDER BY m.full_name COLLATE NOCASE ASC, cw.performed_at ASC, cw.id ASC';

    $worksStmt = $pdo->prepare($sql);
    $worksStmt->execute($params);
    $completedServices = $worksStmt->fetchAll();
} catch (Throwable $exception) {
    $errorMessage = $exception->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оказанные услуги СТО</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 32px;
            background-color: #f7f8fa;
            color: #1f2937;
        }
        h1 {
            margin-bottom: 16px;
        }
        .filter-form {
            margin-bottom: 20px;
            padding: 14px 16px;
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            display: inline-flex;
            gap: 12px;
            align-items: center;
        }
        select, button {
            padding: 6px 10px;
            font-size: 14px;
        }
        .alert {
            padding: 10px 14px;
            margin-bottom: 16px;
            border-radius: 6px;
            background: #fef3c7;
            border: 1px solid #f59e0b;
            color: #78350f;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: #ffffff;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 8px 12px;
            text-align: left;
        }
        th {
            background-color: #e5e7eb;
        }
    </style>
</head>
<body>
    <h1>Список оказанных услуг мастерами СТО</h1>

    <?php if ($errorMessage !== null): ?>
        <div class="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="get" action="" class="filter-form">
        <label for="master_id">Мастер:</label>
        <select name="master_id" id="master_id">
            <option value="">Все мастера</option>
            <?php foreach ($masters as $master): ?>
                <?php $masterId = (int) $master['id']; ?>
                <option value="<?= $masterId ?>"<?= ($selectedMasterId === $masterId) ? ' selected' : '' ?>>
                    <?= htmlspecialchars($masterId . ' — ' . $master['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Показать</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>№ мастера</th>
                <th>ФИО</th>
                <th>Дата работы</th>
                <th>Услуга</th>
                <th>Стоимость</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($completedServices === []): ?>
                <tr>
                    <td colspan="5">Записи об оказанных услугах отсутствуют.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($completedServices as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $row['master_id'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['performed_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['service_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(number_format((float) $row['actual_price'], 2, '.', ' ') . ' руб.', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>