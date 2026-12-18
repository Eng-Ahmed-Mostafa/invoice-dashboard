<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * A validation message belongs next to the field that caused it, and it belongs
 * there once. The layout used to print the first error in a banner on top of
 * every form while the field printed it again, so a wrong password or a missing
 * name showed up twice.
 */
class ValidationMessageOnceTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        return User::create([
            'name' => 'Owner',
            'email' => 'owner@example.com',
            'password' => Hash::make('password'),
        ]);
    }

    private function occurrences(string $haystack, string $needle): int
    {
        return substr_count($haystack, $needle);
    }

    public function test_a_wrong_email_on_the_login_page_reports_the_error_once(): void
    {
        $this->makeUser();

        $response = $this->from('/login')->post('/login', [
            'email' => 'nobody@example.com',
            'password' => 'not-the-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');

        $page = $this->followingRedirects()->from('/login')->post('/login', [
            'email' => 'nobody@example.com',
            'password' => 'not-the-password',
        ])->getContent();

        $this->assertSame(
            1,
            $this->occurrences($page, 'These credentials do not match our records.'),
            'The sign-in error should be printed once, under the email field.'
        );

        // and it is the field that carries it, not a page-wide banner
        $this->assertStringContainsString('id="email-error"', $page);
        $this->assertStringNotContainsString('flash flash--bad', $page);
    }

    public function test_a_missing_name_on_the_register_page_reports_each_error_once(): void
    {
        $page = $this->followingRedirects()->from('/register')->post('/register', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => '123',
            'password_confirmation' => '456',
        ])->getContent();

        $this->assertSame(1, $this->occurrences($page, 'The name field is required.'));
        $this->assertSame(1, $this->occurrences($page, 'The email field must be a valid email address.'));
        $this->assertSame(1, $this->occurrences($page, 'The password field must be at least 8 characters.'));
        $this->assertStringNotContainsString('flash flash--bad', $page);
    }

    public function test_a_client_form_reports_the_name_field_under_its_own_label(): void
    {
        $user = $this->makeUser();

        $page = $this->actingAs($user)
            ->followingRedirects()
            ->from('/dashboard/clients/create')
            ->post('/dashboard/clients', ['username' => '', 'email' => ''])
            ->getContent();

        $this->assertSame(1, $this->occurrences($page, 'The name field is required.'));
        $this->assertSame(1, $this->occurrences($page, 'The email field is required.'));
        $this->assertStringContainsString('id="username-error"', $page);
        $this->assertStringContainsString('id="email-error"', $page);
        $this->assertStringNotContainsString('flash flash--bad', $page);
    }

    public function test_an_invoice_with_no_line_items_says_so_next_to_the_line_items(): void
    {
        $user = $this->makeUser();
        $client = Client::create([
            'username' => 'Acme',
            'email' => 'acme@example.com',
            'user_id' => $user->id,
        ]);
        Product::create([
            'title' => 'Consulting hour',
            'slug' => 'consulting-hour',
            'price' => 100,
            'quantity' => 5,
            'user_id' => $user->id,
        ]);

        $page = $this->actingAs($user)
            ->followingRedirects()
            ->from('/dashboard/invoices/create')
            ->post('/dashboard/invoices', [
                'invoice_number' => '',
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(30)->toDateString(),
                'client_id' => '',
                'products_json' => '[]',
            ])->getContent();

        $this->assertSame(1, $this->occurrences($page, 'The invoice number field is required.'));
        $this->assertSame(1, $this->occurrences($page, 'The client field is required.'));
        $this->assertSame(1, $this->occurrences($page, 'Add at least one product to the invoice.'));
        $this->assertStringContainsString('id="products_json-error"', $page);
        $this->assertStringNotContainsString('flash flash--bad', $page);
    }
}
