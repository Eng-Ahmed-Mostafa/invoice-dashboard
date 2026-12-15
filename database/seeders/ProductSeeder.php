<?php

namespace Database\Seeders;

use App\Models\Product;
use Database\Seeders\Concerns\ResolvesDemoOwner;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    use ResolvesDemoOwner;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $owner = $this->demoOwner();

        if (! $owner) {
            $this->command?->warn('No user to own the demo products - skipping. Set ADMIN_EMAIL/ADMIN_PASSWORD or register a user first.');

            return;
        }

        Product::factory()
            ->count(100)
            ->create([
                'user_id' => $owner->id,
                // The factory points at a placeholder image host, which would show
                // up as a broken image; demo products have no upload.
                'image' => null,
            ]);
    }
}
