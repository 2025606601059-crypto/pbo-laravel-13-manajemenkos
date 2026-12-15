<?php
require_once __DIR__ . '/bootstrap.php';

use App\Core\Auth;
use App\Core\FlashMessage;

$auth = new Auth($database);
$auth->requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmation = $_POST['new_password_confirmation'] ?? '';

        if (!is_string($currentPassword) || !is_string($newPassword) || !is_string($confirmation)) {
            throw new InvalidArgumentException('Format password tidak valid.');
        }
        if ($newPassword !== $confirmation) {
            throw new InvalidArgumentException('Konfirmasi password baru tidak cocok.');
        }

        $auth->changePassword($currentPassword, $newPassword);
        FlashMessage::set('success', 'Password berhasil diperbarui.');
    } catch (Throwable $exception) {
        FlashMessage::set('danger', $exception->getMessage());
    }

    header('Location: profile.php');
    exit;
}

$user = $auth->getCurrentUser();
if ($user === null) {
    throw new RuntimeException('Sesi pengguna tidak ditemukan.');
}
$flash = FlashMessage::get();
$pageTitle = 'Profil Saya';
include __DIR__ . '/layouts/header.php';
include __DIR__ . '/layouts/sidebar.php';
?>
<div class="mb-4">
    <h4 class="fw-bold mb-1">Profil Saya</h4>
    <small class="text-secondary">Informasi akun dan keamanan</small>
</div>
<?php if ($flash): ?>
    <div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
<?php endif; ?>
<div class="row g-3">
    <div class="col-lg-5">
        <section class="card page-card p-4 h-100">
            <h5 class="fw-bold mb-3">Informasi Akun</h5>
            <dl class="row mb-0">
                <dt class="col-sm-5 text-secondary">Nama</dt>
                <dd class="col-sm-7"><?= h($user->getFullName()) ?></dd>
                <dt class="col-sm-5 text-secondary">Username</dt>
                <dd class="col-sm-7"><?= h($user->getUsername()) ?></dd>
                <dt class="col-sm-5 text-secondary">Peran</dt>
                <dd class="col-sm-7"><span class="badge text-bg-primary"><?= h($user->getRole()) ?></span></dd>
            </dl>
        </section>
    </div>
    <div class="col-lg-7">
        <section class="card page-card p-4">
            <h5 class="fw-bold mb-1">Ubah Password</h5>
            <p class="text-secondary mb-3">Gunakan password baru minimal 8 karakter.</p>
            <form method="post" class="row g-3">
                <div class="col-12">
                    <label class="form-label" for="current_password">Password Saat Ini</label>
                    <input class="form-control" id="current_password" name="current_password"
                           type="password" autocomplete="current-password" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="new_password">Password Baru</label>
                    <input class="form-control" id="new_password" name="new_password"
                           type="password" minlength="8" autocomplete="new-password" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="new_password_confirmation">Ulangi Password Baru</label>
                    <input class="form-control" id="new_password_confirmation"
                           name="new_password_confirmation" type="password" minlength="8"
                           autocomplete="new-password" required>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit">Simpan Password</button>
                </div>
            </form>
        </section>
    </div>
</div>
<?php include __DIR__ . '/layouts/footer.php'; ?>
