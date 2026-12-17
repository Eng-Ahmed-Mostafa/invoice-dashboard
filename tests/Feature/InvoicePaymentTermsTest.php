<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InvoicePaymentTermsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $email = 'terms@example.com'): User
    {
        return User::create([
            'name' => $email,
            'email' => $email,
            'password' => Hash::make('password'),
        ]);
    }

    private function makeClient(User $user, int $terms = 30): Client
    {
        return Client::create([
            'username' => 'Client of '.$user->email,
            'email' => 'client-'.$user->id.'@example.com',
            'phone' => '01000000000',
            'address' => 'Cairo',
            'payment_terms' => $terms,
            'user_id' => $user->id,
        ]);
    }

    private function makeProduct(User $user): Product
    {
        return Product::create([
            'title' => 'Lamp',
            'description' => 'Test product',
            'price' => 100,
            'quantity' => 50,
            'user_id' => $user->id,
            'slug' => 'lamp-'.$user->id,
        ]);
    }

    private function payload(Client $client, Product $product, array $overrides = []): array
    {
        return array_merge([
            'invoice_number' => '8100',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'client_id' => $client->id,
            'products_json' => json_encode([
                ['product_id' => $product->id, 'title' => $product->title, 'price' => 100, 'quantity' => 1],
            ]),
        ], $overrides);
    }

    public function test_a_client_that_is_not_given_terms_gets_thirty_days(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post(route('dashboard.clients.store'), [
            'username' => 'Acme Trading',
            'email' => 'billing@acme.test',
        ])->assertSessionHasNoErrors();

        $this->assertSame(30, Client::where('username', 'Acme Trading')->firstOrFail()->payment_terms);
    }

    public function test_a_client_carries_the_terms_that_were_typed_for_it(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post(route('dashboard.clients.store'), [
            'username' => 'Slow Payers',
            'email' => 'billing@slow.test',
            'payment_terms' => 45,
        ])->assertSessionHasNoErrors();

        $client = Client::where('username', 'Slow Payers')->firstOrFail();
        $this->assertSame(45, $client->payment_terms);

        $this->actingAs($user)->put(route('dashboard.clients.update', $client->id), [
            'username' => 'Slow Payers',
            'email' => 'billing@slow.test',
            'payment_terms' => 15,
        ])->assertSessionHasNoErrors();

        $this->assertSame(15, $client->fresh()->payment_terms);
    }

    public function test_the_invoice_form_offers_the_clients_terms_to_the_script(): void
    {
        $user = $this->makeUser();
        $this->makeClient($user, 45);

        $this->actingAs($user)
            ->get(route('dashboard.invoices.create'))
            ->assertOk()
            ->assertSee('data-terms="45"', false);
    }

    /**
     * An invoice is often written up after it went out, so a past issue date has to
     * be accepted; its due date is the issue date plus the client's terms.
     */
    public function test_an_invoice_can_be_issued_in_the_past(): void
    {
        $user = $this->makeUser();
        $client = $this->makeClient($user, 30);
        $product = $this->makeProduct($user);

        $issued = now()->subDays(60);

        $this->actingAs($user)->post(route('dashboard.invoices.store'), $this->payload($client, $product, [
            'invoice_date' => $issued->toDateString(),
            'due_date' => $issued->copy()->addDays(30)->toDateString(),
        ]))->assertSessionHasNoErrors();

        $invoice = Invoice::firstOrFail();
        $this->assertSame($issued->toDateString(), $invoice->invoice_date->toDateString());
        $this->assertSame($issued->copy()->addDays(30)->toDateString(), $invoice->due_date->toDateString());
    }

    public function test_a_due_date_before_the_issue_date_is_refused(): void
    {
        $user = $this->makeUser();
        $client = $this->makeClient($user);
        $product = $this->makeProduct($user);

        $this->actingAs($user)
            ->from(route('dashboard.invoices.create'))
            ->post(route('dashboard.invoices.store'), $this->payload($client, $product, [
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->subDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('due_date');

        $this->assertSame(0, Invoice::count());
    }

    public function test_an_unpaid_invoice_past_its_due_date_reads_as_overdue(): void
    {
        $user = $this->makeUser();
        $client = $this->makeClient($user);
        $product = $this->makeProduct($user);

        $late = Invoice::create([
            'user_id' => $user->id,
            'client_id' => $client->id,
            'invoice_number' => '8101',
            'invoice_date' => now()->subDays(45)->toDateString(),
            'due_date' => now()->subDays(15)->toDateString(),
            'total_amount' => 100,
            'status' => 'unpaid',
        ]);

        $paidLate = Invoice::create([
            'user_id' => $user->id,
            'client_id' => $client->id,
            'invoice_number' => '8102',
            'invoice_date' => now()->subDays(45)->toDateString(),
            'due_date' => now()->subDays(15)->toDateString(),
            'total_amount' => 100,
            'status' => 'paid',
        ]);

        $stillOpen = Invoice::create([
            'user_id' => $user->id,
            'client_id' => $client->id,
            'invoice_number' => '8103',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'total_amount' => 100,
            'status' => 'unpaid',
        ]);

        $this->assertTrue($late->isOverdue());
        $this->assertFalse($paidLate->isOverdue());
        $this->assertFalse($stillOpen->isOverdue());
        $this->assertSame('overdue', $late->statusLabel());
        $this->assertSame('paid', $paidLate->statusLabel());
        $this->assertSame('unpaid', $stillOpen->statusLabel());

        $list = $this->actingAs($user)->get(route('dashboard.invoices.index'));
        $list->assertOk();
        $list->assertSee('pill--overdue', false);

        $this->actingAs($user)
            ->get(route('dashboard.invoices.show', $late->id))
            ->assertOk()
            ->assertSee('pill--overdue', false);

        $this->actingAs($user)
            ->get(route('dashboard.invoices.show', $stillOpen->id))
            ->assertOk()
            ->assertDontSee('pill--overdue', false);

        // the product is only here so the invoice fixtures are realistic
        $this->assertNotNull($product);
    }

    public function test_editing_an_invoice_keeps_the_due_date_it_already_has(): void
    {
        $user = $this->makeUser();
        $client = $this->makeClient($user);
        $product = $this->makeProduct($user);

        $invoice = Invoice::create([
            'user_id' => $user->id,
            'client_id' => $client->id,
            'invoice_number' => '8104',
            'invoice_date' => now()->subDays(20)->toDateString(),
            'due_date' => now()->subDays(2)->toDateString(), // its own date, not issue + terms
            'total_amount' => 100,
            'status' => 'unpaid',
        ]);

        $this->actingAs($user)->put(route('dashboard.invoices.update', $invoice->id), $this->payload($client, $product, [
            'invoice_number' => '8104',
            'invoice_date' => $invoice->invoice_date->toDateString(),
            'due_date' => $invoice->due_date->toDateString(),
        ]))->assertSessionHasNoErrors();

        $this->assertSame(
            $invoice->due_date->toDateString(),
            $invoice->fresh()->due_date->toDateString()
        );
    }
}
