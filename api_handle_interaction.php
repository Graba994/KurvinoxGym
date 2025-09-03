<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

session_start();
require_once 'includes/functions.php';

header('Content-Type: application/json');

// Zabezpieczenia
if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    echo json_encode(['error' => 'Brak autoryzacji']);
    exit();
}

// Pobierz dane z żądania
$data = json_decode(file_get_contents('php://input'), true);
$ownerId = $data['ownerId'] ?? null;
$workoutId = $data['workoutId'] ?? null;
$action = $data['action'] ?? null;
$commentText = $data['commentText'] ?? null;
$currentUserId = $_SESSION['user_id'];
$currentUserName = $_SESSION['user_name'];

if (!$ownerId || !$workoutId || !$action) {
    http_response_code(400);
    echo json_encode(['error' => 'Niekompletne dane']);
    exit();
}

// Wczytaj treningi właściciela
$ownerWorkouts = get_user_workouts($ownerId);
$workoutIndex = null;

// Znajdź odpowiedni trening
foreach ($ownerWorkouts as $index => $workout) {
    if ($workout['workout_id'] === $workoutId) {
        $workoutIndex = $index;
        break;
    }
}

if ($workoutIndex === null) {
    http_response_code(404);
    echo json_encode(['error' => 'Nie znaleziono treningu']);
    exit();
}

// Upewnij się, że sekcja interactions istnieje
if (!isset($ownerWorkouts[$workoutIndex]['interactions'])) {
    $ownerWorkouts[$workoutIndex]['interactions'] = ['likes' => [], 'comments' => []];
}

$response = ['success' => false];

switch ($action) {
    case 'like':
        // Dodaj ID użytkownika do polubień, jeśli jeszcze go tam nie ma
        if (!in_array($currentUserId, $ownerWorkouts[$workoutIndex]['interactions']['likes'])) {
            $ownerWorkouts[$workoutIndex]['interactions']['likes'][] = $currentUserId;
            $response['action'] = 'liked';
        } else {
            // Jeśli już polubił, cofnij polubienie
            $ownerWorkouts[$workoutIndex]['interactions']['likes'] = array_diff(
                $ownerWorkouts[$workoutIndex]['interactions']['likes'],
                [$currentUserId]
            );
            $response['action'] = 'unliked';
        }
        $response['success'] = true;
        break;

    case 'comment':
        if (!empty(trim($commentText))) {
            $newComment = [
                'comment_id' => 'c_' . date('YmdHis') . '_' . bin2hex(random_bytes(2)),
                'user_id' => $currentUserId,
                'user_name' => $currentUserName,
                'text' => htmlspecialchars(trim($commentText)),
                'timestamp' => date('c') // ISO 8601 format
            ];
            $ownerWorkouts[$workoutIndex]['interactions']['comments'][] = $newComment;
            $response['success'] = true;
            $response['newComment'] = $newComment;
        } else {
            http_response_code(400);
            $response['error'] = 'Komentarz nie może być pusty.';
        }
        break;
}

if ($response['success']) {
    // Zapisz zmiany do pliku
    if (save_user_workouts($ownerId, $ownerWorkouts)) {
        // Zwróć zaktualizowaną liczbę polubień
        $response['likesCount'] = count($ownerWorkouts[$workoutIndex]['interactions']['likes']);
        echo json_encode($response);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Błąd zapisu danych']);
    }
} else {
    echo json_encode($response);
}