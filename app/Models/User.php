<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    /*
     * ===================================================================
     * OWASP A08:2025 – Programmatūras vai datu integritātes kļūmes
     * OWASP A01:2025 – Bojāta piekļuves kontrole
     * -------------------------------------------------------------------
     * Masveida piešķiršanas (mass assignment) aizsardzība.
     * Tikai šos laukus drīkst aizpildīt no formas datiem ar User::create()
     * vai ->update(). Lauks 'is_admin' šeit NAV, tāpēc lietotājs nevar
     * sev piešķirt administratora tiesības, pievienojot formai
     * slēptu lauku is_admin=1.
     * ===================================================================
     */
    protected $fillable = ['username', 'email', 'password'];

    /*
     * Šie lauki nekad netiek iekļauti, kad modelis tiek pārvērsts masīvā/JSON
     * (piem., ja kādreiz tiktu atgriezts API atbildē).
     */
    protected $hidden = ['password', 'remember_token'];

    /*
     * ===================================================================
     * OWASP A04:2025 – Kriptogrāfiskās kļūmes
     * -------------------------------------------------------------------
     * 'hashed' cast: parole, piešķirot to modelim, automātiski tiek
     * sajaukta ar bcrypt (BCRYPT_ROUNDS=12 failā .env). Datubāzē nekad
     * nenonāk atklāta teksta parole.
     * ===================================================================
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    /** Lietotāja pieteikumi. */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function isAdmin(): bool
    {
        return $this->is_admin === true;
    }
}
