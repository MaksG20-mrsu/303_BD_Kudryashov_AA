<?php

declare(strict_types=1);

function getDbConnection(): PDO
{
    $dbPath = dirname(__DIR__) . '/data/sto.db';
    if (!is_file($dbPath)) {
        throw new RuntimeException('Файл базы данных не найден: ' . $dbPath);
    }

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    return $pdo;
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dayNamesMap(): array
{
    return [
        1 => 'Понедельник',
        2 => 'Вторник',
        3 => 'Среда',
        4 => 'Четверг',
        5 => 'Пятница',
        6 => 'Суббота',
        7 => 'Воскресенье',
    ];
}

function getAvailableSlots(PDO $pdo, int $masterId, string $dateStr, int $durationMin): array
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
        return [];
    }

    $timestamp = strtotime($dateStr);
    if ($timestamp === false || date('Y-m-d', $timestamp) !== $dateStr) {
        return [];
    }

    $dayOfWeek = (int) date('N', $timestamp); // 1..7

    $stmt = $pdo->prepare(
        'SELECT start_time, end_time, is_working
         FROM work_schedules
         WHERE master_id = :master_id AND day_of_week = :day_of_week'
    );
    $stmt->execute([
        ':master_id' => $masterId,
        ':day_of_week' => $dayOfWeek,
    ]);
    $schedules = $stmt->fetchAll();

    if ($schedules === []) {
        return [];
    }

    $busyStmt = $pdo->prepare(
        "SELECT a.scheduled_time, COALESCE(s.duration_min, 60) AS duration_min
         FROM appointments a
         LEFT JOIN services s ON s.id = a.service_id
         WHERE a.master_id = :master_id
           AND a.scheduled_date = :scheduled_date
           AND a.status != 'cancelled'"
    );
    $busyStmt->execute([
        ':master_id' => $masterId,
        ':scheduled_date' => $dateStr,
    ]);
    $busyRows = $busyStmt->fetchAll();

    $busyIntervals = [];
    foreach ($busyRows as $row) {
        $parts = explode(':', (string) $row['scheduled_time']);
        if (count($parts) >= 2) {
            $startMin = ((int) $parts[0]) * 60 + ((int) $parts[1]);
            $dur = max(15, (int) $row['duration_min']);
            $busyIntervals[] = [$startMin, $startMin + $dur];
        }
    }

    $stepMin = 30;
    $jobDuration = max(15, $durationMin);
    $slots = [];

    foreach ($schedules as $sch) {
        if ((int) $sch['is_working'] !== 1) {
            continue;
        }
        $sParts = explode(':', (string) $sch['start_time']);
        $eParts = explode(':', (string) $sch['end_time']);
        if (count($sParts) < 2 || count($eParts) < 2) {
            continue;
        }

        $winStart = ((int) $sParts[0]) * 60 + ((int) $sParts[1]);
        $winEnd = ((int) $eParts[0]) * 60 + ((int) $eParts[1]);

        for ($cur = $winStart; $cur + $jobDuration <= $winEnd; $cur += $stepMin) {
            $slotEnd = $cur + $jobDuration;
            $conflict = false;
            foreach ($busyIntervals as [$bStart, $bEnd]) {
                if ($cur < $bEnd && $slotEnd > $bStart) {
                    $conflict = true;
                    break;
                }
            }
            if (!$conflict) {
                $hh = str_pad((string) intdiv($cur, 60), 2, '0', STR_PAD_LEFT);
                $mm = str_pad((string) ($cur % 60), 2, '0', STR_PAD_LEFT);
                $slots[] = $hh . ':' . $mm;
            }
        }
    }

    return array_values(array_unique($slots));
}
