<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InvoiceFormKeepsPickedProductsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $email): User
    {
        return User::create([
            'name' => $email,
            'email' => $email,
            'password' => Hash::make('password'),
        ]);
    }

    private function makeClient(User $user, string $username = 'Client of the test'): Client
    {
        return Client::create([
            'username' => $username,
            'email' => 'client-'.$user->id.'@example.com',
            'phone' => '01000000000',
            'address' => 'Cairo',
            'user_id' => $user->id,
        ]);
    }

    private function makeProduct(User $user, string $title, float $price = 100, int $quantity = 50): Product
    {
        return Product::create([
            'title' => $title,
            'description' => 'Test product',
            'price' => $price,
            'quantity' => $quantity,
            'user_id' => $user->id,
            'slug' => 'product-'.strtolower($title).'-'.$user->id,
        ]);
    }

    /**
     * The lines exactly as the form's script posts them.
     */
    private function lines(array $lines): string
    {
        return json_encode(array_map(function (array $line) {
            [$product, $quantity] = $line;

            return [
                'product_id' => $product->id,
                'title' => $product->title,
                'basePrice' => $product->price,
                'price' => $product->price,
                'description' => '',
                'quantity' => (string) $quantity,
                'baseQuantity' => $product->quantity,
            ];
        }, $lines));
    }

    private function payload(Client $client, string $productsJson, array $overrides = []): array
    {
        return array_merge([
            'invoice_number' => '7001',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'client_id' => $client->id,
            'products_json' => $productsJson,
        ], $overrides);
    }

    /**
     * A save the rules refuse used to come back to an empty form: the picked lines
     * lived only in the page's script, so the user lost every product he had added.
     */
    public function test_a_save_the_rules_refuse_keeps_the_picked_lines(): void
    {
        $user = $this->makeUser('keeps-lines@example.com');
        $client = $this->makeClient($user);
        $lamp = $this->makeProduct($user, 'Lamp', 120);
        $desk = $this->makeProduct($user, 'Desk', 300);

        $form = $this->actingAs($user)
            ->from(route('dashboard.invoices.create'))
            ->followingRedirects()
            ->post(
            route('dashboard.invoices.store'),
            $this->payload($client, $this->lines([[$lamp, 3], [$desk, 1]]), [
                // the due date cannot come before the issue date, so this save is refused
                'due_date' => now()->subDay()->toDateString(),
            ])
        );

        $form->assertOk();
        $form->assertSee('must be a date after or equal to invoice date');
        $form->assertSee('Lamp');
        $form->assertSee('Desk');
        $form->assertSee('"quantity":"3"', false);
        $form->assertSee('"quantity":"1"', false);
        // the lines come back as lines the script can draw, not just names in the picker
        $form->assertSee('"baseQuantity":50', false);
        $this->assertSame(0, Invoice::count());
    }

    /**
     * The same for an invoice that already exists: what comes back is what the user
     * was editing, not the older lines the invoice still holds.
     */
    public function test_an_edit_the_rules_refuse_keeps_the_edited_lines(): void
    {
        $user = $this->makeUser('keeps-edited-lines@example.com');
        $client = $this->makeClient($user);
        $lamp = $this->makeProduct($user, 'Lamp', 120);

        $invoice = Invoice::create([
            'user_id' => $user->id,
            'client_id' => $client->id,
            'invoice_number' => '7002',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'total_amount' => 120,
            'status' => 'unpaid',
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'product_id' => $lamp->id,
            'quantity' => 1,
            'unit_price' => 120,
            'description' => '',
        ]);

        $form = $this->actingAs($user)
            ->from(route('dashboard.invoices.edit', $invoice->id))
            ->followingRedirects()
            ->put(
            route('dashboard.invoices.update', $invoice->id),
            $this->payload($client, $this->lines([[$lamp, 4]]), [
                'invoice_number' => '7002',
                'due_date' => now()->subDays(3)->toDateString(),
            ])
        );

        $form->assertOk();
        $form->assertSee('must be a date after or equal to invoice date');
        $form->assertSee('"quantity":"4"', false);

        // nothing was saved, so the invoice still holds the line it had
        $this->assertSame(1, $invoice->invoiceItems()->first()->quantity);
    }

    /**
     * The stock check lives in the repository and refuses the save the same way, so
     * it has to keep the lines as well.
     */
    public function test_a_line_above_the_stock_keeps_the_picked_lines(): void
    {
        $user = $this->makeUser('keeps-lines-stock@example.com');
        $client = $this->makeClient($user);
        $lamp = $this->makeProduct($user, 'Lamp', 120, 5);

        $form = $this->actingAs($user)
            ->from(route('dashboard.invoices.create'))
            ->followingRedirects()
            ->post(
            route('dashboard.invoices.store'),
            $this->payload($client, $this->lines([[$lamp, 9]]))
        );

        $form->assertOk();
        $form->assertSee('only 5 left');
        $form->assertSee('Lamp');
        $form->assertSee('"quantity":"9"', false);
        $this->assertSame(0, Invoice::count());
    }

    public function test_a_save_that_goes_through_stores_the_lines_and_the_total(): void
    {
        $user = $this->makeUser('stores-lines@example.com');
        $client = $this->makeClient($user);
        $lamp = $this->makeProduct($user, 'Lamp', 120);
        $desk = $this->makeProduct($user, 'Desk', 300);

        $this->actingAs($user)
            ->post(route('dashboard.invoices.store'), $this->payload($client, $this->lines([[$lamp, 3], [$desk, 1]])))
            ->assertRedirect(route('dashboard.invoices.index'));

        $invoice = Invoice::firstOrFail();

        $this->assertSame(2, $invoice->invoiceItems()->count());
        $this->assertSame(['Lamp' => 3, 'Desk' => 1], $invoice->invoiceItems()
            ->with('product')
            ->get()
            ->mapWithKeys(fn ($item) => [$item->product->title => $item->quantity])
            ->all());
        $this->assertEqualsWithDelta(660.0, (float) $invoice->total_amount, 0.001);
    }
}
