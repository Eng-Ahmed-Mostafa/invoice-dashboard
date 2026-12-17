<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InvoiceSearchTest extends TestCase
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

    private function makeClient(User $user, string $username): Client
    {
        return Client::create([
            'username' => $username,
            'email' => 'client-'.$user->id.'@example.com',
            'phone' => '01000000000',
            'address' => 'Cairo',
            'user_id' => $user->id,
        ]);
    }

    private function makeInvoice(User $user, Client $client, string $number): Invoice
    {
        return Invoice::create([
            'user_id' => $user->id,
            'client_id' => $client->id,
            'invoice_number' => $number,
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-15',
            'total_amount' => 100,
            'status' => 'unpaid',
        ]);
    }

    /**
     * Ask the invoice list for a search the way the page does, and return the
     * invoice numbers its table holds.
     */
    private function search(User $user, string $query): array
    {
        $response = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('dashboard.invoices.index', ['query' => $query]));

        $response->assertOk();

        // The number sits in the invoice cell, right before the status dot.
        preg_match_all('/cell-primary">\s*(\d+)/', $response->json('table'), $matches);

        return array_values($matches[1]);
    }

    public function test_search_finds_an_invoice_by_its_number(): void
    {
        $user = $this->makeUser('search-number@example.com');
        $client = $this->makeClient($user, 'Kihn-Quitzon');

        $this->makeInvoice($user, $client, '20260471');
        $this->makeInvoice($user, $client, '20260649');
        $this->makeInvoice($user, $client, '55550000');

        $this->assertSame(['20260471'], $this->search($user, '20260471'));
        $this->assertSame(['20260471'], $this->search($user, '0471'));
    }

    public function test_search_finds_invoices_by_client_name_in_any_case(): void
    {
        $user = $this->makeUser('search-client@example.com');
        $client = $this->makeClient($user, 'Bosco Ltd');
        $other = $this->makeClient($user, 'Erdman Group');

        $this->makeInvoice($user, $client, '20262016');
        $this->makeInvoice($user, $client, '20262017');
        $this->makeInvoice($user, $other, '20269999');

        $this->assertSame(['20262017', '20262016'], $this->search($user, 'Bosco Ltd'));
        $this->assertSame(['20262017', '20262016'], $this->search($user, 'bosco'));
        $this->assertSame(['20262017', '20262016'], $this->search($user, 'BOSCO'));
    }

    public function test_a_wildcard_character_is_searched_for_literally(): void
    {
        $user = $this->makeUser('search-wildcard@example.com');
        $client = $this->makeClient($user, 'Bosco Ltd');

        $this->makeInvoice($user, $client, '20262016');

        $this->assertSame([], $this->search($user, '%'));
        $this->assertSame([], $this->search($user, 'Bosco_Ltd'));
        $this->assertSame(['20262016'], $this->search($user, 'Bosco Ltd'));
    }

    public function test_a_search_for_zero_is_not_treated_as_an_empty_search(): void
    {
        $user = $this->makeUser('search-zero@example.com');
        $client = $this->makeClient($user, 'Bosco Ltd');

        $this->makeInvoice($user, $client, '1000');
        $this->makeInvoice($user, $client, '5555');

        $this->assertSame(['1000'], $this->search($user, '0'));
    }

    public function test_search_never_returns_another_users_invoices(): void
    {
        $user = $this->makeUser('search-mine@example.com');
        $stranger = $this->makeUser('search-theirs@example.com');

        $this->makeInvoice($user, $this->makeClient($user, 'Bosco Ltd'), '20262016');
        $this->makeInvoice($stranger, $this->makeClient($stranger, 'Bosco Ltd'), '20262099');

        $this->assertSame(['20262016'], $this->search($user, 'Bosco'));
    }

    public function test_the_search_box_shows_the_query_it_is_filtering_by(): void
    {
        $user = $this->makeUser('search-box@example.com');
        $this->makeInvoice($user, $this->makeClient($user, 'Bosco Ltd'), '20262016');

        $this->actingAs($user)
            ->get(route('dashboard.invoices.index', ['query' => 'Bosco']))
            ->assertOk()
            ->assertSee('value="Bosco"', false);
    }

    public function test_an_exclamation_mark_is_searched_for_literally(): void
    {
        $user = $this->makeUser('search-bang@example.com');
        $bang = $this->makeClient($user, 'Wow! Ltd');
        $plain = $this->makeClient($user, 'Wow Ltd');

        $this->makeInvoice($user, $bang, '20263001');
        $this->makeInvoice($user, $plain, '20263002');

        $this->assertSame(['20263001'], $this->search($user, 'Wow! Ltd'));
        $this->assertSame(['20263002'], $this->search($user, 'Wow Ltd'));
    }

    /**
     * MySQL and MariaDB read a backslash inside a string literal as an escape, so a
     * LIKE ... ESCAPE '\' clause is a syntax error there and the whole search 500s.
     * The tests run on SQLite, which accepts it, so this is what catches it.
     */
    public function test_the_search_sql_escapes_with_a_character_every_driver_reads_the_same_way(): void
    {
        $user = $this->makeUser('search-escape@example.com');
        $this->makeInvoice($user, $this->makeClient($user, 'Bosco Ltd'), '20262016');

        $queries = [];

        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });

        $this->search($user, 'Bosco');

        $likeSql = collect($queries)->first(fn ($sql) => stripos($sql, ' like ') !== false);

        $this->assertNotNull($likeSql, 'The search never reached the database.');
        $this->assertStringNotContainsString('\\', $likeSql);
        $this->assertStringContainsString("escape '!'", $likeSql);
    }
}
