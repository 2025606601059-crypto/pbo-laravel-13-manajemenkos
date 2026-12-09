<?php
require_once __DIR__ . '/bootstrap.php';

use App\Core\Auth;
use App\Core\FlashMessage;
use App\Services\TenantService;

$auth = new Auth($database);
$auth->requireAdmin();
$service = new TenantService($database);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create' || $action === 'update') {
            $name = trim($_POST['name'] ?? '');
            $nik = trim($_POST['nik'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $checkIn = trim($_POST['check_in_date'] ?? '');
            $status = $_POST['status'] ?? 'Aktif';
            $roomId = $_POST['room_id'] !== '' ? (int) $_POST['room_id'] : null;

            if ($name === '' || !preg_match('/^[0-9]{16}$/', $nik) ||
                $phone === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkIn)) {
                throw new InvalidArgumentException('Nama, NIK 16 digit, HP, dan tanggal masuk wajib valid.');
            }
            if (!in_array($status, ['Aktif', 'Tidak Aktif'], true)) {
                throw new InvalidArgumentException('Status penghuni tidak valid.');
            }
            $data = [
                'name' => $name,
                'nik' => $nik,
                'phone' => $phone,
                'check_in_date' => $checkIn,
                'status' => $status,
                'room_id' => $roomId,
            ];
            if ($action === 'create') {
                $service->create($data);
                FlashMessage::set('success', 'Penghuni berhasil ditambahkan dan kamar diperbarui.');
            } else {
                $service->update((int) $_POST['id'], $data);
                FlashMessage::set('success', 'Data penghuni berhasil diperbarui.');
            }
        } elseif ($action === 'delete') {
            $service->delete((int) $_POST['id']);
            FlashMessage::set('success', 'Penghuni berhasil dihapus.');
        } elseif ($action === 'checkout') {
            $service->checkOut((int) $_POST['id']);
            FlashMessage::set('success', 'Check-out berhasil, kamar kembali tersedia.');
        }
    } catch (Throwable $exception) {
        FlashMessage::set('danger', $exception->getMessage());
    }
    header('Location: tenants.php');
    exit;
}

$keyword = trim($_GET['keyword'] ?? '');
$page = (int) ($_GET['page'] ?? 1);
$result = $service->all($keyword, $page);
$availableRooms = $service->availableRooms();
$editTenant = null;
if (isset($_GET['edit'])) $editTenant = $service->find((int) $_GET['edit']);
$flash = FlashMessage::get();
$pageTitle = 'Penghuni';
include __DIR__ . '/layouts/header.php';
include __DIR__ . '/layouts/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h4 class="fw-bold mb-0">Data Penghuni</h4>
    <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#tenantForm">+ Tambah/Edit</button>
</div>
<?php if ($flash): ?><div class="alert alert-<?= h($flash['type']) ?> no-print"><?= h($flash['message']) ?></div><?php endif; ?>
<div class="collapse mb-3 no-print <?= $editTenant ? 'show' : '' ?>" id="tenantForm">
    <div class="card page-card p-3"><form method="post" class="row g-3">
        <input type="hidden" name="action" value="<?= $editTenant ? 'update' : 'create' ?>">
        <?php if ($editTenant): ?><input type="hidden" name="id" value="<?= h($editTenant->getId()) ?>"><?php endif; ?>
        <div class="col-md-3"><label class="form-label">Nama</label><input name="name" class="form-control" required value="<?= h($editTenant?->getName() ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label">NIK (16 digit)</label><input name="nik" class="form-control" required pattern="[0-9]{16}" maxlength="16" value="<?= h($editTenant?->getNik() ?? '') ?>"></div>
        <div class="col-md-2"><label class="form-label">No. HP</label><input name="phone" class="form-control" required pattern="[0-9+ -]+" value="<?= h($editTenant?->getPhone() ?? '') ?>"></div>
        <div class="col-md-2"><label class="form-label">Tanggal Masuk</label><input type="date" name="check_in_date" class="form-control" required value="<?= h($editTenant?->getCheckInDate() ?? date('Y-m-d')) ?>"></div>
        <div class="col-md-2"><label class="form-label">Kamar</label><select name="room_id" class="form-select"><option value="">Tidak menginap</option>
            <?php foreach ($availableRooms as $room): ?><option value="<?= h($room['id']) ?>" <?= $editTenant && $editTenant->getRoomId() === (int) $room['id'] ? 'selected' : '' ?>><?= h($room['room_number']) ?></option><?php endforeach; ?>
        </select></div>
        <div class="col-md-2"><label class="form-label">Status</label><select name="status" class="form-select"><option value="Aktif" <?= $editTenant && $editTenant->getStatus() === 'Aktif' ? 'selected' : '' ?>>Aktif</option><option value="Tidak Aktif" <?= $editTenant && $editTenant->getStatus() === 'Tidak Aktif' ? 'selected' : '' ?>>Tidak Aktif</option></select></div>
        <div class="col-12"><button class="btn btn-success">Simpan</button></div>
    </form></div>
</div>
<div class="card page-card p-3">
    <form class="row g-2 mb-3 no-print" method="get"><div class="col-md-10"><input name="keyword" class="form-control" placeholder="Cari nama, NIK, atau nomor kamar" value="<?= h($keyword) ?>"></div><div class="col-md-2"><button class="btn btn-outline-primary w-100">Cari</button></div></form>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Nama</th><th>NIK</th><th>No. HP</th><th>Tanggal Masuk</th><th>Kamar</th><th>Status</th><th class="no-print">Aksi</th></tr></thead><tbody>
    <?php foreach ($result['items'] as $tenant): ?>
        <tr><td><?= h($tenant['name']) ?></td><td><?= h($tenant['nik']) ?></td><td><?= h($tenant['phone']) ?></td><td><?= h($tenant['check_in_date']) ?></td><td><?= h($tenant['room_number'] ?? '-') ?></td><td><span class="badge <?= $tenant['status'] === 'Aktif' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= h($tenant['status']) ?></span></td>
        <td class="no-print"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= h($tenant['id']) ?>">Edit</a>
            <?php if ($tenant['status'] === 'Aktif'): ?><form method="post" class="d-inline" onsubmit="return confirm('Lakukan check-out?')"><input type="hidden" name="action" value="checkout"><input type="hidden" name="id" value="<?= h($tenant['id']) ?>"><button class="btn btn-sm btn-warning">Check-out</button></form><?php endif; ?>
            <form method="post" class="d-inline" onsubmit="return confirm('Hapus penghuni ini?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= h($tenant['id']) ?>"><button class="btn btn-sm btn-outline-danger">Hapus</button></form>
        </td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>
<?php include __DIR__ . '/layouts/footer.php'; ?>
