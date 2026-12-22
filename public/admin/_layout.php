<?php
require __DIR__ . '/../../app/bootstrap.php';
// Admin pages handle form submissions before they render the header.
require_admin();

function admin_start(string $title, string $active): void {
    $links = [
        'index.php' => ['Dashboard', 'bi-speedometer2'], 'orders.php' => ['Orders', 'bi-bag-check'],
        'products.php' => ['Products', 'bi-book'], 'customers.php' => ['Customers', 'bi-people'],
        'pages.php' => ['Legal pages', 'bi-file-earmark-text'],
        'messages.php' => ['Messages', 'bi-envelope'], 'settings.php' => ['Settings', 'bi-gear'],
        'password.php' => ['Password', 'bi-shield-lock'],
    ];
    $unread = (int) db()->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
    $flash = flash();
    ?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title><?= h($title) ?> | Website admin</title>
  <link rel="stylesheet" href="../assets/vendor/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../assets/vendor/icons/bootstrap-icons.min.css">
  <style>
    :root{--ink:#0f2a4a;--ink-2:#17375f;--blue:#1f5fa8;--blue-2:#2a74c9;--blue-soft:#e8f0fb;--green:#1f6b44;--green-2:#2b8158;--green-soft:#e6f2ec;--bg:#f2f6fb;--line:#e2e8f0;--text:#1c2b3c;--muted:#55647a}
    body{background:var(--bg);color:var(--text);font-size:15px}
    .admin-wrap{display:flex;min-height:100vh}
    .admin-side{width:250px;flex-shrink:0;background:linear-gradient(180deg,var(--ink),var(--ink-2));color:#cfe0f5;position:sticky;top:0;height:100vh;display:flex;flex-direction:column;padding:22px 14px;overflow-y:auto}
    .side-brand{display:block;padding:0 8px 22px;border-bottom:1px solid rgba(255,255,255,.1);margin-bottom:14px}
    .side-brand img{width:100%;max-width:190px;height:auto}
    .side-label{font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:#b4cbe8;padding:0 12px;margin:8px 0}
    .side-link{display:flex;align-items:center;gap:12px;color:#cfe0f5;padding:10px 12px;border-radius:8px;text-decoration:none;font-weight:500}
    .side-link i{font-size:17px;opacity:.85}
    .side-link:hover{background:rgba(255,255,255,.09);color:#fff}
    .side-link.active{background:var(--green);color:#fff;box-shadow:0 4px 14px rgba(31,107,68,.35)}
    .side-link .badge{margin-left:auto}
    .side-foot{margin-top:auto;border-top:1px solid rgba(255,255,255,.1);padding-top:14px}
    .admin-main{flex:1;min-width:0;display:flex;flex-direction:column}
    .admin-top{background:#fff;border-bottom:1px solid var(--line);padding:16px 28px;display:flex;align-items:center;gap:12px;position:sticky;top:0;z-index:5}
    .admin-top h1{font-size:1.35rem;font-weight:700;margin:0;color:var(--ink)}
    .menu-btn{display:none;border:1px solid var(--line);background:#fff;border-radius:8px;padding:6px 10px}
    .admin-content{padding:28px;max-width:1200px;width:100%}
    .card-box{background:#fff;border:1px solid var(--line);border-radius:14px;padding:24px;box-shadow:0 1px 2px rgba(15,42,74,.04)}
    .btn-brand{background:var(--green);color:#fff;border-color:var(--green)}
    .btn-brand:hover,.btn-brand:focus{background:var(--green-2);color:#fff;border-color:var(--green-2)}
    .btn-outline-secondary{color:var(--ink);border-color:#c9d4e3}
    .btn-outline-secondary:hover{background:var(--blue-soft);color:var(--ink);border-color:#c9d4e3}
    .form-control:focus,.form-select:focus,.form-check-input:checked{border-color:var(--blue);box-shadow:0 0 0 .2rem rgba(31,95,168,.18)}
    .form-check-input:checked{background-color:var(--blue)}
    .table thead th{font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);font-weight:600;border-bottom-color:var(--line)}
    .table td{border-color:var(--line)}
    a{color:var(--blue)}
    .text-success-soft{color:var(--green)}
    .stat-card{display:flex;align-items:center;gap:16px}
    .stat-icon{width:48px;height:48px;border-radius:12px;background:var(--blue-soft);color:var(--blue);display:grid;place-items:center;font-size:22px;flex-shrink:0}
    .stat-card:nth-child(even) .stat-icon,.stat-icon.green{background:var(--green-soft);color:var(--green)}
    .card-box.accent-green{border-top:4px solid var(--green)}
    .admin-top h1{border-left:4px solid var(--green);padding-left:12px}
    .stat-label{font-size:13px;color:var(--muted)}
    .stat{font-size:26px;font-weight:700;color:var(--ink);line-height:1.15}
    img.thumb{width:48px;height:60px;object-fit:cover;border-radius:6px}
    a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible,.side-link:focus-visible{outline:3px solid #27a9e1;outline-offset:2px}
    .side-link{transition:background .15s ease}
    .chart-bars{display:flex;align-items:flex-end;gap:6px;height:170px;border-bottom:1px solid var(--line);padding-bottom:2px}
    .chart-bar{flex:1;background:var(--blue);border-radius:6px 6px 0 0;min-height:3px;opacity:.9}
    .chart-bar.zero{background:var(--line)}
    .chart-x{display:flex;gap:6px;margin-top:6px;font-size:11px;color:var(--muted)}
    .chart-x span{flex:1;text-align:center}
    .todo-item{display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--line);color:var(--text);text-decoration:none}
    .todo-item:last-child{border-bottom:0}
    .todo-item:hover{color:var(--ink)}
    .todo-count{margin-left:auto;font-weight:700;color:var(--ink);min-width:2.2em;text-align:right}
    .todo-icon{width:36px;height:36px;border-radius:10px;background:var(--blue-soft);color:var(--blue);display:grid;place-items:center;flex-shrink:0}
    .todo-item.warn .todo-icon{background:#fff3e0;color:#9a4f00}
    .visually-hidden-focusable:not(:focus){position:absolute!important;width:1px!important;height:1px!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;white-space:nowrap!important}
    @media (prefers-reduced-motion: reduce){*,*::before,*::after{transition:none!important;animation:none!important;scroll-behavior:auto!important}}
    @media (max-width:991px){
      .admin-wrap{display:block}
      .admin-side{position:fixed;left:-270px;top:0;z-index:1040;transition:left .25s ease;box-shadow:0 0 30px rgba(0,0,0,.25)}
      .admin-side.open{left:0}
      .admin-side:not(.open){visibility:hidden}
      .admin-side.open{visibility:visible}
      .menu-btn{display:inline-block}
      .admin-top{padding:14px 16px}
      .admin-content{padding:18px 16px}
    }
  .skip-link{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;background:#0f2a4a;color:#fff;padding:.5em 1em;border-radius:.4em;z-index:2000}
  .skip-link:focus{left:1rem;top:1rem;width:auto;height:auto;overflow:visible;outline:3px solid #27a9e1;outline-offset:2px}
  </style>
</head>
<body>
  <a class="skip-link" href="#content">Skip to main content</a>
<div class="admin-wrap">
  <aside class="admin-side" id="adminSide">
    <a class="side-brand" href="index.php"><img src="../assets/images/logo-white.png" alt="Colm Benedict"></a>
    <div class="side-label">Manage</div>
    <nav class="d-flex flex-column gap-1" aria-label="Admin navigation">
      <?php foreach ($links as $href => [$label, $icon]): ?>
      <a class="side-link<?= $href === $active ? ' active' : '' ?>" href="<?= $href ?>"<?= $href === $active ? ' aria-current="page"' : '' ?>><i class="bi <?= $icon ?>" aria-hidden="true"></i><?= h($label) ?><?= $href === 'messages.php' && $unread ? '<span class="badge rounded-pill bg-warning text-dark">' . $unread . '<span class="visually-hidden"> unread</span></span>' : '' ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot d-flex flex-column gap-1">
      <a class="side-link" href="../index.php" target="_blank"><i class="bi bi-box-arrow-up-right"></i>View website</a>
      <a class="side-link" href="logout.php"><i class="bi bi-box-arrow-right"></i>Log out</a>
    </div>
  </aside>
  <script>
  (function () {
    var side = document.getElementById('adminSide');
    var btn = document.querySelector('.menu-btn');
    function setOpen(open) {
      side.classList.toggle('open', open);
      if (btn) { btn.setAttribute('aria-expanded', open ? 'true' : 'false'); btn.setAttribute('aria-label', open ? 'Close menu' : 'Open menu'); }
      if (open) { var first = side.querySelector('a'); if (first) first.focus(); }
    }
    window.adminToggleMenu = function () { setOpen(!side.classList.contains('open')); if (!side.classList.contains('open') && btn) btn.focus(); };
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && side.classList.contains('open')) { setOpen(false); if (btn) btn.focus(); }
    });
  })();
  </script>
  <div class="admin-main">
    <header class="admin-top">
      <button class="menu-btn" type="button" aria-label="Open menu" aria-controls="adminSide" aria-expanded="false" onclick="window.adminToggleMenu && window.adminToggleMenu()"><i class="bi bi-list fs-5"></i></button>
      <h1><?= h($title) ?></h1>
    </header>
    <main class="admin-content" id="content" tabindex="-1">
      <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'ok' ? 'success' : 'danger' ?> rounded-3"><?= h($flash['msg']) ?></div>
      <?php endif; ?>
<?php
}

function admin_end(): void { ?>
    </main>
  </div>
</div>
</body>
</html>
<?php }
