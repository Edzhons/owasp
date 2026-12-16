<?php

namespace Database\Factories;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Testa pieteikumu ģenerators (izmanto testos).
 *
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'email' => fake()->safeEmail(),
            'phone' => '+371 20000000',
            'subject' => fake()->sentence(4),
            'category' => 'tehniska',
            'priority' => 'videja',
            'message' => fake()->paragraph(),
        ];
    }
}
