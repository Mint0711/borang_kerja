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

// ---------- Fungsi bantuan paparan ----------
function nilai($old, $prefill, $k) { return e($old[$k] ?? $prefill[$k] ?? ''); }
function err($errors, $k) {
    return isset($errors[$k]) ? '<div class="invalid-feedback d-block">'.e($errors[$k]).'</div>' : '';
}
function cls($errors, $k) { return isset($errors[$k]) ? ' is-invalid' : ''; }

// untuk JavaScript dalam view (buang data session bila tab baru)
$ada_session = !empty($_SESSION['data']);

// semua logik dah siap, sekarang hidang paparan
require 'borang.view.php';