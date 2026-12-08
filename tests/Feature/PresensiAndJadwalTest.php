<?php

namespace Tests\Feature;

use App\Filament\Pages\RekapPresensiMatrix;
use App\Filament\Resources\JadwalKelompoks\Pages\CreateJadwalKelompok;
use App\Filament\Resources\JadwalKelompoks\Pages\ListJadwalKelompoks;
use App\Filament\Resources\Ruangans\Pages\CreateRuangan;
use App\Filament\Resources\Ruangans\Pages\EditRuangan;
use App\Filament\Resources\Ruangans\Pages\ListRuangans;
use App\Models\DetailPresensi;
use App\Models\JadwalKelompok;
use App\Models\Kelompok;
use App\Models\MataPelajaran;
use App\Models\Ruangan;
use App\Models\Siswa;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class PresensiAndJadwalTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected User $tentorA;

    protected User $tentorB;

    protected MataPelajaran $mapel;

    protected Kelompok $kelompokA;

    protected Kelompok $kelompokB;

    protected Siswa $siswaA;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Carbon::setTestNow(Carbon::create(2026, 12, 8, 16, 0, 0, 'Asia/Jakarta'));

        $this->admin = User::factory()->create([
            'name' => 'Admin Test Jadwal',
            'email' => 'admin.jadwal.test@pelitailmu.id',
            'role' => 'ADMIN',
            'tanggal_daftar' => now(),
        ]);
        $this->admin->syncRoles(['ADMIN']);

        $this->tentorA = User::factory()->create([
            'name' => 'Tentor Alpha Test',
            'email' => 'tentor.alpha.test@pelitailmu.id',
            'role' => 'TENTOR',
            'tanggal_daftar' => now(),
        ]);
        $this->tentorA->syncRoles(['TENTOR']);

        $this->tentorB = User::factory()->create([
            'name' => 'Tentor Beta Test',
            'email' => 'tentor.beta.test@pelitailmu.id',
            'role' => 'TENTOR',
            'tanggal_daftar' => now(),
        ]);
        $this->tentorB->syncRoles(['TENTOR']);

        $this->mapel = MataPelajaran::create([
            'nama_mapel' => 'Matematika Test Suite',
            'jenjang' => 'SMP',
            'tingkat_kelas' => 'Kelas 8 SMP',
        ]);

        $this->kelompokA = Kelompok::create([
            'nama_kelompok' => 'KELAS 8 MTK TEST A',
            'mapel_id' => $this->mapel->id,
            'tentor_id' => $this->tentorA->id,
            'jenjang' => 'SMP',
            'tingkat_kelas' => 'Kelas 8 SMP',
            'jadwal_hari' => 'Selasa & Kamis',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
        ]);

        $this->kelompokB = Kelompok::create([
            'nama_kelompok' => 'KELAS 8 MTK TEST B',
            'mapel_id' => $this->mapel->id,
            'tentor_id' => $this->tentorB->id,
            'jenjang' => 'SMP',
            'tingkat_kelas' => 'Kelas 8 SMP',
            'jadwal_hari' => 'Selasa & Kamis',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
        ]);

        $this->siswaA = Siswa::create([
            'nama_lengkap' => 'Siswa Kelompok A Test',
            'asal_sekolah' => 'SMPN 2 Test',
            'kelas' => '8 SMP',
            'kategori_kelas' => 'Reguler',
            'tipe_belajar' => 'KELOMPOK',
            'tipe_jatuh_tempo' => 'AWAL BULAN',
            'status_siswa' => 'AKTIF',
            'tanggal_daftar' => '2026-10-01',
            'biaya_bulanan' => 240000,
        ]);
        $this->kelompokA->siswa()->attach($this->siswaA->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_admin_can_crud_ruangan_and_duplicate_name_rejected(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateRuangan::class)
            ->fillForm([
                'nama_ruangan' => 'Ruang Audit VIP 99',
                'kapasitas' => 14,
                'fasilitas' => 'AC, Smartboard',
                'keterangan' => 'Ruang pengujian',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $ruangan = Ruangan::where('nama_ruangan', 'Ruang Audit VIP 99')->firstOrFail();

        Livewire::test(CreateRuangan::class)
            ->fillForm([
                'nama_ruangan' => 'Ruang Audit VIP 99',
                'kapasitas' => 10,
            ])
            ->call('create')
            ->assertHasFormErrors(['nama_ruangan']);

        Livewire::test(EditRuangan::class, ['record' => $ruangan->getRouteKey()])
            ->fillForm([
                'nama_ruangan' => 'Ruang Audit VIP 99',
                'kapasitas' => 16,
                'fasilitas' => 'AC, Proyektor',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(16, $ruangan->fresh()->kapasitas);

        Livewire::test(ListRuangans::class)
            ->callAction(TestAction::make('delete')->table($ruangan))
            ->assertNotified();

        $this->assertDatabaseMissing('ruangan', ['id' => $ruangan->id]);
    }

    public function test_schedule_room_conflict_detection_blocks_overlapping_session(): void
    {
        $this->actingAs($this->admin);

        Ruangan::firstOrCreate(['nama_ruangan' => 'Ruang Uji Bentrok'], ['kapasitas' => 10]);

        JadwalKelompok::create([
            'kelompok_id' => $this->kelompokA->id,
            'tanggal_sesi' => '2026-12-10',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
            'ruang_kelas' => 'Ruang Uji Bentrok',
            'status_sesi' => 'TERJADWAL',
        ]);

        Livewire::test(CreateJadwalKelompok::class)
            ->fillForm([
                'kelompok_id' => $this->kelompokB->id,
                'tanggal_sesi' => '2026-12-10',
                'jam_mulai' => '16:00',
                'jam_selesai' => '17:30',
                'ruang_kelas' => 'Ruang Uji Bentrok',
                'materi_pembahasan' => 'Tes Bentrok Ruangan',
            ])
            ->call('create')
            ->assertHasFormErrors(['tanggal_sesi']);
    }

    public function test_presensi_wib_window_lock_can_do_presensi(): void
    {
        $jadwal = JadwalKelompok::create([
            'kelompok_id' => $this->kelompokA->id,
            'tanggal_sesi' => '2026-12-08',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
            'status_sesi' => 'TERJADWAL',
        ]);
        $jadwal->setRelation('kelompok', $this->kelompokA);

        Carbon::setTestNow(Carbon::create(2026, 12, 8, 15, 0, 0, 'Asia/Jakarta'));
        $this->assertFalse($jadwal->canDoPresensi());
        $this->assertStringContainsString('Presensi terkunci', $jadwal->getPresensiStatusText());

        Carbon::setTestNow(Carbon::create(2026, 12, 8, 16, 15, 0, 'Asia/Jakarta'));
        $this->assertTrue($jadwal->canDoPresensi());
        $this->assertStringContainsString('Sesi Sedang Berlangsung', $jadwal->getPresensiStatusText());

        Carbon::setTestNow(Carbon::create(2026, 12, 8, 17, 30, 0, 'Asia/Jakarta'));
        $this->assertFalse($jadwal->canDoPresensi());
        $this->assertStringContainsString('Presensi ditutup', $jadwal->getPresensiStatusText());
    }

    public function test_tentor_can_create_schedule_and_fill_presensi_for_own_kelompok(): void
    {
        $this->actingAs($this->tentorA);
        Carbon::setTestNow(Carbon::create(2026, 12, 8, 16, 10, 0, 'Asia/Jakarta'));

        Ruangan::firstOrCreate(['nama_ruangan' => 'Ruang Tentor A Test'], ['kapasitas' => 10]);

        Livewire::test(CreateJadwalKelompok::class)
            ->fillForm([
                'kelompok_id' => $this->kelompokA->id,
                'tanggal_sesi' => '2026-12-08',
                'jam_mulai' => '15:30',
                'jam_selesai' => '17:00',
                'ruang_kelas' => 'Ruang Tentor A Test',
                'materi_pembahasan' => 'Persamaan Linear',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $jadwal = JadwalKelompok::where('kelompok_id', $this->kelompokA->id)
            ->whereDate('tanggal_sesi', '2026-12-08')
            ->firstOrFail();

        Livewire::test(ListJadwalKelompoks::class)
            ->callAction(TestAction::make('presensi')->table($jadwal), [
                'daftar_kehadiran' => [
                    [
                        'siswa_id' => $this->siswaA->id,
                        'nama_siswa' => $this->siswaA->nama_lengkap,
                        'status' => 'HADIR',
                    ],
                ],
            ])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('detail_presensi', [
            'jadwal_id' => $jadwal->id,
            'siswa_id' => $this->siswaA->id,
            'status_kehadiran' => 'HADIR',
        ]);
        $this->assertSame('SELESAI', $jadwal->fresh()->status_sesi);
    }

    public function test_tentor_cannot_create_schedule_or_access_other_tentor_kelompok(): void
    {
        $this->actingAs($this->tentorA);

        Livewire::test(CreateJadwalKelompok::class)
            ->fillForm([
                'kelompok_id' => $this->kelompokB->id,
                'tanggal_sesi' => '2026-12-09',
                'jam_mulai' => '15:30',
                'jam_selesai' => '17:00',
                'materi_pembahasan' => 'Percobaan Lintas Tentor',
            ])
            ->call('create')
            ->assertHasFormErrors(['kelompok_id']);

        $jadwalB = JadwalKelompok::create([
            'kelompok_id' => $this->kelompokB->id,
            'tanggal_sesi' => '2026-12-09',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
            'status_sesi' => 'TERJADWAL',
        ]);

        Livewire::test(ListJadwalKelompoks::class)
            ->assertCanNotSeeTableRecords([$jadwalB]);

        $response = $this->get("/behindpelita/jadwal-kelompoks/{$jadwalB->id}/edit");
        $this->assertTrue(in_array($response->getStatusCode(), [403, 404], true));
    }

    public function test_rekap_presensi_matrix_pagination_and_csv_export(): void
    {
        $this->actingAs($this->admin);

        $jadwal = JadwalKelompok::create([
            'kelompok_id' => $this->kelompokA->id,
            'tanggal_sesi' => '2026-12-08',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
            'status_sesi' => 'SELESAI',
        ]);

        DetailPresensi::create([
            'jadwal_id' => $jadwal->id,
            'siswa_id' => $this->siswaA->id,
            'status_kehadiran' => 'HADIR',
        ]);

        $matrix = Livewire::test(RekapPresensiMatrix::class)
            ->set('bulan', 12)
            ->set('tahun', 2026)
            ->assertOk()
            ->assertSee('Menampilkan')
            ->assertDontSee('pagination.previous')
            ->assertDontSee('pagination.next');

        $this->assertNotEmpty($matrix->instance()->getMatrixData()['siswas']);

        $response = $this->get('/behindpelita/rekap-presensi-matrix/export?bulan=12&tahun=2026');
        $response->assertOk();
        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('REKAPITULASI PRESENSI SISWA - PELITA ILMU', $csv);
        $this->assertStringContainsString('TOTAL HADIR (H)', $csv);
        $this->assertStringContainsString($this->siswaA->nama_lengkap, $csv);
    }

    public function test_csv_export_neutralizes_formula_injection_cells(): void
    {
        $this->actingAs($this->admin);

        $formulaStudent = Siswa::create([
            'nama_lengkap' => '=CMD("calc")',
            'asal_sekolah' => 'SMP Formula Test',
            'kelas' => '+SUM(1,2)',
            'kategori_kelas' => '@evil',
            'tipe_belajar' => 'KELOMPOK',
            'tipe_jatuh_tempo' => 'AWAL BULAN',
            'status_siswa' => 'AKTIF',
            'tanggal_daftar' => '2026-10-01',
            'biaya_bulanan' => 180000,
        ]);
        $this->kelompokA->siswa()->attach($formulaStudent->id);

        $response = $this->get('/behindpelita/rekap-presensi-matrix/export?bulan=12&tahun=2026&searchSiswa=CMD');
        $response->assertOk();

        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=CMD(\"\"calc\"\")", $csv);
        $this->assertStringContainsString("'+SUM(1,2)", $csv);
    }
}
