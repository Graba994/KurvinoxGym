<?php
// Plik: koks/includes/header.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'functions.php';

// KROK 1: Sprawdź, czy użytkownik jest już zalogowany w sesji
$isLoggedIn = isset($_SESSION['user_id']);

// KROK 2: Jeśli nie, spróbuj zalogować za pomocą ciasteczka "remember me"
if (!$isLoggedIn && isset($_COOKIE['remember_me'])) {
    list($selector, $validator) = explode(':', $_COOKIE['remember_me'], 2);

    if ($selector && $validator) {
        $allUsers = json_decode(file_get_contents('data/users.json'), true);
        foreach ($allUsers as $user) {
            if (isset($user['auth_tokens'])) {
                foreach ($user['auth_tokens'] as $tokenData) {
                    if ($tokenData['selector'] === $selector && strtotime($tokenData['expires']) > time()) {
                        if (hash_equals(hash('sha256', $validator), $tokenData['validator'])) {
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['user_name'] = $user['name'];
                            $_SESSION['user_body_params'] = $user['body_params'] ?? [];
                            $_SESSION['user_role'] = $user['role'] ?? 'user';
                            $_SESSION['user_settings'] = $user['settings'] ?? [];
                            $isLoggedIn = true;
                            break 2;
                        }
                    }
                }
            }
        }
    }
}

// KROK 3: Jeśli użytkownik nadal nie jest zalogowany, przekieruj
if (!$isLoggedIn) {
    $publicPages = ['index.php', 'login.php'];
    if (!in_array(basename($_SERVER['PHP_SELF']), $publicPages)) {
        header('Location: index.php');
        exit();
    }
} else {
    // KROK 4: Jeśli JEST zalogowany, sprawdź czas nieaktywności
    $sessionTimeout = $_SESSION['user_settings']['session_timeout'] ?? 1440;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $sessionTimeout) {
        session_unset();
        session_destroy();
        if (isset($_COOKIE['remember_me'])) {
            setcookie('remember_me', '', time() - 3600, '/');
        }
        header('Location: index.php?reason=session_expired');
        exit();
    }
    $_SESSION['last_activity'] = time();
}

// --- Dalsza część pliku header.php ---

$currentPage = basename($_SERVER['PHP_SELF']);
$trainingPages = ['log_workout.php', 'plans.php', 'history.php', 'start_shared_workout.php', 'shared_workout.php'];
$analysisPages = ['stats.php', 'progress.php', 'goals.php'];
$communityPages = ['community.php', 'friends.php'];

// Sprawdzanie aktywnych treningów
$is_in_live_workout = false;
$liveWorkoutFiles = glob('data/live_workouts/lw_*.json');
foreach ($liveWorkoutFiles as $file) {
    $data = json_decode(file_get_contents($file), true);
    if (isset($data['status']) && $data['status'] === 'active' && in_array($_SESSION['user_id'], $data['participants'] ?? [])) {
        $is_in_live_workout = true;
        break;
    }
}
// === NOWOŚĆ: Sprawdzanie aktywnego treningu solo ===
$is_in_solo_workout = file_exists('data/solo_sessions/solo_' . $_SESSION['user_id'] . '.json');

?>
<!DOCTYPE html>
<html lang="pl"> 
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) : 'SiłaLog' ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cal-heatmap@4.2.4/dist/cal-heatmap.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <script>
        const getPreferredTheme = () => {
            const storedTheme = localStorage.getItem('theme');
            if (storedTheme) return storedTheme;
            return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        };
        document.documentElement.setAttribute('data-bs-theme', getPreferredTheme());
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-annotation@3.0.1/dist/chartjs-plugin-annotation.min.js"></script>
    <script src="https://d3js.org/d3.v7.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/cal-heatmap@4.2.4/dist/cal-heatmap.min.js"></script>
</head>
<body> 

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="dashboard.php"><i class="bi bi-barbell me-1"></i> SiłaLog</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#main-nav"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="main-nav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    
                    <li class="nav-item">
                        <a class="nav-link <?= ($currentPage == 'dashboard.php') ? 'active' : '' ?>" href="dashboard.php"><i class="bi bi-house-door-fill me-2"></i>Panel</a>
                    </li>

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= in_array($currentPage, $trainingPages) ? 'active' : '' ?>" href="#" id="trainingDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-activity me-2"></i>Trening
                            <!-- === NOWOŚĆ: Wskaźnik dla treningu solo === -->
                            <?php if ($is_in_solo_workout): ?>
                                <span class="badge bg-primary rounded-pill pulsating-dot-blue ms-1">W TRAKCIE</span>
                            <?php elseif ($is_in_live_workout): ?>
                                <span class="badge bg-danger rounded-pill pulsating-dot ms-1">LIVE</span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-dark" aria-labelledby="trainingDropdown">
                            <li><h6 class="dropdown-header">Trening Solo</h6></li>
                            <li><a class="dropdown-item" href="start_workout.php?plan_id=adhoc"><i class="bi bi-joystick me-2"></i>Rozpocznij pusty trening</a></li>
                            <li><a class="dropdown-item" href="plans.php"><i class="bi bi-journal-text me-2"></i>Wybierz z planu</a></li>
                            <?php if ($is_in_solo_workout): ?>
                                <li><a class="dropdown-item text-info fw-bold" href="log_workout.php"><i class="bi bi-arrow-right-circle-fill me-2"></i>Kontynuuj trening solo</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><h6 class="dropdown-header">Trening Wspólny</h6></li>
                            <li>
                                <a class="dropdown-item" href="<?= $is_in_live_workout ? 'shared_workout.php' : 'start_shared_workout.php' ?>">
                                    <i class="bi bi-people-fill me-2"></i>
                                    <?= $is_in_live_workout ? 'Wróć do sesji LIVE' : 'Stwórz nową sesję' ?>
                                    <?php if ($is_in_live_workout): ?>
                                        <span class="badge bg-danger rounded-pill pulsating-dot ms-1">LIVE</span>
                                    <?php endif; ?>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="history.php"><i class="bi bi-clock-history me-2"></i>Historia Treningów</a></li>
                        </ul>
                    </li>

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= in_array($currentPage, $analysisPages) ? 'active' : '' ?>" href="#" id="analysisDropdown" role="button" data-bs-toggle="dropdown"><i class="bi bi-pie-chart-fill me-2"></i>Analiza</a>
                        <ul class="dropdown-menu dropdown-menu-dark">
                            <li><a class="dropdown-item" href="stats.php"><i class="bi bi-graph-up-arrow me-2"></i>Statystyki</a></li>
                            <li><a class="dropdown-item" href="progress.php"><i class="bi bi-reception-4 me-2"></i>Progres</a></li>
                            <li><a class="dropdown-item" href="goals.php"><i class="bi bi-bullseye me-2"></i>Moje Cele</a></li>
                        </ul>
                    </li>

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= in_array($currentPage, $communityPages) ? 'active' : '' ?>" href="#" id="communityDropdown" role="button" data-bs-toggle="dropdown"><i class="bi bi-globe me-2"></i>Społeczność</a>
                        <ul class="dropdown-menu dropdown-menu-dark">
                            <li><a class="dropdown-item" href="community.php"><i class="bi bi-newspaper me-2"></i>Tablica Aktywności</a></li>
                            <li><a class="dropdown-item" href="friends.php"><i class="bi bi-person-plus-fill me-2"></i>Zarządzaj Znajomymi</a></li>
                        </ul>
                    </li>

                </ul>

                <div class="navbar-text dropdown">
                    <a href="#" class="d-block link-light text-decoration-none dropdown-toggle" id="userDropdown" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-1"></i>
                        <?= htmlspecialchars($_SESSION['user_name']) ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end dropdown-menu-dark text-small">
                        <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person-lines-fill me-2"></i>Mój Profil</a></li>
                        <?php if (($_SESSION['user_role'] ?? 'user') === 'admin'): ?>
                        <li><a class="dropdown-item" href="admin.php"><i class="bi bi-shield-lock-fill me-2"></i>Panel Admina</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><button class="dropdown-item d-flex align-items-center theme-toggle" type="button"><i class="bi bi-moon-stars-fill me-2"></i><span>Tryb ciemny</span></button></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Wyloguj</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
    
    <main class="container mt-4">