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
     * Administratora kontam NAV noklusētas paroles (piem., "admin/admin").
     * Ja .env failā ir norādīts ADMIN_PASSWORD, izmanto to; citādi katru
     * reizi tiek ģenerēta jauna, nejauša 20 simbolu parole, kas tiek
     * parādīta TIKAI konsolē. Komanda `php artisan db:seed` palaista
     * atkārtoti, atiestata administratora paroli.
     * ===================================================================
     */
    public function run(): void
    {
        $password = env('ADMIN_PASSWORD') ?: Str::password(20);

        $admin = User::firstOrNew(['username' => 'admin']);
        $admin->email = 'admin@example.test';
        $admin->password = $password;
        $admin->is_admin = true;   // iestatām tieši, jo is_admin nav $fillable
        $admin->save();

        $this->command?->info('Administratora konts:');
        $this->command?->info('  lietotājvārds: admin');
        $this->command?->info('  parole:        '.$password);
        $this->command?->warn('Saglabājiet šo paroli! Tā vairs netiks parādīta.');
    }
}
