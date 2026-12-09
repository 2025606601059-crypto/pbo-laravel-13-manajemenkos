<?php
require_once __DIR__ . '/bootstrap.php';

use App\Core\Auth;
use App\Core\FlashMessage;

$auth = new Auth($database);
if ($auth->isLoggedIn()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        FlashMessage::set('danger', 'Username dan password wajib diisi.');
    } elseif ($auth->login($username, $password)) {
        header('Location: index.php');
        exit;
    } else {
        FlashMessage::set('danger', 'Username atau password salah.');
    }
}

$flash = FlashMessage::get();
$pageTitle = 'Login';
include __DIR__ . '/layouts/header.php';
?>
<div class="login-page d-flex align-items-center justify-content-center p-3">
    <div class="card login-card p-4">
        <h4 class="fw-bold text-center mb-1">Manajemen Indekos</h4>
        <p class="text-center text-secondary mb-4">Silakan masuk untuk melanjutkan</p>
        <?php if ($flash): ?>
            <div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
        <?php endif; ?>
        <form method="post" novalidate>
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required autocomplete="username"
                       value="<?= h($_POST['username'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required autocomplete="current-password">
            </div>
            <button class="btn btn-primary w-100" type="submit">Masuk</button>
        </form>
    </div>
</div>
<?php include __DIR__ . '/layouts/footer.php'; ?>
