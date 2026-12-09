<?php
require_once __DIR__ . '/bootstrap.php';

use App\Core\Auth;
use App\Core\FlashMessage;

$auth = new Auth($database);
$auth->requireLogin();

$stats = [
    'rooms' => (int) $database->fetchOne('SELECT COUNT(*) AS total FROM rooms')['total'],
    'occupied' => (int) $database->fetchOne("SELECT COUNT(*) AS total FROM rooms WHERE status='Terisi'")['total'],
    'tenants' => (int) $database->fetchOne("SELECT COUNT(*) AS total FROM tenants WHERE status='Aktif'")['total'],
    'unpaid' => (int) $database->fetchOne("SELECT COUNT(*) AS total FROM billings WHERE payment_status='Belum Lunas'")['total'],
    'complaints' => (int) $database->fetchOne("SELECT COUNT(*) AS total FROM complaints WHERE status='Pending'")['total'],
];
$available = $stats['rooms'] - $stats['occupied'];
$flash = FlashMessage::get();
$pageTitle = 'Dashboard';
include __DIR__ . '/layouts/header.php';
include __DIR__ . '/layouts/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <h4 class="fw-bold mb-1">Dashboard</h4>
        <small class="text-secondary">Ringkasan sistem indekos</small>
    </div>
    <span class="badge text-bg-light"><?= h($auth->getCurrentUser()->getFullName()) ?></span>
</div>
<?php if ($flash): ?>
    <div class="alert alert-<?= h($flash['type']) ?> no-print"><?= h($flash['message']) ?></div>
<?php endif; ?>
<div class="row g-3">
    <?php
    $cards = [
        ['Total Kamar', $stats['rooms'], 'primary'],
        ['Kamar Terisi', $stats['occupied'], 'success'],
        ['Kamar Tersedia', $available, 'info'],
        ['Penghuni Aktif', $stats['tenants'], 'warning'],
        ['Tagihan Belum Lunas', $stats['unpaid'], 'danger'],
        ['Komplain Pending', $stats['complaints'], 'secondary'],
    ];
    foreach ($cards as [$label, $value, $color]): ?>
        <div class="col-sm-6 col-xl-4">
            <div class="stat-card">
                <span class="text-secondary"><?= h($label) ?></span>
                <h3 class="text-<?= h($color) ?>"><?= h($value) ?></h3>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/layouts/footer.php'; ?>
