<?php

use PHPUnit\Framework\TestCase;

class ApiEndpointTest extends TestCase {
    private string $baseUrl = 'http://localhost:8080/api';

    private function requestJson(string $endpoint, string $method = 'GET', ?array $payload = null): array {
        $opts = [
            'http' => [
                'method'        => $method,
                'header'        => "Content-Type: application/json\r\nX-Username: ci-tester\r\nX-Role: admin\r\n",
                'ignore_errors' => true
            ]
        ];

        if ($payload !== null) {
            $opts['http']['content'] = json_encode($payload);
        }

        $context = stream_context_create($opts);
        $response = file_get_contents($this->baseUrl . $endpoint, false, $context);
        return json_decode((string)$response, true) ?? [];
    }

    public function testLoginEndpointBerhasilDanGagal(): void {
        $sukses = $this->requestJson('/api_login.php', 'POST', [
            'username' => 'admin',
            'password' => 'passadmin'
        ]);
        $this->assertSame('sukses', $sukses['status'] ?? null);

        $gagal = $this->requestJson('/api_login.php', 'POST', [
            'username' => 'admin',
            'password' => 'salah123'
        ]);
        $this->assertSame('gagal', $gagal['status'] ?? null);
    }

    public function testCrudBarangEndpoint(): void {
        // 1. Tambah data tas uji coba
        $tambah = $this->requestJson('/api_barang.php', 'POST', [
            'merk'  => 'CI-Test-Brand',
            'tipe'  => 'CI-Test-Model',
            'harga' => 2500000,
            'stok'  => 5
        ]);
        $this->assertSame('sukses', $tambah['status'] ?? null);

        // 2. Ambil daftar tas & pastikan item uji coba masuk
        $daftar = $this->requestJson('/api_barang.php', 'GET');
        $this->assertIsArray($daftar);
        $itemBaru = array_filter($daftar, fn($item) => ($item['merk'] ?? '') === 'CI-Test-Brand');
        $this->assertNotEmpty($itemBaru);

        // 3. Hapus kembali data uji coba
        $target = reset($itemBaru);
        $hapus = $this->requestJson('/api_barang.php?id=' . $target['id'], 'DELETE');
        $this->assertSame('sukses', $hapus['status'] ?? null);
    }
}