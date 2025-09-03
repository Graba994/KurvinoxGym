<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Plik: koks/api_get_user_plans.php
session_start();
require_once 'includes/functions.php';

// Zabezpieczenie: tylko zalogowany użytkownik może z tego korzystać
if (!isset($_SESSION['user_id'])) {
    http_response_code(403); // Forbidden
    echo json_encode(['error' => 'Brak autoryzacji']);
    exit();
}

// Pobierz ID użytkownika, którego plany chcemy zobaczyć
$targetUserId = $_GET['user_id'] ?? null;

if (!$targetUserId) {
    http_response_code(400); // Bad Request
    echo json_encode(['error' => 'Nie podano ID użytkownika']);
    exit();
}

// Pobierz plany i zwróć jako JSON
$plans = get_user_plans($targetUserId);

header('Content-Type: application/json');
echo json_encode($plans);