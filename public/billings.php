<?php
require_once __DIR__ . '/bootstrap.php';

use App\Core\Auth;
use App\Core\FlashMessage;
use App\Services\BillingService;

$auth = new Auth($database);
$auth->requireAdmin();
$service = new BillingService($database);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $token = filter_var($_POST['electricity_token_cost'] ?? null, FILTER_VALIDATE_FLOAT);
            $water = filter_var($_POST['water_fee'] ?? null, FILTER_VALIDATE_FLOAT);
            $month = (int) ($_POST['billing_month'] ?? 0);
            $year = (int) ($_POST['billing_year'] ?? 0);
            if ($month < 1 || $month > 12 || $year < 2000 ||
                $token === false || $token < 0 || $water === false || $water < 0) {
                throw new InvalidArgumentException('Periode atau nominal utilitas tidak valid.');
            }
            $service->create([
                'tenant_id' => (int) $_POST['tenant_id'],
                'billing_month' => $month,
                'billing_year' => $year,
                'due_date' => $_POST['due_date'] ?? '',
                'electricity_token_cost' => (float) $token,
                'water_fee' => (float) $water,
            ]);
            FlashMessage::set('success', 'Tagihan berhasil dibuat.');
        } elseif ($action === 'annual') {
            $annualPrepaymentId = $service->createAnnualPrepayment(
                (int) ($_POST['tenant_id'] ?? 0),
                (int) ($_POST['start_month'] ?? 0),
                (int) ($_POST['start_year'] ?? 0)
            );
            FlashMessage::set('success', 'Sewa tahunan berhasil dibayar di muka dengan diskon 10%.');
            header('Location: billings.php?annual_receipt=' . $annualPrepaymentId);
            exit;
        } elseif ($action === 'paid') {
            $service->markPaid((int) $_POST['id']);
            FlashMessage::set('success', 'Tagihan ditetapkan lunas.');
        }
    } catch (Throwable $exception) {
        FlashMessage::set('danger', $exception->getMessage());
    }
    header('Location: billings.php');
    exit;
}

$keyword = trim($_GET['keyword'] ?? '');
$month = $_GET['month'] ?? '';
$year = $_GET['year'] ?? '';
$status = $_GET['status'] ?? '';
$page = (int) ($_GET['page'] ?? 1);
$result = $service->all($keyword, $month, $year, $status, $page);
$activeTenants = $service->activeTenants();
$reminders = $service->dueReminders();
$receipt = isset($_GET['receipt']) ? $service->find((int) $_GET['receipt']) : null;
$annualReceipt = isset($_GET['annual_receipt'])
    ? $service->findAnnualPrepayment((int) $_GET['annual_receipt'])
    : null;
$annualPrepayments = $service->annualPrepayments();
$flash = FlashMessage::get();
$pageTitle = 'Tagihan';
include __DIR__ . '/layouts/header.php';
include __DIR__ . '/layouts/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print"><h4 class="fw-bold mb-0">Tagihan Bulanan</h4><button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#billingForm">+ Buat Tagihan</button></div>
<?php if ($flash): ?><div class="alert alert-<?= h($flash['type']) ?> no-print"><?= h($flash['message']) ?></div><?php endif; ?>
<div class="collapse mb-3 no-print" id="billingForm"><div class="card page-card p-3"><form method="post" class="row g-3">
    <input type="hidden" name="action" value="create">
    <div class="col-md-4"><label class="form-label">Penghuni Aktif / Kamar</label><select name="tenant_id" class="form-select" required><option value="">Pilih penghuni</option><?php foreach ($activeTenants as $tenant): ?><option value="<?= h($tenant['id']) ?>"><?= h($tenant['name'] . ' - ' . $tenant['room_number']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><label class="form-label">Bulan</label><input type="number" name="billing_month" class="form-control" min="1" max="12" required value="<?= date('n') ?>"></div>
    <div class="col-md-2"><label class="form-label">Tahun</label><input type="number" name="billing_year" class="form-control" min="2000" required value="<?= date('Y') ?>"></div>
    <div class="col-md-4"><label class="form-label">Jatuh Tempo</label><input type="date" name="due_date" class="form-control" required value="<?= date('Y-m-10') ?>"></div>
    <div class="col-md-4"><label class="form-label">Token Listrik</label><input type="number" name="electricity_token_cost" class="form-control" min="0" required value="0"></div>
    <div class="col-md-4"><label class="form-label">Iuran Air</label><input type="number" name="water_fee" class="form-control" min="0" required value="0"></div>
    <div class="col-12"><button class="btn btn-success">Generate Tagihan</button></div>
</form>
<hr>
<h5 class="fw-bold">Sewa Tahunan</h5>
<p class="text-secondary">Bayar 12 bulan di muka untuk mendapat diskon 10% dari sewa kamar. Utilitas tetap ditagih bulanan.</p>
<form method="post" class="row g-3">
    <input type="hidden" name="action" value="annual">
    <div class="col-md-5"><label class="form-label">Penghuni Aktif / Kamar</label><select name="tenant_id" class="form-select" required><option value="">Pilih penghuni</option><?php foreach ($activeTenants as $tenant): ?><option value="<?= h($tenant['id']) ?>"><?= h($tenant['name'] . ' - ' . $tenant['room_number']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><label class="form-label">Mulai Bulan</label><input type="number" name="start_month" class="form-control" min="1" max="12" required value="<?= date('n') ?>"></div>
    <div class="col-md-2"><label class="form-label">Mulai Tahun</label><input type="number" name="start_year" class="form-control" min="<?= date('Y') ?>" required value="<?= date('Y') ?>"></div>
    <div class="col-md-3 d-flex align-items-end"><button class="btn btn-outline-success w-100" onclick="return confirm('Buat pembayaran sewa untuk 12 bulan?')">Bayar 12 Bulan</button></div>
</form>
</div></div>
<?php if ($reminders): ?>
<div class="alert alert-warning no-print">
    <h5 class="alert-heading">Pengingat tagihan</h5>
    <p class="mb-2"><?= count($reminders) ?> tagihan belum lunas yang terlambat atau jatuh tempo dalam 7 hari.</p>
    <ul class="mb-0">
        <?php foreach ($reminders as $reminder): ?>
            <li>
                <a href="?receipt=<?= h($reminder['id']) ?>"><?= h($reminder['invoice_number']) ?></a>
                — <?= h($reminder['tenant_name']) ?> (kamar <?= h($reminder['room_number']) ?>),
                Rp <?= number_format($reminder['total_bill'], 0, ',', '.') ?> —
                <?php if ((int) $reminder['days_until_due'] < 0): ?>
                    terlambat <?= h(abs((int) $reminder['days_until_due'])) ?> hari
                <?php elseif ((int) $reminder['days_until_due'] === 0): ?>
                    jatuh tempo hari ini
                <?php else: ?>
                    jatuh tempo dalam <?= h($reminder['days_until_due']) ?> hari
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>
<?php if ($receipt): ?>
<div class="card page-card p-4 mb-3"><div class="d-flex justify-content-between"><div><h5 class="fw-bold">KWITANSI PEMBAYARAN</h5><p class="mb-1">Nomor: <?= h($receipt['invoice_number']) ?></p></div><button class="btn btn-outline-dark no-print" onclick="window.print()">Cetak Kwitansi</button></div><hr>
<div class="row"><div class="col-6"><p>Penghuni<br><strong><?= h($receipt['tenant_name']) ?></strong></p><p>Kamar<br><strong><?= h($receipt['room_number']) ?></strong></p></div><div class="col-6 text-end"><p>Periode<br><strong><?= h($receipt['billing_month'] . '/' . $receipt['billing_year']) ?></strong></p><p>Status<br><strong><?= h($receipt['payment_status']) ?></strong></p></div></div>
<table class="table"><tr><td>Sewa Kamar<?= !empty($receipt['annual_invoice_number']) ? ' (dibayar melalui ' . h($receipt['annual_invoice_number']) . ')' : '' ?></td><td class="text-end">Rp <?= number_format($receipt['room_rate'],0,',','.') ?></td></tr><tr><td>Token Listrik</td><td class="text-end">Rp <?= number_format($receipt['electricity_token_cost'],0,',','.') ?></td></tr><tr><td>Iuran Air</td><td class="text-end">Rp <?= number_format($receipt['water_fee'],0,',','.') ?></td></tr><tr class="fw-bold"><td>Total</td><td class="text-end">Rp <?= number_format($receipt['total_bill'],0,',','.') ?></td></tr></table></div>
<?php endif; ?>
<?php if ($annualReceipt): ?>
<div class="card page-card p-4 mb-3">
    <div class="d-flex justify-content-between align-items-start">
        <div><h5 class="fw-bold">KWITANSI SEWA TAHUNAN</h5><p class="mb-1">Nomor: <?= h($annualReceipt['invoice_number']) ?></p></div>
        <button class="btn btn-outline-dark no-print" onclick="window.print()">Cetak Kwitansi</button>
    </div>
    <hr>
    <div class="row">
        <div class="col-6"><p>Penghuni<br><strong><?= h($annualReceipt['tenant_name']) ?></strong></p><p>Kamar<br><strong><?= h($annualReceipt['room_number']) ?></strong></p></div>
        <div class="col-6 text-end"><p>Periode<br><strong><?= h(date('d/m/Y', strtotime($annualReceipt['period_start'])) . ' - ' . date('d/m/Y', strtotime($annualReceipt['period_end']))) ?></strong></p><p>Status<br><strong><?= h($annualReceipt['payment_status']) ?></strong></p></div>
    </div>
    <table class="table">
        <tr><td>Sewa 12 bulan</td><td class="text-end">Rp <?= number_format($annualReceipt['gross_amount'],0,',','.') ?></td></tr>
        <tr><td>Diskon tahunan (<?= h($annualReceipt['discount_rate']) ?>%)</td><td class="text-end">- Rp <?= number_format($annualReceipt['discount_amount'],0,',','.') ?></td></tr>
        <tr class="fw-bold"><td>Total dibayar</td><td class="text-end">Rp <?= number_format($annualReceipt['total_amount'],0,',','.') ?></td></tr>
    </table>
</div>
<?php endif; ?>
<?php if ($annualPrepayments): ?>
<div class="card page-card p-3 mb-3">
    <h5 class="fw-bold">Pembayaran Sewa Tahunan</h5>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Invoice</th><th>Penghuni</th><th>Kamar</th><th>Periode</th><th>Diskon</th><th>Total Dibayar</th><th>Aksi</th></tr></thead><tbody>
    <?php foreach ($annualPrepayments as $annual): ?><tr>
        <td><?= h($annual['invoice_number']) ?></td><td><?= h($annual['tenant_name']) ?></td><td><?= h($annual['room_number']) ?></td>
        <td><?= h(date('d/m/Y', strtotime($annual['period_start'])) . ' - ' . date('d/m/Y', strtotime($annual['period_end']))) ?></td>
        <td>Rp <?= number_format($annual['discount_amount'],0,',','.') ?></td><td>Rp <?= number_format($annual['total_amount'],0,',','.') ?></td>
        <td><a class="btn btn-sm btn-outline-dark" href="?annual_receipt=<?= h($annual['id']) ?>">Kwitansi</a></td>
    </tr><?php endforeach; ?>
    </tbody></table></div>
</div>
<?php endif; ?>
<div class="card page-card p-3"><form class="row g-2 mb-3 no-print" method="get"><div class="col-md-3"><input name="keyword" class="form-control" placeholder="Nama / kamar / invoice" value="<?= h($keyword) ?>"></div><div class="col-md-2"><input name="month" type="number" min="1" max="12" class="form-control" placeholder="Bulan" value="<?= h($month) ?>"></div><div class="col-md-2"><input name="year" type="number" min="2000" class="form-control" placeholder="Tahun" value="<?= h($year) ?>"></div><div class="col-md-3"><select name="status" class="form-select"><option value="">Semua Status</option><option <?= $status === 'Lunas' ? 'selected' : '' ?>>Lunas</option><option <?= $status === 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option></select></div><div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div></form>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Invoice</th><th>Penghuni</th><th>Kamar</th><th>Periode</th><th>Jatuh Tempo</th><th>Total</th><th>Status</th><th class="no-print">Aksi</th></tr></thead><tbody>
<?php foreach ($result['items'] as $bill): ?><tr><td><?= h($bill['invoice_number']) ?></td><td><?= h($bill['tenant_name']) ?></td><td><?= h($bill['room_number']) ?></td><td><?= h($bill['billing_month'] . '/' . $bill['billing_year']) ?></td><td><?= date('d/m/Y', strtotime($bill['due_date'])) ?></td><td>Rp <?= number_format($bill['total_bill'],0,',','.') ?></td><td><span class="badge <?= $bill['payment_status'] === 'Lunas' ? 'text-bg-success' : 'text-bg-danger' ?>"><?= h($bill['payment_status']) ?></span></td><td class="no-print"><a class="btn btn-sm btn-outline-dark" href="?receipt=<?= h($bill['id']) ?>">Kwitansi</a><?php if ($bill['payment_status'] !== 'Lunas'): ?><form method="post" class="d-inline"><input type="hidden" name="action" value="paid"><input type="hidden" name="id" value="<?= h($bill['id']) ?>"><button class="btn btn-sm btn-success">Lunas</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php include __DIR__ . '/layouts/footer.php'; ?>
