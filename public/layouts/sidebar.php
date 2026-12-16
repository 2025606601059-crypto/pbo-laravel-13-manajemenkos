<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
<div class="d-flex">
    <aside class="sidebar no-print">
        <div class="brand">Kos <span>Sahal</span></div>
        <nav class="nav flex-column">
            <a class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">Beranda</a>
            <a class="nav-link <?= $currentPage === 'rooms.php' ? 'active' : '' ?>" href="rooms.php">Data Kamar</a>
            <a class="nav-link <?= $currentPage === 'tenants.php' ? 'active' : '' ?>" href="tenants.php">Penghuni</a>
            <a class="nav-link <?= $currentPage === 'billings.php' ? 'active' : '' ?>" href="billings.php">Tagihan</a>
            <a class="nav-link <?= $currentPage === 'complaints.php' ? 'active' : '' ?>" href="complaints.php">Komplain</a>
            <a class="nav-link <?= $currentPage === 'reports.php' ? 'active' : '' ?>" href="reports.php">Laporan</a>
            <a class="nav-link <?= $currentPage === 'rules.php' ? 'active' : '' ?>" href="rules.php">Aturan Kos</a>
            <a class="nav-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>" href="profile.php">Profil</a>
            <a class="nav-link text-warning mt-3" href="logout.php">Logout</a>
        </nav>
    </aside>
    <main class="main-content">
