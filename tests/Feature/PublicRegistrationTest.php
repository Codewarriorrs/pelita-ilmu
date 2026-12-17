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

    public function test_public_registration_enforces_tk_sd_smp_sma_class_and_program_rules(): void
    {
        // TK: PAUD rejected, TK A accepted
        $this->post('/daftar', $this->basePayload([
            'jenjang' => 'TK',
            'kelas' => 'PAUD',
            'minat_program' => 'TK',
            'mata_pelajaran' => [],
        ]))->assertSessionHasErrors('kelas');

        $this->post('/daftar', $this->basePayload([
            'nama_lengkap' => 'Siswa TK A Valid',
            'jenjang' => 'TK',
            'kelas' => 'TK A',
            'minat_program' => 'TK',
            'mata_pelajaran' => [],
        ]))->assertRedirect(route('pendaftaran'));

        // SD Kelas 6: accepts SD Kelas 6 & SD Khusus TKA, rejects SD Kelas 1-5
        $this->post('/daftar', $this->basePayload([
            'jenjang' => 'SD',
            'kelas' => 'Kelas 6 SD',
            'minat_program' => 'SD Kelas 1-5',
            'mata_pelajaran' => [],
        ]))->assertSessionHasErrors('minat_program');

        $this->post('/daftar', $this->basePayload([
            'nama_lengkap' => 'Siswa SD Enam TKA',
            'jenjang' => 'SD',
            'kelas' => 'Kelas 6 SD',
            'minat_program' => 'SD Khusus TKA',
            'mata_pelajaran' => [],
        ]))->assertRedirect(route('pendaftaran'));

        // SMP Kelas 7: rejects TKA; Kelas 8: accepts TKA
        $this->post('/daftar', $this->basePayload([
            'jenjang' => 'SMP',
            'kelas' => 'Kelas 7 SMP',
            'minat_program' => 'SMP TKA 1 Mapel',
            'mata_pelajaran' => ['TKA Matematika SMP'],
        ]))->assertSessionHasErrors('minat_program');

        $this->post('/daftar', $this->basePayload([
            'nama_lengkap' => 'Siswa SMP Delapan TKA',
            'jenjang' => 'SMP',
            'kelas' => 'Kelas 8 SMP',
            'minat_program' => 'SMP TKA 1 Mapel',
            'mata_pelajaran' => ['TKA Matematika SMP'],
        ]))->assertRedirect(route('pendaftaran'));

        // SMA Kelas 12: 5 Reguler + 7 UTBK (total 12 mapel) harus diterima
        $this->post('/daftar', $this->basePayload([
            'jenjang' => 'SMA',
            'kelas' => 'Kelas 12 SMA',
            'minat_program' => 'SMA 12 Reguler 5 + UTBK 7',
            'mata_pelajaran' => [
                'Matematika Wajib', 'Fisika', 'Kimia', 'Biologi', 'Bahasa Inggris',
                'PU (Penalaran Umum)', 'PPU (Pengetahuan & Pemahaman Umum)', 'PBM (Pemahaman Bacaan & Menulis)',
                'PK (Pengetahuan Kuantitatif)', 'Literasi B. Indonesia', 'Literasi B. Inggris', 'Penalaran Matematika (PM)',
            ],
        ]))->assertRedirect(route('pendaftaran'));

        // SMA Kelas 10 & 11: reject UTBK program & UTBK mapel
        $this->post('/daftar', $this->basePayload([
            'jenjang' => 'SMA',
            'kelas' => 'Kelas 10 SMA',
            'minat_program' => 'SMA Kelas 12 / UTBK',
            'mata_pelajaran' => ['PU (Penalaran Umum)'],
        ]))->assertSessionHasErrors('minat_program');

        $this->post('/daftar', $this->basePayload([
            'jenjang' => 'SMA',
            'kelas' => 'Kelas 11 SMA',
            'minat_program' => 'SMA 1 Mapel',
            'mata_pelajaran' => ['PU (Penalaran Umum)'],
        ]))->assertSessionHasErrors('mata_pelajaran');
    }

    public function test_privat_registration_leaves_default_spp_null_for_admin_manual_entry(): void
    {
        $this->post('/daftar', $this->basePayload([
            'nama_lengkap' => 'Siswa Privat Manual',
            'jenjang' => 'SMA',
            'kelas' => 'Kelas 11 SMA',
            'kategori_kelas' => 'Privat',
            'minat_program' => 'SMA 1 Mapel',
            'mata_pelajaran' => ['Fisika'],
        ]))->assertRedirect(route('pendaftaran'));

        $record = Pendaftaran::where('nama_lengkap', 'Siswa Privat Manual')->firstOrFail();
        $this->assertNull(\App\Filament\Resources\PendaftaranResource::resolveDefaultSpp($record));
    }

    public function test_admin_edit_pendaftaran_uses_structured_options_preserves_legacy_and_renders_sticky_scrollbar(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Edit Pendaftaran Test',
            'email' => 'admin.edit.pendaftaran@pelitailmu.id',
            'role' => 'ADMIN',
            'tanggal_daftar' => now(),
        ]);
        $admin->syncRoles(['ADMIN']);
        $this->actingAs($admin);

        $this->get('/behindpelita/pendaftarans')
            ->assertOk()
            ->assertSee('pembayaran-sticky-scroll-shell', false)
            ->assertSee('Geser Horizontal Tabel');

        $legacy = Pendaftaran::create([
            'nama_lengkap' => 'Siswa Legacy Edit Test',
            'nama_panggilan' => 'Legacy',
            'asal_sekolah' => 'SMPN 1 Semarang',
            'kelas' => 'Kelas 8 SMP',
            'kategori_kelas' => 'Reguler',
            'program_belajar' => 'SMP 2 Mapel',
            'pilihan_mapel' => ['Matematika', 'Bahasa Inggris'],
            'minat_program' => '[Kelas 8 SMP] Reguler - SMP 2 Mapel (Mapel: Matematika, Bahasa Inggris)',
            'paket_pendaftaran' => 'Dengan Kaos (+Rp70.000)',
            'ukuran_kaos' => 'XXL',
            'nomor_wa' => '081234567899',
            'status_tindak_lanjut' => 'BARU',
            'tanggal_masuk' => now(),
        ]);

        Livewire::test(\App\Filament\Resources\PendaftaranResource\Pages\EditPendaftaran::class, ['record' => $legacy->getKey()])
            ->assertFormFieldExists('minat_program')
            ->assertFormFieldExists('paket_pendaftaran')
            ->assertFormFieldExists('ukuran_kaos')
            ->assertFormFieldIsEnabled('minat_program')
            ->assertFormFieldIsEnabled('paket_pendaftaran')
            ->assertFormFieldIsEnabled('ukuran_kaos')
            ->assertSchemaStateSet([
                'minat_program' => '[Kelas 8 SMP] Reguler - SMP 2 Mapel (Mapel: Matematika, Bahasa Inggris)',
                'paket_pendaftaran' => 'Dengan Kaos (+Rp70.000)',
                'ukuran_kaos' => 'XXL',
            ])
            ->fillForm([
                'minat_program' => 'SMP 3 Mapel',
                'paket_pendaftaran' => 'Dengan Kaos (+Rp75.000)',
                'ukuran_kaos' => 'Dewasa M',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $legacy->fresh();
        $this->assertSame('SMP 3 Mapel', $fresh->minat_program);
        $this->assertSame('SMP 3 Mapel', $fresh->program_belajar);
        $this->assertSame('Dengan Kaos (+Rp75.000)', $fresh->paket_pendaftaran);
        $this->assertSame('Dewasa M', $fresh->ukuran_kaos);
    }

    public function test_accepted_pendaftaran_locks_paket_kaos_and_minat_program_on_ui_and_persistence(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Lock Test',
            'email' => 'admin.lock.test@pelitailmu.id',
            'role' => 'ADMIN',
            'tanggal_daftar' => now(),
        ]);
        $admin->syncRoles(['ADMIN']);
        $this->actingAs($admin);

        $accepted = Pendaftaran::create([
            'nama_lengkap' => 'Siswa Diterima Terkunci',
            'nama_panggilan' => 'Terkunci',
            'asal_sekolah' => 'SMAN 1 Semarang',
            'kelas' => 'Kelas 11 SMA',
            'kategori_kelas' => 'Reguler',
            'program_belajar' => 'SMA 2 Mapel',
            'pilihan_mapel' => ['Fisika', 'Kimia'],
            'minat_program' => '[Kelas 11 SMA] Reguler - SMA 2 Mapel (Mapel: Fisika, Kimia)',
            'paket_pendaftaran' => 'Dengan Kaos (+Rp75.000)',
            'ukuran_kaos' => 'Dewasa L',
            'nomor_wa' => '081999888777',
            'status_tindak_lanjut' => 'DITERIMA',
            'tanggal_masuk' => now(),
        ]);

        Livewire::test(\App\Filament\Resources\PendaftaranResource\Pages\EditPendaftaran::class, ['record' => $accepted->getKey()])
            ->assertFormFieldIsDisabled('minat_program')
            ->assertFormFieldIsDisabled('paket_pendaftaran')
            ->assertFormFieldIsDisabled('ukuran_kaos')
            ->assertFormFieldIsEnabled('nama_panggilan')
            ->set('data.minat_program', 'TK')
            ->set('data.paket_pendaftaran', 'Hanya Pendaftaran')
            ->set('data.ukuran_kaos', 'Kids XS')
            ->fillForm([
                'nama_panggilan' => 'Panggilan Baru',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $afterFormSave = $accepted->fresh();
        $this->assertSame('Panggilan Baru', $afterFormSave->nama_panggilan);
        $this->assertSame('[Kelas 11 SMA] Reguler - SMA 2 Mapel (Mapel: Fisika, Kimia)', $afterFormSave->minat_program);
        $this->assertSame('Dengan Kaos (+Rp75.000)', $afterFormSave->paket_pendaftaran);
        $this->assertSame('Dewasa L', $afterFormSave->ukuran_kaos);

        $afterFormSave->update([
            'minat_program' => 'TK',
            'paket_pendaftaran' => 'Hanya Pendaftaran',
            'ukuran_kaos' => null,
            'asal_sekolah' => 'SMAN 2 Semarang',
        ]);

        $afterDirectUpdate = $accepted->fresh();
        $this->assertSame('SMAN 2 Semarang', $afterDirectUpdate->asal_sekolah);
        $this->assertSame('[Kelas 11 SMA] Reguler - SMA 2 Mapel (Mapel: Fisika, Kimia)', $afterDirectUpdate->minat_program);
        $this->assertSame('Dengan Kaos (+Rp75.000)', $afterDirectUpdate->paket_pendaftaran);
        $this->assertSame('Dewasa L', $afterDirectUpdate->ukuran_kaos);
    }

    public function test_resolve_default_spp_matches_flyer_reguler_utbk_and_paket_hemat_and_official_contacts(): void
    {
        $makeRecord = static fn (array $attrs): Pendaftaran => new Pendaftaran(array_merge([
            'kategori_kelas' => 'Reguler',
            'pilihan_mapel' => [],
        ], $attrs));

        // TK, SD 1-5, SD 6, SD Khusus TKA
        $this->assertSame(195000, \App\Filament\Resources\PendaftaranResource::resolveDefaultSpp($makeRecord(['program_belajar' => 'TK'])));
        $this->assertSame(195000, \App\Filament\Resources\PendaftaranResource::resolveDefaultSpp($makeRecord(['program_belajar' => 'SD Kelas 1-5'])));
        $this->assertSame(250000, \App\Filament\Resources\PendaftaranResource::resolveDefaultSpp($makeRecord(['program_belajar' => 'SD Kelas 6'])));
        $this->assertSame(160000, \App\Filament\Resources\PendaftaranResource::resolveDefaultSpp($makeRecord(['program_belajar' => 'SD Khusus TKA'])));

        // SMP 3/4/5 Mapel
        $this->assertSame(240000, \App\Filament\Resources\PendaftaranResource::resolveDefaultSpp($makeRecord(['program_belajar' => 'SMP 3 Mapel'])));
        $this->assertSame(290000, \App\Filament\Resources\PendaftaranResource::resolveDefaultSpp($makeRecord(['program_belajar' => 'SMP 4 Mapel'])));
        $this->assertSame(340000, \App\Filament\Resources\PendaftaranResource::resolveDefaultSpp($makeRecord(['program_belajar' => 'SMP 5 Mapel'])));

        // SMA 1-5 Mapel
        $this->assertSame(130000, \App\Filament\Resources\PendaftaranResource::resolveDefaultSpp($makeRecord(['program_belajar' => 'SMA 1 Mapel'])));
        $this->assertSame(220000, \App\Filament\Resources\PendaftaranResource::resolveDefaultSpp($makeRecord(['program_belajar' => 'SMA 2 Mapel'])));
        $this->assertSame(290000, \App\Filament\Resources\PendaftaranResource::resolveDefaultSpp($makeRecord(['program_belajar' => 'SMA 3 Mapel'])));
        $this->assertSame(350000, \App\Filament\Resources\PendaftaranResource::resolveDefaultSpp($makeRecord(['program_belajar' => 'SMA 4 Mapel'])));
        $this->assertSame(400000, \App\Filament\Resources\PendaftaranResource::resolveDefaultSpp($makeRecord(['program_belajar' => 'SMA 5 Mapel'])));

        // UTBK Saja (1..7 subtes)
        $utbkList = ['PU', 'PPU', 'PBM', 'PK', 'Lit Indo', 'Lit Inggris', 'PM'];
        $expectedStandalone = [1 => 130000, 2 => 230000, 3 => 320000, 4 => 410000, 5 => 490000, 6 => 570000, 7 => 640000];
        foreach ($expectedStandalone as $count => $price) {
            $this->assertSame($price, \App\Filament\Resources\PendaftaranResource::resolveDefaultSpp($makeRecord([
                'program_belajar' => 'SMA Kelas 12 / UTBK',
                'pilihan_mapel' => array_slice($utbkList, 0, $count),
            ])));
        }

        // Paket Hemat Reguler + UTBK: 1 Reg (130k) + 1 UTBK (+120k) = 250k; 2 Reg (220k) + 3 UTBK (+280k) = 500k; 5 Reg (400k) + 7 UTBK (+500k) = 900k
        $this->assertSame(250000, \App\Filament\Resources\PendaftaranResource::resolveDefaultSpp($makeRecord([
            'program_belajar' => 'SMA 12 Reguler 1 + UTBK 1',
            'pilihan_mapel' => ['Matematika Wajib', 'PU'],
        ])));
        $this->assertSame(500000, \App\Filament\Resources\PendaftaranResource::resolveDefaultSpp($makeRecord([
            'program_belajar' => 'SMA 12 Reguler 2 + UTBK 3',
            'pilihan_mapel' => ['Matematika Wajib', 'Fisika', 'PU', 'PPU', 'PM'],
        ])));
        $this->assertSame(900000, \App\Filament\Resources\PendaftaranResource::resolveDefaultSpp($makeRecord([
            'program_belajar' => 'SMA 12 Reguler 5 + UTBK 7',
            'pilihan_mapel' => array_merge(['Matematika Wajib', 'Fisika', 'Kimia', 'Biologi', 'Bahasa Inggris'], $utbkList),
        ])));

        // SMP Kelas 7 harus menolak TKA, sedangkan Kelas 8 menerima TKA
        $this->post('/daftar', $this->basePayload([
            'jenjang' => 'SMP',
            'kelas' => 'Kelas 7 SMP',
            'minat_program' => 'SMP 1 Mapel',
            'mata_pelajaran' => ['TKA'],
        ]))->assertSessionHasErrors('mata_pelajaran');

        $this->post('/daftar', $this->basePayload([
            'nama_lengkap' => 'Siswa SMP Delapan Reg Plus TKA',
            'jenjang' => 'SMP',
            'kelas' => 'Kelas 8 SMP',
            'minat_program' => 'SMP 3 Mapel',
            'mata_pelajaran' => ['Matematika', 'IPA', 'TKA'],
        ]))->assertRedirect(route('pendaftaran'));

        // Landing page kontak & alamat resmi (bebas kontak dummy)
        $this->get('/')
            ->assertOk()
            ->assertSee('089624601717')
            ->assertSee('085866455553')
            ->assertSee('Bu Lita')
            ->assertSee('Jl. Rorojonggrang XV No. 6, RT 05 RW 10 Manyaran, Semarang')
            ->assertDontSee('081 234 567 890');
    }
}
