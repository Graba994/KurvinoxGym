<?php
session_start();
// Jeśli użytkownik jest już zalogowany, przekieruj go do panelu
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}
$error_message = '';
if (isset($_SESSION['login_error'])) {
    $error_message = $_SESSION['login_error'];
    unset($_SESSION['login_error']); // Wyświetl błąd tylko raz
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zaloguj się - SiłaLog</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .login-form-container { max-width: 400px; }
    </style>
</head>
<body class="bg-light">
    <div class="login-container">
        <div class="container text-center">
            <div class="card login-form-container mx-auto">
                <div class="card-body p-4 p-sm-5">
                    <h1 class="h3 mb-3 fw-bold">SiłaLog</h1>
                    <p class="text-muted mb-4">Zaloguj się, aby kontynuować</p>
                    
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
                    <?php endif; ?>

                    <form action="login.php" method="POST">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="user_id" name="user_id" placeholder="Nazwa użytkownika" required>
                            <label for="user_id">Nazwa użytkownika</label>
                        </div>
                        <div class="form-floating mb-3">
                            <input type="password" class="form-control" id="password" name="password" placeholder="Hasło" required>
                            <label for="password">Hasło</label>
                        </div>
                        
                        <!-- === NOWY ELEMENT === -->
                        <div class="form-check text-start my-3">
                            <input class="form-check-input" type="checkbox" name="remember_me" id="remember_me">
                            <label class="form-check-label" for="remember_me">
                                Zapamiętaj mnie na tym urządzeniu
                            </label>
                        </div>
                        
                        <button class="w-100 btn btn-lg btn-primary" type="submit">Zaloguj się</button>
                    </form>
                    <small class="d-block text-muted mt-4">Użyj swojego ID (np. 'graba') i hasła.</small>
                </div>
            </div>
        </div>
    </div>
</body>
</html>