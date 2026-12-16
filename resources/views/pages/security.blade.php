@extends('layouts.app')

@section('title', 'Drošības pārskats')

{{--
    Drošības pārskats: kā šajā projektā īstenots katrs OWASP Top 10:2025 punkts.
    Kodā visas attiecīgās vietas atrodamas, meklējot (Ctrl+Shift+F) tekstu "OWASP A0" vai "OWASP A10".
--}}

@section('content')
<h1>Drošības pārskats – OWASP Top 10:2025</h1>

<section class="card">
    <p>
        Šeit aprakstīts, kā <strong>tieši šajā projektā</strong> novērsts katrs OWASP Top 10:2025 risks:
        ar kādu rīku, kur tas atrodas kodā un kā to pārbaudīt.
        Kodā katra šāda vieta ir atzīmēta ar komentāru, kas sākas ar <code>OWASP A0x:2025</code>. Lai tās atrastu,
        VS Code nospiediet <code>Ctrl+Shift+F</code> un meklējiet <code>OWASP A0</code> vai <code>OWASP A10</code>.
    </p>
    <p>
        Lielākā daļa aizsardzību ir pārbaudīta arī ar <strong>automātiskajiem testiem</strong>
        (<code>tests/Feature/SecurityTest.php</code>, palaist ar <code>php artisan test</code>).
    </p>
    <ol class="toc">
        <li><a href="#a01">A01 – Bojāta piekļuves kontrole</a></li>
        <li><a href="#a02">A02 – Drošības nepareiza konfigurācija</a></li>
        <li><a href="#a03">A03 – Programmatūras piegādes ķēdes kļūmes</a></li>
        <li><a href="#a04">A04 – Kriptogrāfiskās kļūmes</a></li>
        <li><a href="#a05">A05 – Injekcija</a></li>
        <li><a href="#a06">A06 – Nedroša arhitektūra (dizains)</a></li>
        <li><a href="#a07">A07 – Autentifikācijas kļūmes</a></li>
        <li><a href="#a08">A08 – Programmatūras vai datu integritātes kļūmes</a></li>
        <li><a href="#a09">A09 – Drošības žurnalēšanas un brīdināšanas kļūmes</a></li>
        <li><a href="#a10">A10 – Izņēmuma situāciju nepareiza apstrāde</a></li>
    </ol>
</section>

{{-- ============================== A01 ============================== --}}
<section class="card owasp-item" id="a01">
    <h2>A01:2025 – Bojāta piekļuves kontrole (Broken Access Control)</h2>

    <h3>Kā risks novērsts</h3>
    <ul>
        <li><strong>Laravel middleware</strong> maršrutu līmenī: <code>guest</code> (reģistrācija/pieteikšanās), <code>auth</code> (profils, pieteikumi), paša veidots <code>admin</code> (administratora sadaļa).</li>
        <li><strong>Laravel Policy</strong> <code>TicketPolicy</code> pret IDOR: pieteikumu drīkst atvērt tikai tā īpašnieks vai administrators; statusu mainīt – tikai administrators. Pēc noklusējuma viss ir aizliegts (403).</li>
        <li>Pieteikumu saraksts tiek atlasīts caur attiecību <code>$request->user()->tickets()</code> – SQL vaicājumā vienmēr ir <code>WHERE user_id = &lt;mans ID&gt;</code>.</li>
        <li>Profila darbības vienmēr attiecas uz <code>$request->user()</code> (no sesijas), nevis uz ID no URL vai formas.</li>
        <li><strong>CSRF aizsardzība</strong>: visām formām ir <code>@@csrf</code> marķieris, ko pārbauda Laravel middleware <code>ValidateCsrfToken</code>; iziešana ir POST, nevis saite; sesijas sīkdatne <code>SameSite=strict</code>.</li>
    </ul>

    <h3>Kur tas ir kodā</h3>
    <ul>
        <li><code>routes/web.php</code> – maršrutu grupas ar <code>middleware('guest' | 'auth' | 'admin')</code></li>
        <li><code>app/Policies/TicketPolicy.php</code> → <code>view()</code>, <code>updateStatus()</code></li>
        <li><code>app/Http/Controllers/TicketController.php</code> → <code>index()</code> (filtrēts saraksts), <code>show()</code> (<code>Gate::authorize('view', $ticket)</code>)</li>
        <li><code>app/Http/Middleware/EnsureUserIsAdmin.php</code> → <code>handle()</code>; reģistrēts <code>bootstrap/app.php</code> kā <code>admin</code></li>
        <li><code>app/Http/Controllers/AdminTicketController.php</code> → <code>updateStatus()</code></li>
        <li><code>resources/views/layouts/app.blade.php</code> – iziešanas forma ar <code>@@csrf</code></li>
    </ul>

    <h3>Kā to pārbaudīt</h3>
    <ul>
        <li>Neesot pieteicies, atvērt <code>/pieteikumi</code> → <em>pāradresē uz /pieteikties</em>.</li>
        <li>Lietotājs A izveido pieteikumu (piem., #1). Pieteikties kā lietotājs B un atvērt <code>/pieteikumi/1</code> → <em>lapa „403 Piekļuve liegta”</em>, drošības žurnālā ieraksts „Piekļuve liegta (politika)”.</li>
        <li>Parastam lietotājam atvērt <code>/admin/pieteikumi</code> → <em>403</em>.</li>
        <li>Pārlūka DevTools (F12 → Elements) izdzēst formas slēpto lauku <code>_token</code> un iesniegt → <em>lapa „419 Sesija ir beigusies”</em>.</li>
    </ul>
</section>

{{-- ============================== A02 ============================== --}}
<section class="card owasp-item" id="a02">
    <h2>A02:2025 – Drošības nepareiza konfigurācija (Security Misconfiguration)</h2>

    <h3>Kā risks novērsts</h3>
    <ul>
        <li><code>APP_DEBUG=false</code> – kļūdu gadījumā netiek rādīts steka izsekojums, SQL vai failu ceļi.</li>
        <li>Paša veidots middleware <strong>SecurityHeaders</strong> katrai atbildei pievieno drošības galvenes: <code>Content-Security-Policy</code> (skripti/stili tikai no mūsu servera), <code>X-Frame-Options: DENY</code> (clickjacking), <code>X-Content-Type-Options: nosniff</code>, <code>Referrer-Policy</code>, <code>Permissions-Policy</code>, HTTPS gadījumā <code>Strict-Transport-Security</code>; noņem <code>X-Powered-By</code>.</li>
        <li>Sesijas sīkdatne: <code>HttpOnly</code> (nav pieejama JavaScript), <code>SameSite=strict</code>, šifrēta.</li>
        <li>Fails <code>.env</code> ar noslēpumiem ir <code>.gitignore</code> – nenonāk GitHub. Tīmekļa serveris rāda tikai mapi <code>public/</code>.</li>
        <li>Administratora parole nav ierakstīta kodā: to iestata no <code>.env</code> (<code>ADMIN_PASSWORD</code>). Ja vērtība ir tukša, tiek ģenerēta nejauša parole. <em>Ierobežojums:</em> ērtībai <code>.env.example</code> ir zināma noklusētā parole, ko ražošanā obligāti jānomaina vai jāatstāj tukšu.</li>
        <li>Pašu kļūdu lapas latviski (403, 404, 405, 419, 429, 500, 503).</li>
    </ul>

    <h3>Kur tas ir kodā</h3>
    <ul>
        <li><code>app/Http/Middleware/SecurityHeaders.php</code> → <code>handle()</code>; pievienots globāli <code>bootstrap/app.php</code> (<code>$middleware->append(...)</code>)</li>
        <li><code>.env.example</code> – <code>APP_DEBUG</code>, <code>SESSION_*</code> iestatījumi</li>
        <li><code>database/seeders/DatabaseSeeder.php</code> → <code>run()</code></li>
        <li><code>resources/views/errors/*.blade.php</code>, <code>.gitignore</code></li>
    </ul>

    <h3>Kā to pārbaudīt</h3>
    <ul>
        <li>F12 → Network → atvērt jebkuru lapu → Response Headers → <em>redzamas visas iepriekš minētās galvenes, nav X-Powered-By</em>.</li>
        <li>Atvērt <code>/neeksiste</code> → <em>latviska 404 lapa bez tehniskas informācijas</em>.</li>
        <li>F12 → Application → Cookies → <em>sesijas sīkdatnei atzīmēts HttpOnly un SameSite=Strict</em>.</li>
    </ul>
</section>

{{-- ============================== A03 ============================== --}}
<section class="card owasp-item" id="a03">
    <h2>A03:2025 – Programmatūras piegādes ķēdes kļūmes (Software Supply Chain Failures)</h2>

    <h3>Kā risks novērsts</h3>
    <ul>
        <li><strong>Composer</strong> un fails <code>composer.lock</code>: visas atkarības piesaistītas precīzām versijām ar kontrolsummām – katrā datorā tiek instalēts tieši tas pats kods.</li>
        <li><code>composer audit</code> pārbauda atkarības pret zināmo ievainojamību datubāzi.</li>
        <li><strong>GitHub Dependabot</strong> reizi nedēļā automātiski piedāvā atkarību atjauninājumus; <strong>GitHub Actions</strong> darbplūsma pie katra <code>push</code> palaiž <code>composer audit</code>, <code>composer validate</code> un testus.</li>
        <li>Minimāls atkarību skaits: tikai <code>laravel/framework</code> un <code>laravel/tinker</code>; nav npm/JavaScript atkarību un nav ārēju CDN – CSS ir mūsu pašu fails, un CSP neļauj ielādēt svešus skriptus.</li>
        <li><code>composer.json</code> → <code>config.allow-plugins</code>: Composer drīkst palaist tikai skaidri atļautus spraudņus.</li>
    </ul>

    <h3>Kur tas ir kodā</h3>
    <ul>
        <li><code>composer.json</code>, <code>composer.lock</code></li>
        <li><code>.github/dependabot.yml</code>, <code>.github/workflows/security.yml</code></li>
        <li><code>resources/views/layouts/app.blade.php</code> – tikai lokāls <code>/css/app.css</code></li>
    </ul>

    <h3>Kā to pārbaudīt</h3>
    <ul>
        <li>Terminālī <code>composer audit</code> → <em>„No security vulnerability advisories found.”</em></li>
        <li>Terminālī <code>composer validate</code> → <em>„./composer.json is valid”</em>.</li>
        <li>Pēc koda augšupielādes GitHub → cilne <em>Actions</em> → <em>darbplūsma „Drošības pārbaudes” ir zaļa</em>.</li>
    </ul>
</section>

{{-- ============================== A04 ============================== --}}
<section class="card owasp-item" id="a04">
    <h2>A04:2025 – Kriptogrāfiskās kļūmes (Cryptographic Failures)</h2>

    <h3>Kā risks novērsts</h3>
    <ul>
        <li><strong>Paroles</strong> tiek glabātas tikai kā <strong>bcrypt</strong> jaucējvērtības (12 raundi) – Laravel <code>'hashed'</code> cast.</li>
        <li><strong>Tālruņa numurs</strong> (personas dati) datubāzē glabājas <strong>šifrēts</strong> ar AES-256-CBC + HMAC (Laravel <code>'encrypted'</code> cast, atslēga <code>APP_KEY</code>).</li>
        <li>Sesijas dati šifrēti (<code>SESSION_ENCRYPT=true</code>), visas sīkdatnes šifrē un paraksta Laravel <code>EncryptCookies</code> middleware.</li>
        <li><code>APP_KEY</code> katrā instalācijā tiek ģenerēts no jauna (<code>php artisan key:generate</code>) un netiek glabāts git.</li>
        <li>Ražošanas vidē visas saites tiek veidotas ar <code>https://</code>, un pa HTTPS tiek sūtīta HSTS galvene.</li>
        <li>Ja <code>ADMIN_PASSWORD</code> nav norādīts, administratora parole tiek ģenerēta ar kriptogrāfiski drošu <code>Str::password()</code>.</li>
        <li><em>Ierobežojums:</em> lokāli <code>php artisan serve</code> darbojas pa HTTP (bez TLS); ražošanā jāizmanto HTTPS un <code>SESSION_SECURE_COOKIE=true</code>.</li>
    </ul>

    <h3>Kur tas ir kodā</h3>
    <ul>
        <li><code>app/Models/User.php</code> → <code>casts()</code> (<code>'password' => 'hashed'</code>)</li>
        <li><code>app/Models/Ticket.php</code> → <code>casts()</code> (<code>'phone' => 'encrypted'</code>)</li>
        <li><code>app/Providers/AppServiceProvider.php</code> → <code>boot()</code> (<code>URL::forceScheme('https')</code>)</li>
        <li><code>app/Http/Middleware/SecurityHeaders.php</code> → <code>handle()</code> (HSTS); <code>.env.example</code> (<code>BCRYPT_ROUNDS</code>, <code>SESSION_ENCRYPT</code>)</li>
    </ul>

    <h3>Kā to pārbaudīt</h3>
    <ul>
        <li>Terminālī <code>php artisan tinker</code> un ievadīt <code>DB::table('users')->value('password')</code> → <em>vērtība sākas ar <code>$2y$12$</code>, nevis atklāts teksts</em>.</li>
        <li>Tur pat <code>DB::table('tickets')->value('phone')</code> → <em>gara šifrēta virkne (<code>eyJpdiI6...</code>)</em>, bet pieteikuma lapā tālrunis redzams normāli.</li>
        <li>F12 → Application → Cookies → <em>sīkdatņu vērtības ir šifrētas virknes</em>.</li>
    </ul>
</section>

{{-- ============================== A05 ============================== --}}
<section class="card owasp-item" id="a05">
    <h2>A05:2025 – Injekcija (Injection)</h2>

    <h3>Kā risks novērsts</h3>
    <ul>
        <li><strong>SQL injekcija:</strong> visi vaicājumi caur <strong>Eloquent ORM</strong> / Query Builder, kas izmanto PDO sagatavotos vaicājumus ar parametriem. Kodā nav <code>DB::raw()</code> ar lietotāja datiem. Administratora filtra vērtība tiek pārbaudīta pret balto sarakstu.</li>
        <li><strong>XSS:</strong> Blade <code>@{{ }}</code> automātiski aizstāj <code>&lt; &gt; &amp; "</code> ar HTML entītijām; neapstrādātā izvade <code>@{!! !!}</code> projektā netiek izmantota. Ziņojuma rindu pārnesumus saglabā CSS (<code>white-space: pre-wrap</code>). Papildu slānis – <strong>Content-Security-Policy</strong> bez <code>'unsafe-inline'</code>.</li>
        <li><strong>Servera puses validācija</strong> ar Laravel Validator: prioritāte/kategorija/statuss tikai no baltā saraksta (<code>Rule::in</code>), tālrunis pēc regulārās izteiksmes, lietotājvārds – <code>alpha_dash</code>, visiem laukiem garuma ierobežojumi.</li>
        <li>Lietotne nepalaiž čaulas komandas un nelieto <code>eval</code>/<code>unserialize</code> ar lietotāja datiem.</li>
    </ul>

    <h3>Kur tas ir kodā</h3>
    <ul>
        <li><code>app/Http/Controllers/TicketController.php</code> → <code>store()</code> (validācija + Eloquent)</li>
        <li><code>app/Http/Controllers/AdminTicketController.php</code> → <code>index()</code> (filtra baltais saraksts)</li>
        <li><code>app/Http/Controllers/AuthController.php</code> → <code>register()</code></li>
        <li><code>resources/views/tickets/show.blade.php</code>, <code>app/Http/Middleware/SecurityHeaders.php</code></li>
    </ul>

    <h3>Kā to pārbaudīt</h3>
    <ul>
        <li>Izveidot pieteikumu ar tematu <code>&lt;script&gt;alert('XSS')&lt;/script&gt;</code> → <em>teksts parādās kā parasts teksts, logs neuznirst</em>.</li>
        <li>Pieteikties ar lietotājvārdu <code>' OR '1'='1</code> un jebkādu paroli → <em>„Nepareizs lietotājvārds vai parole.”</em></li>
        <li>F12 rediģēt prioritātes radio pogas vērtību uz <code>augsta' OR 1=1 --</code> un iesniegt → <em>„Izvēlētā "prioritāte" vērtība nav derīga.”</em></li>
        <li>Administratoram atvērt <code>/admin/pieteikumi?statuss=' OR 1=1 --</code> → <em>filtrs tiek ignorēts, kļūdas nav</em>.</li>
    </ul>
</section>

{{-- ============================== A06 ============================== --}}
<section class="card owasp-item" id="a06">
    <h2>A06:2025 – Nedroša arhitektūra / dizains (Insecure Design)</h2>

    <h3>Kā risks novērsts</h3>
    <ul>
        <li><strong>Aizliegts pēc noklusējuma</strong> un <strong>mazāko privilēģiju princips</strong>: divas lomas (lietotājs / administrators); statusu, īpašnieku un lomu nosaka tikai serveris.</li>
        <li><strong>Aizsardzība vairākos slāņos:</strong> maršruta middleware + Policy + filtrēts vaicājums + <code>$fillable</code>.</li>
        <li><strong>Biznesa limiti</strong> ar Laravel <code>RateLimiter</code>: max 3 pieteikumi minūtē un 20 dienā vienam lietotājam; max 10 pieteikšanās/reģistrācijas pieprasījumi minūtē no vienas IP.</li>
        <li><strong>Atkārtota autentifikācija</strong> kritiskām darbībām: paroles maiņai un konta dzēšanai jāievada pašreizējā parole.</li>
        <li>Visiem ievades laukiem ir maksimālais garums (piem., ziņojums ≤ 5000 simboli) – nevar „piepildīt” datubāzi.</li>
        <li>Drošības prasības pierakstītas kā <strong>automātiskie testi</strong> (<code>tests/Feature/SecurityTest.php</code>), tāpēc tās nevar nemanot „salauzt”.</li>
    </ul>

    <h3>Kur tas ir kodā</h3>
    <ul>
        <li><code>app/Providers/AppServiceProvider.php</code> → <code>boot()</code> (<code>RateLimiter::for('auth' | 'tickets')</code>)</li>
        <li><code>routes/web.php</code> – <code>throttle:auth</code>, <code>throttle:tickets</code></li>
        <li><code>app/Http/Controllers/ProfileController.php</code> → <code>updatePassword()</code>, <code>destroy()</code></li>
        <li><code>tests/Feature/SecurityTest.php</code></li>
    </ul>

    <h3>Kā to pārbaudīt</h3>
    <ul>
        <li>Vienas minūtes laikā iesniegt 4 pieteikumus → <em>4. reizē lapa „429 Pārāk daudz pieprasījumu”</em>.</li>
        <li>Profilā mēģināt dzēst kontu ar nepareizu paroli → <em>„Parole nav pareiza.”, konts netiek dzēsts</em>.</li>
        <li>Terminālī <code>php artisan test</code> → <em>visi testi „passed”</em>.</li>
    </ul>
</section>

{{-- ============================== A07 ============================== --}}
<section class="card owasp-item" id="a07">
    <h2>A07:2025 – Autentifikācijas kļūmes (Authentication Failures)</h2>

    <h3>Kā risks novērsts</h3>
    <ul>
        <li><strong>Paroles politika</strong> (Laravel <code>Password</code> rule): min. 10 simboli, lielie + mazie burti, cipari, simboli, un <code>uncompromised()</code> – pārbaude HaveIBeenPwned datubāzē (uz serveri sūta tikai 5 SHA-1 simbolus – k-anonimitāte).</li>
        <li><strong>Brute-force aizsardzība:</strong> pēc 5 neveiksmīgiem mēģinājumiem konkrētam lietotājvārdam no vienas IP – bloķēšana uz 60 s (<code>RateLimiter</code>) + <code>throttle:auth</code> uz IP.</li>
        <li><strong>Vienāds kļūdas paziņojums</strong> neeksistējošam lietotājam un nepareizai parolei – nevar uzzināt, kuri konti eksistē.</li>
        <li><strong>Sesijas drošība:</strong> <code>session()->regenerate()</code> pēc pieteikšanās (session fixation), <code>invalidate()</code> pēc iziešanas, sesija beidzas pēc 30 min neaktivitātes un aizverot pārlūku.</li>
        <li>Pēc paroles maiņas tiek <strong>izdzēstas visas pārējās sesijas</strong> (citās ierīcēs).</li>
        <li>Administratora parole nav kodā (tikai <code>.env</code>), un datubāzē tā glabājas tikai kā bcrypt jaucējvērtība. Lokālajai palaišanai paredzēto noklusēto paroli ražošanā jānomaina.</li>
        <li><em>Ierobežojums:</em> divfaktoru autentifikācija (2FA) nav ieviesta; ja nav interneta, HaveIBeenPwned pārbaude tiek izlaista (pārējie noteikumi paliek spēkā).</li>
    </ul>

    <h3>Kur tas ir kodā</h3>
    <ul>
        <li><code>app/Http/Controllers/AuthController.php</code> → <code>register()</code>, <code>login()</code>, <code>logout()</code></li>
        <li><code>app/Providers/AppServiceProvider.php</code> → <code>boot()</code> (<code>Password::defaults(...)</code>)</li>
        <li><code>app/Http/Controllers/ProfileController.php</code> → <code>updatePassword()</code>, <code>destroy()</code></li>
        <li><code>.env.example</code> – <code>SESSION_LIFETIME=30</code>, <code>SESSION_EXPIRE_ON_CLOSE=true</code></li>
    </ul>

    <h3>Kā to pārbaudīt</h3>
    <ul>
        <li>Reģistrēties ar paroli <code>parole123</code> → <em>kļūdas par lielajiem burtiem un simboliem</em>.</li>
        <li>Reģistrēties ar paroli <code>Password123!</code> (ar internetu) → <em>„Šī parole ir atrasta publiskās datu noplūdēs.”</em></li>
        <li>6 reizes ievadīt nepareizu paroli → <em>„Pārāk daudz neveiksmīgu mēģinājumu. Mēģiniet vēlreiz pēc N sekundēm.”</em> (pat ar pareizo paroli).</li>
        <li>Pieteikties divos pārlūkos, vienā nomainīt paroli, otrā atjaunot lapu → <em>otrā pārlūkā lietotājs ir izrakstīts</em>.</li>
    </ul>
</section>

{{-- ============================== A08 ============================== --}}
<section class="card owasp-item" id="a08">
    <h2>A08:2025 – Programmatūras vai datu integritātes kļūmes (Software or Data Integrity Failures)</h2>

    <h3>Kā risks novērsts</h3>
    <ul>
        <li><strong>Masveida piešķiršanas aizsardzība</strong> (Eloquent <code>$fillable</code>): lauki <code>is_admin</code>, <code>user_id</code> un <code>status</code> nav aizpildāmi no formas datiem; kontrolieri saglabā tikai validētos laukus.</li>
        <li><strong>Sīkdatņu integritāte:</strong> Laravel visas sīkdatnes šifrē un paraksta ar HMAC – mainīta sīkdatne tiek noraidīta.</li>
        <li><strong>Šifrēto lauku integritāte:</strong> <code>'encrypted'</code> cast pārbauda MAC – mainīti dati datubāzē netiek „klusi” pieņemti.</li>
        <li><strong>CSRF marķieri</strong> garantē, ka datu izmaiņas nāk no mūsu formām.</li>
        <li><strong>Koda integritāte:</strong> <code>composer.lock</code> kontrolsummas; GitHub Actions pārbauda kodu pirms tā izmantošanas.</li>
    </ul>

    <h3>Kur tas ir kodā</h3>
    <ul>
        <li><code>app/Models/User.php</code> → <code>$fillable</code>; <code>app/Models/Ticket.php</code> → <code>$fillable</code>, <code>casts()</code></li>
        <li><code>app/Http/Controllers/TicketController.php</code> → <code>store()</code> (<code>$request->user()->tickets()->create($data)</code>)</li>
        <li><code>app/Http/Controllers/AdminTicketController.php</code> → <code>updateStatus()</code></li>
    </ul>

    <h3>Kā to pārbaudīt</h3>
    <ul>
        <li>F12 reģistrācijas formai pievienot <code>&lt;input name="is_admin" value="1"&gt;</code> un reģistrēties → <em>konts izveidots, bet izvēlnē nav „Visi pieteikumi (admin)”</em>.</li>
        <li>Jauna pieteikuma formai pievienot <code>&lt;input name="user_id" value="1"&gt;</code> un <code>&lt;input name="status" value="atrisinats"&gt;</code> → <em>pieteikums pieder jums, statuss „Iesniegts”</em>.</li>
        <li>F12 → Application → Cookies → nomainīt vienu simbolu sesijas sīkdatnē un atjaunot lapu → <em>jūs esat izrakstīts</em>.</li>
    </ul>
</section>

{{-- ============================== A09 ============================== --}}
<section class="card owasp-item" id="a09">
    <h2>A09:2025 – Drošības žurnalēšanas un brīdināšanas kļūmes (Security Logging and Alerting Failures)</h2>

    <h3>Kā risks novērsts</h3>
    <ul>
        <li>Paša veidota klase <strong>SecurityLog</strong> raksta drošības notikumus atsevišķā Laravel žurnāla kanālā <code>security</code> (fails <code>storage/logs/security-GGGG-MM-DD.log</code>, glabājas 90 dienas).</li>
        <li>Tiek reģistrēts: reģistrācija, veiksmīga/neveiksmīga pieteikšanās, bloķēšana, iziešana, lietotājvārda/paroles maiņa, konta dzēšana, pieteikuma izveide, administratora statusa maiņa, 403 piekļuves liegumi, 429 limitu pārsniegšana.</li>
        <li>Katram ierakstam: laiks, lietotāja ID, IP adrese, pārlūks. <strong>Paroles un sesiju ID netiek žurnalētas.</strong></li>
        <li><strong>Brīdināšana:</strong> nopietni notikumi (konta bloķēšana pēc brute-force) tiek reģistrēti ar līmeni <code>ALERT</code>, ko ražošanā var novirzīt uz e-pastu/Slack (Laravel <code>slack</code> žurnāla draiveris).</li>
        <li>Neparedzētās kļūdas ar pilnu informāciju – <code>storage/logs/laravel.log</code>.</li>
        <li><em>Ierobežojums:</em> lokāli brīdinājumi tiek tikai ierakstīti failā, netiek sūtīti.</li>
    </ul>

    <h3>Kur tas ir kodā</h3>
    <ul>
        <li><code>app/Support/SecurityLog.php</code> → <code>info()</code>, <code>warning()</code>, <code>alert()</code></li>
        <li><code>config/logging.php</code> → kanāls <code>'security'</code></li>
        <li>Izsaukumi: <code>AuthController</code>, <code>ProfileController</code>, <code>TicketController</code>, <code>AdminTicketController</code>, <code>EnsureUserIsAdmin</code>, <code>bootstrap/app.php</code> (403/429)</li>
    </ul>

    <h3>Kā to pārbaudīt</h3>
    <ul>
        <li>Ievadīt nepareizu paroli, tad atvērt <code>storage/logs/security-{{ now()->format('Y-m-d') }}.log</code> → <em>rinda <code>local.WARNING: Neveiksmīga pieteikšanās {"user_id":null,"ip":"127.0.0.1",...,"username":"..."}</code></em>.</li>
        <li>6 reizes nepareiza parole → <em>rinda ar <code>local.ALERT: Pieteikšanās bloķēta...</code></em></li>
        <li>Atvērt svešu pieteikumu → <em>rinda <code>WARNING: Piekļuve liegta (politika)</code></em>.</li>
    </ul>
</section>

{{-- ============================== A10 ============================== --}}
<section class="card owasp-item" id="a10">
    <h2>A10:2025 – Izņēmuma situāciju nepareiza apstrāde (Mishandling of Exceptional Conditions)</h2>

    <h3>Kā risks novērsts</h3>
    <ul>
        <li>Laravel izņēmumu apstrādātājs + <code>APP_DEBUG=false</code>: lietotājs redz tikai pašu veidotu, saprotamu kļūdas lapu; tehniskā informācija nonāk tikai žurnālā.</li>
        <li><strong>„Fail closed”</strong>: Policy un <code>admin</code> middleware, ja nav skaidras atļaujas (arī ja lietotājs ir <code>null</code>), atgriež 403 – nekad „atļauj kļūdas gadījumā”.</li>
        <li>Konta dzēšana notiek <strong>DB transakcijā</strong> – kļūdas gadījumā nepaliek daļēji dzēsti dati.</li>
        <li>Nepareiza ievade nerada kļūdu, bet atgriež formu ar paziņojumu; paroles lauki pēc kļūdas netiek saglabāti sesijā.</li>
        <li>Maršrutos <code>whereNumber('ticket')</code> + route model binding: neeksistējošs vai nederīgs ID → 404, nevis servera kļūda.</li>
        <li>Īpašas lapas 419 (beidzies CSRF marķieris) un 429 (limits) ar skaidru norādi, ko darīt.</li>
    </ul>

    <h3>Kur tas ir kodā</h3>
    <ul>
        <li><code>bootstrap/app.php</code> → <code>withExceptions(...)</code></li>
        <li><code>resources/views/errors/</code> – <code>403</code>, <code>404</code>, <code>405</code>, <code>419</code>, <code>429</code>, <code>500</code>, <code>503</code></li>
        <li><code>app/Http/Controllers/ProfileController.php</code> → <code>destroy()</code> (<code>DB::transaction</code>)</li>
        <li><code>routes/web.php</code> – <code>whereNumber</code></li>
    </ul>

    <h3>Kā to pārbaudīt</h3>
    <ul>
        <li>Atvērt <code>/pieteikumi/999999</code> vai <code>/pieteikumi/abc</code> → <em>404 lapa</em>.</li>
        <li>Atvērt formu, F12 → Application → izdzēst sesijas sīkdatni, iesniegt formu → <em>lapa „419 Sesija ir beigusies”</em>.</li>
        <li>Apturēt serveri, pārdēvēt <code>database/database.sqlite</code>, palaist serveri un atvērt <code>/pieteikties</code> → <em>„500 Servera kļūda” bez tehniskām detaļām</em>; <code>storage/logs/laravel.log</code> satur pilnu kļūdu. (Pēc tam failu pārdēvēt atpakaļ.)</li>
    </ul>
</section>
@endsection
