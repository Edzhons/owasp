# Pieteikumu sistēma: droša tīmekļa lietotne (OWASP Top 10:2025)

Praktiskais darbs "Droša tīmekļa lietotne". Šī ir pieteikumu sistēma, veidota ar **Laravel 13** un **SQLite** datubāzi. Lietotāji reģistrējas, iesniedz pieteikumus un redz tikai savus pieteikumus. Administrators redz visus pieteikumus un maina to statusu.

Lietotnē ir sadaļas **Sākumlapa**, **Reģistrēties / Pieteikties**, **Profils**, **Mani pieteikumi**, **Jauns pieteikums** un **Drošības pārskats**. Pēdējā aprakstīts, kā īstenots katrs OWASP Top 10:2025 punkts.

---

## 1. Kas jāuzstāda (vienreiz)

| Programma | Versija | Piezīmes |
|---|---|---|
| **PHP** | 8.3 vai jaunāka | Jābūt ieslēgtiem paplašinājumiem `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo` (Laragon tos ieslēdz automātiski) |
| **Composer** | 2.x | https://getcomposer.org |
| **VS Code** | jebkura | Ieteicamie paplašinājumi: *PHP Intelephense*, *Laravel Blade Snippets*, *SQLite Viewer* |

Node.js/npm **nav vajadzīgs**, jo lietotnei nav JavaScript atkarību.

Pārbaudīt var terminālī:

```bash
php -v
composer -V
php -m        # sarakstā jābūt pdo_sqlite
```

---

## 2. Palaišana VS Code

1. Lejupielādēt projektu (GitHub → **Code → Download ZIP**) un atarhivēt **vai** `git clone ...`.
2. VS Code: **File → Open Folder...** → atvērt projekta mapi (to, kurā ir fails `artisan`).
3. Atvērt termināli: **Terminal → New Terminal** (vai `` Ctrl+` ``).
4. **Pirmo reizi** palaist:

   ```bash
   composer setup
   ```

   Šī viena komanda (definēta `composer.json` → `scripts.setup`):
   - instalē PHP atkarības mapē `vendor/` (`composer install`);
   - izveido `.env` no `.env.example`;
   - ģenerē šifrēšanas atslēgu `APP_KEY`;
   - izveido datubāzes failu `database/database.sqlite` un tabulas (`php artisan migrate`);
   - izveido administratora kontu (`php artisan db:seed`).

   > ⚠️ Konsolē tiks parādīta **administratora parole** (lietotājvārds `admin`). Pierakstiet to, jo tā tiek ģenerēta nejauši un vairs netiek parādīta.
   > Ja parole aizmirsta, palaidiet `php artisan db:seed`, un tiks ģenerēta jauna.
   > Ja vēlaties savu paroli, pirms tam failā `.env` ierakstiet `ADMIN_PASSWORD=JūsuDrošāParole!1`.

5. Palaist serveri:

   ```bash
   php artisan serve
   ```

6. Pārlūkā atvērt **http://127.0.0.1:8000**

Nākamajās reizēs pietiek ar 5. un 6. soli. Serveri aptur ar `Ctrl+C`.

### Ja neizdodas

| Kļūda | Risinājums |
|---|---|
| `could not find driver` | Failā `php.ini` atkomentēt `extension=pdo_sqlite` un `extension=sqlite3` |
| `composer: command not found` | Uzstādīt Composer un restartēt VS Code |
| Lapa „500 Servera kļūda” | Skatīt `storage/logs/laravel.log`. Izstrādes laikā `.env` var uz brīdi iestatīt `APP_DEBUG=true` (pēc tam atpakaļ uz `false`) |
| Lapa „419 Sesija ir beigusies” | Atjaunot lapu (F5) un iesniegt formu vēlreiz |
| Gribu sākt ar tīru datubāzi | `php artisan migrate:fresh --seed` (dzēš **visus** datus) |

---

## 3. Testi

```bash
php artisan test
```

Fails `tests/Feature/SecurityTest.php` satur automātiskos testus katram OWASP punktam: piekļuves kontrole, galvenes, šifrēšana, XSS, limiti, brute-force bloķēšana, žurnalēšana, kļūdu lapas u.c.

Atkarību ievainojamību pārbaude (OWASP A03):

```bash
composer audit
```

---

## 4. Kur kas atrodas kodā

Visas ar drošību saistītās vietas kodā ir atzīmētas ar komentāru, kas sākas ar **`OWASP A0x:2025`**.
VS Code nospiediet `Ctrl+Shift+F` un meklējiet `OWASP A0` (vai `OWASP A10`).

```
routes/web.php                          visi URL un to piekļuves kontrole (guest / auth / admin / throttle)
bootstrap/app.php                       middleware reģistrācija, izņēmumu (kļūdu) apstrāde
app/
  Http/Controllers/
    PageController.php                  Sākumlapa, Drošības pārskats
    AuthController.php                  reģistrācija, pieteikšanās (brute-force aizsardzība), iziešana
    ProfileController.php               lietotājvārda/paroles maiņa, konta dzēšana
    TicketController.php                Mani pieteikumi, Jauns pieteikums, apskate
    AdminTicketController.php           administratora sadaļa (visi pieteikumi, statuss)
  Http/Middleware/
    SecurityHeaders.php                 drošības HTTP galvenes (CSP, X-Frame-Options...)
    EnsureUserIsAdmin.php               'admin' middleware
  Models/User.php, Models/Ticket.php    modeļi ($fillable, paroles jaukšana, tālruņa šifrēšana)
  Policies/TicketPolicy.php             kurš drīkst skatīt pieteikumu / mainīt statusu
  Providers/AppServiceProvider.php      paroles politika, pieprasījumu limiti
  Support/SecurityLog.php               drošības notikumu žurnāls
config/logging.php                      žurnāla kanāls 'security'
database/migrations/                    tabulu struktūra
database/seeders/DatabaseSeeder.php     administratora konts
resources/views/                        Blade skati (HTML), errors/ = kļūdu lapas
lang/lv/validation.php                  kļūdu paziņojumi latviski
public/css/app.css                      stils
tests/Feature/SecurityTest.php          drošības testi
.github/                                Dependabot + GitHub Actions (composer audit + testi)
storage/logs/                           laravel.log (kļūdas), security-GGGG-MM-DD.log (drošības notikumi)
```

---

## 5. Augšupielāde GitHub

Projekts jau ir git repozitorijs. Lai to augšupielādētu:

1. GitHub izveidot jaunu, **tukšu** repozitoriju (bez README).
2. Terminālī:

   ```bash
   git remote add origin https://github.com/<lietotajs>/<repozitorijs>.git
   git push -u origin main
   ```

Faili `.env`, `vendor/`, `database/database.sqlite` un žurnāli **netiek** augšupielādēti (`.gitignore`). Tieši tā tam jābūt, jo tie satur noslēpumus vai tiek ģenerēti ar `composer setup`.
