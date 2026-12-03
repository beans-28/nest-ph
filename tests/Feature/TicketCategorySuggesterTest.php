<?php

namespace Tests\Feature;

use App\Models\MaintenanceTicket;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TicketCategorySuggester;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ML category suggestion (Naive Bayes) on the Add New Ticket form.
 */
class TicketCategorySuggesterTest extends TestCase
{
    use RefreshDatabase;

    private function tenantUser(): array
    {
        $user = User::factory()->create();
        $user->forceFill(['role_id' => Role::firstOrCreate(['role_name' => 'tenant'])->id])->save();
        $tenant = Tenant::create([
            'first_name' => 'Ana', 'last_name' => 'Cruz', 'email' => 'ana' . random_int(1, 99999) . '@test.ph',
            'contact_number' => '09170000000', 'status' => 'active', 'user_id' => $user->id,
        ]);

        return [$user, $tenant];
    }

    public function test_it_sorts_requests_in_english_and_tagalog(): void
    {
        $this->assertSame('plumbing_water_emergency', TicketCategorySuggester::suggest('CR', 'Barado po yung inidoro namin')['category']);
        $this->assertSame('account_access_issue', TicketCategorySuggester::suggest('Login', 'I forgot my password and cannot log in')['category']);
        $this->assertSame('noise_roommate_concern', TicketCategorySuggester::suggest('', 'My roommate plays loud music every night')['category']);
    }

    public function test_it_reads_meaning_not_just_danger_words(): void
    {
        // The keyword rules see "usok" (smoke); the model sees an outlet problem.
        $result = TicketCategorySuggester::suggest('Outlet', 'Walang usok pero mainit yung outlet sa tabi ng kama ko');

        $this->assertSame('electrical_issue', $result['category']);
        $this->assertGreaterThan(0, $result['confidence']);
        $this->assertLessThanOrEqual(1, $result['confidence']);
    }

    public function test_it_gives_no_suggestion_for_unknown_text(): void
    {
        $this->assertNull(TicketCategorySuggester::suggest('', 'zzzz qqqq'));
        $this->assertNull(TicketCategorySuggester::suggest('', ''));
    }

    public function test_weak_guesses_are_not_shown_to_tenants(): void
    {
        // A greeting with no real problem in it: the raw model still picks
        // something, but too unsure to fill in the tenant's form.
        $this->assertNotNull(TicketCategorySuggester::suggest('', 'Hello po, good morning. Thank you'));
        $this->assertNull(TicketCategorySuggester::suggestForForm('', 'Hello po, good morning. Thank you'));

        [$user] = $this->tenantUser();
        $this->actingAs($user)
            ->postJson('/my/tickets/suggest-category', ['title' => '', 'description' => 'Hello po, good morning. Thank you'])
            ->assertOk()
            ->assertJson(['category' => null, 'label' => null, 'confidence' => null]);
    }

    public function test_emergencies_are_still_suggested(): void
    {
        $this->assertSame('fire_safety_hazard', TicketCategorySuggester::suggestForForm('', 'May usok sa kusina')['category']);
    }

    public function test_tenant_gets_a_live_suggestion(): void
    {
        [$user] = $this->tenantUser();

        $this->actingAs($user)
            ->postJson('/my/tickets/suggest-category', ['title' => 'No water', 'description' => 'Walang tubig sa CR since this morning'])
            ->assertOk()
            ->assertJson(['category' => 'plumbing_water_emergency', 'label' => 'Plumbing / Water Emergency']);
    }

    public function test_the_guess_is_saved_next_to_the_tenants_choice(): void
    {
        [$user, $tenant] = $this->tenantUser();

        // Tenant overrode the suggestion and picked Maintenance & Repairs.
        $this->actingAs($user)
            ->postJson('/my/tickets', [
                'category' => 'maintenance_repairs',
                'title' => 'Leaking faucet',
                'description' => 'The faucet in the bathroom keeps dripping',
            ])
            ->assertOk();

        $ticket = MaintenanceTicket::where('tenant_id', $tenant->id)->sole();
        $this->assertSame('maintenance_repairs', $ticket->category);
        $this->assertSame('plumbing_water_emergency', $ticket->suggested_category);
        $this->assertNotNull($ticket->suggestion_confidence);
    }
}
