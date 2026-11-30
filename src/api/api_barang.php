<?php
header("Content-Type: application/json");
require_once 'koneksi.php';
require_once 'validator.php';

$method = $_SERVER['REQUEST_METHOD'];
$staff  = $_SERVER['HTTP_X_USERNAME'] ?? 'admin';
$role   = $_SERVER['HTTP_X_ROLE'] ?? 'admin';

function catatLog($koneksi, $username, $aksi) {
    $stmtLog = $koneksi->prepare("INSERT INTO logs (username, aksi) VALUES (?, ?)");
    $stmtLog->bind_param("ss", $username, $aksi);
    $stmtLog->execute();
}

// 1. TAMPIL DATA (GET)
if ($method === 'GET') {
    $stmt = $koneksi->prepare("SELECT * FROM tas ORDER BY id DESC");
    $stmt->execute();
    $result = $stmt->get_result();
    echo json_encode($result->fetch_all(MYSQLI_ASSOC));
}

// 2. TAMBAH DATA (POST)
elseif ($method === 'POST') {
    $rawData = json_decode(file_get_contents("php://input"), true) ?? [];
    $hasilValidasi = validasiDataTas($rawData);

    if (!$hasilValidasi['valid']) {
        http_response_code(400);
        echo json_encode(["status" => "gagal", "pesan" => implode(' ', $hasilValidasi['errors'])]);
        exit;
    }

    $clean = $hasilValidasi['clean'];
    $stmt = $koneksi->prepare("INSERT INTO tas (merk, tipe, harga, stok) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssdi", $clean['merk'], $clean['tipe'], $clean['harga'], $clean['stok']);

    if ($stmt->execute()) {
        catatLog($koneksi, $staff, "Menambahkan tas baru: {$clean['merk']} {$clean['tipe']}");
        echo json_encode(["status" => "sukses", "pesan" => "Data berhasil ditambahkan"]);
    } else {
        http_response_code(500);
        echo json_encode(["status" => "gagal", "pesan" => "Gagal menambah data"]);
    }
}

// 3. EDIT DATA (PUT)
elseif ($method === 'PUT') {
    $id = $_GET['id'] ?? null;
    $rawData = json_decode(file_get_contents("php://input"), true) ?? [];
    $hasilValidasi = validasiDataTas($rawData);

    if (!$id || !$hasilValidasi['valid']) {
        http_response_code(400);
        echo json_encode(["status" => "gagal", "pesan" => "ID atau data tidak valid."]);
        exit;
    }

    $clean = $hasilValidasi['clean'];
    $stmt = $koneksi->prepare("UPDATE tas SET merk = ?, tipe = ?, harga = ?, stok = ? WHERE id = ?");
    $stmt->bind_param("ssdii", $clean['merk'], $clean['tipe'], $clean['harga'], $clean['stok'], $id);

    if ($stmt->execute()) {
        catatLog($koneksi, $staff, "Mengubah data tas: {$clean['merk']} {$clean['tipe']} (ID: $id)");
        echo json_encode(["status" => "sukses", "pesan" => "Data berhasil diupdate"]);
    } else {
        http_response_code(500);
        echo json_encode(["status" => "gagal", "pesan" => "Gagal mengupdate data"]);
    }
}

// 4. HAPUS DATA (DELETE)
elseif ($method === 'DELETE') {
    if (!cekHakAkses($role, 'DELETE')) {
        http_response_code(403);
        echo json_encode(["status" => "gagal", "pesan" => "Akses ditolak: hanya admin yang dapat menghapus data."]);
        exit;
    }

    $id = $_GET['id'] ?? null;
    if ($id) {
        $stmt = $koneksi->prepare("DELETE FROM tas WHERE id = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            catatLog($koneksi, $staff, "Menghapus tas dengan ID: $id");
            echo json_encode(["status" => "sukses", "pesan" => "Data berhasil dihapus"]);
        } else {
            http_response_code(500);
            echo json_encode(["status" => "gagal", "pesan" => "Gagal menghapus data"]);
        }
    } else {
        http_response_code(400);
        echo json_encode(["status" => "gagal", "pesan" => "ID tidak valid"]);
    }
}
?>