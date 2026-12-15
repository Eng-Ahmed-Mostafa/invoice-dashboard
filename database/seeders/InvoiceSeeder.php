<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use Database\Seeders\Concerns\ResolvesDemoOwner;
use Illuminate\Database\Seeder;

class InvoiceSeeder extends Seeder
{
    use ResolvesDemoOwner;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $owner = $this->demoOwner();

        if (! $owner) {
            $this->command?->warn('No user to own the demo invoices - skipping. Set ADMIN_EMAIL/ADMIN_PASSWORD or register a user first.');

            return;
        }

        $clients = Client::where('user_id', $owner->id)->get();
        $products = Product::where('user_id', $owner->id)->get();

        if ($clients->isEmpty() || $products->isEmpty()) {
            $this->command?->warn('Demo invoices need the demo clients and products - skipping.');

            return;
        }

        for ($i = 0; $i < 30; $i++) {
            $invoice = Invoice::factory()->create([
                'client_id' => $clients->random()->id,
            ]);

            $total = 0;

            foreach ($products->random(min(5, $products->count())) as $product) {
                $quantity = fake()->numberBetween(1, 3);

                InvoiceItem::factory()->create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $product->price,
                ]);

                $total += $product->price * $quantity;
            }

            // Older invoices are mostly settled; recent ones are still open.
            $status = $invoice->invoice_date->lt(now()->subDays(30))
                ? (fake()->boolean(80) ? 'paid' : 'unpaid')
                : (fake()->boolean(25) ? 'paid' : 'unpaid');

            $invoice->update(['total_amount' => $total, 'status' => $status]);
        }
    }
}
