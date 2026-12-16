@extends('layouts.app')

@section('title', 'Sākumlapa')

@section('content')
<h1>Pieteikumu sistēma</h1>

{{-- ===================== 1. Kas ir lietotne ===================== --}}
<section class="card">
    <h2>Kas ir šī lietotne?</h2>
    <p>
        Šī ir vienkārša <strong>pieteikumu (atbalsta pieprasījumu) sistēma</strong>, kas izstrādāta ar Laravel ietvaru,
        īpašu uzmanību pievēršot drošībai atbilstoši <strong>OWASP Top 10:2025</strong>. Lietotāji var reģistrēties,
        iesniegt pieteikumus (piemēram, par tehnisku problēmu vai rēķinu) un redzēt <strong>tikai savus</strong> pieteikumus.
        Administrators redz visus pieteikumus un var mainīt to statusu.
    </p>

    <h3>Kā to lietot?</h3>
    <ol>
        <li><a href="{{ route('register') }}">Reģistrējieties</a> – izvēlieties lietotājvārdu, norādiet e-pastu un drošu paroli.</li>
        <li>Pēc reģistrācijas jūs automātiski esat pieteicies. Nākamreiz izmantojiet <a href="{{ route('login') }}">Pieteikties</a>.</li>
        <li>Izvēlnē atveriet <strong>Jauns pieteikums</strong>, aizpildiet formu (e-pasts, tālrunis, temats, kategorija, prioritāte, ziņojums) un iesniedziet.</li>
        <li>Sadaļā <strong>Mani pieteikumi</strong> redzams jūsu pieteikumu saraksts un statuss; uzklikšķinot uz temata – pilna informācija.</li>
        <li>Sadaļā <strong>Profils</strong> var mainīt lietotājvārdu, paroli vai dzēst kontu.</li>
        <li>Administrators (konts <code>admin</code>, parole norādīta failā <code>.env</code> → <code>ADMIN_PASSWORD</code>) redz sadaļu <strong>Visi pieteikumi</strong> un maina pieteikumu statusus.</li>
        <li>Sadaļā <a href="{{ route('security') }}">Drošības pārskats</a> aprakstīts, kā lietotnē īstenots katrs OWASP Top 10 punkts.</li>
    </ol>
</section>

{{-- ===================== 2. Par Laravel ===================== --}}
<section class="card">
    <h2>Par ietvaru – Laravel</h2>
    <p>
        <strong>Laravel</strong> ir populārākais PHP tīmekļa ietvars (šajā projektā – Laravel {{ app()->version() }}).
        Ietvars dod gatavu struktūru un rīkus biežākajiem uzdevumiem – maršrutēšanai, darbam ar datubāzi,
        autentifikācijai, validācijai un drošībai –, tāpēc izstrādātājam nav tie jāraksta no nulles
        (un nav jāpieļauj tipiskās drošības kļūdas, ko pieļauj, rakstot "tīru PHP").
    </p>

    <table class="table info-table">
        <thead><tr><th>Iespēja</th><th>Kas tā ir?</th><th>Ko tā dod? (piemērs šajā projektā)</th></tr></thead>
        <tbody>
        <tr>
            <td><strong>MVC</strong></td>
            <td>Model–View–Controller arhitektūra: <em>modelis</em> strādā ar datiem, <em>skats</em> attēlo HTML, <em>kontrolieris</em> apstrādā pieprasījumu un savieno abus.</td>
            <td>Skaidri sadalīts kods: <code>app/Models/Ticket.php</code>, <code>resources/views/tickets/*.blade.php</code>, <code>app/Http/Controllers/TicketController.php</code>.</td>
        </tr>
        <tr>
            <td><strong>Routing</strong></td>
            <td>Maršrutēšana – nosaka, kurš kontroliera metode apstrādā kuru URL un HTTP metodi (GET, POST, PUT, DELETE).</td>
            <td>Visi lietotnes URL vienā failā <code>routes/web.php</code>; tur arī redzams, kuri maršruti prasa pieteikšanos.</td>
        </tr>
        <tr>
            <td><strong>Blade</strong></td>
            <td>Šablonu valoda HTML ģenerēšanai: izkārtojumi (<code>@@extends</code>), cikli (<code>@@foreach</code>), nosacījumi (<code>@@auth</code>, <code>@@can</code>).</td>
            <td><code>@{{ $mainigais }}</code> automātiski aizsargā pret XSS; <code>@@csrf</code> pievieno CSRF marķieri formām.</td>
        </tr>
        <tr>
            <td><strong>Eloquent ORM</strong></td>
            <td>Objektu–relāciju kartēšana: datubāzes tabulas tiek attēlotas kā PHP klases, rindas – kā objekti.</td>
            <td><code>$request->user()->tickets()->create($data)</code> – bez SQL rakstīšanas, ar sagatavotiem vaicājumiem (nav SQL injekcijas).</td>
        </tr>
        <tr>
            <td><strong>Migrations</strong></td>
            <td>Datubāzes struktūras "versiju kontrole" – tabulas apraksta PHP kodā, nevis veido ar roku.</td>
            <td><code>database/migrations/</code> – ar vienu komandu <code>php artisan migrate</code> jebkurā datorā izveido identisku datubāzi.</td>
        </tr>
        <tr>
            <td><strong>Seeders &amp; Factories</strong></td>
            <td>Sākotnējo un testa datu ģenerēšana.</td>
            <td><code>DatabaseSeeder</code> izveido administratora kontu ar paroli no <code>.env</code>; factories izmanto automātiskajos testos.</td>
        </tr>
        <tr>
            <td><strong>Middleware</strong></td>
            <td>Starpprogrammatūra – "filtri", caur kuriem iziet pieprasījums, pirms tas sasniedz kontrolieri (un atbilde – atpakaļceļā).</td>
            <td><code>auth</code> (tikai pieteikušies), <code>guest</code>, <code>admin</code>, <code>throttle</code> (limiti), <code>SecurityHeaders</code> (drošības galvenes).</td>
        </tr>
        <tr>
            <td><strong>Auth</strong></td>
            <td>Iebūvēta autentifikācija: pieteikšanās, sesijas, paroļu jaukšana (bcrypt), "kurš ir pieteicies".</td>
            <td><code>Auth::attempt()</code>, <code>Auth::login()</code>, <code>$request->user()</code> failā <code>AuthController.php</code>.</td>
        </tr>
        <tr>
            <td><strong>Authorization (Policies, Gates)</strong></td>
            <td>Autorizācija – nosaka, ko pieteicies lietotājs drīkst darīt ar konkrētu objektu.</td>
            <td><code>TicketPolicy::view()</code> neļauj atvērt cita lietotāja pieteikumu (403).</td>
        </tr>
        <tr>
            <td><strong>Validation</strong></td>
            <td>Ievades datu pārbaude ar deklaratīviem noteikumiem (<code>required</code>, <code>email</code>, <code>max:120</code>, <code>in:...</code>).</td>
            <td>Kļūdas automātiski parādās formā latviski (<code>lang/lv/validation.php</code>).</td>
        </tr>
        <tr>
            <td><strong>CSRF, Encryption, Hashing, Rate Limiting, Logging</strong></td>
            <td>Iebūvēti drošības rīki.</td>
            <td>Sīkāk – sadaļā <a href="{{ route('security') }}">Drošības pārskats</a>.</td>
        </tr>
        </tbody>
    </table>
</section>

{{-- ===================== 3. Artisan CLI ===================== --}}
<section class="card">
    <h2>Komandrinda – Artisan CLI</h2>
    <p>
        <strong>Artisan</strong> ir Laravel komandrindas rīks (fails <code>artisan</code> projekta saknē), ko palaiž ar <code>php artisan &lt;komanda&gt;</code>.
        <strong>Kāpēc tas vajadzīgs?</strong> Tas automatizē atkārtotus darbus: ģenerē failus pareizā vietā ar pareizu struktūru
        (nav jākopē "boilerplate"), pārvalda datubāzes migrācijas, palaiž izstrādes serveri un testus, tīra kešatmiņu.
        Tas ietaupa laiku un samazina kļūdu iespējamību, un visi komandas dalībnieki strādā vienādi.
        Visu komandu sarakstu parāda <code>php artisan list</code>, palīdzību par konkrētu – <code>php artisan help migrate</code>.
    </p>

    <table class="table info-table">
        <thead><tr><th>Komanda</th><th>Ko tā dara?</th></tr></thead>
        <tbody>
        <tr><td><code>php artisan serve</code></td><td>Palaiž iebūvēto izstrādes serveri (<code>http://127.0.0.1:8000</code>).</td></tr>
        <tr><td><code>php artisan migrate</code></td><td>Izpilda visas vēl neizpildītās migrācijas – izveido/maina tabulas.</td></tr>
        <tr><td><code>php artisan migrate:fresh --seed</code></td><td>Izdzēš VISAS tabulas, izveido tās no jauna un palaiž seeder (izstrādē – "tīra lapa").</td></tr>
        <tr><td><code>php artisan migrate:rollback</code></td><td>Atceļ pēdējo migrāciju grupu.</td></tr>
        <tr><td><code>php artisan db:seed</code></td><td>Palaiž seeder – šajā projektā izveido/atiestata administratora kontu.</td></tr>
        <tr><td><code>php artisan make:model Ticket -m</code></td><td>Izveido modeli (un ar <code>-m</code> – arī migrāciju).</td></tr>
        <tr><td><code>php artisan make:controller TicketController</code></td><td>Izveido kontroliera klasi.</td></tr>
        <tr><td><code>php artisan make:migration create_tickets_table</code></td><td>Izveido jaunu migrācijas failu.</td></tr>
        <tr><td><code>php artisan make:middleware SecurityHeaders</code></td><td>Izveido middleware klasi.</td></tr>
        <tr><td><code>php artisan make:policy TicketPolicy --model=Ticket</code></td><td>Izveido autorizācijas politiku.</td></tr>
        <tr><td><code>php artisan make:seeder</code> / <code>make:factory</code> / <code>make:test</code></td><td>Izveido seeder, factory vai testa klasi.</td></tr>
        <tr><td><code>php artisan route:list</code></td><td>Parāda visus maršrutus, to URL, nosaukumus un middleware – ērti, lai pārbaudītu piekļuves kontroli.</td></tr>
        <tr><td><code>php artisan key:generate</code></td><td>Ģenerē <code>APP_KEY</code> failā <code>.env</code> – atslēgu šifrēšanai un sīkdatņu parakstīšanai.</td></tr>
        <tr><td><code>php artisan test</code></td><td>Palaiž automātiskos testus (mapē <code>tests/</code>).</td></tr>
        <tr><td><code>php artisan tinker</code></td><td>Interaktīva PHP konsole ar ielādētu lietotni (piem., <code>App\Models\User::count()</code>).</td></tr>
        <tr><td><code>php artisan optimize:clear</code></td><td>Notīra konfigurācijas, maršrutu un skatu kešatmiņu (ja izmaiņas "neparādās").</td></tr>
        <tr><td><code>php artisan config:cache</code> / <code>route:cache</code></td><td>Kešo konfigurāciju/maršrutus ātrdarbībai ražošanas vidē.</td></tr>
        <tr><td><code>php artisan down</code> / <code>up</code></td><td>Ieslēdz/izslēdz apkopes režīmu (lietotāji redz lapu 503).</td></tr>
        <tr><td><code>php artisan about</code></td><td>Parāda lietotnes vides informāciju (versijas, draiveri, vai ieslēgts debug).</td></tr>
        </tbody>
    </table>
</section>
@endsection
