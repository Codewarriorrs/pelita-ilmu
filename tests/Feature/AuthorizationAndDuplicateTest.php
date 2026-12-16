<?php

namespace Tests\Feature;

use App\Filament\GlobalSearch\ComprehensiveGlobalSearchProvider;
use App\Filament\Resources\Kelompoks\Pages\CreateKelompok;
use App\Filament\Resources\MataPelajarans\Pages\CreateMataPelajaran;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\Kelompok;
use App\Models\MataPelajaran;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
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
}
