<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/api/validator.php';

class InventoryValidatorTest extends TestCase {
    public function testValidasiDataTasSukses(): void {
        $input = [
            'merk'  => 'Coach',
            'tipe'  => 'Tabby Shoulder Bag 26',
            'harga' => 4850000,
            'stok'  => 3
        ];

        $hasil = validasiDataTas($input);
        $this->assertTrue($hasil['valid']);
        $this->assertEmpty($hasil['errors']);
        $this->assertSame('Coach', $hasil['clean']['merk']);
        $this->assertSame(4850000.0, $hasil['clean']['harga']);
    }

    public function testValidasiMenolakHargaDanStokTidakValid(): void {
        $input = [
            'merk'  => '',
            'tipe'  => 'Test Bag',
            'harga' => -15000,
            'stok'  => -2
        ];

        $hasil = validasiDataTas($input);
        $this->assertFalse($hasil['valid']);
        $this->assertCount(3, $hasil['errors']);
    }

    public function testSanitasiInputBerbahaya(): void {
        $input = [
            'merk'  => '<script>alert("xss")</script>',
            'tipe'  => 'Tote Bag',
            'harga' => 1000000,
            'stok'  => 1
        ];

        $hasil = validasiDataTas($input);
        $this->assertTrue($hasil['valid']);
        $this->assertStringNotContainsString('<script>', $hasil['clean']['merk']);
    }

    public function testOtorisasiRoleAdminDanKaryawan(): void {
        $this->assertTrue(cekHakAkses('admin', 'DELETE'));
        $this->assertFalse(cekHakAkses('karyawan', 'DELETE'));
        $this->assertTrue(cekHakAkses('karyawan', 'PUT'));
    }
}