<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    use HasFactory;

    /*
     * Atļautās vērtības (atslēga => nosaukums latviski).
     * Tās izmanto gan formā, gan validācijā (Rule::in), tāpēc citas
     * vērtības datubāzē nonākt nevar.
     */
    public const PRIORITIES = [
        'zema' => 'Zema',
        'videja' => 'Vidēja',
        'augsta' => 'Augsta',
    ];

    public const CATEGORIES = [
        'tehniska' => 'Tehniska problēma',
        'konts' => 'Konts un piekļuve',
        'rekini' => 'Rēķini un maksājumi',
        'cits' => 'Cits',
    ];

    public const STATUSES = [
        'iesniegts' => 'Iesniegts',
        'procesa' => 'Procesā',
        'atrisinats' => 'Atrisināts',
        'noraidits' => 'Noraidīts',
    ];

    /*
     * ===================================================================
     * OWASP A08:2025 – Programmatūras vai datu integritātes kļūmes
     * OWASP A01:2025 – Bojāta piekļuves kontrole
     * -------------------------------------------------------------------
     * Masveida piešķiršanas aizsardzība: 'user_id' un 'status' NAV šajā
     * sarakstā. Īpašnieku iestata kods (no autentificētā lietotāja), bet
     * statusu var mainīt tikai administrators. Ja lietotājs formai
     * pievieno user_id=5 vai status=atrisinats, šie lauki tiek ignorēti.
     * ===================================================================
     */
    protected $fillable = ['email', 'phone', 'subject', 'category', 'priority', 'message'];

    /*
     * ===================================================================
     * OWASP A04:2025 – Kriptogrāfiskās kļūmes
     * -------------------------------------------------------------------
     * 'encrypted' cast: tālruņa numurs (personas dati) datubāzē tiek
     * glabāts šifrēts ar AES-256-CBC + HMAC, izmantojot APP_KEY.
     * Ja kāds nozog database.sqlite failu, tālruņa numuri nav nolasāmi.
     * ===================================================================
     */
    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function priorityLabel(): string
    {
        return self::PRIORITIES[$this->priority] ?? $this->priority;
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
