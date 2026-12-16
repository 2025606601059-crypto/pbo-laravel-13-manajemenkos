<?php
require_once __DIR__ . '/bootstrap.php';

use App\Core\Auth;
use App\Services\BillingService;

$auth = new Auth($database);
$auth->requireAdmin();
$service = new BillingService($database);
$month = (int) ($_GET['month'] ?? date('n'));
$year = (int) ($_GET['year'] ?? date('Y'));
$month = max(1, min(12, $month));
$year = max(2000, $year);
$report = $service->report($month, $year);
$summary = $report['summary'];
$list = $report['list'];
$pageTitle = 'Laporan Rekap';
include __DIR__ . '/layouts/header.php';
include __DIR__ . '/layouts/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <div><h4 class="fw-bold mb-1">Laporan Rekap Bulanan</h4><small class="text-secondary">Periode <?= h($month . '/' . $year) ?></small></div>
    <button class="btn btn-dark" onclick="window.print()">Cetak / Save PDF</button>
</div>
<div class="card page-card p-3 mb-3 no-print">
    <form method="get" class="row g-2">
        <div class="col-md-3"><label class="form-label">Bulan</label><input type="number" name="month" min="1" max="12" class="form-control" value="<?= h($month) ?>"></div>
        <div class="col-md-3"><label class="form-label">Tahun</label><input type="number" name="year" min="2000" class="form-control" value="<?= h($year) ?>"></div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100">Tampilkan</button></div>
    </form>
</div>
<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="stat-card"><span>Pendapatan Sewa</span><h5>Rp <?= number_format($summary['room_income'],0,',','.') ?></h5></div></div>
    <div class="col-md-3"><div class="stat-card"><span>Total Listrik</span><h5>Rp <?= number_format($summary['electricity'],0,',','.') ?></h5></div></div>
    <div class="col-md-3"><div class="stat-card"><span>Total Air</span><h5>Rp <?= number_format($summary['water'],0,',','.') ?></h5></div></div>
    <div class="col-md-3"><div class="stat-card"><span>Tingkat Hunian</span><h5><?= h($summary['occupancy']) ?>%</h5></div></div>
</div>
<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="stat-card"><span>Total Tagihan Bulanan</span><h5>Rp <?= number_format($summary['total_bill'],0,',','.') ?></h5></div></div>
    <div class="col-md-3"><div class="stat-card"><span>Sudah Dibayar</span><h5 class="text-success">Rp <?= number_format($summary['paid'],0,',','.') ?></h5></div></div>
    <div class="col-md-3"><div class="stat-card"><span>Belum Dibayar</span><h5 class="text-danger">Rp <?= number_format($summary['unpaid'],0,',','.') ?></h5></div></div>
    <div class="col-md-3"><div class="stat-card"><span>Pendapatan Sewa Tahunan</span><h5>Rp <?= number_format($summary['annual_prepaid_income'],0,',','.') ?></h5></div></div>
</div>
<div class="card page-card p-3">
    <h6 class="fw-bold mb-3">Daftar Tagihan Bulan <?= h($month) ?> Tahun <?= h($year) ?></h6>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Invoice</th><th>Penghuni</th><th>Kamar</th><th>Sewa</th><th>Listrik</th><th>Air</th><th>Total</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($list as $bill): ?><tr><td><?= h($bill['invoice_number']) ?></td><td><?= h($bill['tenant_name']) ?></td><td><?= h($bill['room_number']) ?></td><td>Rp <?= number_format($bill['room_rate'],0,',','.') ?></td><td>Rp <?= number_format($bill['electricity_token_cost'],0,',','.') ?></td><td>Rp <?= number_format($bill['water_fee'],0,',','.') ?></td><td>Rp <?= number_format($bill['total_bill'],0,',','.') ?></td><td><?= h($bill['payment_status']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</div>
<?php include __DIR__ . '/layouts/footer.php'; ?>
