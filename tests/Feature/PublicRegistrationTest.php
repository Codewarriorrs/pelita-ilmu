<?php

namespace Tests\Feature;

use App\Filament\Resources\PendaftaranResource\Pages\ListPendaftarans;
use App\Models\Kelompok;
use App\Models\MataPelajaran;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class PublicRegistrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Carbon::setTestNow(Carbon::create(2026, 12, 8, 10, 0, 0, 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function basePayload(array $overrides = []): array
    {
        return array_merge([
            'nama_lengkap' => 'Calon Siswa Public Test',
            'nama_panggilan' => 'Calon',
            'tanggal_lahir' => '2009-05-12',
            'asal_sekolah' => 'SMAN 3 Semarang',
            'jenjang' => 'SMA',
            'kelas' => 'Kelas 12 SMA',
            'kategori_kelas' => 'Reguler',
            'minat_program' => 'SMA Kelas 12 / UTBK',
            'mata_pelajaran' => ['Matematika Wajib', 'UTBK: Penalaran Umum'],
            'alamat_rumah' => 'Jl. Pemuda No. 10 Semarang',
            'nama_ortu' => 'Budi Santoso',
            'no_telp_ortu' => '081234567899',
            'no_telp_siswa' => '081234567888',
            'paket_pendaftaran' => 'Hanya Pendaftaran',
            'ukuran_kaos' => '',
            'website_address' => '',
        ], $overrides);
    }

    public function test_public_registration_validates_exact_mapel_count_for_utbk_reg_and_accepts_valid_submission(): void
    {
        $invalid = $this->post('/daftar', $this->basePayload([
            'nama_lengkap' => 'UtbkKurang Mapel',
            'mata_pelajaran' => [],
        ]));
        $invalid->assertSessionHasErrors('mata_pelajaran');
        $this->assertDatabaseMissing('pendaftaran', ['nama_lengkap' => 'UtbkKurang Mapel']);

        $valid = $this->post('/daftar', $this->basePayload([
            'nama_lengkap' => 'UtbkPas DuaMapel',
            'mata_pelajaran' => ['Matematika Wajib', 'UTBK: Penalaran Umum'],
        ]));
        $valid->assertRedirect(route('pendaftaran'));
        $valid->assertSessionHas('success');
        $this->assertDatabaseHas('pendaftaran', [
            'nama_lengkap' => 'UtbkPas DuaMapel',
            'program_belajar' => 'SMA Kelas 12 / UTBK',
            'status_tindak_lanjut' => 'BARU',
        ]);
    }

    public function test_public_registration_promo_kaos_requires_ukuran_kaos_and_saves_valid_submission(): void
    {
        $missingSize = $this->post('/daftar', $this->basePayload([
            'nama_lengkap' => 'Kaos Tanpa Ukuran',
            'paket_pendaftaran' => 'Dengan Kaos (+Rp75.000)',
            'ukuran_kaos' => '',
        ]));
        $missingSize->assertSessionHasErrors('ukuran_kaos');
        $this->assertDatabaseMissing('pendaftaran', ['nama_lengkap' => 'Kaos Tanpa Ukuran']);

        $withSize = $this->post('/daftar', $this->basePayload([
            'nama_lengkap' => 'Kaos Dengan Ukuran L',
            'paket_pendaftaran' => 'Dengan Kaos (+Rp75.000)',
            'ukuran_kaos' => 'Dewasa L',
        ]));
        $withSize->assertRedirect(route('pendaftaran'));
        $this->assertDatabaseHas('pendaftaran', [
            'nama_lengkap' => 'Kaos Dengan Ukuran L',
            'paket_pendaftaran' => 'Dengan Kaos (+Rp75.000)',
            'ukuran_kaos' => 'Dewasa L',
        ]);
    }

    public function test_public_registration_honeypot_blocks_bot_submission(): void
    {
        $bot = $this->post('/daftar', $this->basePayload([
            'nama_lengkap' => 'Bot Spam Pendaftaran',
            'website_address' => 'https://spam.example.com',
        ]));

        $bot->assertSessionHasErrors('website_address');
        $this->assertDatabaseMissing('pendaftaran', ['nama_lengkap' => 'Bot Spam Pendaftaran']);
    }

    public function test_public_registration_rejects_names_containing_digits(): void
    {
        $response = $this->post('/daftar', $this->basePayload([
            'nama_lengkap' => 'Calon Siswa 123',
            'nama_panggilan' => 'Calon99',
            'nama_ortu' => 'Bapak Budi 01',
        ]));

        $response->assertSessionHasErrors(['nama_lengkap', 'nama_panggilan', 'nama_ortu']);
        $this->assertDatabaseMissing('pendaftaran', ['nama_lengkap' => 'Calon Siswa 123']);
    }

    public function test_public_registration_rejects_ukuran_kaos_when_hanya_pendaftaran_selected(): void
    {
        $response = $this->post('/daftar', $this->basePayload([
            'nama_lengkap' => 'Tamper Kaos Tanpa Bayar',
            'paket_pendaftaran' => 'Hanya Pendaftaran',
            'ukuran_kaos' => 'XL',
        ]));

        $response->assertSessionHasErrors('ukuran_kaos');
        $this->assertDatabaseMissing('pendaftaran', ['nama_lengkap' => 'Tamper Kaos Tanpa Bayar']);
    }

    public function test_pendaftaran_approval_is_idempotent_against_double_click(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Approval Test',
            'email' => 'admin.approval.test@pelitailmu.id',
            'role' => 'ADMIN',
            'tanggal_daftar' => now(),
        ]);
        $admin->syncRoles(['ADMIN']);
        $this->actingAs($admin);

        $mapel = MataPelajaran::create([
            'nama_mapel' => 'Tematik SD Approval Test',
            'jenjang' => 'SD',
            'tingkat_kelas' => 'Kelas 4 SD',
        ]);

        $kelompok = Kelompok::create([
            'nama_kelompok' => 'KELAS 4 SD APPROVAL TEST',
            'mapel_id' => $mapel->id,
            'tentor_id' => $admin->id,
            'jenjang' => 'SD',
            'tingkat_kelas' => 'Kelas 4 SD',
            'jadwal_hari' => 'Senin',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
        ]);

        $pendaftaran = Pendaftaran::create([
            'nama_lengkap' => 'Idempoten Approval Siswa',
            'nama_panggilan' => 'Idempoten',
            'asal_sekolah' => 'SDN 1 Approval',
            'kelas' => 'Kelas 4 SD',
            'kategori_kelas' => 'Reguler',
            'program_belajar' => 'SD Kelas 1-5',
            'pilihan_mapel' => ['Tematik'],
            'tanggal_lahir' => '2016-04-01',
            'nama_ortu' => 'Ibu Idempoten',
            'no_telp_ortu' => '081777666555',
            'alamat_rumah' => 'Jl. Approval No. 1',
            'minat_program' => '[Kelas 4 SD] Reguler - SD Kelas 1-5',
            'paket_pendaftaran' => 'Hanya Pendaftaran',
            'nomor_wa' => '081777666555',
            'status_tindak_lanjut' => 'BARU',
            'tanggal_masuk' => now(),
        ]);

        $tab1 = Livewire::test(ListPendaftarans::class)
            ->mountAction(TestAction::make('tinjau_verifikasi')->table($pendaftaran))
            ->setActionData([
                'biaya_bulanan' => 195000,
                'metode_bayar_pendaftaran' => 'TUNAI',
                'nominal_pendaftaran' => 35000,
                'kelompok_ids' => [$kelompok->id],
            ]);

        $tab2 = Livewire::test(ListPendaftarans::class)
            ->mountAction(TestAction::make('tinjau_verifikasi')->table($pendaftaran))
            ->setActionData([
                'biaya_bulanan' => 195000,
                'metode_bayar_pendaftaran' => 'TUNAI',
                'nominal_pendaftaran' => 35000,
                'kelompok_ids' => [$kelompok->id],
            ]);

        $tab1->callMountedAction()->assertHasNoActionErrors();

        $this->assertSame('DITERIMA', $pendaftaran->fresh()->status_tindak_lanjut);
        $this->assertSame(35000, $pendaftaran->fresh()->nominal_pendaftaran);
        $this->assertSame('TUNAI', $pendaftaran->fresh()->metode_bayar_pendaftaran);
        $this->assertNotNull($pendaftaran->fresh()->tanggal_bayar_pendaftaran);
        $this->assertSame(1, Siswa::where('nama_lengkap', 'Idempoten Approval Siswa')->count());

        // Simulasikan klik kedua dari tab/request yang sudah me-mount modal sebelum status berubah
        $tab2->callMountedAction();

        $this->assertSame('DITERIMA', $pendaftaran->fresh()->status_tindak_lanjut);
        $this->assertSame(1, Siswa::where('nama_lengkap', 'Idempoten Approval Siswa')->count());
    }

    public function test_pendaftaran_verification_modal_escapes_stored_xss_payload(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin XSS Check',
            'email' => 'admin.xss.test@pelitailmu.id',
            'role' => 'ADMIN',
            'tanggal_daftar' => now(),
        ]);
        $admin->syncRoles(['ADMIN']);
        $this->actingAs($admin);

        $xssPayload = '<img src=x onerror="alert(1)">';
        $pendaftaran = Pendaftaran::create([
            'nama_lengkap' => 'Siswa XSS ' . $xssPayload,
            'nama_panggilan' => 'XSS',
            'asal_sekolah' => 'SMA <script>evil()</script>',
            'kelas' => '10 SMA',
            'kategori_kelas' => 'Reguler',
            'program_belajar' => 'SMA 1 Mapel',
            'pilihan_mapel' => ['Matematika Wajib'],
            'nama_ortu' => 'Ortu ' . $xssPayload,
            'no_telp_ortu' => '081234509876',
            'alamat_rumah' => 'Jl. Aman ' . $xssPayload,
            'minat_program' => '[10 SMA] Reguler - SMA 1 Mapel',
            'paket_pendaftaran' => 'Hanya Pendaftaran',
            'nomor_wa' => '081234509876',
            'status_tindak_lanjut' => 'BARU',
            'tanggal_masuk' => now(),
        ]);

        Livewire::test(ListPendaftarans::class)
            ->mountAction(TestAction::make('tinjau_verifikasi')->table($pendaftaran))
            ->assertDontSeeHtml('<img src=x onerror="alert(1)">')
            ->assertDontSeeHtml('<script>evil()</script>');

        $renderedModal = view('filament.resources.pendaftaran-resource.partials.nota-pendaftaran', [
            'record' => $pendaftaran,
            'invNo' => 'REG-00001',
            'tglDaftar' => '08 Desember 2026',
            'hasKaos' => false,
            'biayaDaftarFmt' => 'Rp 35.000',
            'biayaKaosFmt' => 'Rp 0',
            'ukuranKaosText' => 'Tanpa Kaos',
            'mapelDisplay' => 'Matematika Wajib',
            'totalAwalFmt' => 'Rp 35.000',
        ])->render();

        $this->assertStringContainsString('NOTA RINGKASAN PENDAFTARAN', $renderedModal);
        $this->assertStringNotContainsString('<img src=x onerror="alert(1)">', $renderedModal);
        $this->assertStringNotContainsString('<script>evil()</script>', $renderedModal);
        $this->assertStringContainsString('&lt;script&gt;evil()&lt;/script&gt;', $renderedModal);
        $this->assertStringContainsString('&lt;img src=x onerror=&quot;alert(1)&quot;&gt;', $renderedModal);
    }
}
