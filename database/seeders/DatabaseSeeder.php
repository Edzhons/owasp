<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /*
     * ===================================================================
     * OWASP A07:2025 – Autentifikācijas kļūmes
     * OWASP A02:2025 – Drošības nepareiza konfigurācija
     * -------------------------------------------------------------------
     * Administratora parole NAV ierakstīta kodā. Tā tiek ņemta no .env
     * (ADMIN_PASSWORD), tāpēc to var nomainīt, nemainot kodu. Ja
     * ADMIN_PASSWORD ir tukšs, tiek ģenerēta nejauša 20 simbolu parole
     * (kriptogrāfiski drošs Str::password()), kas tiek parādīta TIKAI konsolē.
     * Parole tiek saglabāta kā bcrypt jaucējvērtība (User::casts 'hashed').
     * Atkārtoti palaižot `php artisan db:seed`, parole tiek iestatīta no jauna.
     * ===================================================================
     */
    public function run(): void
    {
        $fromEnv = (string) env('ADMIN_PASSWORD', '');
        $password = $fromEnv !== '' ? $fromEnv : Str::password(20);

        $admin = User::firstOrNew(['username' => 'admin']);
        $admin->email = 'admin@example.test';
        $admin->password = $password;
        $admin->is_admin = true;   // iestatām tieši, jo is_admin nav $fillable
        $admin->save();

        $this->command?->info('Administratora konts: lietotājvārds "admin"');

        if ($fromEnv !== '') {
            $this->command?->info('  parole: kā norādīts .env failā (ADMIN_PASSWORD)');
        } else {
            $this->command?->info('  parole: '.$password);
            $this->command?->warn('Saglabājiet šo paroli! Tā vairs netiks parādīta.');
        }
    }
}
