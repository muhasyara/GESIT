<?php

function validasiDataTas(array $data): array {
    $errors = [];

    $merk  = trim((string)($data['merk'] ?? ''));
    $tipe  = trim((string)($data['tipe'] ?? ''));
    $harga = $data['harga'] ?? null;
    $stok  = $data['stok'] ?? null;

    if ($merk === '') {
        $errors[] = 'Merk tas wajib diisi.';
    }
    if ($tipe === '') {
        $errors[] = 'Tipe tas wajib diisi.';
    }
    if (!is_numeric($harga) || (float)$harga <= 0) {
        $errors[] = 'Harga harus berupa angka lebih dari 0.';
    }
    if (!is_numeric($stok) || (int)$stok < 0) {
        $errors[] = 'Stok tidak boleh bernilai negatif.';
    }

    return [
        'valid'  => count($errors) === 0,
        'errors' => $errors,
        'clean'  => [
            'merk'  => htmlspecialchars($merk, ENT_QUOTES, 'UTF-8'),
            'tipe'  => htmlspecialchars($tipe, ENT_QUOTES, 'UTF-8'),
            'harga' => (float)$harga,
            'stok'  => (int)$stok,
        ]
    ];
}

function cekHakAkses(string $role, string $method): bool {
    $roleClean = strtolower(trim($role));
    $methodClean = strtoupper(trim($method));

    if ($methodClean === 'DELETE') {
        return $roleClean === 'admin';
    }

    return in_array($roleClean, ['admin', 'karyawan'], true);
}
?>