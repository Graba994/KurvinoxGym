<?php
// Plik: koks/api/api_save_solo_session.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');

// --- ZABEZPIECZENIA ---
if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Brak autoryzacji.']);
    exit();
}

$userId = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

if ($data === null) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Nieprawidłowe dane JSON.']);
    exit();
}

// --- GŁÓWNA LOGIKA ---
// Poprawiona ścieżka, aby działała z folderu /api/
$sessionFilePath = __DIR__ . '/../data/solo_sessions/solo_' . $userId . '.json';

if (file_put_contents($sessionFilePath, json_encode($data, JSON_PRETTY_PRINT))) {
    echo json_encode(['success' => true, 'message' => 'Sesja zapisana.']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Błąd serwera podczas zapisu sesji.']);
}