<?php
$adminPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$adminLinks = [
    ['index.php', 'Dashboard', 'grid'],
    ['kelola_jadwal.php', 'Jadwal', 'calendar'],
    ['kelola_armada.php', 'Armada', 'van'],
    ['keuangan.php', 'Keuangan & Carter', 'wallet'],
    ['pengguna.php', 'Pengguna', 'users']
];
function sidebarIcon($name) {
    $paths = [
        'grid' => '<rect x="3" y="3" width="8" height="8" rx="2"/><rect x="14" y="3" width="7" height="8" rx="2"/><rect x="3" y="14" width="8" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18"/>',
        'van' => '<path d="M3 16V8a2 2 0 0 1 2-2h11l5 6v4h-4m-11 0H3m8 0h2M3 12h18M8 6v6m6-6v6"/><circle cx="8" cy="16" r="2"/><circle cx="16" cy="16" r="2"/>',
        'wallet' => '<rect x="3" y="5" width="18" height="15" rx="3"/><path d="M21 10h-6a3 3 0 0 0 0 6h6m-6-3h1"/>',
        'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2m1-15a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5v1"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c5 5 5 13 0 18-5-5-5-13 0-18Z"/>',
        'out' => '<path d="M10 4H5v16h5m4-12 4 4-4 4m-6-4h10"/>'
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}
?>
<style>
.sh-layout{display:grid;grid-template-columns:242px minmax(0,1fr);min-height:100vh;align-items:start}
.sh-content{min-width:0}
.sh-sidebar{position:sticky;top:0;height:100vh;height:100dvh;overflow-y:auto;background:#10243e;color:#d4e2f4;padding:25px 16px;display:flex;flex-direction:column;gap:24px;font-family:'Segoe UI',Arial,sans-serif;box-sizing:border-box}
.sh-sidebar *{box-sizing:border-box}
.sh-sidebar a{color:inherit;text-decoration:none}
.sh-sidebar svg{width:20px;height:20px;flex-shrink:0}
.sh-brand{display:flex;align-items:center;gap:11px;padding:0 8px;color:white!important;font-size:20px;font-weight:750;letter-spacing:-.6px}
.sh-mark{display:block;width:44px;height:44px;background:#fff;border-radius:50%;overflow:hidden;flex-shrink:0}
.sh-mark img{display:block;width:100%;height:100%;object-fit:cover}
.sh-brand small{display:block;font-size:11px;color:#adc5e4;letter-spacing:.5px;font-weight:600}
.sh-label{padding:0 12px;margin-bottom:9px;font-size:11px;letter-spacing:1.3px;text-transform:uppercase;color:#9db4d1;font-weight:700}
.sh-links,.sh-bottom{display:grid;gap:5px}
.sh-links a,.sh-bottom a{display:flex;align-items:center;gap:11px;padding:11px 12px;border-radius:10px;font-size:14px;font-weight:600}
.sh-links a:hover,.sh-bottom a:hover{background:#ffffff16;color:white}
.sh-links a[aria-current=page]{background:#285fce;color:white}
.sh-bottom{margin-top:auto;border-top:1px solid #ffffff26;padding-top:16px}
.sh-sidebar a:focus-visible{outline:3px solid #78a4ff;outline-offset:2px}
.sh-logout-dialog{width:min(390px,calc(100% - 32px));padding:24px;border:1px solid #dce5ef;border-radius:18px;background:#fff;color:#17283e;box-shadow:0 20px 55px #10243e40;font-family:'Segoe UI',Arial,sans-serif}
.sh-logout-dialog::backdrop{background:#10243e80}
.sh-logout-dialog h2{font-size:22px;margin:0 0 7px;letter-spacing:-.6px}
.sh-logout-dialog p{font-size:15px;color:#5e7086;margin:0 0 20px}
.sh-logout-actions{display:flex;justify-content:flex-end;gap:9px}
.sh-logout-actions button{font:inherit;font-weight:650;font-size:14px;border:1px solid #d5dfeb;border-radius:9px;padding:9px 17px;cursor:pointer;background:#f3f6fa;color:#263b53}
.sh-logout-actions .sh-yes{background:#245fe4;border-color:#245fe4;color:white}
.sh-logout-actions button:focus-visible{outline:3px solid #80aaff;outline-offset:3px}
@media(max-width:1050px){.sh-layout{grid-template-columns:190px minmax(0,1fr)}.sh-sidebar{padding:22px 10px}.sh-brand{font-size:17px}}
@media(max-width:760px){.sh-layout{display:block}.sh-sidebar{position:relative;height:auto;padding:15px;gap:12px;overflow:visible}.sh-label{display:none}.sh-links,.sh-bottom{display:flex;overflow-x:auto;gap:4px}.sh-links a,.sh-bottom a{white-space:nowrap;padding:8px;font-size:12px;gap:5px}.sh-sidebar svg{width:16px;height:16px}.sh-mark svg{width:24px;height:24px}.sh-bottom{margin:0;padding:0;border:0}}
</style>
<aside class="sh-sidebar">
    <a class="sh-brand" href="index.php"><span class="sh-mark"><img src="asset/nzr-logo.jpg" alt="" width="44" height="44"></span><span>Shuttle Hiace<small>Panel Admin</small></span></a>
    <nav aria-label="Menu admin">
        <div class="sh-label">Menu utama</div>
        <div class="sh-links">
            <?php foreach ($adminLinks as [$file, $label, $symbol]): ?>
                <a href="<?= $file ?>" <?= $adminPage === $file ? 'aria-current="page"' : '' ?>><?= sidebarIcon($symbol) ?> <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
            <?php endforeach; ?>
        </div>
    </nav>
    <div class="sh-bottom">
        <a href="../index.php" target="_blank" rel="noopener"><?= sidebarIcon('globe') ?> Web Utama</a>
        <a href="logout.php" id="sh-logout-link"><?= sidebarIcon('out') ?> Logout</a>
    </div>
</aside>
<dialog class="sh-logout-dialog" id="sh-logout-dialog" aria-labelledby="sh-logout-title" aria-describedby="sh-logout-description">
    <h2 id="sh-logout-title">Konfirmasi logout</h2>
    <p id="sh-logout-description">Apakah Anda yakin ingin keluar dari panel admin?</p>
    <div class="sh-logout-actions">
        <button type="button" id="sh-logout-no" autofocus>Tidak</button>
        <button type="button" class="sh-yes" id="sh-logout-yes">Iya</button>
    </div>
</dialog>
<script>
(() => {
    const link = document.getElementById('sh-logout-link');
    const dialog = document.getElementById('sh-logout-dialog');
    link.addEventListener('click', event => {
        if (typeof dialog.showModal !== 'function') {
            if (!window.confirm('Apakah Anda yakin ingin logout?')) event.preventDefault();
            return;
        }
        event.preventDefault();
        dialog.showModal();
    });
    document.getElementById('sh-logout-no').addEventListener('click', () => dialog.close());
    document.getElementById('sh-logout-yes').addEventListener('click', () => window.location.href = link.href);
    dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
    dialog.addEventListener('close', () => link.focus());
})();
</script>
