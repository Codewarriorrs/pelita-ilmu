<?php

namespace Tests\Feature;

use App\Filament\Resources\PembayaranResource\Pages\CreatePembayaran;
use App\Filament\Resources\PembayaranResource\Pages\ListPembayarans;
use App\Filament\Resources\PembayaranResource\Widgets\PembayaranOverviewWidget;
use App\Models\Pembayaran;
use App\Models\Siswa;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PembayaranFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Carbon::setTestNow(Carbon::create(2026, 12, 8, 10, 0, 0, 'Asia/Jakarta'));

        $this->admin = User::factory()->create([
            'name' => 'Admin Test Pembayaran',
            'email' => 'admin.pembayaran.test@pelitailmu.id',
            'role' => 'ADMIN',
            'tanggal_daftar' => now(),
        ]);
        $this->admin->syncRoles(['ADMIN']);
        $this->actingAs($this->admin);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_anti_duplicate_spp_rejected_at_form_and_database_level(): void
    {
        $siswa = Siswa::create([
            'nama_lengkap' => 'Test Anti Duplikat SPP',
            'asal_sekolah' => 'SMPN 1 Test',
            'kelas' => '8 SMP',
            'kategori_kelas' => 'Reguler',
            'tipe_belajar' => 'KELOMPOK',
            'tipe_jatuh_tempo' => 'AWAL BULAN',
            'status_siswa' => 'AKTIF',
            'tanggal_daftar' => '2026-09-01',
            'biaya_bulanan' => 240000,
        ]);

        Pembayaran::create([
            'siswa_id' => $siswa->id,
            'admin_pencatat_id' => $this->admin->id,
            'status_bayar' => 'LUNAS',
            'untuk_bulan' => 11,
            'untuk_tahun' => 2026,
            'biaya_dibayar' => 240000,
            'tanggal_bayar' => '2026-11-05',
            'metode_bayar' => 'TUNAI',
        ]);

        Livewire::test(CreatePembayaran::class)
            ->fillForm([
                'siswa_id' => $siswa->id,
                'untuk_bulan' => 11,
                'untuk_tahun' => 2026,
                'biaya_dibayar' => 240000,
                'metode_bayar' => 'TRANSFER',
                'status_bayar' => 'LUNAS',
                'tanggal_bayar' => '2026-11-10',
            ])
            ->call('create')
            ->assertHasFormErrors(['untuk_tahun']);

        $this->assertSame(1, Pembayaran::where('siswa_id', $siswa->id)->where('untuk_bulan', 11)->where('untuk_tahun', 2026)->count());

        $threwUniqueViolation = false;
        try {
            DB::transaction(function () use ($siswa): void {
                Pembayaran::create([
                    'siswa_id' => $siswa->id,
                    'admin_pencatat_id' => $this->admin->id,
                    'status_bayar' => 'LUNAS',
                    'untuk_bulan' => 11,
                    'untuk_tahun' => 2026,
                    'biaya_dibayar' => 240000,
                    'tanggal_bayar' => '2026-11-11',
                    'metode_bayar' => 'QRIS',
                ]);
            });
        } catch (QueryException) {
            $threwUniqueViolation = true;
        }

        $this->assertTrue($threwUniqueViolation, 'DB unique constraint (siswa_id, untuk_bulan, untuk_tahun) harus menolak duplikat.');
    }

    public function test_filter_synchronization_between_periode_waktu_and_untuk_bulan(): void
    {
        $component = Livewire::test(ListPembayarans::class)
            ->set('tableFilters.periode_waktu.value', 'HARI_INI')
            ->assertSet('tableFilters.untuk_bulan.value', 'ALL')
            ->set('tableFilters.periode_waktu.value', 'MINGGU_INI')
            ->assertSet('tableFilters.untuk_bulan.value', 'ALL')
            ->set('tableFilters.untuk_tahun.value', '2025')
            ->set('tableFilters.periode_waktu.value', 'TAHUN')
            ->assertSet('tableFilters.untuk_bulan.value', 'ALL')
            ->assertSet('tableFilters.untuk_tahun.value', '2025')
            ->set('tableFilters.periode_waktu.value', 'SEMUA')
            ->assertSet('tableFilters.untuk_bulan.value', 'ALL')
            ->set('tableFilters.untuk_bulan.value', '10')
            ->assertSet('tableFilters.periode_waktu.value', 'BULAN');

        $component->assertOk();
    }

    public function test_tahun_mode_filters_single_year_and_updates_overview_widget_without_bulan_badge(): void
    {
        $siswa = Siswa::create([
            'nama_lengkap' => 'Test Rekap Full Satu Tahun',
            'asal_sekolah' => 'SMAN 2 Test',
            'kelas' => '11 SMA',
            'kategori_kelas' => 'Reguler',
            'tipe_belajar' => 'KELOMPOK',
            'tipe_jatuh_tempo' => 'AWAL BULAN',
            'status_siswa' => 'AKTIF',
            'tanggal_daftar' => '2025-01-01',
            'biaya_bulanan' => 250000,
        ]);

        $p2025 = Pembayaran::create([
            'siswa_id' => $siswa->id,
            'admin_pencatat_id' => $this->admin->id,
            'status_bayar' => 'LUNAS',
            'untuk_bulan' => 11,
            'untuk_tahun' => 2025,
            'biaya_dibayar' => 250000,
            'tanggal_bayar' => '2025-11-05',
            'metode_bayar' => 'TUNAI',
        ]);

        $p2026a = Pembayaran::create([
            'siswa_id' => $siswa->id,
            'admin_pencatat_id' => $this->admin->id,
            'status_bayar' => 'LUNAS',
            'untuk_bulan' => 1,
            'untuk_tahun' => 2026,
            'biaya_dibayar' => 310000,
            'tanggal_bayar' => '2026-01-05',
            'metode_bayar' => 'TUNAI',
        ]);

        $p2026b = Pembayaran::create([
            'siswa_id' => $siswa->id,
            'admin_pencatat_id' => $this->admin->id,
            'status_bayar' => 'LUNAS',
            'untuk_bulan' => 2,
            'untuk_tahun' => 2026,
            'biaya_dibayar' => 420000,
            'tanggal_bayar' => '2026-02-05',
            'metode_bayar' => 'QRIS',
        ]);

        // Mode TAHUN (2026): hanya transaksi 2026 yang tampil; transaksi 2025 dikecualikan; tanpa badge Bulan:
        Livewire::test(ListPembayarans::class)
            ->set('tableFilters.untuk_tahun.value', '2026')
            ->set('tableFilters.periode_waktu.value', 'TAHUN')
            ->set('tableSearch', 'Test Rekap Full Satu Tahun')
            ->assertCanSeeTableRecords([$p2026a, $p2026b])
            ->assertCanNotSeeTableRecords([$p2025])
            ->assertCountTableRecords(2)
            ->assertSee('Tahun: 2026')
            ->assertDontSee('Bulan:');

        // Mode SEMUA: transaksi 2025 & 2026 sama-sama tampil
        Livewire::test(ListPembayarans::class)
            ->set('tableFilters.periode_waktu.value', 'SEMUA')
            ->set('tableSearch', 'Test Rekap Full Satu Tahun')
            ->assertCanSeeTableRecords([$p2025, $p2026a, $p2026b])
            ->assertCountTableRecords(3);

        // Quick-filter event TAHUN pada ListPembayarans menyetel filter & tahun aktif
        Livewire::test(ListPembayarans::class)
            ->dispatch('set-periode-filter', mode: 'TAHUN')
            ->assertSet('tableFilters.periode_waktu.value', 'TAHUN')
            ->assertSet('tableFilters.untuk_bulan.value', 'ALL')
            ->assertSet('tableFilters.untuk_tahun.value', 2026);

        // Overview widget pada mode TAHUN harus menjumlahkan persis transaksi LUNAS tahun 2026 (bukan 2025) & berlabel Tahun 2026
        $expected2026Total = (float) Pembayaran::query()
            ->where('status_bayar', 'LUNAS')
            ->where('untuk_tahun', 2026)
            ->whereHas('siswa', fn ($sq) => $sq->where('status_siswa', '!=', 'CALON'))
            ->sum('biaya_dibayar');

        $expectedFormatted = 'Rp ' . number_format($expected2026Total, 0, ',', '.');

        Livewire::test(PembayaranOverviewWidget::class, [
            'tableFilters' => [
                'periode_waktu' => ['value' => 'TAHUN'],
                'untuk_bulan' => ['value' => 'ALL'],
                'untuk_tahun' => ['value' => '2026'],
            ],
        ])
            ->assertOk()
            ->assertSee($expectedFormatted)
            ->assertSee('Tahun 2026')
            ->assertDontSee('Semua Periode');
    }

    public function test_single_month_shows_student_rows_and_multi_period_shows_transaction_rows(): void
    {
        $siswa = Siswa::create([
            'nama_lengkap' => 'Test Multi Transaksi Unique',
            'asal_sekolah' => 'SMAN 1 Test',
            'kelas' => '10 SMA',
            'kategori_kelas' => 'Reguler',
            'tipe_belajar' => 'KELOMPOK',
            'tipe_jatuh_tempo' => 'AWAL BULAN',
            'status_siswa' => 'AKTIF',
            'tanggal_daftar' => '2026-08-01',
            'biaya_bulanan' => 300000,
        ]);

        $pSep = Pembayaran::create([
            'siswa_id' => $siswa->id,
            'admin_pencatat_id' => $this->admin->id,
            'status_bayar' => 'LUNAS',
            'untuk_bulan' => 9,
            'untuk_tahun' => 2026,
            'biaya_dibayar' => 300000,
            'tanggal_bayar' => '2026-09-04',
            'metode_bayar' => 'TUNAI',
        ]);

        $pOkt = Pembayaran::create([
            'siswa_id' => $siswa->id,
            'admin_pencatat_id' => $this->admin->id,
            'status_bayar' => 'LUNAS',
            'untuk_bulan' => 10,
            'untuk_tahun' => 2026,
            'biaya_dibayar' => 300000,
            'tanggal_bayar' => '2026-10-04',
            'metode_bayar' => 'QRIS',
        ]);

        Livewire::test(ListPembayarans::class)
            ->set('tableFilters.periode_waktu.value', 'BULAN')
            ->set('tableFilters.untuk_bulan.value', '10')
            ->set('tableFilters.untuk_tahun.value', '2026')
            ->set('tableSearch', 'Test Multi Transaksi Unique')
            ->assertCanSeeTableRecords([$siswa])
            ->assertCountTableRecords(1);

        Livewire::test(ListPembayarans::class)
            ->set('tableFilters.periode_waktu.value', 'SEMUA')
            ->set('tableSearch', 'Test Multi Transaksi Unique')
            ->assertCanSeeTableRecords([$pSep, $pOkt])
            ->assertCountTableRecords(2);
    }

    public function test_pembayaran_overview_widget_toggle_and_show_all_cards(): void
    {
        $widget = Livewire::test(PembayaranOverviewWidget::class)
            ->assertOk()
            ->call('toggleCard', 'qris');

        $visibleAfterHide = $widget->instance()->getVisibleCards();
        $this->assertNotContains('qris', $visibleAfterHide);
        $this->assertSame(['total', 'tunai', 'transfer', 'tagihan'], $visibleAfterHide);

        $widget->call('toggleCard', 'qris');
        $this->assertContains('qris', $widget->instance()->getVisibleCards());

        $widget->call('toggleCard', 'tunai')->call('showAllCards');
        $this->assertSame(array_keys(PembayaranOverviewWidget::CARD_OPTIONS), $widget->instance()->getVisibleCards());
    }

    public function test_cutoff_tanggal_daftar_excludes_future_registered_student(): void
    {
        $siswaNov = Siswa::create([
            'nama_lengkap' => 'Test Cutoff Daftar November',
            'asal_sekolah' => 'SDN 1 Test',
            'kelas' => '5 SD',
            'kategori_kelas' => 'Reguler',
            'tipe_belajar' => 'KELOMPOK',
            'tipe_jatuh_tempo' => 'AWAL BULAN',
            'status_siswa' => 'AKTIF',
            'tanggal_daftar' => '2026-11-10',
            'biaya_bulanan' => 195000,
        ]);

        Livewire::test(ListPembayarans::class)
            ->set('tableFilters.periode_waktu.value', 'BULAN')
            ->set('tableFilters.untuk_bulan.value', '10')
            ->set('tableFilters.untuk_tahun.value', '2026')
            ->set('tableSearch', 'Test Cutoff Daftar November')
            ->assertCanNotSeeTableRecords([$siswaNov])
            ->assertCountTableRecords(0);

        Livewire::test(ListPembayarans::class)
            ->set('tableFilters.periode_waktu.value', 'BULAN')
            ->set('tableFilters.untuk_bulan.value', '11')
            ->set('tableFilters.untuk_tahun.value', '2026')
            ->set('tableSearch', 'Test Cutoff Daftar November')
            ->assertCanSeeTableRecords([$siswaNov])
            ->assertCountTableRecords(1);
    }

    public function test_cutoff_tanggal_keluar_includes_exited_student_in_exit_month_and_excludes_next_month(): void
    {
        $siswaKeluar = Siswa::create([
            'nama_lengkap' => 'Test Cutoff Keluar Oktober',
            'asal_sekolah' => 'SMPN 5 Test',
            'kelas' => '9 SMP',
            'kategori_kelas' => 'Reguler',
            'tipe_belajar' => 'KELOMPOK',
            'tipe_jatuh_tempo' => 'AWAL BULAN',
            'status_siswa' => 'NONAKTIF',
            'tanggal_daftar' => '2026-09-01',
            'tanggal_keluar' => '2026-10-15',
            'biaya_bulanan' => 240000,
        ]);

        Pembayaran::create([
            'siswa_id' => $siswaKeluar->id,
            'admin_pencatat_id' => $this->admin->id,
            'status_bayar' => 'LUNAS',
            'untuk_bulan' => 10,
            'untuk_tahun' => 2026,
            'biaya_dibayar' => 240000,
            'tanggal_bayar' => '2026-10-05',
            'metode_bayar' => 'TUNAI',
        ]);

        // Pada Oktober 2026 (sebelum/bulan keluar), siswa harus tetap tampil di rekap bulan Oktober
        Livewire::test(ListPembayarans::class)
            ->set('tableFilters.periode_waktu.value', 'BULAN')
            ->set('tableFilters.untuk_bulan.value', '10')
            ->set('tableFilters.untuk_tahun.value', '2026')
            ->set('tableSearch', 'Test Cutoff Keluar Oktober')
            ->assertCanSeeTableRecords([$siswaKeluar])
            ->assertCountTableRecords(1);

        // Pada November 2026 (setelah tanggal_keluar), siswa tidak boleh tampil lagi
        Livewire::test(ListPembayarans::class)
            ->set('tableFilters.periode_waktu.value', 'BULAN')
            ->set('tableFilters.untuk_bulan.value', '11')
            ->set('tableFilters.untuk_tahun.value', '2026')
            ->set('tableSearch', 'Test Cutoff Keluar Oktober')
            ->assertCanNotSeeTableRecords([$siswaKeluar])
            ->assertCountTableRecords(0);
    }

    public function test_pembayaran_rejects_negative_amount_and_enforces_server_admin_pencatat(): void
    {
        $siswa = Siswa::create([
            'nama_lengkap' => 'Test Nominal Negatif SPP',
            'asal_sekolah' => 'SMPN 3 Test',
            'kelas' => '7 SMP',
            'kategori_kelas' => 'Reguler',
            'tipe_belajar' => 'KELOMPOK',
            'tipe_jatuh_tempo' => 'AWAL BULAN',
            'status_siswa' => 'AKTIF',
            'tanggal_daftar' => '2026-09-01',
            'biaya_bulanan' => 180000,
        ]);

        Livewire::test(CreatePembayaran::class)
            ->fillForm([
                'siswa_id' => $siswa->id,
                'untuk_bulan' => 12,
                'untuk_tahun' => 2026,
                'biaya_dibayar' => -50000,
                'metode_bayar' => 'TUNAI',
                'status_bayar' => 'LUNAS',
                'tanggal_bayar' => '2026-12-08',
            ])
            ->call('create')
            ->assertHasFormErrors(['biaya_dibayar']);

        $otherUser = User::factory()->create([
            'name' => 'Other User Spoof Target',
            'email' => 'spoof.target@pelitailmu.id',
            'role' => 'TENTOR',
            'tanggal_daftar' => now(),
        ]);

        Livewire::test(CreatePembayaran::class)
            ->fillForm([
                'siswa_id' => $siswa->id,
                'admin_pencatat_id' => $otherUser->id,
                'untuk_bulan' => 12,
                'untuk_tahun' => 2026,
                'biaya_dibayar' => 180000,
                'metode_bayar' => 'TUNAI',
                'status_bayar' => 'LUNAS',
                'tanggal_bayar' => '2026-12-08',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $saved = Pembayaran::where('siswa_id', $siswa->id)
            ->where('untuk_bulan', 12)
            ->where('untuk_tahun', 2026)
            ->firstOrFail();

        $this->assertSame($this->admin->id, (int) $saved->admin_pencatat_id);
    }
}
