<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Monolog\Handler\NullHandler;

abstract class TestCase extends BaseTestCase
{
    /** Ko "atbild" HaveIBeenPwned API testos (tukšs = parole nav noplūdusi). */
    protected string $pwnedResponse = '';

    protected function setUp(): void
    {
        parent::setUp();

        // Testos nesūtām pieprasījumus uz HaveIBeenPwned – atbilde "parole nav noplūdusi".
        Http::preventStrayRequests();
        Http::fake(['api.pwnedpasswords.com/*' => fn () => Http::response($this->pwnedResponse, 200)]);

        // Testi neraksta īstajā drošības žurnālā.
        config(['logging.channels.security' => ['driver' => 'monolog', 'handler' => NullHandler::class]]);
    }
}
