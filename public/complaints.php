<?php
require_once __DIR__ . '/bootstrap.php';

use App\Core\Auth;
use App\Core\FlashMessage;
use App\Services\ComplaintService;

$auth = new Auth($database);
$auth->requireLogin();
$service = new ComplaintService($database);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $tenantId = (int) ($_POST['tenant_id'] ?? 0);
            $roomId = (int) ($_POST['room_id'] ?? 0);
            $description = trim($_POST['description'] ?? '');
            $priority = $_POST['priority'] ?? '';
            if (!$tenantId || !$roomId || $description === '' ||
                !in_array($priority, ['Rendah', 'Sedang', 'Tinggi'], true)) {
                throw new InvalidArgumentException('Lengkapi data komplain.');
            }
            $service->create([
                'tenant_id' => $tenantId,
                'room_id' => $roomId,
                'description' => $description,
                'priority' => $priority,
            ]);
            FlashMessage::set('success', 'Komplain berhasil diajukan.');
        } elseif ($action === 'status') {
            $auth->requireAdmin();
            $service->updateStatus((int) $_POST['id'], $_POST['status'] ?? '');
            FlashMessage::set('success', 'Status komplain diperbarui.');
        } elseif ($action === 'delete') {
            $auth->requireAdmin();
            $service->delete((int) $_POST['id']);
            FlashMessage::set('success', 'Komplain dihapus.');
        }
    } catch (Throwable $exception) {
        FlashMessage::set('danger', $exception->getMessage());
    }
    header('Location: complaints.php');
    exit;
}

$keyword = trim($_GET['keyword'] ?? '');
$status = $_GET['status'] ?? '';
$page = (int) ($_GET['page'] ?? 1);
$result = $service->all($keyword, $status, $page);
$activeRelations = $database->fetchAll(
    'SELECT t.id AS tenant_id, t.name, r.id AS room_id, r.room_number
     FROM tenants t JOIN rooms r ON r.id = t.room_id
     WHERE t.status = \'Aktif\' ORDER BY r.room_number'
);
$flash = FlashMessage::get();
$pageTitle = 'Komplain';
include __DIR__ . '/layouts/header.php';
include __DIR__ . '/layouts/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print"><h4 class="fw-bold mb-0">Komplain Fasilitas</h4><button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#complaintForm">+ Ajukan Komplain</button></div>
<?php if ($flash): ?><div class="alert alert-<?= h($flash['type']) ?> no-print"><?= h($flash['message']) ?></div><?php endif; ?>
<div class="collapse mb-3 no-print" id="complaintForm"><div class="card page-card p-3"><form method="post" class="row g-3">
    <input type="hidden" name="action" value="create">
    <div class="col-md-4"><label class="form-label">Penghuni / Kamar</label><select name="relation" id="relation" class="form-select" required><option value="">Pilih</option><?php foreach ($activeRelations as $relation): ?><option value="<?= h($relation['tenant_id'] . ':' . $relation['room_id']) ?>"><?= h($relation['name'] . ' - ' . $relation['room_number']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><label class="form-label">Prioritas</label><select name="priority" class="form-select" required><option>Rendah</option><option selected>Sedang</option><option>Tinggi</option></select></div>
    <div class="col-md-6"><label class="form-label">Deskripsi Kerusakan</label><textarea name="description" class="form-control" required minlength="5"></textarea></div>
    <input type="hidden" name="tenant_id" id="tenant_id"><input type="hidden" name="room_id" id="room_id">
    <div class="col-12"><button class="btn btn-success" type="submit">Kirim Komplain</button></div>
</form></div></div>
<script>document.getElementById('relation')?.addEventListener('change',function(){let v=this.value.split(':');document.getElementById('tenant_id').value=v[0]||'';document.getElementById('room_id').value=v[1]||'';});</script>
<div class="card page-card p-3"><form class="row g-2 mb-3 no-print" method="get"><div class="col-md-5"><input name="keyword" class="form-control" placeholder="Cari nama / kamar" value="<?= h($keyword) ?>"></div><div class="col-md-5"><select name="status" class="form-select"><option value="">Semua Status</option><option <?= $status === 'Pending' ? 'selected' : '' ?>>Pending</option><option <?= $status === 'Diproses' ? 'selected' : '' ?>>Diproses</option><option <?= $status === 'Selesai' ? 'selected' : '' ?>>Selesai</option></select></div><div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div></form>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Penghuni</th><th>Kamar</th><th>Keluhan</th><th>Prioritas</th><th>Status</th><th class="no-print">Aksi</th></tr></thead><tbody>
<?php foreach ($result['items'] as $complaint): ?><tr><td><?= h($complaint['tenant_name']) ?></td><td><?= h($complaint['room_number']) ?></td><td><?= h($complaint['description']) ?></td><td><?= h($complaint['priority']) ?></td><td><span class="badge text-bg-secondary"><?= h($complaint['status']) ?></span></td><td class="no-print"><?php if ($auth->isAdmin()): ?><form method="post" class="d-inline"><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= h($complaint['id']) ?>"><select name="status" class="form-select form-select-sm d-inline w-auto" onchange="this.form.submit()"><option value="Pending" <?= $complaint['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option><option value="Diproses" <?= $complaint['status'] === 'Diproses' ? 'selected' : '' ?>>Diproses</option><option value="Selesai" <?= $complaint['status'] === 'Selesai' ? 'selected' : '' ?>>Selesai</option></select></form><form method="post" class="d-inline" onsubmit="return confirm('Hapus komplain?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= h($complaint['id']) ?>"><button class="btn btn-sm btn-outline-danger">Hapus</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php include __DIR__ . '/layouts/footer.php'; ?>
