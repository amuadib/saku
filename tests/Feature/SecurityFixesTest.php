<?php

namespace Tests\Feature;

use App\Filament\Pages\Laporan;
use App\Filament\Resources\SiswaResource\Pages\Belanja;
use App\Filament\Resources\TagihanResource\Pages\RekapTagihan;
use App\Http\Controllers\CetakStrukController;
use App\Models\Anggota;
use App\Models\Pembelian;
use App\Models\Pengaduan;
use App\Models\Penjualan;
use App\Models\Siswa;
use App\Models\Tabungan;
use App\Models\Tagihan;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\OtpService;
use Filament\Panel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SecurityFixesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::put('auto_delete_tagihan', true, 60);
    }

    private function makeUser(int $roleId, int $lembagaId, string $username = 'user1'): User
    {
        $anggota = new Anggota([
            'nama' => 'Test User',
            'lembaga_id' => $lembagaId,
        ]);

        $user = new User([
            'username' => $username,
        ]);
        $user->role_id = $roleId;
        $user->setRelation('authable', $anggota);

        return $user;
    }

    public function test_homepage_does_not_render_kode_akses_login(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertDontSee('Masukkan Kode Akses');
        $response->assertSee('Cek');
    }

    public function test_cetak_requires_authentication_and_petugas_role(): void
    {
        $this->get('/cetak/struk/TX001/db')->assertRedirect();

        $siswaUser = $this->makeUser(5, 1, 'siswa1');
        $this->actingAs($siswaUser)
            ->get('/cetak/struk/TX001/db')
            ->assertStatus(403);
    }

    public function test_cetak_rejects_disallowed_view_names(): void
    {
        $admin = $this->makeUser(1, 1, 'admin');

        $this->actingAs($admin)
            ->get('/cetak/unknown-view/TX001/cache')
            ->assertStatus(404);
    }

    public function test_cetak_cache_enforces_lembaga_isolation_and_prefix(): void
    {
        Cache::put(CetakStrukController::CACHE_PREFIX . 'R001', [
            'lembaga_id' => 1,
            'transaksi_id' => 'R001',
            'tanggal' => '25-12-2026',
            'waktu' => '10:00:00',
            'petugas' => 'Petugas 1',
            'siswa' => 'Siswa A',
            'keterangan' => 'Setoran',
            'jumlah' => 10000,
        ], 60);

        $staffLembaga2 = $this->makeUser(4, 2, 'bendahara2');
        $this->actingAs($staffLembaga2)
            ->get('/cetak/struk-setoran-tabungan/R001/cache')
            ->assertStatus(403);

        $staffLembaga1 = $this->makeUser(4, 1, 'bendahara1');
        $this->actingAs($staffLembaga1)
            ->get('/cetak/struk-setoran-tabungan/R001/cache')
            ->assertStatus(200)
            ->assertSee('Siswa A');

        // Unprefixed raw cache key must not be readable
        Cache::put('RAWKEY', ['lembaga_id' => 1, 'transaksi_id' => 'RAWKEY'], 60);
        $this->actingAs($staffLembaga1)
            ->get('/cetak/struk-setoran-tabungan/RAWKEY/cache')
            ->assertStatus(200)
            ->assertSee('Halaman tidak ditemukan');
    }

    public function test_cetak_raw_rejects_hardcoded_otp_or_unsigned_payload(): void
    {
        $admin = $this->makeUser(1, 1, 'admin');

        $payload = [
            'lembaga_id' => 1,
            'transaksi_id' => 'FORGED1',
            'tanggal' => '25-12-2026',
            'waktu' => '10:00:00',
            'petugas' => 'Attacker',
            'siswa' => 'Target',
            'keterangan' => 'Forged',
            'jumlah' => 999999,
            'otp' => OtpService::generateOTP(),
        ];

        $encoded = base64_encode(json_encode($payload));

        $this->actingAs($admin)
            ->get('/cetak/struk-setoran-tabungan/FORGED1/raw?data=' . urlencode($encoded))
            ->assertStatus(200)
            ->assertSee('Halaman tidak ditemukan');

        $payload['sig'] = OtpService::signPayload($payload);
        $signedEncoded = base64_encode(json_encode($payload));

        $this->actingAs($admin)
            ->get('/cetak/struk-setoran-tabungan/FORGED1/raw?data=' . urlencode($signedEncoded))
            ->assertStatus(200)
            ->assertSee('FORGED1');
    }

    public function test_user_panel_access_and_policies_enforce_roles_and_lembaga(): void
    {
        $panel = new Panel();
        $siswaUser = $this->makeUser(5, 1, 'siswa1');
        $bendahara1 = $this->makeUser(4, 1, 'bendahara1');
        $kepala1 = $this->makeUser(3, 1, 'kepala1');
        $admin = $this->makeUser(1, 99, 'admin');

        $this->assertFalse($siswaUser->canAccessPanel($panel));
        $this->assertTrue($bendahara1->canAccessPanel($panel));

        $siswaLembaga2 = new Siswa(['lembaga_id' => 2]);
        $tabunganLembaga2 = new Tabungan();
        $tabunganLembaga2->setRelation('siswa', $siswaLembaga2);

        $tagihanLembaga2 = new Tagihan();
        $tagihanLembaga2->setRelation('siswa', $siswaLembaga2);

        $this->assertFalse(Gate::forUser($bendahara1)->allows('update', $tabunganLembaga2));
        $this->assertFalse(Gate::forUser($bendahara1)->allows('delete', $tabunganLembaga2));
        $this->assertFalse(Gate::forUser($bendahara1)->allows('update', $tagihanLembaga2));
        $this->assertFalse(Gate::forUser($bendahara1)->allows('delete', $tagihanLembaga2));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $tabunganLembaga2));

        $pembelian2 = new Pembelian(['kode' => 'PB22601010001']);
        $penjualan2 = new Penjualan(['kode' => 'PJ2202601010001']);
        $transaksi2 = new Transaksi(['kode' => 'MTX2202601010001']);
        $pengaduan2 = new Pengaduan(['lembaga_id' => 2]);

        $this->assertFalse(Gate::forUser($bendahara1)->allows('view', $pembelian2));
        $this->assertFalse(Gate::forUser($bendahara1)->allows('view', $penjualan2));
        $this->assertFalse(Gate::forUser($bendahara1)->allows('view', $transaksi2));
        $this->assertFalse(Gate::forUser($bendahara1)->allows('view', $pengaduan2));
        $this->assertFalse(Gate::forUser($siswaUser)->allows('viewAny', Transaksi::class));

        $this->actingAs($siswaUser);
        $this->assertFalse(Belanja::canAccess());
        $this->assertFalse(Laporan::canAccess());
        $this->assertFalse(RekapTagihan::canAccess());

        $this->actingAs($kepala1);
        $this->assertFalse(Belanja::canAccess());
        $this->assertTrue(Laporan::canAccess());
        $this->assertTrue(RekapTagihan::canAccess());

        $this->actingAs($bendahara1);
        $this->assertTrue(Belanja::canAccess());
    }

    public function test_magic_login_token_remains_functional(): void
    {
        $user = $this->makeUser(5, 1, 'siswa-magic');
        $user->id = '00000000-0000-0000-0000-000000000001';

        $token = $user->getMagicToken();
        $this->assertSame(16, strlen($token));
        $this->assertTrue($user->isValidMagicToken($token));
        $this->assertStringContainsString('/m/siswa-magic/' . $token, $user->getMagicLoginUrl());
    }
}
