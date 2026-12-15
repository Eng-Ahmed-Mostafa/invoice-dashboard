<?php

namespace Database\Seeders;

use App\Models\Client;
use Database\Seeders\Concerns\ResolvesDemoOwner;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    use ResolvesDemoOwner;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $owner = $this->demoOwner();

        if (! $owner) {
            $this->command?->warn('No user to own the demo clients - skipping. Set ADMIN_EMAIL/ADMIN_PASSWORD or register a user first.');

            return;
        }

        Client::factory()->count(50)->create(['user_id' => $owner->id]);
    }
}
