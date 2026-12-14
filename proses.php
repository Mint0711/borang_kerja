<?php
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/'
]);

session_start();

// Sambungan MySQL
function sambungMysql() {
    return new PDO(
        "mysql:host=localhost;dbname=permohonan_db;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]
    );
}

// Terima POST sahaja
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Ambil data borang
$nama = trim($_POST['nama'] ?? '');
$telefon = trim($_POST['telefon'] ?? '');
$emel = trim($_POST['emel'] ?? '');

$data = [
    'nama' => $nama,
    'telefon' => $telefon,
    'emel' => $emel
];

// Validation
$errors = [];

if ($nama === '') {
    $errors['nama'] = 'Sila masukkan nama.';
}

if ($telefon === '') {
    $errors['telefon'] = 'Sila masukkan nombor telefon.';
}

if ($emel === '') {
    $errors['emel'] = 'Sila masukkan emel.';
} elseif (!filter_var($emel, FILTER_VALIDATE_EMAIL)) {
    $errors['emel'] = 'Format emel tidak sah.';
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = $data;

    header("Location: index.php");
    exit;
}

try {

    $pdo = sambungMysql();

    // Ambil ID daripada Session jika ada
    $id = $_SESSION['permohonan_id'] ?? null;

    // Jika tiada ID, ambil rekod terakhir MySQL
    if (!$id) {

        $stmt = $pdo->query(
            "SELECT id
             FROM permohonan
             ORDER BY id DESC
             LIMIT 1"
        );

        $id = $stmt->fetchColumn();
    }

    if ($id) {

        // UPDATE rekod sedia ada
        $stmt = $pdo->prepare(
            "UPDATE permohonan
             SET nama = :nama,
                 telefon = :telefon,
                 emel = :emel
             WHERE id = :id"
        );

        $stmt->execute([
            ':nama' => $nama,
            ':telefon' => $telefon,
            ':emel' => $emel,
            ':id' => $id
        ]);

        $_SESSION['permohonan_id'] = $id;

        $mesej = 'Data berjaya dikemas kini dalam MySQL.';

    } else {

        // INSERT hanya jika jadual masih kosong
        $stmt = $pdo->prepare(
            "INSERT INTO permohonan
             (nama, telefon, emel)
             VALUES (:nama, :telefon, :emel)"
        );

        $stmt->execute([
            ':nama' => $nama,
            ':telefon' => $telefon,
            ':emel' => $emel
        ]);

        $_SESSION['permohonan_id'] = $pdo->lastInsertId();

        $mesej = 'Rekod pertama berjaya disimpan.';
    }

    // Simpan Session
    $_SESSION['data'] = $data;

    // Simpan Cookies selama 1 jam
    setcookie(
        'data',
        json_encode($data),
        [
            'expires' => time() + 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]
    );

    $_SESSION['flash'] = $mesej;

} catch (PDOException $e) {

    $_SESSION['old'] = $data;
    $_SESSION['flash'] = 'Gagal menyimpan data ke MySQL.';
}

header("Location: index.php");
exit;