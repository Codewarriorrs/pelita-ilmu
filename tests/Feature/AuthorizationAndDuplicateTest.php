<?php

namespace Tests\Feature;

use App\Filament\GlobalSearch\ComprehensiveGlobalSearchProvider;
use App\Filament\Resources\JadwalKelompoks\Pages\ListJadwalKelompoks;
use App\Filament\Resources\Kelompoks\Pages\CreateKelompok;
use App\Filament\Resources\Kelompoks\Pages\ListKelompoks;
use App\Filament\Resources\MataPelajarans\Pages\CreateMataPelajaran;
use App\Filament\Resources\MataPelajarans\Pages\ListMataPelajarans;
use App\Filament\Resources\PembayaranResource\Pages\ListPembayarans;
use App\Filament\Resources\PendaftaranResource\Pages\ListPendaftarans;
use App\Filament\Resources\Ruangans\Pages\ListRuangans;
use App\Filament\Resources\Siswas\Pages\ListSiswas;
use App\Filament\Resources\Siswas\SiswaResource;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\JadwalKelompok;
use App\Models\Kelompok;
use App\Models\MataPelajaran;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AuthorizationAndDuplicateTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected User $tentorA;

    protected User $tentorB;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Carbon::setTestNow(Carbon::create(2026, 12, 8, 10, 0, 0, 'Asia/Jakarta'));

        $this->admin = User::factory()->create([
            'name' => 'Admin Auth Test',
            'email' => 'admin.auth.test@pelitailmu.id',
            'role' => 'ADMIN',
            'tanggal_daftar' => now(),
            'hide_onboarding_tour' => false,
        ]);
        $this->admin->syncRoles(['ADMIN']);

        $this->tentorA = User::factory()->create([
            'name' => 'Tentor Auth A',
            'email' => 'tentor.auth.a@pelitailmu.id',
            'role' => 'TENTOR',
            'tanggal_daftar' => now(),
            'hide_onboarding_tour' => false,
        ]);
        $this->tentorA->syncRoles(['TENTOR']);

        $this->tentorB = User::factory()->create([
            'name' => 'Tentor Auth B',
            'email' => 'tentor.auth.b@pelitailmu.id',
            'role' => 'TENTOR',
            'tanggal_daftar' => now(),
            'hide_onboarding_tour' => false,
        ]);
        $this->tentorB->syncRoles(['TENTOR']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_unauthenticated_user_redirected_from_admin_routes_and_endpoints(): void
    {
        $getRoutes = [
            '/behindpelita/pembayarans',
            '/behindpelita/pendaftarans',
            '/behindpelita/users',
            '/behindpelita/ruangans',
            '/behindpelita/notifications/feed',
            '/behindpelita/rekap-presensi-matrix/export',
        ];

        foreach ($getRoutes as $uri) {
            $this->get($uri)->assertStatus(302);
        }

        $this->post('/behindpelita/onboarding/dismiss')->assertStatus(302);
    }

    public function test_tentor_blocked_with_403_from_admin_only_resources(): void
    {
        $this->actingAs($this->tentorA);

        $adminOnlyRoutes = [
            '/behindpelita/pembayarans',
            '/behindpelita/pendaftarans',
            '/behindpelita/users',
            '/behindpelita/mata-pelajarans',
            '/behindpelita/ruangans',
        ];

        foreach ($adminOnlyRoutes as $uri) {
            $this->get($uri)->assertStatus(403);
        }
    }

    public function test_notification_feed_scopes_out_admin_items_for_tentor_and_allows_for_admin(): void
    {
        Pendaftaran::create([
            'nama_lengkap' => 'Calon Feed Notif Test',
            'kelas' => '10 SMA',
            'program_belajar' => 'SMA 1 Mapel',
            'nomor_wa' => '081234567890',
            'status_tindak_lanjut' => 'BARU',
            'tanggal_masuk' => now(),
        ]);

        Siswa::create([
            'nama_lengkap' => 'Siswa Tunggakan Feed Test',
            'asal_sekolah' => 'SMA Test',
            'kelas' => '10 SMA',
            'kategori_kelas' => 'Reguler',
            'tipe_belajar' => 'KELOMPOK',
            'tipe_jatuh_tempo' => 'AWAL BULAN',
            'status_siswa' => 'AKTIF',
            'tanggal_daftar' => '2026-10-01',
            'biaya_bulanan' => 130000,
        ]);

        $this->actingAs($this->admin);
        $adminFeed = $this->getJson('/behindpelita/notifications/feed');
        $adminFeed->assertOk();
        $adminTypes = collect($adminFeed->json('items'))->pluck('type')->all();
        $this->assertContains('pendaftaran', $adminTypes);
        $this->assertContains('pembayaran', $adminTypes);

        $this->actingAs($this->tentorA);
        $tentorFeed = $this->getJson('/behindpelita/notifications/feed');
        $tentorFeed->assertOk();
        $tentorTypes = collect($tentorFeed->json('items'))->pluck('type')->all();
        $this->assertNotContains('pendaftaran', $tentorTypes);
        $this->assertNotContains('pembayaran', $tentorTypes);
    }

    public function test_onboarding_dismiss_updates_only_authenticated_user(): void
    {
        $this->actingAs($this->tentorA);

        $this->postJson('/behindpelita/onboarding/dismiss')
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertTrue((bool) $this->tentorA->fresh()->hide_onboarding_tour);
        $this->assertFalse((bool) $this->tentorB->fresh()->hide_onboarding_tour);
        $this->assertFalse((bool) $this->admin->fresh()->hide_onboarding_tour);
    }

    public function test_global_search_does_not_leak_pendaftaran_or_other_tentor_students_to_tentor(): void
    {
        $token = 'ZetaLeakToken9912';

        $mapel = MataPelajaran::create([
            'nama_mapel' => 'Fisika Leak Test',
            'jenjang' => 'SMA',
            'tingkat_kelas' => 'Kelas 10 SMA',
        ]);

        $kelompokB = Kelompok::create([
            'nama_kelompok' => "KELOMPOK {$token}",
            'mapel_id' => $mapel->id,
            'tentor_id' => $this->tentorB->id,
            'jenjang' => 'SMA',
            'tingkat_kelas' => 'Kelas 10 SMA',
            'jadwal_hari' => 'Senin & Rabu',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
        ]);

        $siswaB = Siswa::create([
            'nama_lengkap' => "Siswa {$token}",
            'asal_sekolah' => 'SMAN 9 Test',
            'kelas' => '10 SMA',
            'kategori_kelas' => 'Reguler',
            'tipe_belajar' => 'KELOMPOK',
            'tipe_jatuh_tempo' => 'AWAL BULAN',
            'status_siswa' => 'AKTIF',
            'tanggal_daftar' => '2026-10-01',
            'biaya_bulanan' => 130000,
        ]);
        $kelompokB->siswa()->attach($siswaB->id);

        Pendaftaran::create([
            'nama_lengkap' => "Pendaftar {$token}",
            'asal_sekolah' => 'SMPN 9 Test',
            'kelas' => '9 SMP',
            'nomor_wa' => '081999888777',
            'status_tindak_lanjut' => 'BARU',
            'tanggal_masuk' => now(),
        ]);

        $this->actingAs($this->tentorA);
        $results = (new ComprehensiveGlobalSearchProvider())->getResults($token);
        $categories = $results ? $results->getCategories() : collect();

        $this->assertFalse($categories->has('Calon Siswa / Pendaftar'), 'Tentor tidak boleh melihat data Pendaftaran di Global Search.');
        $this->assertTrue($categories->has('Data Siswa'), 'Tentor dapat mencari Data Siswa di mode multi-tentor.');
        $this->assertTrue($categories->has('Kelompok Belajar'), 'Tentor dapat mencari Kelompok Belajar di mode multi-tentor.');

        foreach (['pembayaran', 'pendaftaran', 'user'] as $adminKeyword) {
            $menuResults = (new ComprehensiveGlobalSearchProvider())->getResults($adminKeyword);
            $menuItems = $menuResults ? ($menuResults->getCategories()->get('Menu, Halaman & Fitur') ?? collect()) : collect();

            foreach ($menuItems as $item) {
                $this->assertStringNotContainsString('/behindpelita/pembayarans', $item->url);
                $this->assertStringNotContainsString('/behindpelita/pendaftarans', $item->url);
                $this->assertStringNotContainsString('/behindpelita/users', $item->url);
            }
        }
    }

    public function test_anti_duplicate_kelompok_and_user_email(): void
    {
        $this->actingAs($this->admin);

        $mapel = MataPelajaran::create([
            'nama_mapel' => 'Kimia Duplikat Test',
            'jenjang' => 'SMA',
            'tingkat_kelas' => 'Kelas 11 SMA',
        ]);

        Kelompok::create([
            'nama_kelompok' => 'KELAS 11 KIMIA UNIK TEST',
            'mapel_id' => $mapel->id,
            'tentor_id' => $this->tentorA->id,
            'jenjang' => 'SMA',
            'tingkat_kelas' => 'Kelas 11 SMA',
            'jadwal_hari' => 'Jumat',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
        ]);

        Livewire::test(CreateKelompok::class)
            ->fillForm([
                'nama_kelompok' => 'kelas 11 kimia unik test',
                'mapel_id' => $mapel->id,
                'tentor_id' => $this->tentorA->id,
                'jadwal_hari' => 'Senin',
                'jam_mulai' => '15:30',
                'jam_selesai' => '17:00',
            ])
            ->call('create')
            ->assertHasFormErrors(['nama_kelompok']);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Duplikat Email User',
                'email' => strtoupper($this->tentorA->email),
                'password' => 'Secret123!',
                'role' => 'TENTOR',
                'tanggal_daftar' => now(),
            ])
            ->call('create')
            ->assertHasFormErrors(['email']);
    }

    public function test_anti_duplicate_mata_pelajaran(): void
    {
        $this->actingAs($this->admin);

        MataPelajaran::create([
            'nama_mapel' => 'Biologi Unik Audit',
            'jenjang' => 'SMA',
            'tingkat_kelas' => 'Kelas 12 SMA',
        ]);

        Livewire::test(CreateMataPelajaran::class)
            ->fillForm([
                'nama_mapel' => 'biologi unik audit',
                'jenjang' => 'SMA',
                'tingkat_kelas' => 'Kelas 12 SMA',
            ])
            ->call('create')
            ->assertHasFormErrors(['nama_mapel']);
    }

    public function test_user_with_null_role_is_fail_closed_and_blocked(): void
    {
        $nullRoleUser = new User([
            'name' => 'Unassigned Role User',
            'email' => 'unassigned.role@pelitailmu.id',
            'password' => bcrypt('password'),
            'role' => null,
            'tanggal_daftar' => now(),
        ]);

        $this->assertFalse($nullRoleUser->isAdmin());
        $this->assertFalse($nullRoleUser->isTentor());
        $this->assertFalse($nullRoleUser->canAccessPanel(Filament::getPanel('admin')));

        $otherRoleUser = User::factory()->create([
            'name' => 'Guest Role User',
            'email' => 'guest.role@pelitailmu.id',
            'role' => 'GUEST',
            'tanggal_daftar' => now(),
        ]);

        $this->assertFalse($otherRoleUser->isAdmin());
        $this->assertFalse($otherRoleUser->isTentor());
        $this->assertFalse($otherRoleUser->canAccessPanel(Filament::getPanel('admin')));

        $this->actingAs($otherRoleUser);
        $this->get('/behindpelita/notifications/feed')->assertStatus(403);
        $this->get('/behindpelita/pembayarans')->assertStatus(403);
    }

    public function test_tables_expose_toggleable_data_columns(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ListPendaftarans::class)
            ->assertTableColumnExists('kelas', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('program_belajar', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('status_tindak_lanjut', fn ($col): bool => $col->isToggleable());

        Livewire::test(ListSiswas::class)
            ->assertTableColumnExists('kelompok_list', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('kelas', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('kategori_kelas', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('status_siswa', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('biaya_bulanan', fn ($col): bool => $col->isToggleable());

        Livewire::test(ListKelompoks::class)
            ->assertTableColumnExists('mapel.nama_mapel', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('jenjang', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('tingkat_kelas', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('jadwal_hari', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('jam_mulai', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('siswa_count', fn ($col): bool => $col->isToggleable());

        Livewire::test(ListPembayarans::class)
            ->assertTableColumnExists('nama_lengkap', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('periode_spp', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('biaya_dibayar', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('status_bayar', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('tanggal_bayar', fn ($col): bool => $col->isToggleable());

        Livewire::test(ListJadwalKelompoks::class)
            ->assertTableColumnExists('tanggal_sesi', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('kelompok.nama_kelompok', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('tentor.name', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('ruang_kelas', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('status_sesi', fn ($col): bool => $col->isToggleable());

        Livewire::test(ListMataPelajarans::class)
            ->assertTableColumnExists('nama_mapel', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('jenjang', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('tingkat_kelas', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('kelompok_count', fn ($col): bool => $col->isToggleable());

        Livewire::test(ListRuangans::class)
            ->assertTableColumnExists('nama_ruangan', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('kapasitas', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('fasilitas', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('keterangan', fn ($col): bool => $col->isToggleable());

        Livewire::test(ListUsers::class)
            ->assertTableColumnExists('name', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('email', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('role', fn ($col): bool => $col->isToggleable())
            ->assertTableColumnExists('pengajuan_password', fn ($col): bool => $col->isToggleable());
    }

    public function test_jadwal_hari_ini_renders_responsively_with_session(): void
    {
        $mapel = MataPelajaran::create([
            'nama_mapel' => 'Matematika Wajib Responsive Test',
            'jenjang' => 'SMA',
            'tingkat_kelas' => '12 SMA',
        ]);

        $kelompok = Kelompok::create([
            'nama_kelompok' => 'KELAS 12 SMA INTENSIF PAGI',
            'mapel_id' => $mapel->id,
            'tentor_id' => $this->tentorA->id,
            'jenjang' => 'SMA',
            'tingkat_kelas' => '12 SMA',
            'jadwal_hari' => 'Selasa',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
        ]);

        JadwalKelompok::create([
            'kelompok_id' => $kelompok->id,
            'tentor_id' => $this->tentorA->id,
            'tanggal_sesi' => '2026-12-08',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
            'ruang_kelas' => 'Ruang Utama 01',
            'materi_pembahasan' => 'Limit Trigonometri & Turunan',
            'status_sesi' => 'TERJADWAL',
        ]);

        $this->get('/jadwal-hari-ini')
            ->assertOk()
            ->assertSee('KELAS 12 SMA INTENSIF PAGI')
            ->assertSee('min-w-0', false)
            ->assertSee('break-words', false);
    }

    public function test_admin_can_change_user_password_with_hashing_and_tentor_is_blocked(): void
    {
        $this->actingAs($this->admin);

        // Mismatching confirmation must fail
        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('ganti_password')->table($this->tentorA), [
                'new_password' => 'PasswordBaru123!',
                'new_password_confirmation' => 'TidakCocok123!',
            ])
            ->assertHasActionErrors(['new_password_confirmation']);

        // Valid change via ListUsers modal stores hashed password
        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('ganti_password')->table($this->tentorA), [
                'new_password' => 'PasswordBaru123!',
                'new_password_confirmation' => 'PasswordBaru123!',
            ])
            ->assertHasNoActionErrors();

        $freshTentor = $this->tentorA->fresh();
        $this->assertNotSame('PasswordBaru123!', $freshTentor->password);
        $this->assertTrue(Hash::check('PasswordBaru123!', $freshTentor->password));

        // Valid change via EditUser header / form also works and hashes safely
        Livewire::test(EditUser::class, ['record' => $this->tentorA->getKey()])
            ->fillForm([
                'password' => 'EditPassAman99!',
                'password_confirmation' => 'EditPassAman99!',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('EditPassAman99!', $this->tentorA->fresh()->password));

        // Non-admin (Tentor) cannot access User resource or change passwords
        $this->actingAs($this->tentorA);
        $this->get('/behindpelita/users')->assertStatus(403);
        $this->assertFalse($this->tentorA->can('update', $this->tentorB));
    }

    public function test_tentor_read_only_siswa_and_hides_biaya_and_wa_ortu(): void
    {
        $siswa = Siswa::create([
            'nama_lengkap' => 'Siswa Audit Privasi',
            'asal_sekolah' => 'SMA Negeri 1',
            'kelas' => '11 SMA',
            'kategori_kelas' => 'Reguler',
            'tipe_belajar' => 'KELOMPOK',
            'tipe_jatuh_tempo' => 'AWAL BULAN',
            'status_siswa' => 'AKTIF',
            'tanggal_daftar' => '2026-10-01',
            'no_telp_siswa' => '081222333444',
            'no_telp_ortu' => '081999888777',
            'biaya_bulanan' => 345678,
        ]);

        $this->actingAs($this->tentorA);

        $this->assertFalse(SiswaResource::canCreate());
        $this->assertFalse(SiswaResource::canEdit($siswa));
        $this->assertFalse(SiswaResource::canDelete($siswa));
        $this->assertFalse(SiswaResource::canDeleteAny());

        $this->get('/behindpelita/siswas')
            ->assertOk()
            ->assertSee('pembayaran-sticky-scroll-shell', false)
            ->assertSee('Geser Horizontal Tabel')
            ->assertDontSee('081999888777')
            ->assertDontSee('345.678')
            ->assertDontSee('345678');

        Livewire::test(ListSiswas::class)
            ->searchTable('Siswa Audit Privasi')
            ->assertSee('Siswa Audit Privasi')
            ->assertDontSee('081999888777')
            ->assertDontSee('345.678')
            ->assertDontSee('345678');

        $this->get("/behindpelita/siswas/{$siswa->id}")
            ->assertOk()
            ->assertSee('Siswa Audit Privasi')
            ->assertDontSee('081999888777')
            ->assertDontSee('345.678')
            ->assertDontSee('345678');

        $this->get('/behindpelita/siswas/create')->assertStatus(403);
        $this->get("/behindpelita/siswas/{$siswa->id}/edit")->assertStatus(403);

        $searchByOrtu = (new ComprehensiveGlobalSearchProvider())->getResults('081999888777');
        $siswaSearchCats = $searchByOrtu ? $searchByOrtu->getCategories() : collect();
        $this->assertFalse($siswaSearchCats->has('Data Siswa'));

        $searchByNama = (new ComprehensiveGlobalSearchProvider())->getResults('Siswa Audit Privasi');
        $matchedSiswa = $searchByNama?->getCategories()->get('Data Siswa') ?? collect();
        $this->assertNotEmpty($matchedSiswa);
        foreach ($matchedSiswa as $item) {
            $this->assertNotSame('081999888777', $item->details['Kontak'] ?? null);
        }

        $this->actingAs($this->admin);

        Livewire::test(ListSiswas::class)
            ->searchTable('Siswa Audit Privasi')
            ->assertSee('Siswa Audit Privasi')
            ->assertSee('081999888777')
            ->assertSee('345.678');

        $this->get('/behindpelita/siswas/create')->assertOk();
        $this->get("/behindpelita/siswas/{$siswa->id}/edit")
            ->assertOk()
            ->assertSee('081999888777');

        $this->get('/behindpelita/users')
            ->assertOk()
            ->assertSee('pembayaran-sticky-scroll-shell', false);
    }

    public function test_27_official_tentor_accounts_seeded_idempotently(): void
    {
        $expectedAccounts = [
            ['name' => 'Litasari Aldila Aribowo', 'email' => 'litasarialdila@gmail.com', 'password' => 'pelitalita'],
            ['name' => 'Dwi Fatul Oktafiani', 'email' => 'dwifatuloktafiani@gmail.com', 'password' => 'pelitadwifa'],
            ['name' => 'Vicky Zulfikar Adam', 'email' => 'vickyzulfikar550@gmail.com', 'password' => 'pelitavicky'],
            ['name' => 'Dwinanda Cahyaningtyas', 'email' => 'dwinnandachy@gmail.com', 'password' => 'pelitananda'],
            ['name' => 'Ika Putri Priyanti', 'email' => 'ikaputripriyanti@gmail.com', 'password' => 'pelitaiput'],
            ['name' => 'Wiwit Lestari', 'email' => 'wiwitlestari339@gmail.com', 'password' => 'pelitawiwit'],
            ['name' => 'Ning Imas Ati Zuhrotul Afifah', 'email' => 'work.nimas17@gmail.com', 'password' => 'pelitaimas'],
            ['name' => 'Nabila Zata Yumni', 'email' => 'nabilazatayumni2708@gmail.com', 'password' => 'pelitanabilazata'],
            ['name' => 'Laela Kurnia Nafitasari', 'email' => 'laelakurnianafitasari@gmail.com', 'password' => 'pelitalaela'],
            ['name' => 'Ulil Muwahiddah', 'email' => 'ulilmuwahiddah22@gmail.com', 'password' => 'pelitaulil'],
            ['name' => 'Ahmad Salim', 'email' => 'amadsalim609@gmail.com', 'password' => 'pelitasalim'],
            ['name' => 'Ika Hidayati', 'email' => 'ikahdyti@gmail.com', 'password' => 'pelitaika'],
            ['name' => 'Dika Puspa Ningrum', 'email' => 'dikapuspa15@gmail.com', 'password' => 'pelitadika'],
            ['name' => 'Alifia Sri Agustin', 'email' => 'alifiasriagustin03@gmail.com', 'password' => 'pelitaalifia'],
            ['name' => 'Galan Zhakaria Anwar', 'email' => 'galanzhakariaa@gmail.com', 'password' => 'pelitagalan'],
            ['name' => 'Nabila Hayu Prasetiyani', 'email' => 'hayu.nabila02@gmail.com', 'password' => 'pelitanabilahayu'],
            ['name' => 'Widiastuti', 'email' => 'widiastutiwidi311@gmail.com', 'password' => 'pelitawidi'],
            ['name' => 'Maulidia Fara Fiadillah', 'email' => 'farafiadillah@gmail.com', 'password' => 'pelitafara'],
            ['name' => 'Feli Dwi Andrianti', 'email' => 'duifel806@gmail.com', 'password' => 'pelitafeli'],
            ['name' => 'Nurdya Aprilia', 'email' => 'nurdyaaprilia@gmail.com', 'password' => 'pelitaapril'],
            ['name' => 'Ari Agus Andrianti', 'email' => 'aandrianti451@gmail.com', 'password' => 'pelitaari'],
            ['name' => 'Risyal Arief Arsyawan', 'email' => 'arief.arsyawan@gmail.com', 'password' => 'pelitaarsya'],
            ['name' => 'Rafi Rahmatulloh', 'email' => 'rafirhmatulloh29@gmail.com', 'password' => 'pelitarafi'],
            ['name' => 'Aida Rahma Safitri', 'email' => 'rrhmaxxy@gmail.com', 'password' => 'pelitaaida'],
            ['name' => 'Nadiya Munika Putri', 'email' => 'nadiyaamunikaa022@gmail.com', 'password' => 'pelitanadiya'],
            ['name' => 'Azza Milati Farda', 'email' => 'azzamilati@gmail.com', 'password' => 'pelitamila'],
            ['name' => 'Puji Fitri Setyaningsih', 'email' => 'pujifitri440@gmail.com', 'password' => 'pelitaningsih'],
        ];

        $this->assertCount(27, $expectedAccounts);

        foreach ($expectedAccounts as $account) {
            $user = User::whereRaw('LOWER(email) = ?', [strtolower($account['email'])])->first();
            $this->assertNotNull($user, "Akun {$account['email']} belum ter-seed.");
            $this->assertSame($account['name'], $user->name);
            $this->assertSame('TENTOR', strtoupper((string) $user->role));
            $this->assertTrue(Hash::check($account['password'], $user->password), "Password awal {$account['email']} tidak cocok.");
        }

        $sampleUser = User::whereRaw('LOWER(email) = ?', ['litasarialdila@gmail.com'])->firstOrFail();
        $sampleUser->update(['password' => Hash::make('password-baru-custom')]);

        $migration = require database_path('migrations/2026_12_18_000002_seed_real_tentor_and_admin_accounts.php');
        $migration->up();

        $reloaded = User::whereRaw('LOWER(email) = ?', ['litasarialdila@gmail.com'])->get();
        $this->assertCount(1, $reloaded);
        $this->assertTrue(Hash::check('password-baru-custom', $reloaded->first()->password));
    }
}
