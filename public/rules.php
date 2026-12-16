<?php
require_once __DIR__ . '/bootstrap.php';

use App\Core\Auth;
use App\Core\FlashMessage;

$auth = new Auth($database);
if (!isset($_SESSION['house_rules_csrf'])) {
    $_SESSION['house_rules_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->isAdmin()) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
    if (!hash_equals($_SESSION['house_rules_csrf'], $_POST['csrf_token'] ?? '')) {
        http_response_code(400);
        exit('Token keamanan tidak valid.');
    }

    try {
        $text = $_POST['rules_text'] ?? '';
        if (!is_string($text) || strlen($text) > 10000) {
            throw new InvalidArgumentException('Daftar aturan terlalu panjang.');
        }
        $lines = preg_split('/\R/u', $text);
        if ($lines === false) {
            throw new InvalidArgumentException('Format daftar aturan tidak valid.');
        }
        $rules = array_values(array_filter(array_map('trim', $lines), static fn(string $rule): bool => $rule !== ''));
        if ($rules === [] || count($rules) > 30) {
            throw new InvalidArgumentException('Masukkan antara 1 dan 30 aturan.');
        }

        $database->beginTransaction();
        try {
            $database->execute('DELETE FROM house_rules');
            foreach ($rules as $index => $rule) {
                $database->execute(
                    'INSERT INTO house_rules (rule_text, display_order)
                     VALUES (:rule_text, :display_order)',
                    ['rule_text' => $rule, 'display_order' => $index + 1]
                );
            }
            $database->commit();
        } catch (Throwable $exception) {
            $database->rollBack();
            throw $exception;
        }

        FlashMessage::set('success', 'Aturan Kos berhasil diperbarui.');
    } catch (Throwable $exception) {
        FlashMessage::set('danger', $exception->getMessage());
    }

    header('Location: rules.php');
    exit;
}

$rules = $database->fetchAll('SELECT rule_text FROM house_rules ORDER BY display_order, id');
$flash = FlashMessage::get();
$pageTitle = 'Aturan Kos';
include __DIR__ . '/layouts/header.php';
if ($auth->isLoggedIn()) {
    include __DIR__ . '/layouts/sidebar.php';
} else {
    echo '<main class="container py-4">';
}
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h4 class="fw-bold mb-1">Aturan Kos Sahal</h4><small class="text-secondary">Panduan bersama bagi seluruh penghuni.</small></div>
    <?php if (!$auth->isLoggedIn()): ?><a class="btn btn-outline-primary" href="index.php">Beranda</a><?php endif; ?>
</div>
<?php if ($flash): ?><div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
<div class="card page-card p-3 mb-3">
    <ol class="mb-0">
        <?php foreach ($rules as $rule): ?><li class="mb-2"><?= h($rule['rule_text']) ?></li><?php endforeach; ?>
    </ol>
</div>
<?php if ($auth->isAdmin()): ?>
    <div class="card page-card p-3">
        <h5 class="fw-bold">Kelola Aturan</h5>
        <p class="text-secondary">Satu aturan per baris, maksimal 30 aturan.</p>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['house_rules_csrf']) ?>">
            <textarea name="rules_text" class="form-control mb-3" rows="8" required><?= h(implode(PHP_EOL, array_column($rules, 'rule_text'))) ?></textarea>
            <button class="btn btn-primary" type="submit">Simpan Aturan</button>
        </form>
    </div>
<?php endif; ?>
<?php
if ($auth->isLoggedIn()) {
    include __DIR__ . '/layouts/footer.php';
} else {
    echo '</main><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>';
}
