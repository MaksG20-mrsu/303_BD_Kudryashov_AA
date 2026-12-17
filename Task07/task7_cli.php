<?php

declare(strict_types=1);

function resolveDatabasePath(): string
{
    $candidates = [
        __DIR__ . '/sto.db',
        __DIR__ . '/../Task06/sto.db',
        __DIR__ . '/database.sqlite',
    ];

    foreach ($candidates as $path) {
        if (is_file($path)) {
            return $path;
        }
    }

    throw new RuntimeException('Database file not found. Expected Task07/sto.db or Task06/sto.db.');
}

function createPdoConnection(string $dbPath): PDO
{
    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    return $pdo;
}

function fetchMasters(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, full_name, is_active FROM masters ORDER BY id ASC');

    return $stmt->fetchAll();
}

function fetchCompletedServices(PDO $pdo, ?int $masterId): array
{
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
    if ($masterId !== null) {
        $sql .= ' WHERE m.id = :master_id';
        $params[':master_id'] = $masterId;
    }

    $sql .= ' ORDER BY m.full_name COLLATE NOCASE ASC, cw.performed_at ASC, cw.id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function mbStrWidthSafe(string $value): int
{
    if (function_exists('mb_strwidth')) {
        return mb_strwidth($value, 'UTF-8');
    }

    return strlen($value);
}

function padCell(string $value, int $width): string
{
    $currentWidth = mbStrWidthSafe($value);
    $spaces = max(0, $width - $currentWidth);

    return $value . str_repeat(' ', $spaces);
}

function printAsciiTable(array $headers, array $rows): void
{
    $widths = [];
    foreach ($headers as $idx => $header) {
        $widths[$idx] = mbStrWidthSafe($header);
    }

    foreach ($rows as $row) {
        foreach (array_values($row) as $idx => $cell) {
            $cellStr = (string) $cell;
            $widths[$idx] = max($widths[$idx] ?? 0, mbStrWidthSafe($cellStr));
        }
    }

    $border = '+';
    foreach ($widths as $w) {
        $border .= str_repeat('-', $w + 2) . '+';
    }

    echo $border . PHP_EOL;
    echo '|';
    foreach ($headers as $idx => $header) {
        echo ' ' . padCell($header, $widths[$idx]) . ' |';
    }
    echo PHP_EOL . $border . PHP_EOL;

    if ($rows === []) {
        $totalInnerWidth = array_sum($widths) + (count($widths) * 3) - 1;
        echo '|' . padCell(' Нет данных по выбранному фильтру', max(0, $totalInnerWidth)) . '|' . PHP_EOL;
        echo $border . PHP_EOL;

        return;
    }

    foreach ($rows as $row) {
        echo '|';
        foreach (array_values($row) as $idx => $cell) {
            echo ' ' . padCell((string) $cell, $widths[$idx]) . ' |';
        }
        echo PHP_EOL;
    }
    echo $border . PHP_EOL;
}

function promptMasterFilter(array $masters): ?int
{
    $allowedIds = [];
    echo "Список мастеров в базе данных:\n";
    foreach ($masters as $master) {
        $id = (int) $master['id'];
        $allowedIds[$id] = true;
        $statusLabel = ((int) $master['is_active'] === 1) ? 'работает' : 'уволен';
        echo sprintf("  %d — %s (%s)\n", $id, $master['full_name'], $statusLabel);
    }
    echo "\nВведите номер мастера для фильтрации или нажмите Enter для вывода всех мастеров: ";

    while (true) {
        $input = fgets(STDIN);
        if ($input === false) {
            return null;
        }
        $trimmed = trim($input);

        if ($trimmed === '') {
            return null;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_INT) === false) {
            echo "Ошибка: введите целое число из списка мастеров или нажмите Enter: ";
            continue;
        }

        $candidateId = (int) $trimmed;
        if (!isset($allowedIds[$candidateId])) {
            echo "Ошибка: мастера с номером {$candidateId} нет в базе. Повторите ввод: ";
            continue;
        }

        return $candidateId;
    }
}

try {
    $dbPath = resolveDatabasePath();
    $pdo = createPdoConnection($dbPath);
    $masters = fetchMasters($pdo);

    if ($masters === []) {
        echo "В базе данных отсутствуют мастера.\n";
        exit(0);
    }

    $selectedMasterId = promptMasterFilter($masters);
    $records = fetchCompletedServices($pdo, $selectedMasterId);

    $formattedRows = [];
    foreach ($records as $rec) {
        $formattedRows[] = [
            (string) $rec['master_id'],
            (string) $rec['full_name'],
            (string) $rec['performed_at'],
            (string) $rec['service_name'],
            number_format((float) $rec['actual_price'], 2, '.', ' ') . ' руб.',
        ];
    }

    echo PHP_EOL;
    printAsciiTable(
        ['№ мастера', 'ФИО мастера', 'Дата работы', 'Услуга', 'Стоимость'],
        $formattedRows
    );
} catch (Throwable $e) {
    fwrite(STDERR, 'Ошибка выполнения: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}