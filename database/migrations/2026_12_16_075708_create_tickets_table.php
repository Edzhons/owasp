<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pieteikumu tabula.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            // Katrs pieteikums pieder vienam lietotājam. Dzēšot lietotāju, dzēšas arī viņa pieteikumi.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->text('phone');                 // glabājas ŠIFRĒTS (sk. Ticket::casts), tāpēc text
            $table->string('subject', 120);
            $table->string('category', 20);
            $table->string('priority', 10);        // zema / videja / augsta
            $table->text('message');
            $table->string('status', 20)->default('iesniegts');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
