<?php
session_set_cookie_params(0);   // Session: hilang selepas tutup browser
session_start();

define('TEMPOH_COOKIES', 30);   // Cookies: tamat selepas 30 saat (tukar nilai ini jika perlu)

// Dipanggil oleh index.php bila tab baru dibuka: buang data Session
if (isset($_GET['clear']) && $_GET['clear'] === 'session') {
    unset($_SESSION['data']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$data = [
    'nama'    => trim($_POST['nama'] ?? ''),
    'telefon' => trim($_POST['telefon'] ?? ''),
    'emel'    => trim($_POST['emel'] ?? ''),
];

// ---------- Validasi ----------
$errors = [];
if ($data['nama'] === '') $errors['nama'] = 'Nama wajib diisi';

if ($data['telefon'] === '') $errors['telefon'] = 'No. telefon wajib diisi';
elseif (!preg_match('/^01\d-?\d{7,8}$/', $data['telefon'])) $errors['telefon'] = 'No. telefon tidak sah (cth: 012-3456789)';

if ($data['emel'] === '') $errors['emel'] = 'Emel wajib diisi';
elseif (!filter_var($data['emel'], FILTER_VALIDATE_EMAIL)) $errors['emel'] = 'Format emel tidak sah';

if ($errors) {
    $_SESSION['errors'] = $errors;
    $_SESSION['old']    = $data;
    header("Location: index.php");
    exit;
}

// ---------- 1. Session: hilang selepas tutup browser ----------
$_SESSION['data'] = $data;

// ---------- 2. Cookies: hilang selepas tamat tempoh ----------
setcookie('data', json_encode($data), time() + TEMPOH_COOKIES, '/');

// ---------- 3. MySQL: data kekal ----------
try {
    $pdo = new PDO("mysql:host=localhost;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS permohonan_db");
    $pdo->exec("USE permohonan_db");
    $pdo->exec("CREATE TABLE IF NOT EXISTS permohonan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama VARCHAR(100) NOT NULL,
        telefon VARCHAR(20) NOT NULL,
        emel VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $stmt = $pdo->prepare("INSERT INTO permohonan (nama, telefon, emel) VALUES (:nama, :telefon, :emel)");
    $stmt->execute($data);
} catch (PDOException $e) {
    $_SESSION['errors'] = ['nama' => 'Ralat MySQL: ' . $e->getMessage()];
    $_SESSION['old']    = $data;
    header("Location: index.php");
    exit;
}

$_SESSION['flash'] = 'Data berjaya dihantar';
header("Location: index.php");
exit;