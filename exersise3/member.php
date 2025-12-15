<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

startSecureSession();
if (empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$pdo = getExercise3Pdo($exercise3DbConfig);
$user = $_SESSION['user'];
$_SESSION['visit_count'] = ($_SESSION['visit_count'] ?? 0) + 1;

$fontSize = $_COOKIE['user_font_size'] ?? 'Medium';
$theme = $_COOKIE['user_theme'] ?? 'light';
$lang = $_COOKIE['user_lang'] ?? 'en';
$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_prefs') {
    $fontSize = $_POST['font_size'] ?? $fontSize;
    $theme = $_POST['theme'] ?? $theme;
    $lang = $_POST['lang'] ?? $lang;
    setPreferenceCookies($fontSize, $theme, $lang);
    $message = 'Preferences saved.';
}

$fontSizeCss = [
    'Small' => '14px',
    'Medium' => '16px',
    'Large' => '18px',
][$fontSize] ?? '16px';

$bgColor = ($theme === 'dark') ? '#1a1a1a' : (($theme === 'auto') ? '#f4f6fb' : '#ffffff');
$textColor = ($theme === 'dark') ? '#ffffff' : '#000000';

$langLabel = [
    'en' => 'English',
    'fr' => 'Français',
    'es' => 'Español',
][$lang] ?? 'English';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Member Area</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-size: <?php echo sanitize($fontSizeCss); ?>;
            background-color: <?php echo sanitize($bgColor); ?>;
            color: <?php echo sanitize($textColor); ?>;
            min-height: 100vh;
        }
        .card-surface {
            border-radius: 14px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }
        .pref-badge {
            border-radius: 999px;
            padding: 0.35rem 0.75rem;
            font-size: 0.9rem;
        }
    </style>
</head>
<body class="py-4">
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h4 text-primary mb-1">Hello <?php echo sanitize($user['full_name']); ?>, welcome to your space!</h1>
            <p class="text-muted mb-0">Visits this session: <?php echo (int) ($_SESSION['visit_count']); ?></p>
        </div>
        <form method="POST" action="logout.php">
            <button type="submit" class="btn btn-outline-danger">Logout</button>
        </form>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo sanitize($message); ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-md-6">
            <div class="card card-surface">
                <div class="card-body">
                    <h2 class="h5 text-primary mb-3">Preferences</h2>
                    <form method="POST">
                        <input type="hidden" name="action" value="save_prefs">
                        <div class="mb-3">
                            <label class="form-label">Font size</label>
                            <select name="font_size" class="form-select">
                                <?php foreach (['Small', 'Medium', 'Large'] as $size): ?>
                                    <option value="<?php echo $size; ?>" <?php echo $fontSize === $size ? 'selected' : ''; ?>>
                                        <?php echo $size; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Display mode</label>
                            <div class="d-flex gap-3">
                                <?php foreach (['light' => 'Light', 'dark' => 'Dark', 'auto' => 'Automatic'] as $value => $label): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="theme" value="<?php echo $value; ?>" <?php echo $theme === $value ? 'checked' : ''; ?>>
                                        <label class="form-check-label"><?php echo $label; ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Interface language</label>
                            <select name="lang" class="form-select">
                                <option value="en" <?php echo $lang === 'en' ? 'selected' : ''; ?>>English</option>
                                <option value="fr" <?php echo $lang === 'fr' ? 'selected' : ''; ?>>Français</option>
                                <option value="es" <?php echo $lang === 'es' ? 'selected' : ''; ?>>Español</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Save preferences</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card card-surface">
                <div class="card-body">
                    <h2 class="h5 text-primary mb-3">Current settings</h2>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <span class="pref-badge bg-light text-secondary">Font: <?php echo sanitize($fontSize); ?></span>
                        </li>
                        <li class="mb-2">
                            <span class="pref-badge bg-light text-secondary">Theme: <?php echo sanitize($theme); ?></span>
                        </li>
                        <li class="mb-2">
                            <span class="pref-badge bg-light text-secondary">Language: <?php echo sanitize($langLabel); ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
