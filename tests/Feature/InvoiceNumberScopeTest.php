<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InvoiceNumberScopeTest extends TestCase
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

    private function makeClient(User $user): Client
    {
        return Client::create([
            'username' => 'Client of '.$user->email,
            'email' => 'client-'.$user->id.'@example.com',
            'phone' => '01000000000',
            'address' => 'Cairo',
            'user_id' => $user->id,
        ]);
    }

    private function makeProduct(User $user): Product
    {
        return Product::create([
            'title' => 'Product of '.$user->email,
            'description' => 'Test product',
            'price' => 100,
            'quantity' => 50,
            'user_id' => $user->id,
            'slug' => 'product-'.$user->id,
        ]);
    }

    private function payload(Client $client, Product $product, int $number): array
    {
        return [
            'invoice_number' => $number,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'client_id' => $client->id,
            'products_json' => json_encode([
                ['product_id' => $product->id, 'quantity' => 1],
            ]),
        ];
    }

    public function test_two_users_can_use_the_same_invoice_number(): void
    {
        $first = $this->makeUser('first@example.com');
        $second = $this->makeUser('second@example.com');

        $this->actingAs($first)
            ->post(route('dashboard.invoices.store'), $this->payload($this->makeClient($first), $this->makeProduct($first), 5001))
            ->assertSessionHasNoErrors();

        $this->actingAs($second)
            ->post(route('dashboard.invoices.store'), $this->payload($this->makeClient($second), $this->makeProduct($second), 5001))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Invoice::where('invoice_number', 5001)->count());
        $this->assertSame(1, Invoice::where('invoice_number', 5001)->where('user_id', $first->id)->count());
        $this->assertSame(1, Invoice::where('invoice_number', 5001)->where('user_id', $second->id)->count());
    }

    public function test_the_same_user_cannot_reuse_an_invoice_number(): void
    {
        $user = $this->makeUser('dupe@example.com');
        $client = $this->makeClient($user);
        $product = $this->makeProduct($user);

        $this->actingAs($user)
            ->post(route('dashboard.invoices.store'), $this->payload($client, $product, 6001))
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->post(route('dashboard.invoices.store'), $this->payload($client, $product, 6001))
            ->assertSessionHasErrors('invoice_number');

        $this->assertSame(1, Invoice::where('invoice_number', 6001)->count());
    }

    public function test_editing_an_invoice_keeps_its_own_number(): void
    {
        $user = $this->makeUser('editor@example.com');
        $client = $this->makeClient($user);
        $product = $this->makeProduct($user);

        $this->actingAs($user)
            ->post(route('dashboard.invoices.store'), $this->payload($client, $product, 7001))
            ->assertSessionHasNoErrors();

        $invoice = Invoice::where('invoice_number', 7001)->firstOrFail();

        $this->actingAs($user)
            ->put(route('dashboard.invoices.update', $invoice), $this->payload($client, $product, 7001))
            ->assertSessionHasNoErrors();

        $this->assertSame(7001, $invoice->fresh()->invoice_number);
    }

    public function test_editing_an_invoice_onto_another_of_the_users_numbers_fails(): void
    {
        $user = $this->makeUser('editor2@example.com');
        $client = $this->makeClient($user);
        $product = $this->makeProduct($user);

        $this->actingAs($user)
            ->post(route('dashboard.invoices.store'), $this->payload($client, $product, 8001))
            ->assertSessionHasNoErrors();
        $this->actingAs($user)
            ->post(route('dashboard.invoices.store'), $this->payload($client, $product, 8002))
            ->assertSessionHasNoErrors();

        $second = Invoice::where('invoice_number', 8002)->firstOrFail();

        $this->actingAs($user)
            ->put(route('dashboard.invoices.update', $second), $this->payload($client, $product, 8001))
            ->assertSessionHasErrors('invoice_number');

        $this->assertSame(8002, $second->fresh()->invoice_number);
    }

    public function test_an_invoice_takes_the_owner_of_its_client(): void
    {
        $user = $this->makeUser('owner@example.com');
        $client = $this->makeClient($user);

        $invoice = Invoice::factory()->create(['client_id' => $client->id]);

        $this->assertSame($user->id, $invoice->fresh()->user_id);
    }
}
