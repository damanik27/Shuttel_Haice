<?php
$navPage = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
function shuttleNavIcon($name) {
    $paths = [
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18"/>',
        'ticket' => '<path d="M3 8V5h18v4a3 3 0 0 0 0 6v4H3v-4a3 3 0 0 0 0-6zM15 6v3m0 3v2m0 3v2"/>',
        'van' => '<path d="M3 16V8a2 2 0 0 1 2-2h11l5 6v4h-4m-11 0H3m8 0h3M3 12h18M8 6v6m6-6v6"/><circle cx="9" cy="16" r="2"/><circle cx="16" cy="16" r="2"/>',
        'message' => '<path d="M3 4h18v13H8l-5 4zM7 9h10m-10 4h7"/>',
        'lock' => '<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/>'
    ];
    return '<svg class="sh-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}
?>

<header class="sh-topbar">
<nav class="sh-nav" aria-label="Navigasi utama">
    <a class="sh-nav-brand" href="index.php"><span class="sh-nav-logo"><img src="admin/asset/nzr-logo.jpg" alt="" width="46" height="46"></span>Shuttle Hiace</a>
    <div class="sh-nav-links">
        <a href="index.php" <?= $navPage === 'index.php' ? 'aria-current="page"' : '' ?>><?= shuttleNavIcon('calendar') ?> Jadwal</a>
        <a href="cek_tiket.php" <?= $navPage === 'cek_tiket.php' ? 'aria-current="page"' : '' ?>><?= shuttleNavIcon('ticket') ?> Cek Tiket</a>
        <a href="carter.php" <?= $navPage === 'carter.php' ? 'aria-current="page"' : '' ?>><?= shuttleNavIcon('van') ?> Sewa Carter</a>
        <a href="https://wa.me/6285212744417?text=Halo%20Admin%20Shuttle%20Hiace%2C%20saya%20ingin%20bertanya%20tentang%20layanan%20shuttle." target="_blank" rel="noopener noreferrer"><?= shuttleNavIcon('message') ?> WhatsApp Admin</a>
        <a class="sh-admin-link" href="admin/login.php"><?= shuttleNavIcon('lock') ?> Login Admin</a>
    </div>
</nav>
</header>
