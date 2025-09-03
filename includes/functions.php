<?php
// Plik z funkcjami pomocniczymi

/**
 * Wczytuje i zwraca listę wszystkich ćwiczeń.
 * @return array Tablica z ćwiczeniami.
 */
function get_all_exercises(): array {
    $filePath = 'data/exercises.json';
    if (!file_exists($filePath)) {
        return [];
    }
    $json = file_get_contents($filePath);
    return json_decode($json, true) ?? [];
}

/**
 * Wczytuje i zwraca treningi dla konkretnego użytkownika.
 * @param string $userId ID użytkownika.
 * @return array Tablica z treningami użytkownika.
 */
function get_user_workouts(string $userId): array {
    $filePath = "data/workouts_{$userId}.json";
    if (!file_exists($filePath)) {
        return []; // Jeśli plik nie istnieje, zwracamy pustą tablicę
    }
    $json = file_get_contents($filePath);
    return json_decode($json, true) ?? [];
}

/**
 * Zapisuje treningi dla konkretnego użytkownika do pliku JSON.
 * @param string $userId ID użytkownika.
 * @param array $workouts Tablica z treningami do zapisania.
 * @return bool Zwraca true w przypadku sukcesu, false w przypadku porażki.
 */
function save_user_workouts(string $userId, array $workouts): bool {
    $filePath = "data/workouts_{$userId}.json";
    // Używamy JSON_PRETTY_PRINT, aby plik był czytelny dla człowieka
    $json = json_encode($workouts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if (file_put_contents($filePath, $json) === false) {
        return false;
    }
    return true;
}

/**
 * Wczytuje i zwraca plany treningowe dla konkretnego użytkownika.
 * @param string $userId ID użytkownika.
 * @return array Tablica z planami treningowymi użytkownika.
 */
function get_user_plans(string $userId): array {
    $filePath = "data/plans_{$userId}.json";
    if (!file_exists($filePath)) {
        return []; // Jeśli plik nie istnieje, zwracamy pustą tablicę
    }
    $json = file_get_contents($filePath);
    return json_decode($json, true) ?? [];
}

/**
 * Zapisuje plany treningowe dla konkretnego użytkownika do pliku JSON.
 * @param string $userId ID użytkownika.
 * @param array $plans Tablica z planami do zapisania.
 * @return bool Zwraca true w przypadku sukcesu, false w przypadku porażki.
 */
function save_user_plans(string $userId, array $plans): bool {
    $filePath = "data/plans_{$userId}.json";
    $json = json_encode($plans, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if (file_put_contents($filePath, $json) === false) {
        return false;
    }
    return true;
}
/**
 * Wczytuje i zwraca cele dla konkretnego użytkownika.
 * @param string $userId ID użytkownika.
 * @return array Tablica z celami użytkownika (kluczem jest exercise_id).
 */
function get_user_goals(string $userId): array {
    $filePath = "data/goals_{$userId}.json";
    if (!file_exists($filePath)) {
        return [];
    }
    $json = file_get_contents($filePath);
    return json_decode($json, true) ?? [];
}

/**
 * Zapisuje cele dla konkretnego użytkownika do pliku JSON.
 * @param string $userId ID użytkownika.
 * @param array $goals Tablica z celami do zapisania.
 * @return bool Zwraca true w przypadku sukcesu, false w przypadku porażki.
 */
function save_user_goals(string $userId, array $goals): bool {
    $filePath = "data/goals_{$userId}.json";
    $json = json_encode($goals, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if (file_put_contents($filePath, $json) === false) {
        return false;
    }
    return true;
}

/**
 * === ZMIANA: Wczytuje i zwraca listę wszystkich tagów z pliku JSON. ===
 * @return array Tablica z tagami.
 */
function get_all_tags(): array {
    $filePath = 'data/tags.json';
    if (!file_exists($filePath)) {
        return [];
    }
    $json = file_get_contents($filePath);
    return json_decode($json, true) ?? [];
}

/**
 * === NOWA FUNKCJA: Zapisuje tagi do pliku JSON. ===
 * @param array $tags Tablica z tagami do zapisania.
 * @return bool Zwraca true w przypadku sukcesu, false w przypadku porażki.
 */
function save_tags(array $tags): bool {
    $filePath = 'data/tags.json';
    $json = json_encode($tags, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if (file_put_contents($filePath, $json) === false) {
        return false;
    }
    return true;
}

function save_exercises(array $exercises): bool {
    // Sortowanie alfabetyczne przed zapisem, aby utrzymać porządek
    usort($exercises, fn($a, $b) => strcasecmp($a['name'], $b['name']));
    $filePath = 'data/exercises.json';
    $json = json_encode($exercises, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents($filePath, $json) !== false;
}

/**
 * === ZMIENIONA FUNKCJA: Oblicza i zwraca rankingi dla wybranych ćwiczeń na podstawie NAJWIĘKSZEGO CIĘŻARU. ===
 *
 * @param array $exerciseIdsToRank Tablica ID ćwiczeń do rankingu.
 * @return array Tablica z rankingami, np. [exercise_id => [['user_id', 'user_name', 'value'], ...]]
 */
function get_global_rankings(array $exerciseIdsToRank): array {
    $usersData = file_get_contents('data/users.json');
    $allUsers = json_decode($usersData, true);
    $rankings = [];

    // Zainicjuj puste rankingi dla każdego ćwiczenia
    foreach ($exerciseIdsToRank as $exId) {
        $rankings[$exId] = [];
    }

    foreach ($allUsers as $user) {
        $userId = $user['id'];
        $userName = $user['name'];
        $userWorkouts = get_user_workouts($userId);

        if (empty($userWorkouts)) {
            continue; // Pomiń użytkowników bez treningów
        }
        
        $userPRs = [];

        // Oblicz PR-y (Top Lift) dla danego użytkownika
        foreach ($userWorkouts as $workout) {
            foreach ($workout['exercises'] as $exercise) {
                // Interesują nas tylko ćwiczenia z listy do rankingu
                if (!in_array($exercise['exercise_id'], $exerciseIdsToRank)) {
                    continue;
                }

                $exId = $exercise['exercise_id'];
                if (!isset($userPRs[$exId])) {
                    $userPRs[$exId] = 0; // Inicjalizuj rekord dla tego ćwiczenia
                }

                foreach ($exercise['sets'] as $set) {
                    $weight = $set['weight'] ?? 0;
                    
                    // ZMIANA: Porównujemy teraz bezpośrednio podniesiony ciężar
                    if ($weight > $userPRs[$exId]) {
                        $userPRs[$exId] = $weight;
                    }
                }
            }
        }
        
        // Dodaj PR-y użytkownika do globalnych rankingów
        foreach ($userPRs as $exId => $prValue) {
            if ($prValue > 0) {
                 $rankings[$exId][] = [
                    'user_id' => $userId,
                    'user_name' => $userName,
                    'value' => round($prValue, 1) // Zaokrąglenie na wszelki wypadek
                ];
            }
        }
    }

    // Posortuj każdy ranking malejąco po wartości
    foreach ($rankings as $exId => &$rankingData) {
        usort($rankingData, fn($a, $b) => $b['value'] <=> $a['value']);
    }

    return $rankings;

}

/**
 * Wczytuje i zwraca wszystkie dane społecznościowe (znajomi, zaproszenia).
 * @return array Tablica z danymi.
 */
function get_social_data(): array {
    $filePath = 'data/social.json';
    if (!file_exists($filePath)) {
        return [];
    }
    $json = file_get_contents($filePath);
    return json_decode($json, true) ?? [];
}

/**
 * Zapisuje wszystkie dane społecznościowe do pliku.
 * @param array $socialData Tablica z danymi do zapisania.
 * @return bool True w przypadku sukcesu, false w przypadku porażki.
 */
function save_social_data(array $socialData): bool {
    $filePath = 'data/social.json';
    $json = json_encode($socialData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents($filePath, $json) !== false;
}

/**
 * Pobiera listę znajomych danego użytkownika wraz z ich szczegółami (nazwa, ikona).
 * @param string $userId ID użytkownika, którego znajomych chcemy pobrać.
 * @param array $allUsers Tablica wszystkich użytkowników (z users.json).
 * @param array $socialData Tablica wszystkich danych społecznościowych.
 * @return array Tablica obiektów znajomych.
 */
function get_user_friends_details(string $userId, array $allUsers, array $socialData): array {
    $friendIds = $socialData[$userId]['friends'] ?? [];
    if (empty($friendIds)) {
        return [];
    }

    $friendDetails = [];
    $usersById = array_column($allUsers, null, 'id');

    foreach ($friendIds as $friendId) {
        if (isset($usersById[$friendId])) {
            $friendDetails[] = [
                'id' => $usersById[$friendId]['id'],
                'name' => $usersById[$friendId]['name'],
                'icon' => $usersById[$friendId]['icon']
            ];
        }
    }
    return $friendDetails;
}
/**
 * Sprawdza i inicjalizuje profil społecznościowy dla użytkownika, jeśli nie istnieje.
 * @param string $userId ID użytkownika do sprawdzenia.
 * @return array Zaktualizowana tablica danych społecznościowych.
 */
function ensure_social_profile_exists(string $userId): array {
    $socialData = get_social_data();
    if (!isset($socialData[$userId])) {
        $socialData[$userId] = [
            "friends" => [],
            "pending_sent" => [],
            "pending_received" => []
        ];
        // Zapisz zmiany, aby nowy użytkownik został dodany do pliku
        save_social_data($socialData);
    }
    return $socialData;
}

/**
 * Oblicza nowe rekordy (PRs) w danym treningu w porównaniu do wszystkich poprzednich.
 * @param array $currentWorkout Trening, dla którego szukamy PR-ów.
 * @param string $userId ID użytkownika, który wykonał trening.
 * @return array Tablica z nowymi rekordami, np. ['e1rm' => 105, 'max_weight' => 100].
 */
function calculate_new_prs_for_workout(array $currentWorkout, string $userId): array {
    $allWorkouts = get_user_workouts($userId);
    $oldPRs = [];

    // 1. Przejdź przez wszystkie treningi STARSZE niż obecny, aby zbudować bazę starych rekordów
    foreach ($allWorkouts as $workout) {
        if (strtotime($workout['date']) < strtotime($currentWorkout['date']) || 
           (strtotime($workout['date']) == strtotime($currentWorkout['date']) && $workout['workout_id'] < $currentWorkout['workout_id'])) {
            foreach ($workout['exercises'] as $exercise) {
                $exId = $exercise['exercise_id'];
                if (!isset($oldPRs[$exId])) {
                    $oldPRs[$exId] = ['max_weight' => 0, 'e1rm' => 0];
                }
                foreach ($exercise['sets'] as $set) {
                    $weight = $set['weight'] ?? 0;
                    $reps = $set['reps'] ?? 0;
                    if ($weight > $oldPRs[$exId]['max_weight']) $oldPRs[$exId]['max_weight'] = $weight;
                    
                    if ($reps > 0 && $weight > 0) {
                        $e1rm = ($reps === 1) ? $weight : round($weight / (1.0278 - (0.0278 * $reps)), 1);
                        if ($e1rm > $oldPRs[$exId]['e1rm']) {
                            $oldPRs[$exId]['e1rm'] = $e1rm;
                        }
                    }
                }
            }
        }
    }

    // 2. Porównaj obecny trening ze starymi rekordami
    $newPRsFound = [];
    foreach ($currentWorkout['exercises'] as $exercise) {
        $exId = $exercise['exercise_id'];
        $oldPrForEx = $oldPRs[$exId] ?? ['max_weight' => 0, 'e1rm' => 0];
        $prInThisSession = ['max_weight' => 0, 'e1rm' => 0];

        foreach ($exercise['sets'] as $set) {
            $weight = $set['weight'] ?? 0;
            $reps = $set['reps'] ?? 0;
            if ($weight > $prInThisSession['max_weight']) $prInThisSession['max_weight'] = $weight;

            if ($reps > 0 && $weight > 0) {
                $e1rm = ($reps === 1) ? $weight : round($weight / (1.0278 - (0.0278 * $reps)), 1);
                if ($e1rm > $prInThisSession['e1rm']) {
                     $prInThisSession['e1rm'] = $e1rm;
                }
            }
        }

        if ($prInThisSession['max_weight'] > $oldPrForEx['max_weight']) {
            $newPRsFound[$exId]['max_weight'] = $prInThisSession['max_weight'];
        }
        if ($prInThisSession['e1rm'] > $oldPrForEx['e1rm']) {
            $newPRsFound[$exId]['e1rm'] = $prInThisSession['e1rm'];
        }
    }

    return $newPRsFound;
}

/**
 * Wczytuje i zwraca historię pomiarów dla danego użytkownika.
 * @param string $userId ID użytkownika.
 * @return array Tablica z historią pomiarów.
 */
function get_user_measurements(string $userId): array {
    $filePath = "data/measurements_{$userId}.json";
    if (!file_exists($filePath)) {
        return [];
    }
    $json = file_get_contents($filePath);
    $data = json_decode($json, true) ?? [];
    
    // Upewnij się, że dane są posortowane po dacie
    usort($data, fn($a, $b) => strcmp($a['date'], $b['date']));
    
    return $data;
}

/**
 * Zapisuje historię pomiarów dla danego użytkownika.
 * @param string $userId ID użytkownika.
 * @param array $measurements Tablica z pomiarami do zapisania.
 * @return bool True w przypadku sukcesu, false w przypadku porażki.
 */
function save_user_measurements(string $userId, array $measurements): bool {
    // Sortuj dane przed zapisem
    usort($measurements, fn($a, $b) => strcmp($a['date'], $b['date']));
    
    $filePath = "data/measurements_{$userId}.json";
    $json = json_encode($measurements, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents($filePath, $json) !== false;
}
/**
 * Znajduje ostatni wykonany trening zawierający dane ćwiczenie i zwraca jego wykonane serie.
 * @param int $exerciseId ID szukanego ćwiczenia.
 * @param string $userId ID użytkownika.
 * @return array|null Zwraca tablicę serii z ostatniego treningu lub null, jeśli nie znaleziono.
 */
function get_last_performance(int $exerciseId, string $userId): ?array {
    $userWorkouts = get_user_workouts($userId);
    // Sortuj treningi malejąco po dacie, aby najpierw przeszukiwać najnowsze
    usort($userWorkouts, fn($a, $b) => strcmp($b['date'], $a['date']));

    foreach ($userWorkouts as $workout) {
        foreach ($workout['exercises'] as $exercise) {
            if ($exercise['exercise_id'] === $exerciseId) {
                // Znaleziono! Zwróć tablicę wykonanych serii.
                return $exercise['sets'];
            }
        }
    }
    // Jeśli pętla się zakończyła, oznacza to, że ćwiczenie nigdy nie było wykonane
    return null;
}
/**
 * Znajduje rekordy życiowe (PRs) dla konkretnego ćwiczenia.
 * @param int $exerciseId ID ćwiczenia.
 * @param string $userId ID użytkownika.
 * @return array Tablica z rekordami, np. ['max_weight' => 100, 'e1rm' => 105.5].
 */
function get_exercise_prs(int $exerciseId, string $userId): array {
    $prs = [
        'max_weight' => 0,
        'e1rm' => 0
    ];

    $userWorkouts = get_user_workouts($userId);

    foreach ($userWorkouts as $workout) {
        foreach ($workout['exercises'] as $exercise) {
            if ($exercise['exercise_id'] === $exerciseId) {
                foreach ($exercise['sets'] as $set) {
                    $weight = $set['weight'] ?? 0;
                    $reps = $set['reps'] ?? 0;

                    // Sprawdź PR dla maksymalnego ciężaru
                    if ($weight > $prs['max_weight']) {
                        $prs['max_weight'] = $weight;
                    }

                    // Sprawdź PR dla szacowanego 1RM
                    if ($reps > 0 && $weight > 0) {
                        $e1rm = ($reps === 1) ? $weight : round($weight / (1.0278 - (0.0278 * $reps)), 1);
                        if ($e1rm > $prs['e1rm']) {
                            $prs['e1rm'] = $e1rm;
                        }
                    }
                }
            }
        }
    }
    return $prs;
}
/**
 * Automatycznie konwertuje linki YouTube w tekście na osadzone, responsywne odtwarzacze wideo.
 * @param string|null $content Tekst HTML do przetworzenia.
 * @return string Tekst HTML z osadzonymi odtwarzaczami.
 */
function auto_embed_youtube_videos(?string $content): string {
    if (empty($content)) {
        return '';
    }

    // Wyrażenie regularne do znajdowania różnych formatów linków YouTube
    $pattern = '/(?:https?:\/\/)?(?:www\.)?(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})([^\s<]*)/';
    
    // Kod HTML, którym zastąpimy link (z responsywnymi klasami Bootstrapa)
    $replacement = '<div class="ratio ratio-16x9 my-3">
                        <iframe src="https://www.youtube.com/embed/$1" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                    </div>';

    return preg_replace($pattern, $replacement, $content);
}

/**
 * === ZMIANA ===
 * Oblicza i zwraca rankingi, teraz ZWRACAJĄC RÓWNIEŻ DATĘ rekordu.
 *
 * @param array $exerciseIds Tablica ID ćwiczeń do rankingu.
 * @param array $userIds Tablica ID użytkowników do uwzględnienia.
 * @return array Tablica z rankingami, np. [exercise_id => [['user_id', 'user_name', 'value', 'date'], ...]]
 */
function get_global_rankings_for_users(array $exerciseIds, array $userIds): array {
    $allUsersData = json_decode(file_get_contents('data/users.json'), true);
    $usersMap = array_column($allUsersData, null, 'id');

    $rankings = [];
    foreach ($exerciseIds as $exId) {
        $rankings[$exId] = [];
    }

    foreach ($userIds as $userId) {
        if (!isset($usersMap[$userId])) {
            continue;
        }
        
        $userName = $usersMap[$userId]['name'];
        $userIcon = $usersMap[$userId]['icon'];
        $userWorkouts = get_user_workouts($userId);
        
        $userTopLifts = [];
        foreach ($exerciseIds as $exId) {
            $userTopLifts[$exId] = ['value' => 0, 'date' => null];
        }

        foreach ($userWorkouts as $workout) {
            foreach ($workout['exercises'] as $exercise) {
                $exId = $exercise['exercise_id'];
                if (in_array($exId, $exerciseIds)) {
                    foreach ($exercise['sets'] as $set) {
                        $weight = $set['weight'] ?? 0;
                        $reps = $set['reps'] ?? 0;
                        
                        if ($reps > 0 && $weight > 0) {
                            $e1rm = ($reps === 1) ? $weight : round($weight / (1.0278 - (0.0278 * $reps)), 1);
                            if ($e1rm > $userTopLifts[$exId]['value']) {
                                $userTopLifts[$exId]['value'] = $e1rm;
                                $userTopLifts[$exId]['date'] = $workout['date']; // Zapisz datę rekordu
                            }
                        }
                    }
                }
            }
        }
        
        foreach ($userTopLifts as $exId => $topLift) {
            if ($topLift['value'] > 0) {
                $rankings[$exId][] = [
                    'user_id'   => $userId,
                    'user_name' => $userName,
                    'user_icon' => $userIcon,
                    'value'     => $topLift['value'],
                    'date'      => $topLift['date']
                ];
            }
        }
    }

    foreach ($rankings as &$rankingData) {
        usort($rankingData, fn($a, $b) => $b['value'] <=> $a['value']);
    }

    return $rankings;
}
/**
 * Oblicza i zwraca dzienny rekord sumy powtórzeń dla danego ćwiczenia.
 * Funkcja grupuje wszystkie treningi po dacie i sumuje powtórzenia dla danego ćwiczenia w każdym dniu.
 *
 * @param string $userId ID użytkownika.
 * @param int $exerciseId ID ćwiczenia, którego rekord szukamy.
 * @param string|null $excludeWorkoutId Opcjonalne ID treningu do wykluczenia z obliczeń (przydatne do porównania z "poprzednim" rekordem).
 * @return int Zwraca maksymalną liczbę powtórzeń wykonaną w ciągu jednego dnia.
 */
function get_daily_rep_PR(string $userId, int $exerciseId, ?string $excludeWorkoutId = null): int
{
    $allWorkouts = get_user_workouts($userId);
    $repsByDay = [];

    foreach ($allWorkouts as $workout) {
        // Pomiń wykluczony trening (np. ten, który właśnie zapisaliśmy)
        if ($workout['workout_id'] === $excludeWorkoutId) {
            continue;
        }

        $date = $workout['date'];
        if (!isset($repsByDay[$date])) {
            $repsByDay[$date] = 0;
        }

        // Zsumuj powtórzenia dla danego ćwiczenia w tym treningu
        $repsInThisWorkout = 0;
        foreach ($workout['exercises'] as $exercise) {
            if ($exercise['exercise_id'] === $exerciseId) {
                // array_column pobiera wszystkie wartości dla klucza 'reps' z tablicy serii, a array_sum je sumuje
                $repsInThisWorkout += array_sum(array_column($exercise['sets'], 'reps'));
            }
        }
        $repsByDay[$date] += $repsInThisWorkout;
    }

    // Jeśli nie ma żadnych danych, zwróć 0. W przeciwnym wypadku znajdź najwyższą wartość.
    if (empty($repsByDay)) {
        return 0;
    }

    return max($repsByDay);
}

/**
 * =========================================================
 * === NOWE FUNKCJE DO ZARZĄDZANIA KATEGORIAMI I PARAMETRAMI ===
 * =========================================================
 */

/**
 * Wczytuje i zwraca wszystkie dostępne kategorie ćwiczeń.
 * @return array
 */
function get_all_categories(): array {
    $filePath = 'data/categories.json';
    if (!file_exists($filePath)) return [];
    return json_decode(file_get_contents($filePath), true) ?? [];
}

/**
 * Zapisuje tablicę kategorii do pliku.
 * @param array $categories
 * @return bool
 */
function save_categories(array $categories): bool {
    sort($categories, SORT_NATURAL | SORT_FLAG_CASE);
    $filePath = 'data/categories.json';
    $json = json_encode(array_values($categories), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents($filePath, $json) !== false;
}

/**
 * Wczytuje i zwraca wszystkie dostępne parametry do śledzenia.
 * @return array
 */
function get_all_trackable_params(): array {
    $filePath = 'data/trackable_params.json';
    if (!file_exists($filePath)) return [];
    return json_decode(file_get_contents($filePath), true) ?? [];
}

/**
 * Zapisuje tablicę parametrów do śledzenia do pliku.
 * @param array $params
 * @return bool
 */
function save_trackable_params(array $params): bool {
    usort($params, fn($a, $b) => strcasecmp($a['name'], $b['name']));
    $filePath = 'data/trackable_params.json';
    $json = json_encode(array_values($params), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents($filePath, $json) !== false;
}
/**
 * =========================================================
 * === NOWA FUNKCJA DO TWORZENIA KOPII ZAPASOWYCH ===
 * =========================================================
 */

/**
 * Tworzy kopię zapasową całej aplikacji w pliku ZIP i zarządza rotacją kopii.
 * @return array Tablica z wynikiem operacji ['success' => bool, 'message' => string]
 */
function create_backup(): array {
    // __DIR__ to koks/includes, więc /../ to koks/, a /../../ to folder nadrzędny
    $projectRoot = realpath(__DIR__ . '/../../'); 
    $sourceDir = $projectRoot . '/koks'; // Folder, który backupujemy
    $backupDir = $projectRoot . '/AutoBackup/'; // Folder, gdzie zapisujemy backup
    $maxBackups = 20;

    if (!extension_loaded('zip')) {
        return ['success' => false, 'message' => 'Rozszerzenie PHP "zip" nie jest zainstalowane na serwerze.'];
    }

    if (!is_dir($backupDir)) {
        if (!mkdir($backupDir, 0775, true)) {
            return ['success' => false, 'message' => 'Nie można utworzyć katalogu na kopie zapasowe. Sprawdź uprawnienia.'];
        }
    }

    $filename = $backupDir . 'backup_' . date('Y-m-d_H-i-s') . '.zip';
    $zip = new ZipArchive();

    if ($zip->open($filename, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
        return ['success' => false, 'message' => 'Nie można otworzyć pliku archiwum ZIP do zapisu.'];
    }

    // Używamy teraz ścieżki do folderu koks
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($sourceDir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );

    foreach ($files as $name => $file) {
        if (!$file->isDir()) {
            $filePath = $file->getRealPath();
            // Tworzymy ścieżkę względną wewnątrz archiwum
            $relativePath = 'koks/' . substr($filePath, strlen($sourceDir) + 1);
            $zip->addFile($filePath, $relativePath);
        }
    }

    $zip->close();

    $backupFiles = glob($backupDir . '*.zip');
    if (count($backupFiles) > $maxBackups) {
        usort($backupFiles, fn($a, $b) => filemtime($a) <=> filemtime($b));
        $filesToDelete = array_slice($backupFiles, 0, count($backupFiles) - $maxBackups);
        foreach ($filesToDelete as $file) {
            unlink($file);
        }
    }

    return ['success' => true, 'message' => 'Kopia zapasowa została pomyślnie utworzona.'];
}