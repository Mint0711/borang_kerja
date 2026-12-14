<?php
// Session tamat apabila browser ditutup
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/'
]);
 
session_start();
 
$errors = $_SESSION['errors'] ?? [];
$old = $_SESSION['old'] ?? [];
$flash = $_SESSION['flash'] ?? '';
 
unset($_SESSION['errors'], $_SESSION['old'], $_SESSION['flash']);
 
// Elak XSS
function e($v) {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}
 
// ---------- Ambil data daripada Session ----------
function dariSession() {
    return $_SESSION['data'] ?? [];
}
 
// ---------- Ambil data daripada Cookies ----------
function dariCookies() {
    return isset($_COOKIE['data'])
        ? (json_decode($_COOKIE['data'], true) ?: [])
        : [];
}
 
// ---------- Ambil data daripada MySQL ----------
function dariMysql() {
    try {
        $pdo = new PDO(
            "mysql:host=localhost;dbname=permohonan_db;charset=utf8mb4",
            "root",
            ""
        );

        $stmt = $pdo->query(
            "SELECT id, nama, telefon, emel
             FROM permohonan
             ORDER BY id DESC
             LIMIT 1"
        );

        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($data) {
            $_SESSION['permohonan_id'] = $data['id'];
            return $data;
        }

        return [];

    } catch (PDOException $e) {
        return [];
    }
}
 
// ---------- Papar data mengikut storan ----------
$papar = $_GET['papar'] ?? '';
 
$prefill = [];
$notis = '';
 
$nama_papar = [
    'session' => 'Session',
    'cookies' => 'Cookies',
    'mysql' => 'MySQL'
];
 
if (isset($nama_papar[$papar])) {
 
    if ($papar === 'session') {
        $prefill = dariSession();
 
    } elseif ($papar === 'cookies') {
        $prefill = dariCookies();
 
    } else {
        $prefill = dariMysql();
    }
 
    $notis = $prefill
        ? ['info', 'Data dipaparkan daripada ' . $nama_papar[$papar]]
        : ['warning', 'Tiada data dalam ' . $nama_papar[$papar]];
 
} else {
 
    // Auto isi bila refresh
    $prefill = dariSession() ?: dariCookies();
}
 
// ---------- Fungsi bantuan paparan ----------
function nilai($old, $prefill, $k) {
    return e($old[$k] ?? $prefill[$k] ?? '');
}
 
function err($errors, $k) {
    return isset($errors[$k])
        ? '<div class="invalid-feedback d-block">'
          . e($errors[$k])
          . '</div>'
        : '';
}
 
function cls($errors, $k) {
    return isset($errors[$k]) ? ' is-invalid' : '';
}
 
// Paparkan borang
require 'borang.view.php';


