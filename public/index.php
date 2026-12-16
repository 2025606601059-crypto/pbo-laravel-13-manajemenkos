<?php
$pageTitle = 'Beranda';
include __DIR__ . '/layouts/header.php';
?>
<div class="d-flex">
    <main class="container py-4">
        <nav class="d-flex justify-content-between align-items-center mb-5">
            <a class="text-decoration-none fw-bold fs-4 text-dark" href="index.php">Kos Sahal</a>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary" href="rules.php">Aturan Kos</a>
                <a class="btn btn-outline-primary" href="login.php">Masuk</a>
            </div>
        </nav>

        <section class="rounded-4 bg-light p-4 p-md-5 mb-4">
            <span class="badge text-bg-primary mb-3">Hunian dan layanan indekos</span>
            <h1 class="display-5 fw-bold">Selamat datang di Kos Sahal</h1>
            <p class="lead text-secondary mb-4">
                Informasi kamar, tagihan, dan layanan penghuni dikelola dalam satu sistem.
            </p>
            <a class="btn btn-primary btn-lg" href="login.php">Masuk ke sistem</a>
        </section>

        <section class="row g-3">
            <div class="col-md-4">
                <article class="card h-100 p-3">
                    <h2 class="h5">Informasi kamar</h2>
                    <p class="text-secondary mb-0">Kelola data dan status kamar indekos.</p>
                </article>
            </div>
            <div class="col-md-4">
                <article class="card h-100 p-3">
                    <h2 class="h5">Tagihan teratur</h2>
                    <p class="text-secondary mb-0">Pantau tagihan dan status pembayaran.</p>
                </article>
            </div>
            <div class="col-md-4">
                <article class="card h-100 p-3">
                    <h2 class="h5">Layanan penghuni</h2>
                    <p class="text-secondary mb-0">Sampaikan komplain dan pantau tindak lanjutnya.</p>
                </article>
            </div>
        </section>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
