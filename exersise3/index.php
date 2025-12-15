<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

startSecureSession();

$pdo = getExercise3Pdo($exercise3DbConfig);
$errors = [];
$success = null;
$view = $_GET['view'] ?? 'login';

if (($view !== 'register') && ($view !== 'login')) {
    $view = 'login';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        [$errors, $data] = validateRegistration($_POST);
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT id FROM members WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $data['email']]);
            if ($stmt->fetchColumn()) {
                $errors[] = 'Email already registered.';
            } else {
                $hashed = password_hash($data['password'], PASSWORD_DEFAULT);
                $insert = $pdo->prepare(
                    "INSERT INTO members (full_name, email, password) VALUES (:full_name, :email, :password)"
                );
                $insert->execute([
                    ':full_name' => $data['full_name'],
                    ':email'     => $data['email'],
                    ':password'  => $hashed,
                ]);
                $success = 'Registration successful. You can log in now.';
                $view = 'login';
            }
        }
    }

    if ($action === 'login') {
        if (!loginAllowed()) {
            $errors[] = 'Too many attempts. Please wait 5 minutes.';
        } else {
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            $stmt = $pdo->prepare("SELECT id, full_name, email, password FROM members WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                resetLoginAttempts();
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id'        => $user['id'],
                    'full_name' => $user['full_name'],
                    'email'     => $user['email'],
                ];
                $_SESSION['visit_count'] = ($_SESSION['visit_count'] ?? 0) + 1;
                header('Location: member.php');
                exit;
            } else {
                incrementLoginAttempts();
                $errors[] = 'Invalid credentials.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User Profile System with Preferences</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #eef2ff, #f9fbff);
            min-height: 100vh;
        }
        .card-surface {
            border-radius: 14px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }
        .alert-danger {
            background: linear-gradient(135deg, #ff4d4f, #ff6b6b);
            color: #fff;
            border: none;
        }
    </style>
</head>
<body class="py-4">
<div class="container">
    <div class="mb-4 text-center">
        <h1 class="h3 text-primary">User Profile System with Preferences</h1>
        <p class="text-muted mb-0">Secure registration/login with cookie-based preferences.</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert">
            <div class="d-flex align-items-center mb-2">
                <span class="me-2">⚠️</span>
                <strong>There were some issues:</strong>
            </div>
            <ul class="mb-0">
                <?php foreach ($errors as $err): ?>
                    <li><?php echo sanitize($err); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo sanitize($success); ?></div>
    <?php endif; ?>

    <div class="card card-surface mx-auto" style="max-width: 540px;">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0 text-primary"><?php echo $view === 'register' ? 'Register' : 'Login'; ?></h2>
                <a href="?view=<?php echo $view === 'register' ? 'login' : 'register'; ?>">
                    <?php echo $view === 'register' ? 'Have an account? Login' : 'Need an account? Register'; ?>
                </a>
            </div>

            <?php if ($view === 'register'): ?>
                <form method="POST" novalidate>
                    <input type="hidden" name="action" value="register">
                    <div class="mb-3">
                        <label class="form-label">Full name</label>
                        <input type="text" name="full_name" class="form-control" required minlength="3">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                        <div class="form-text">Min 8 chars, 1 uppercase, 1 digit.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Register</button>
                </form>
            <?php else: ?>
                <form method="POST" novalidate>
                    <input type="hidden" name="action" value="login">
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Login</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
