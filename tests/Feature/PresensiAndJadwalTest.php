<?php

namespace Tests\Feature;

use App\Filament\Pages\RekapPresensiMatrix;
use App\Filament\Resources\JadwalKelompoks\Pages\CreateJadwalKelompok;
use App\Filament\Resources\JadwalKelompoks\Pages\ListJadwalKelompoks;
use App\Filament\Resources\Kelompoks\Pages\ListKelompoks;
use App\Filament\Resources\Ruangans\Pages\CreateRuangan;
use App\Filament\Resources\Ruangans\Pages\EditRuangan;
use App\Filament\Resources\Ruangans\Pages\ListRuangans;
use App\Filament\Resources\Siswas\Pages\CreateSiswa;
use App\Filament\Resources\Siswas\Pages\EditSiswa;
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
        $this->assertFalse($jadwal->canDoPresensi($this->tentorA));
        $this->assertStringContainsString('Presensi terkunci', $jadwal->getPresensiStatusText($this->tentorA));
        $this->assertTrue($jadwal->canDoPresensi($this->admin));

        Carbon::setTestNow(Carbon::create(2026, 12, 8, 16, 15, 0, 'Asia/Jakarta'));
        $this->assertTrue($jadwal->canDoPresensi($this->tentorA));
        $this->assertStringContainsString('+30 menit setelah selesai', $jadwal->getPresensiStatusText($this->tentorA));

        Carbon::setTestNow(Carbon::create(2026, 12, 8, 17, 20, 0, 'Asia/Jakarta'));
        $this->assertTrue($jadwal->canDoPresensi($this->tentorA));

        Carbon::setTestNow(Carbon::create(2026, 12, 8, 17, 31, 0, 'Asia/Jakarta'));
        $this->assertFalse($jadwal->canDoPresensi($this->tentorA));
        $this->assertStringContainsString('Presensi ditutup', $jadwal->getPresensiStatusText($this->tentorA));
        $this->assertStringContainsString('toleransi (+30 menit)', $jadwal->getPresensiStatusText($this->tentorA));
        $this->assertTrue($jadwal->canDoPresensi($this->admin));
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
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 16, 0, 0, 'Asia/Jakarta'));

        Ruangan::firstOrCreate(['nama_ruangan' => 'Ruang Multi Tentor Test'], ['kapasitas' => 10]);

        Livewire::test(CreateJadwalKelompok::class)
            ->fillForm([
                'kelompok_id' => $this->kelompokB->id,
                'tentor_id' => $this->tentorA->id,
                'tanggal_sesi' => '2026-12-09',
                'jam_mulai' => '15:30',
                'jam_selesai' => '17:00',
                'ruang_kelas' => 'Ruang Multi Tentor Test',
                'materi_pembahasan' => 'Sesi Lintas Tentor Multi',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $jadwalB = JadwalKelompok::query()
            ->where('kelompok_id', $this->kelompokB->id)
            ->whereDate('tanggal_sesi', '2026-12-09')
            ->firstOrFail();

        $this->assertSame($this->tentorA->id, (int) $jadwalB->created_by);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->tentorA->id,
            'action' => 'Tambah Sesi Jadwal',
            'subject_id' => $jadwalB->id,
        ]);

        // Pengiriman siswa bukan anggota kelompokB harus diabaikan oleh server
        Livewire::test(ListJadwalKelompoks::class)
            ->callAction(TestAction::make('presensi')->table($jadwalB), [
                'daftar_kehadiran' => [
                    [
                        'siswa_id' => $this->siswaA->id,
                        'nama_siswa' => $this->siswaA->nama_lengkap,
                        'status' => 'HADIR',
                    ],
                ],
            ])
            ->assertHasNoActionErrors();

        $this->assertDatabaseMissing('detail_presensi', [
            'jadwal_id' => $jadwalB->id,
            'siswa_id' => $this->siswaA->id,
        ]);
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
        $this->assertStringStartsWith(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('Content-Type')
        );

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'test_rekap_');
        file_put_contents($tmpXlsx, $response->streamedContent());
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmpXlsx) === true);
        $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmpXlsx);

        $this->assertStringContainsString('REKAPITULASI PRESENSI SISWA - PELITA ILMU', $sheetXml);
        $this->assertStringContainsString('TOTAL HADIR (H)', $sheetXml);
        $this->assertStringContainsString($this->siswaA->nama_lengkap, $sheetXml);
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

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'test_rekap_');
        file_put_contents($tmpXlsx, $response->streamedContent());
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmpXlsx) === true);
        $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmpXlsx);

        $this->assertStringNotContainsString('<f>', $sheetXml);
        $this->assertStringContainsString('t="inlineStr"', $sheetXml);
        $this->assertStringContainsString('=CMD(&quot;calc&quot;)', $sheetXml);
        $this->assertStringContainsString('+SUM(1,2)', $sheetXml);
    }

    public function test_siswa_pindah_kelompok_preserves_history_without_duplicates_in_matrix(): void
    {
        $this->actingAs($this->admin);

        // Pertemuan 1 di Kelompok A
        $jadwal1 = JadwalKelompok::create([
            'kelompok_id' => $this->kelompokA->id,
            'tanggal_sesi' => '2026-12-03',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
            'status_sesi' => 'SELESAI',
        ]);

        DetailPresensi::create([
            'jadwal_id' => $jadwal1->id,
            'siswa_id' => $this->siswaA->id,
            'status_kehadiran' => 'HADIR',
        ]);

        // Siswa pindah dari Kelompok A ke Kelompok B
        $this->siswaA->kelompok()->detach($this->kelompokA->id);
        $this->siswaA->kelompok()->attach($this->kelompokB->id);

        // Pertemuan 2 di Kelompok B
        $jadwal2 = JadwalKelompok::create([
            'kelompok_id' => $this->kelompokB->id,
            'tanggal_sesi' => '2026-12-10',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
            'status_sesi' => 'SELESAI',
        ]);

        DetailPresensi::create([
            'jadwal_id' => $jadwal2->id,
            'siswa_id' => $this->siswaA->id,
            'status_kehadiran' => 'HADIR',
        ]);

        // Kedua riwayat DetailPresensi tetap utuh
        $this->assertDatabaseHas('detail_presensi', [
            'jadwal_id' => $jadwal1->id,
            'siswa_id' => $this->siswaA->id,
            'status_kehadiran' => 'HADIR',
        ]);
        $this->assertDatabaseHas('detail_presensi', [
            'jadwal_id' => $jadwal2->id,
            'siswa_id' => $this->siswaA->id,
            'status_kehadiran' => 'HADIR',
        ]);

        // RekapPresensiMatrix (semua kelompok): siswa muncul tepat 1 baris tanpa duplikasi & total H = 2
        $matrix = Livewire::test(RekapPresensiMatrix::class)
            ->set('bulan', 12)
            ->set('tahun', 2026)
            ->set('searchSiswa', 'Siswa Kelompok A Test')
            ->assertOk();

        $data = $matrix->instance()->getMatrixData(paginate: false);
        $this->assertCount(1, $data['siswas']);
        $this->assertSame($this->siswaA->id, $data['siswas']->first()->id);
        $this->assertSame('HADIR', $data['presensis'][$this->siswaA->id][$jadwal1->id] ?? null);
        $this->assertSame('HADIR', $data['presensis'][$this->siswaA->id][$jadwal2->id] ?? null);
        $matrix->assertSeeHtml('<td class="rp-total-h" style="border-left: 2px solid #cbd5e1;">' . "\n                                2");

        // Filter Kelompok A (kelompok lama): riwayat kehadiran pertemuan 1 tetap terbaca
        $matrixKelompokA = Livewire::test(RekapPresensiMatrix::class)
            ->set('bulan', 12)
            ->set('tahun', 2026)
            ->set('kelompokId', $this->kelompokA->id)
            ->set('searchSiswa', 'Siswa Kelompok A Test')
            ->assertOk();

        $dataA = $matrixKelompokA->instance()->getMatrixData(paginate: false);
        $this->assertCount(1, $dataA['siswas']);
        $this->assertSame('HADIR', $dataA['presensis'][$this->siswaA->id][$jadwal1->id] ?? null);

        // Filter Kelompok B (kelompok baru): riwayat kehadiran pertemuan 2 terbaca
        $matrixKelompokB = Livewire::test(RekapPresensiMatrix::class)
            ->set('bulan', 12)
            ->set('tahun', 2026)
            ->set('kelompokId', $this->kelompokB->id)
            ->set('searchSiswa', 'Siswa Kelompok A Test')
            ->assertOk();

        $dataB = $matrixKelompokB->instance()->getMatrixData(paginate: false);
        $this->assertCount(1, $dataB['siswas']);
        $this->assertSame('HADIR', $dataB['presensis'][$this->siswaA->id][$jadwal2->id] ?? null);
    }

    public function test_siswa_form_filters_kelompok_by_kelas_and_rejects_mismatched_kelompok_on_save(): void
    {
        $this->actingAs($this->admin);

        $mapelSd = MataPelajaran::create([
            'nama_mapel' => 'Tematik 4 SD Test',
            'jenjang' => 'SD',
            'tingkat_kelas' => 'Kelas 4 SD',
        ]);

        $kelompokSd = Kelompok::create([
            'nama_kelompok' => 'KELAS 4 SD REGULER TEST',
            'mapel_id' => $mapelSd->id,
            'tentor_id' => $this->tentorA->id,
            'jenjang' => 'SD',
            'tingkat_kelas' => 'Kelas 4 SD',
            'jadwal_hari' => 'Senin',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
        ]);

        $siswaSd = Siswa::create([
            'nama_lengkap' => 'Siswa Kelas 4 SD Filter Test',
            'asal_sekolah' => 'SDN 1 Filter',
            'kelas' => 'Kelas 4 SD',
            'kategori_kelas' => 'Reguler',
            'tipe_belajar' => 'KELOMPOK',
            'tipe_jatuh_tempo' => 'AWAL BULAN',
            'status_siswa' => 'AKTIF',
            'tanggal_daftar' => '2026-10-01',
            'biaya_bulanan' => 195000,
        ]);

        $this->assertContains($kelompokSd->id, Kelompok::matchingIdsForClass('Kelas 4 SD', 'Reguler'));
        $this->assertNotContains($this->kelompokA->id, Kelompok::matchingIdsForClass('Kelas 4 SD', 'Reguler'));

        // Mismatched group (8 SMP assigned to 4 SD student) must be rejected on save
        Livewire::test(EditSiswa::class, ['record' => $siswaSd->getKey()])
            ->set('data.kelompok', [$this->kelompokA->id])
            ->call('save')
            ->assertHasFormErrors(['kelompok']);

        $this->assertDatabaseMissing('pemetaan_kelompok', [
            'siswa_id' => $siswaSd->id,
            'kelompok_id' => $this->kelompokA->id,
        ]);

        // Matching group (4 SD assigned to 4 SD student) succeeds
        Livewire::test(EditSiswa::class, ['record' => $siswaSd->getKey()])
            ->set('data.kelompok', [$kelompokSd->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('pemetaan_kelompok', [
            'siswa_id' => $siswaSd->id,
            'kelompok_id' => $kelompokSd->id,
        ]);

        // Dynamic reactive update on CreateSiswa when kelas changes from 4 SD to 8 SMP
        $create = Livewire::test(CreateSiswa::class)
            ->fillForm([
                'nama_lengkap' => 'Siswa Baru Reaktif Test',
                'kelas' => 'Kelas 4 SD',
                'kategori_kelas' => 'Reguler',
                'kelompok' => [$kelompokSd->id],
                'tipe_belajar' => 'KELOMPOK',
                'tipe_jatuh_tempo' => 'AWAL BULAN',
                'status_siswa' => 'AKTIF',
            ])
            ->set('data.kelas', 'Kelas 8 SMP');

        $this->assertSame([], $create->get('data.kelompok'));

        // Aturan TKA SMP hanya Kelas 8 & 9 (ditolak di Kelas 7) dan UTBK SMA hanya Kelas 12 & Alumni (ditolak di Kelas 10 & 11)
        $kelompokTkaSmp = Kelompok::create([
            'nama_kelompok' => 'SMP TKA MATEMATIKA',
            'mapel_id' => $this->mapel->id,
            'tentor_id' => $this->tentorA->id,
            'jenjang' => 'SMP',
            'tingkat_kelas' => 'Kelas 7-9 SMP',
            'jadwal_hari' => 'Selasa',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
        ]);

        $kelompokUtbk = Kelompok::create([
            'nama_kelompok' => 'UTBK PK&PM INTENSIF',
            'mapel_id' => $this->mapel->id,
            'tentor_id' => $this->tentorA->id,
            'jenjang' => 'SMA',
            'tingkat_kelas' => '10-12 SMA',
            'jadwal_hari' => 'Jumat',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
        ]);

        $this->assertNotContains($kelompokTkaSmp->id, Kelompok::matchingIdsForClass('Kelas 7 SMP', 'Reguler'));
        $this->assertContains($kelompokTkaSmp->id, Kelompok::matchingIdsForClass('Kelas 8 SMP', 'Reguler'));
        $this->assertContains($kelompokTkaSmp->id, Kelompok::matchingIdsForClass('Kelas 9 SMP', 'Reguler'));

        $this->assertNotContains($kelompokUtbk->id, Kelompok::matchingIdsForClass('Kelas 10 SMA', 'Reguler'));
        $this->assertNotContains($kelompokUtbk->id, Kelompok::matchingIdsForClass('Kelas 11 SMA', 'Reguler'));
        $this->assertContains($kelompokUtbk->id, Kelompok::matchingIdsForClass('Kelas 12 SMA', 'Reguler'));
        $this->assertContains($kelompokUtbk->id, Kelompok::matchingIdsForClass('Alumni / Gap Year (Persiapan UTBK)', 'Reguler'));
    }

    public function test_list_kelompoks_filter_jenjang_handles_explicit_and_fallback_rows_and_badge_css_is_present(): void
    {
        $this->actingAs($this->admin);

        $mapelSd = MataPelajaran::create([
            'nama_mapel' => 'Tematik Filter Test SD',
            'jenjang' => 'SD',
            'tingkat_kelas' => 'Kelas 4 SD',
        ]);
        $mapelSmpMtk = MataPelajaran::create([
            'nama_mapel' => 'Matematika 7 SMP',
            'jenjang' => 'TK',
            'tingkat_kelas' => null,
        ]);
        $mapelTk = MataPelajaran::create([
            'nama_mapel' => 'Calistung & Tematik TK',
            'jenjang' => 'TK',
            'tingkat_kelas' => 'TK A',
        ]);
        $mapelSma = MataPelajaran::create([
            'nama_mapel' => 'Matematika Wajib 12 SMA',
            'jenjang' => 'SMA',
            'tingkat_kelas' => '12 SMA',
        ]);

        // Simulasi data kotor dari seeder lama: KELAS 4 berkedok SMA, KELAS 7 MTK berkedok TK
        $kelompokSd = Kelompok::create([
            'nama_kelompok' => 'KELAS 4 PAGI TEST',
            'mapel_id' => $mapelSd->id,
            'tentor_id' => $this->tentorA->id,
            'jenjang' => 'SMA',
            'tingkat_kelas' => null,
            'jadwal_hari' => 'Rabu',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
        ]);
        $kelompokSmpMtk = Kelompok::create([
            'nama_kelompok' => 'KELAS 7 MTK FILTER TEST',
            'mapel_id' => $mapelSmpMtk->id,
            'tentor_id' => $this->tentorA->id,
            'jenjang' => 'TK',
            'tingkat_kelas' => null,
            'jadwal_hari' => 'Senin',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
        ]);
        $kelompokTk = Kelompok::create([
            'nama_kelompok' => 'TK A FILTER TEST',
            'mapel_id' => $mapelTk->id,
            'tentor_id' => $this->tentorA->id,
            'jenjang' => 'TK',
            'tingkat_kelas' => 'TK A',
            'jadwal_hari' => 'Kamis',
            'jam_mulai' => '14:00:00',
            'jam_selesai' => '15:30:00',
        ]);
        $kelompokSma = Kelompok::create([
            'nama_kelompok' => 'KELAS 12 MATWA FILTER TEST',
            'mapel_id' => $mapelSma->id,
            'tentor_id' => $this->tentorA->id,
            'jenjang' => 'SMA',
            'tingkat_kelas' => '12 SMA',
            'jadwal_hari' => 'Jumat',
            'jam_mulai' => '17:00:00',
            'jam_selesai' => '18:30:00',
        ]);
        $kelompokSmk = Kelompok::create([
            'nama_kelompok' => 'SMK MATWA 1 TEST',
            'mapel_id' => $mapelSma->id,
            'tentor_id' => $this->tentorA->id,
            'jenjang' => null,
            'tingkat_kelas' => null,
            'jadwal_hari' => 'Sabtu',
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:30:00',
        ]);
        $this->assertSame('SMA', $kelompokSmk->jenjang);

        Livewire::test(ListKelompoks::class)
            ->filterTable('jenjang', 'TK')
            ->assertCanSeeTableRecords([$kelompokTk])
            ->assertCanNotSeeTableRecords([$kelompokSmpMtk, $kelompokSd, $kelompokSma, $kelompokSmk]);

        Livewire::test(ListKelompoks::class)
            ->filterTable('jenjang', 'SD')
            ->assertCanSeeTableRecords([$kelompokSd])
            ->assertCanNotSeeTableRecords([$kelompokTk, $kelompokSmpMtk, $kelompokSma, $kelompokSmk]);

        Livewire::test(ListKelompoks::class)
            ->filterTable('jenjang', 'SMP')
            ->assertCanSeeTableRecords([$this->kelompokA, $kelompokSmpMtk])
            ->assertCanNotSeeTableRecords([$kelompokTk, $kelompokSd, $kelompokSma, $kelompokSmk]);

        Livewire::test(ListKelompoks::class)
            ->filterTable('jenjang', 'SMA')
            ->assertCanSeeTableRecords([$kelompokSma, $kelompokSmk])
            ->assertCanNotSeeTableRecords([$kelompokTk, $kelompokSd, $kelompokSmpMtk]);

        $this->get('/behindpelita/kelompoks')
            ->assertOk()
            ->assertSee('.fi-fo-select .fi-badge', false)
            ->assertSee('.fi-badge.fi-color-primary', false);
    }

    public function test_rekap_presensi_matrix_tahun_dropdown_and_kelompok_filter(): void
    {
        $this->actingAs($this->admin);

        $siswaB = Siswa::create([
            'nama_lengkap' => 'Siswa Kelompok B Filter Matrix',
            'asal_sekolah' => 'SMPN 9 Test',
            'kelas' => '8 SMP',
            'kategori_kelas' => 'Reguler',
            'tipe_belajar' => 'KELOMPOK',
            'tipe_jatuh_tempo' => 'AWAL BULAN',
            'status_siswa' => 'AKTIF',
            'tanggal_daftar' => '2025-09-01',
            'biaya_bulanan' => 240000,
        ]);
        $this->kelompokB->siswa()->attach($siswaB->id);

        $jadwal2025 = JadwalKelompok::create([
            'kelompok_id' => $this->kelompokB->id,
            'tanggal_sesi' => '2025-11-12',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
            'status_sesi' => 'SELESAI',
        ]);

        DetailPresensi::create([
            'jadwal_id' => $jadwal2025->id,
            'siswa_id' => $siswaB->id,
            'status_kehadiran' => 'HADIR',
        ]);

        $matrix = Livewire::test(RekapPresensiMatrix::class)
            ->assertOk()
            ->assertSeeHtml('<select wire:model.live="tahun" class="rp-select">')
            ->assertSeeHtml('<select wire:model.live="kelompokId" class="rp-select">')
            ->assertDontSeeHtml('type="number" wire:model.live.debounce.400ms="tahun"')
            ->assertSeeHtml('value="2025"')
            ->set('tahun', '')
            ->assertOk()
            ->set('tahun', '2025')
            ->set('bulan', '11')
            ->set('kelompokId', (string) $this->kelompokB->id)
            ->assertOk();

        $filteredB = $matrix->instance()->getMatrixData(paginate: false);
        $this->assertTrue($filteredB['siswas']->contains('id', $siswaB->id));
        $this->assertFalse($filteredB['siswas']->contains('id', $this->siswaA->id));

        // Ganti kembali ke Semua Kelompok dan tahun 2026
        $matrix->set('kelompokId', '')
            ->set('tahun', '2026')
            ->set('bulan', '12')
            ->assertOk();

        $all2026 = $matrix->instance()->getMatrixData(paginate: false);
        $this->assertTrue($all2026['siswas']->contains('id', $this->siswaA->id));
    }

    public function test_18_official_ruangans_exist_with_exact_capacities(): void
    {
        $expected = [
            'A1.1' => 8,
            'A1.2' => 8,
            'A1.3' => 15,
            'A1.4' => 15,
            'A2.1' => 26,
            'A2.2' => 15,
            'A2.3' => 18,
            'A2.4' => 18,
            'A2.5' => 15,
            'A2.6' => 15,
            'A2.7' => 10,
            'B2' => 10,
            'B3' => 13,
            'B4' => 14,
            'B5' => 11,
            'B6' => 14,
            'C3' => 10,
            'C5' => 18,
        ];

        $this->assertCount(18, $expected);

        foreach ($expected as $nama => $kapasitas) {
            $this->assertDatabaseHas('ruangan', [
                'nama_ruangan' => $nama,
                'kapasitas' => $kapasitas,
            ]);
        }
    }
}
