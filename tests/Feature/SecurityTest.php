<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Mockery;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

/**
 * Automātiskie testi, kas pārbauda OWASP Top 10:2025 aizsardzības.
 * Palaist: php artisan test
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private const STRONG_PASSWORD = 'Drosa-Parole-2026!';

    private function validTicket(array $override = []): array
    {
        return array_merge([
            'email' => 'klients@example.test',
            'phone' => '+371 20000000',
            'subject' => 'Nestrādā internets',
            'category' => 'tehniska',
            'priority' => 'augsta',
            'message' => 'Kopš vakardienas nav interneta savienojuma.',
        ], $override);
    }

    // ---------------- A01 – Bojāta piekļuves kontrole ----------------

    public function test_a01_guest_is_redirected_to_login(): void
    {
        $this->get('/pieteikumi')->assertRedirect('/pieteikties');
        $this->get('/profils')->assertRedirect('/pieteikties');
        $this->get('/pieteikumi/jauns')->assertRedirect('/pieteikties');
    }

    public function test_a01_user_cannot_view_someone_elses_ticket(): void
    {
        $foreign = Ticket::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get("/pieteikumi/{$foreign->id}")
            ->assertForbidden();
    }

    public function test_a01_list_shows_only_own_tickets(): void
    {
        $me = User::factory()->create();
        Ticket::factory()->for($me)->create(['subject' => 'Mans pieteikums']);
        Ticket::factory()->create(['subject' => 'Sveša pieteikums']);

        $this->actingAs($me)->get('/pieteikumi')
            ->assertOk()
            ->assertSee('Mans pieteikums')
            ->assertDontSee('Sveša pieteikums');
    }

    public function test_a01_non_admin_cannot_access_admin_section(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->for($user)->create();

        $this->actingAs($user)->get('/admin/pieteikumi')->assertForbidden();
        $this->actingAs($user)->patch("/admin/pieteikumi/{$ticket->id}/statuss", ['status' => 'atrisinats'])->assertForbidden();
        $this->assertSame('iesniegts', $ticket->fresh()->status);
    }

    public function test_a01_admin_can_change_status(): void
    {
        $ticket = Ticket::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch("/admin/pieteikumi/{$ticket->id}/statuss", ['status' => 'atrisinats'])
            ->assertRedirect();

        $this->assertSame('atrisinats', $ticket->fresh()->status);
    }

    // ---------------- A08 – Masveida piešķiršana ----------------

    public function test_a08_registration_ignores_is_admin_field(): void
    {
        $this->post('/registreties', [
            'username' => 'hakeris',
            'email' => 'hakeris@example.test',
            'password' => self::STRONG_PASSWORD,
            'password_confirmation' => self::STRONG_PASSWORD,
            'is_admin' => 1,
        ])->assertRedirect('/pieteikumi');

        $this->assertFalse(User::where('username', 'hakeris')->first()->isAdmin());
    }

    public function test_a08_ticket_owner_and_status_cannot_be_forged(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($me)->post('/pieteikumi', $this->validTicket([
            'user_id' => $other->id,
            'status' => 'atrisinats',
        ]));

        $ticket = Ticket::first();
        $this->assertSame($me->id, $ticket->user_id);
        $this->assertSame('iesniegts', $ticket->status);
    }

    // ---------------- A02 – Drošības konfigurācija ----------------

    public function test_a02_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('X-Powered-By')
            ->assertHeader('Content-Security-Policy');
    }

    // ---------------- A04 – Kriptogrāfija ----------------

    public function test_a04_password_is_hashed_and_phone_is_encrypted(): void
    {
        $user = User::factory()->create(['password' => self::STRONG_PASSWORD]);
        $this->actingAs($user)->post('/pieteikumi', $this->validTicket());

        $rawUser = DB::table('users')->where('id', $user->id)->first();
        $rawTicket = DB::table('tickets')->first();

        $this->assertStringStartsWith('$2y$', $rawUser->password);       // bcrypt
        $this->assertStringNotContainsString('20000000', $rawTicket->phone); // šifrēts
        $this->assertSame('+371 20000000', Ticket::first()->phone);        // atšifrējas
    }

    // ---------------- A05 – Injekcija ----------------

    public function test_a05_html_in_ticket_is_escaped(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->for($user)->create(['subject' => '<script>alert(1)</script>']);

        $this->actingAs($user)->get("/pieteikumi/{$ticket->id}")
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_a05_invalid_priority_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/pieteikumi', $this->validTicket(['priority' => "augsta' OR 1=1 --"]))
            ->assertSessionHasErrors('priority');

        $this->assertSame(0, Ticket::count());
    }

    // ---------------- A06 – Nedroša arhitektūra ----------------

    public function test_a06_ticket_creation_is_rate_limited(): void
    {
        $this->actingAs(User::factory()->create());

        for ($i = 0; $i < 3; $i++) {
            $this->post('/pieteikumi', $this->validTicket())->assertRedirect();
        }

        $this->post('/pieteikumi', $this->validTicket())->assertStatus(429);
        $this->assertSame(3, Ticket::count());
    }

    // ---------------- A07 – Autentifikācija ----------------

    public function test_a07_weak_password_is_rejected(): void
    {
        $this->post('/registreties', [
            'username' => 'janis',
            'email' => 'janis@example.test',
            'password' => 'parole123',
            'password_confirmation' => 'parole123',
        ])->assertSessionHasErrors('password');
    }

    public function test_a07_leaked_password_is_rejected(): void
    {
        $hash = strtoupper(sha1(self::STRONG_PASSWORD));
        $this->pwnedResponse = substr($hash, 5).':1234';

        $this->post('/registreties', [
            'username' => 'janis',
            'email' => 'janis@example.test',
            'password' => self::STRONG_PASSWORD,
            'password_confirmation' => self::STRONG_PASSWORD,
        ])->assertSessionHasErrors('password');
    }

    public function test_a07_login_is_locked_after_five_failed_attempts(): void
    {
        User::factory()->create(['username' => 'anna', 'password' => self::STRONG_PASSWORD]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/pieteikties', ['username' => 'anna', 'password' => 'nepareiza'])
                ->assertSessionHasErrors(['username' => 'Nepareizs lietotājvārds vai parole.']);
        }

        // 6. mēģinājums – pat ar PAREIZU paroli – tiek bloķēts.
        $this->post('/pieteikties', ['username' => 'anna', 'password' => self::STRONG_PASSWORD])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_a07_same_error_for_unknown_user_and_wrong_password(): void
    {
        User::factory()->create(['username' => 'anna']);

        $this->post('/pieteikties', ['username' => 'neeksiste', 'password' => 'x'])
            ->assertSessionHasErrors(['username' => 'Nepareizs lietotājvārds vai parole.']);
        $this->post('/pieteikties', ['username' => 'anna', 'password' => 'x'])
            ->assertSessionHasErrors(['username' => 'Nepareizs lietotājvārds vai parole.']);
    }

    public function test_a07_password_change_requires_current_password(): void
    {
        $user = User::factory()->create(['password' => self::STRONG_PASSWORD]);

        $this->actingAs($user)->put('/profils/parole', [
            'current_password' => 'nepareiza',
            'password' => 'Jauna-Parole-2026!',
            'password_confirmation' => 'Jauna-Parole-2026!',
        ])->assertSessionHasErrorsIn('password', 'current_password');
    }

    public function test_a07_account_deletion_requires_password_and_removes_tickets(): void
    {
        $user = User::factory()->create(['password' => self::STRONG_PASSWORD]);
        Ticket::factory()->for($user)->create();

        $this->actingAs($user)->delete('/profils', ['current_password' => 'nepareiza'])
            ->assertSessionHasErrorsIn('delete', 'current_password');
        $this->assertNotNull($user->fresh());

        $this->actingAs($user)->delete('/profils', ['current_password' => self::STRONG_PASSWORD])
            ->assertRedirect('/');
        $this->assertNull($user->fresh());
        $this->assertSame(0, Ticket::count());
        $this->assertGuest();
    }

    // ---------------- A09 – Žurnalēšana ----------------

    /** Aizstāj drošības žurnālu ar "spiegu", lai varētu pārbaudīt, kas tajā ierakstīts. */
    private function spySecurityLog(): LoggerInterface
    {
        $logger = Mockery::spy(LoggerInterface::class);
        Log::shouldReceive('channel')->with('security')->andReturn($logger);

        return $logger;
    }

    public function test_a09_failed_login_is_logged(): void
    {
        $logger = $this->spySecurityLog();

        $this->post('/pieteikties', ['username' => 'kads', 'password' => 'x'])->assertRedirect();

        $logger->shouldHaveReceived('warning')->with('Neveiksmīga pieteikšanās', Mockery::on(
            fn ($context) => $context['username'] === 'kads' && ! isset($context['password'])
        ));
    }

    public function test_a09_forbidden_access_is_logged(): void
    {
        $foreign = Ticket::factory()->create();
        $logger = $this->spySecurityLog();

        $this->actingAs(User::factory()->create())->get("/pieteikumi/{$foreign->id}")->assertForbidden();

        $logger->shouldHaveReceived('warning')->with('Piekļuve liegta (politika)', Mockery::any());
    }

    // ---------------- A10 – Izņēmumu apstrāde ----------------

    public function test_a10_error_page_does_not_leak_details(): void
    {
        config(['app.debug' => false]);

        $this->get('/neeksistejosa-lapa')
            ->assertNotFound()
            ->assertSee('Lapa nav atrasta')
            ->assertDontSee('Symfony')
            ->assertDontSee('vendor');
    }
}
