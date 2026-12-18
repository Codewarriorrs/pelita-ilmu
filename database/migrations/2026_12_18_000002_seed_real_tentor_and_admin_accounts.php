<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $accounts = [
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

        $hasSpatieTentor = Schema::hasTable('roles')
            && Schema::hasTable('model_has_roles')
            && Role::where('name', 'TENTOR')->exists();

        $now = now();

        foreach ($accounts as $account) {
            $email = strtolower(trim($account['email']));

            if (DB::table('users')->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                continue;
            }

            $userId = DB::table('users')->insertGetId([
                'name' => $account['name'],
                'email' => $email,
                'password' => Hash::make($account['password']),
                'role' => 'TENTOR',
                'email_verified_at' => $now,
                'tanggal_daftar' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($hasSpatieTentor) {
                User::find($userId)?->assignRole('TENTOR');
            }
        }
    }

    public function down(): void
    {
        //
    }
};
