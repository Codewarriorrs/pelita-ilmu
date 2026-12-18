<?php

namespace App\Http\Requests;

use App\Rules\Turnstile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrationRequest extends FormRequest
{
    /**
     * Otorisasi request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitasi data sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('kelas') && !$this->filled('tingkat_kelas')) {
            $this->merge(['tingkat_kelas' => $this->input('kelas')]);
        }
        if ($this->filled('tingkat_kelas') && !$this->filled('kelas')) {
            $this->merge(['kelas' => $this->input('tingkat_kelas')]);
        }

        if ($this->filled('nomor_wali') && !$this->filled('no_telp_ortu')) {
            $this->merge(['no_telp_ortu' => $this->input('nomor_wali')]);
        }
        if ($this->filled('nama_wali') && !$this->filled('nama_ortu')) {
            $this->merge(['nama_ortu' => $this->input('nama_wali')]);
        }
        if ($this->filled('nomor_telepon_siswa') && !$this->filled('no_telp_siswa')) {
            $this->merge(['no_telp_siswa' => $this->input('nomor_telepon_siswa')]);
        }

        if ($this->filled('no_telp_siswa')) {
            $this->merge([
                'no_telp_siswa' => preg_replace('/[^\d]/', '', (string) $this->input('no_telp_siswa')),
            ]);
        }

        if ($this->filled('no_telp_ortu')) {
            $this->merge([
                'no_telp_ortu' => preg_replace('/[^\d]/', '', (string) $this->input('no_telp_ortu')),
            ]);
        }
    }

    /**
     * Aturan validasi server-side.
     */
    public function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'min:3', 'max:100', 'not_regex:/[0-9]/'],
            'nama_panggilan' => ['required', 'string', 'min:2', 'max:50', 'not_regex:/[0-9]/'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'asal_sekolah' => ['required', 'string', 'min:2', 'max:100'],
            'jenjang' => ['required', 'string', 'in:TK,SD,SMP,SMA'],
            'kelas' => ['required', 'string', 'max:50'],
            'tingkat_kelas' => ['nullable', 'string', 'max:50'],
            'kategori_kelas' => ['required', 'string', 'in:Reguler,Privat,KELOMPOK,PRIVAT'],
            'minat_program' => [
                'required',
                'string',
                'max:150',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $val = (string) $value;
                    if (! in_array($val, self::allAllowedPrograms(), true) && ! str_starts_with($val, 'SMA 12')) {
                        $fail('Pilihan program belajar tidak valid.');
                    }
                },
            ],
            'mata_pelajaran' => ['nullable', 'array', 'max:18'],
            'mata_pelajaran.*' => ['string', 'max:80'],
            'alamat_rumah' => ['required', 'string', 'min:5', 'max:255'],
            'nama_ortu' => ['required', 'string', 'min:3', 'max:100', 'not_regex:/[0-9]/'],
            'no_telp_ortu' => ['required', 'string', 'regex:/^[0-9]{9,15}$/'],
            'no_telp_siswa' => ['nullable', 'string', 'regex:/^[0-9]{9,15}$/'],
            'paket_pendaftaran' => ['required', 'string', 'in:Hanya Pendaftaran,Dengan Kaos (+Rp75.000),Dengan Kaos (+Rp70.000)'],
            'ukuran_kaos' => [
                'prohibited_unless:paket_pendaftaran,Dengan Kaos (+Rp75.000),Dengan Kaos (+Rp70.000)',
                'required_if:paket_pendaftaran,Dengan Kaos (+Rp75.000),Dengan Kaos (+Rp70.000)',
                'nullable',
                'string',
                'in:Kids XS,Kids S,Kids M,Kids L,Kids XL,Dewasa XS,Dewasa S,Dewasa M,Dewasa L,Dewasa XL,Dewasa 2XL,S,M,L,XL,XXL',
            ],
            'website_address' => ['nullable', 'max:0', 'prohibited'],
            'cf-turnstile-response' => Rule::when(Turnstile::isEnabled(), ['required', new Turnstile()]),
        ];
    }

    /**
     * Daftar tingkat kelas resmi per jenjang.
     *
     * @return array<string, list<string>>
     */
    private static function allowedKelasByJenjang(): array
    {
        return [
            'TK' => ['TK A', 'TK B'],
            'SD' => ['Kelas 1 SD', 'Kelas 2 SD', 'Kelas 3 SD', 'Kelas 4 SD', 'Kelas 5 SD', 'Kelas 6 SD'],
            'SMP' => ['Kelas 7 SMP', 'Kelas 8 SMP', 'Kelas 9 SMP'],
            'SMA' => ['Kelas 10 SMA', 'Kelas 11 SMA', 'Kelas 12 SMA', 'Alumni / Gap Year (Persiapan UTBK)'],
        ];
    }

    /**
     * Daftar seluruh nilai program belajar non-dinamis yang diizinkan.
     *
     * @return list<string>
     */
    private static function allAllowedPrograms(): array
    {
        return [
            'TK',
            'SD Kelas 1-5',
            'SD Kelas 6',
            'SD Khusus TKA',
            'SMP 1 Mapel',
            'SMP 2 Mapel',
            'SMP 3 Mapel',
            'SMP 4 Mapel',
            'SMP 5 Mapel',
            'SMP 6 Mapel',
            'SMP TKA 1 Mapel',
            'SMP TKA 2 Mapel',
            'SMA 1 Mapel',
            'SMA 2 Mapel',
            'SMA 3 Mapel',
            'SMA 4 Mapel',
            'SMA 5 Mapel',
            'SMA 6 Mapel',
            'SMA TKA 1 Mapel',
            'SMA TKA 2 Mapel',
            'SMA Kelas 12 / UTBK',
        ];
    }

    /**
     * Cek kecocokan kombinasi jenjang, tingkat kelas, dan program belajar.
     */
    private static function isProgramAllowedForKelas(string $jenjang, string $kelas, string $program): bool
    {
        if ($jenjang === 'TK') {
            return in_array($kelas, ['TK A', 'TK B'], true) && $program === 'TK';
        }

        if ($jenjang === 'SD') {
            if ($kelas === 'Kelas 6 SD') {
                return in_array($program, ['SD Kelas 6', 'SD Khusus TKA'], true);
            }

            return in_array($program, ['SD Kelas 1-5', 'SD Khusus TKA'], true);
        }

        if ($jenjang === 'SMP') {
            $reguler = ['SMP 1 Mapel', 'SMP 2 Mapel', 'SMP 3 Mapel', 'SMP 4 Mapel', 'SMP 5 Mapel', 'SMP 6 Mapel'];
            if ($kelas === 'Kelas 7 SMP') {
                return in_array($program, $reguler, true);
            }

            return in_array($program, array_merge($reguler, ['SMP TKA 1 Mapel', 'SMP TKA 2 Mapel']), true);
        }

        if ($jenjang === 'SMA') {
            if (in_array($kelas, ['Kelas 12 SMA', 'Alumni / Gap Year (Persiapan UTBK)'], true)) {
                return $program === 'SMA Kelas 12 / UTBK' || str_starts_with($program, 'SMA 12');
            }

            $reguler = ['SMA 1 Mapel', 'SMA 2 Mapel', 'SMA 3 Mapel', 'SMA 4 Mapel', 'SMA 5 Mapel', 'SMA 6 Mapel'];
            if ($kelas === 'Kelas 11 SMA') {
                return in_array($program, array_merge($reguler, ['SMA TKA 1 Mapel', 'SMA TKA 2 Mapel']), true);
            }

            return in_array($program, $reguler, true);
        }

        return false;
    }

    /**
     * Custom validation hook untuk memastikan kombinasi kelas/program valid dan jumlah mapel PERSIS sesuai paket.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $jenjang = (string) $this->input('jenjang', '');
            $kelas = (string) $this->input('kelas', '');
            $program = (string) $this->input('minat_program', '');
            $mapels = $this->input('mata_pelajaran', []);

            $allowedKelas = self::allowedKelasByJenjang()[$jenjang] ?? [];
            if ($jenjang !== '' && ! in_array($kelas, $allowedKelas, true)) {
                $validator->errors()->add(
                    'kelas',
                    "Tingkat kelas {$kelas} tidak valid untuk jenjang {$jenjang}."
                );

                return;
            }

            if ($program !== '' && ! self::isProgramAllowedForKelas($jenjang, $kelas, $program)) {
                $validator->errors()->add(
                    'minat_program',
                    "Program {$program} tidak tersedia untuk {$kelas}."
                );

                return;
            }

            if (str_contains($program, 'SMA 12') || $program === 'SMA Kelas 12 / UTBK') {
                $actualCount = is_array($mapels) ? count($mapels) : 0;
                if ($actualCount < 1) {
                    $validator->errors()->add(
                        'mata_pelajaran',
                        'Untuk Kelas 12 / Alumni, silakan pilih minimal 1 mata pelajaran Reguler atau UTBK.'
                    );
                }

                return;
            }

            $utbkOnlyNames = [
                'PU',
                'PPU',
                'PBM',
                'PK',
                'Lit Indo',
                'Lit Inggris',
                'PM',
                'PU (Penalaran Umum)',
                'PPU (Pengetahuan & Pemahaman Umum)',
                'PBM (Pemahaman Bacaan & Menulis)',
                'PK (Pengetahuan Kuantitatif)',
                'Literasi B. Indonesia',
                'Literasi B. Inggris',
                'Penalaran Matematika (PM)',
                'Penalaran Umum',
                'Pengetahuan dan Pemahaman Umum',
                'Kemampuan Memahami Bacaan dan Menulis',
                'Pengetahuan Kuantitatif',
                'Literasi Bahasa Indonesia',
                'Literasi Bahasa Inggris',
                'Penalaran Matematika',
            ];
            if (is_array($mapels)) {
                foreach ($mapels as $m) {
                    $mStr = trim((string) $m);
                    if (str_starts_with($mStr, 'UTBK:') || in_array($mStr, $utbkOnlyNames, true)) {
                        $validator->errors()->add(
                            'mata_pelajaran',
                            'Mata pelajaran UTBK hanya tersedia untuk Kelas 12 SMA dan Alumni / Gap Year.'
                        );

                        return;
                    }

                    if ($jenjang === 'SMP' && $kelas === 'Kelas 7 SMP' && (strcasecmp($mStr, 'TKA') === 0 || str_starts_with(strtoupper($mStr), 'TKA '))) {
                        $validator->errors()->add(
                            'mata_pelajaran',
                            'Mata pelajaran TKA SMP hanya tersedia untuk Kelas 8 dan Kelas 9 SMP.'
                        );

                        return;
                    }
                }
            }

            if (preg_match('/(\d+)\s*Mapel/i', $program, $match)
                || preg_match('/UTBK\+Reg\s*(\d+)/i', $program, $match)
                || preg_match('/UTBK\s*(\d+)/i', $program, $match)
                || preg_match('/TKA\s*(\d+)/i', $program, $match)) {
                $requiredCount = (int) $match[1];
                $actualCount = is_array($mapels) ? count($mapels) : 0;

                if ($actualCount !== $requiredCount) {
                    $validator->errors()->add(
                        'mata_pelajaran',
                        "Untuk pilihan paket {$program}, Anda wajib memilih tepat {$requiredCount} mata pelajaran (saat ini terpilih: {$actualCount})."
                    );
                }
            }
        });
    }

    /**
     * Pesan validasi dalam bahasa Indonesia.
     */
    public function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap calon siswa wajib diisi.',
            'nama_lengkap.not_regex' => 'Nama lengkap calon siswa tidak boleh mengandung angka.',
            'nama_panggilan.required' => 'Nama panggilan calon siswa wajib diisi.',
            'nama_panggilan.not_regex' => 'Nama panggilan calon siswa tidak boleh mengandung angka.',
            'tanggal_lahir.required' => 'Tanggal lahir calon siswa wajib diisi.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'asal_sekolah.required' => 'Asal sekolah calon siswa wajib diisi.',
            'kelas.required' => 'Kelas calon siswa wajib diisi.',
            'minat_program.required' => 'Silakan pilih program bimbingan belajar.',
            'alamat_rumah.required' => 'Alamat rumah tempat tinggal wajib diisi.',
            'nama_ortu.required' => 'Nama orang tua / wali wajib diisi.',
            'nama_ortu.not_regex' => 'Nama orang tua / wali tidak boleh mengandung angka.',
            'no_telp_ortu.required' => 'Nomor WhatsApp orang tua wajib diisi untuk konfirmasi pendaftaran.',
            'no_telp_ortu.regex' => 'Nomor WhatsApp orang tua harus berupa angka (9 - 15 digit).',
            'no_telp_siswa.regex' => 'Nomor telepon/WhatsApp siswa harus berupa angka (9 - 15 digit).',
            'paket_pendaftaran.required' => 'Pilihan biaya pendaftaran (Langkah 5) wajib dipilih.',
            'ukuran_kaos.required_if' => 'Ukuran kaos wajib dipilih jika memilih opsi pendaftaran dengan kaos.',
            'website_address.prohibited' => 'Aktivitas bot terdeteksi.',
            'cf-turnstile-response.required' => 'Silakan selesaikan verifikasi keamanan (Cloudflare Turnstile) terlebih dahulu.',
        ];
    }
}
