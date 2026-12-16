<?php
require_once __DIR__ . '/bootstrap.php';

use App\Core\Auth;
use App\Core\FlashMessage;
use App\Services\RoomService;

$auth = new Auth($database);
$auth->requireAdmin();
$service = new RoomService($database);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create' || $action === 'update') {
            $roomNumber = trim($_POST['room_number'] ?? '');
            $floor = filter_var($_POST['floor'] ?? null, FILTER_VALIDATE_INT);
            $basePrice = filter_var($_POST['base_price'] ?? null, FILTER_VALIDATE_FLOAT);
            $type = $_POST['room_type'] ?? '';
            $roomAudience = $_POST['room_audience'] ?? '';
            $status = $_POST['status'] ?? 'Tersedia';

            if ($roomNumber === '' || $floor === false || $floor < 1 || $basePrice === false || $basePrice < 0) {
                throw new InvalidArgumentException('Periksa nomor kamar, lantai, dan harga sewa.');
            }
            if (!in_array($type, ['AC', 'Non-AC'], true)) {
                throw new InvalidArgumentException('Tipe kamar tidak valid.');
            }
            if (!in_array($roomAudience, ['Keluarga', 'Mahasiswa'], true)) {
                throw new InvalidArgumentException('Peruntukan kamar tidak valid.');
            }
            if (!in_array($status, ['Tersedia', 'Terisi'], true)) {
                throw new InvalidArgumentException('Status kamar tidak valid.');
            }

            $data = [
                'room_number' => $roomNumber,
                'floor' => (int) $floor,
                'room_type' => $type,
                'room_audience' => $roomAudience,
                'base_price' => (float) $basePrice,
                'ac_brand' => $type === 'AC' ? trim($_POST['ac_brand'] ?? 'AC') : null,
                'maintenance_fee' => $type === 'AC'
                    ? max(0, (float) ($_POST['maintenance_fee'] ?? 0)) : 0,
                'fan_included' => $type === 'Non-AC' && isset($_POST['fan_included']) ? 1 : 0,
                'ventilation_type' => $type === 'Non-AC' ? trim($_POST['ventilation_type'] ?? 'Jendela') : null,
                'status' => $status,
            ];
            if ($action === 'create') {
                $service->create($data);
                FlashMessage::set('success', 'Kamar berhasil ditambahkan.');
            } else {
                $service->update((int) $_POST['id'], $data);
                FlashMessage::set('success', 'Kamar berhasil diperbarui.');
            }
        } elseif ($action === 'delete') {
            $service->delete((int) $_POST['id']);
            FlashMessage::set('success', 'Kamar berhasil dihapus.');
        }
    } catch (Throwable $exception) {
        FlashMessage::set('danger', $exception->getMessage());
    }
    header('Location: rooms.php');
    exit;
}

$keyword = trim($_GET['keyword'] ?? '');
$type = $_GET['room_type'] ?? '';
$roomAudience = $_GET['room_audience'] ?? '';
$status = $_GET['status'] ?? '';
$page = (int) ($_GET['page'] ?? 1);
if (!in_array($roomAudience, ['', 'Keluarga', 'Mahasiswa'], true)) {
    http_response_code(400);
    exit('Peruntukan kamar tidak valid.');
}
$result = $service->all($keyword, $type, $status, $roomAudience, $page);
$editRoom = null;
if (isset($_GET['edit'])) {
    $editRoom = $service->find((int) $_GET['edit']);
}
$flash = FlashMessage::get();
$pageTitle = 'Data Kamar';
include __DIR__ . '/layouts/header.php';
include __DIR__ . '/layouts/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h4 class="fw-bold mb-0">Manajemen Kamar</h4>
    <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#roomForm">+ Tambah/Edit</button>
</div>
<?php if ($flash): ?><div class="alert alert-<?= h($flash['type']) ?> no-print"><?= h($flash['message']) ?></div><?php endif; ?>
<div class="collapse mb-3 no-print <?= $editRoom ? 'show' : '' ?>" id="roomForm">
    <div class="card page-card p-3">
        <form method="post" class="row g-3">
            <input type="hidden" name="action" value="<?= $editRoom ? 'update' : 'create' ?>">
            <?php if ($editRoom): ?><input type="hidden" name="id" value="<?= h($editRoom->getId()) ?>"><?php endif; ?>
            <div class="col-md-2"><label class="form-label">Nomor Kamar</label><input name="room_number" class="form-control" required pattern="[A-Za-z0-9-]+" value="<?= h($editRoom?->getRoomNumber() ?? '') ?>"></div>
            <div class="col-md-1"><label class="form-label">Lantai</label><input type="number" name="floor" class="form-control" min="1" required value="<?= h($editRoom?->getFloor() ?? 1) ?>"></div>
            <div class="col-md-2"><label class="form-label">Tipe</label><select name="room_type" class="form-select" required><option value="AC" <?= $editRoom && method_exists($editRoom, 'getAcBrand') ? 'selected' : '' ?>>AC</option><option value="Non-AC" <?= $editRoom && !method_exists($editRoom, 'getAcBrand') ? 'selected' : '' ?>>Non-AC</option></select></div>
            <div class="col-md-2"><label class="form-label">Peruntukan</label><select name="room_audience" class="form-select" required><option value="Mahasiswa" <?= !$editRoom || $editRoom->getRoomAudience() === 'Mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option><option value="Keluarga" <?= $editRoom && $editRoom->getRoomAudience() === 'Keluarga' ? 'selected' : '' ?>>Keluarga</option></select></div>
            <div class="col-md-2"><label class="form-label">Harga Dasar</label><input type="number" name="base_price" class="form-control" min="0" required value="<?= h($editRoom?->getBasePrice() ?? 0) ?>"></div>
            <div class="col-md-2"><label class="form-label">Merek AC</label><input name="ac_brand" class="form-control" value="<?= h(method_exists($editRoom, 'getAcBrand') ? $editRoom->getAcBrand() : '') ?>"></div>
            <div class="col-md-2"><label class="form-label">Biaya AC</label><input type="number" name="maintenance_fee" class="form-control" min="0" value="<?= h(method_exists($editRoom, 'getMaintenanceFee') ? $editRoom->getMaintenanceFee() : 0) ?>"></div>
            <div class="col-md-2"><label class="form-label">Ventilasi</label><input name="ventilation_type" class="form-control" value="<?= h(method_exists($editRoom, 'getVentilationType') ? $editRoom->getVentilationType() : '') ?>"></div>
            <div class="col-md-2"><label class="form-label">Kipas</label><select name="fan_included" class="form-select"><option value="1">Ya</option><option value="0">Tidak</option></select></div>
            <div class="col-md-2"><label class="form-label">Status</label><select name="status" class="form-select" required><option value="Tersedia" <?= $editRoom && $editRoom->getStatus() === 'Tersedia' ? 'selected' : '' ?>>Tersedia</option><option value="Terisi" <?= $editRoom && $editRoom->getStatus() === 'Terisi' ? 'selected' : '' ?>>Terisi</option></select></div>
            <div class="col-12"><button class="btn btn-success" type="submit">Simpan</button></div>
        </form>
    </div>
</div>
<div class="card page-card p-3">
    <form class="row g-2 mb-3 no-print" method="get">
        <div class="col-md-3"><input name="keyword" class="form-control" placeholder="Cari nomor kamar" value="<?= h($keyword) ?>"></div>
        <div class="col-md-2"><select name="room_type" class="form-select"><option value="">Semua Tipe</option><option value="AC" <?= $type === 'AC' ? 'selected' : '' ?>>AC</option><option value="Non-AC" <?= $type === 'Non-AC' ? 'selected' : '' ?>>Non-AC</option></select></div>
        <div class="col-md-2"><select name="room_audience" class="form-select"><option value="">Semua Peruntukan</option><option value="Mahasiswa" <?= $roomAudience === 'Mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option><option value="Keluarga" <?= $roomAudience === 'Keluarga' ? 'selected' : '' ?>>Keluarga</option></select></div>
        <div class="col-md-2"><select name="status" class="form-select"><option value="">Semua Status</option><option <?= $status === 'Tersedia' ? 'selected' : '' ?>>Tersedia</option><option <?= $status === 'Terisi' ? 'selected' : '' ?>>Terisi</option></select></div>
        <div class="col-md-3"><button class="btn btn-outline-primary w-100">Filter</button></div>
    </form>
    <div class="table-responsive"><table class="table align-middle">
        <thead><tr><th>No.</th><th>Lantai</th><th>Tipe</th><th>Peruntukan</th><th>Tarif Bulanan</th><th>Fasilitas</th><th>Status</th><th class="no-print">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($result['items'] as $room): ?>
            <tr>
                <td><?= h($room->getRoomNumber()) ?></td><td><?= h($room->getFloor()) ?></td>
                <td><?= h(method_exists($room, 'getAcBrand') ? 'AC' : 'Non-AC') ?></td>
                <td><?= h($room->getRoomAudience()) ?></td>
                <td>Rp <?= number_format($room->calculateMonthlyRate(), 0, ',', '.') ?></td>
                <td><?= h(implode(', ', $room->getRoomFacilities())) ?></td>
                <td><span class="badge <?= $room->getStatus() === 'Terisi' ? 'text-bg-danger' : 'text-bg-success' ?> badge-status"><?= h($room->getStatus()) ?></span></td>
                <td class="no-print"><a href="?edit=<?= h($room->getId()) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus kamar ini?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= h($room->getId()) ?>"><button class="btn btn-sm btn-outline-danger">Hapus</button></form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<?php include __DIR__ . '/layouts/footer.php'; ?>
