<?php
// Session tamat bila browser ditutup (lifetime 0)
session_set_cookie_params(['lifetime' => 0, 'path' => '/']);
session_start();

$errors = $_SESSION['errors'] ?? [];
$old    = $_SESSION['old'] ?? [];
$flash  = $_SESSION['flash'] ?? '';
unset($_SESSION['errors'], $_SESSION['old'], $_SESSION['flash']);

function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

// ---------- Ambil data dari setiap storan ----------
function dariSession() { return $_SESSION['data'] ?? []; }
function dariCookies() { return isset($_COOKIE['data']) ? (json_decode($_COOKIE['data'], true) ?: []) : []; }
function dariMysql() {
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=permohonan_db;charset=utf8mb4", "root", "");
        return $pdo->query("SELECT nama, telefon, emel FROM permohonan ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException $e) { return []; }
}

// ---------- Butang Session / Cookies / MySQL: papar data dari storan itu ----------
$papar   = $_GET['papar'] ?? '';
$prefill = [];
$notis   = '';
$nama_papar = ['session' => 'Session', 'cookies' => 'Cookies', 'mysql' => 'MySQL'];

if (isset($nama_papar[$papar])) {
    $prefill = $papar === 'session' ? dariSession() : ($papar === 'cookies' ? dariCookies() : dariMysql());
    $notis = $prefill ? ['info', 'Data dipaparkan daripada ' . $nama_papar[$papar]]
                      : ['warning', 'Tiada data dalam ' . $nama_papar[$papar] . ' (data telah hilang)'];
} else {
    $prefill = dariSession() ?: dariCookies();   // auto isi bila refresh
}

function nilai($old, $prefill, $k) { return e($old[$k] ?? $prefill[$k] ?? ''); }
function err($errors, $k) {
    return isset($errors[$k]) ? '<div class="invalid-feedback d-block">'.e($errors[$k]).'</div>' : '';
}
function cls($errors, $k) { return isset($errors[$k]) ? ' is-invalid' : ''; }
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Borang Permohonan Wakil Pelajar</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
<div class="row justify-content-center">
<div class="col-12 col-md-8 col-lg-6">

  <!-- Butang di atas: papar data daripada storan -->
  <form action="index.php" method="get" class="text-end mb-3">
    <button type="submit" name="papar" value="session" class="btn btn-primary">Session</button>
    <button type="submit" name="papar" value="cookies" class="btn btn-warning">Cookies</button>
    <button type="submit" name="papar" value="mysql"   class="btn btn-success">MySQL</button>
  </form>

  <form action="proses.php" method="post" novalidate>
    <div class="card shadow-sm">
      <div class="card-header bg-primary text-white text-center py-3">
        <h3 class="mb-0">Borang Permohonan Wakil Pelajar</h3>
      </div>

      <div class="card-body">
        <?php if ($flash): ?>
          <div class="alert alert-success"><?= e($flash) ?></div>
        <?php endif; ?>
        <?php if ($notis): ?>
          <div class="alert alert-<?= $notis[0] ?>"><?= e($notis[1]) ?></div>
        <?php endif; ?>

        <div class="mb-3">
          <label for="nama" class="form-label">Nama <span class="text-danger">*</span></label>
          <input type="text" id="nama" name="nama" class="form-control<?= cls($errors,'nama') ?>" value="<?= nilai($old, $prefill, 'nama') ?>">
          <?= err($errors,'nama') ?>
        </div>

        <div class="mb-3">
          <label for="telefon" class="form-label">No. Telefon <span class="text-danger">*</span></label>
          <input type="text" id="telefon" name="telefon" placeholder="cth: 012-3456789" class="form-control<?= cls($errors,'telefon') ?>" value="<?= nilai($old, $prefill, 'telefon') ?>">
          <?= err($errors,'telefon') ?>
        </div>

        <div class="mb-3">
          <label for="emel" class="form-label">Emel <span class="text-danger">*</span></label>
          <input type="text" id="emel" name="emel" class="form-control<?= cls($errors,'emel') ?>" value="<?= nilai($old, $prefill, 'emel') ?>">
          <?= err($errors,'emel') ?>
        </div>

        <button type="submit" class="btn btn-dark w-100 mt-2">Hantar</button>

        <hr>
        <div class="small text-muted">
          <div><b>Session:</b> data hilang selepas tutup browser</div>
          <div><b>Cookies:</b> data hilang selepas tamat tempoh</div>
          <div><b>MySQL:</b> data kekal</div>
        </div>
      </div>
    </div>
  </form>

</div>
</div>
</div>
<script>
  // Session: data hilang bila tab ditutup. sessionStorage hilang bila tab ditutup,
  // tetapi kekal bila refresh - jadi digunakan untuk kesan tab baru.
  const tabBaru = !sessionStorage.getItem('tab_aktif');
  sessionStorage.setItem('tab_aktif', '1');
  <?php if (!empty($_SESSION['data'])): ?>
  if (tabBaru) {
    fetch('proses.php?clear=session').then(() => location.reload());
  }
  <?php endif; ?>
</script>
</body>
</html>