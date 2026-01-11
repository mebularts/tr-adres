<?php

declare(strict_types=1);

use Mebularts\TrAdres\Exception\TrAdresException;
use Mebularts\TrAdres\TrAdres;

$autoloads = [
    __DIR__ . '/../../../vendor/autoload.php',          // repo kökü
    __DIR__ . '/../../../../../../autoload.php',        // paket vendor/mebularts/tr-adres içinden
];
foreach ($autoloads as $file) {
    if (is_file($file)) {
        require $file;
        break;
    }
}
if (!class_exists(TrAdres::class)) {
    http_response_code(500);
    echo json_encode(['error' => 'Autoload bulunamadı. Lütfen composer install çalıştırın.'], JSON_UNESCAPED_UNICODE);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$op = $_GET['op'] ?? 'iller';
$case = $_GET['case'] ?? 'title';
$tr = TrAdres::auto();

try {
    $payload = match ($op) {
        'iller' => $tr->iller($case),
        'ilceler' => $tr->ilceler((int) ($_GET['il'] ?? 0), $case),
        'mahalleler' => $tr->mahalleler((int) ($_GET['ilce'] ?? 0), $case),
        'yollar' => $tr->yollarByIlce(
            (int) ($_GET['ilce'] ?? 0),
            isset($_GET['mahalle']) ? (int) $_GET['mahalle'] : null,
            $case
        ),
        default => throw new TrAdresException('Geçersiz op parametresi.'),
    };

    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
} catch (TrAdresException $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Sunucu hatası: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
