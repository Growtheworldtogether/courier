<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Models\Shipment;
use App\Models\User;
use App\Support\Mover;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminShipmentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $u = User::factory()->create(['password' => 'secret-password-1']);
        $u->forceFill(['is_admin' => true])->save();

        return $u;
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'service' => 'dom_urgent',
            'sender_name' => 'Marcus Bell', 'sender_address' => 'Peachtree St NE', 'sender_city' => 'Atlanta',
            'sender_state' => 'GA', 'sender_postcode' => '30308', 'sender_country' => 'US',
            'receiver_name' => 'Patricia Frazier', 'receiver_address' => 'Ruckle St', 'receiver_city' => 'Saginaw',
            'receiver_state' => 'MI', 'receiver_postcode' => '48601', 'receiver_country' => 'US',
            'pieces' => 1, 'weight_lb' => 3.4, 'billing' => 'P/P', 'shipping_charge' => 42.5,
            'ship_date' => now()->toDateString(), 'auto_advance' => '1',
        ], $over);
    }

    private function create(array $over = []): Shipment
    {
        $this->actingAs($this->admin())->post('/admin/shipments', $this->payload($over))->assertRedirect();

        return Shipment::query()->latest('id')->firstOrFail();
    }

    public function test_guests_go_to_login_and_non_admins_are_refused(): void
    {
        $this->get('/admin/shipments')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin/shipments')->assertForbidden();
    }

    public function test_login_and_lockout(): void
    {
        $admin = $this->admin();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'secret-password-1'])->assertRedirect('/admin/shipments');
        $this->assertAuthenticatedAs($admin);

        auth()->logout();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong']);
        }
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'secret-password-1'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $plain = User::factory()->create(['password' => 'secret-password-1']);
        $this->post('/admin/login', ['email' => $plain->email, 'password' => 'secret-password-1'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_creating_a_shipment_makes_number_route_label_and_receipt(): void
    {
        $s = $this->create();

        $this->assertMatchesRegularExpression('/^GW[A-Z0-9]{16}$/', $s->tracking_number);
        $this->assertGreaterThanOrEqual(5, $s->stops()->count());
        $this->assertSame('Shipment information received', $s->events()->first()->description);
        $this->assertSame('booked', $s->fresh()->status);

        $this->get("/admin/shipments/{$s->tracking_number}")->assertOk()->assertSee($s->prettyNumber())->assertSee('Planned route');
        $label = $this->get("/admin/shipments/{$s->tracking_number}/label");
        $label->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $label->getContent());
        $this->assertStringStartsWith('%PDF', $this->get("/admin/shipments/{$s->tracking_number}/receipt")->getContent());
        $this->get('/admin/shipments')->assertOk()->assertSee($s->prettyNumber());
        $this->get('/admin/shipments?q='.substr($s->tracking_number, 2, 6))->assertSee($s->prettyNumber());
    }

    public function test_service_must_match_route_and_weight(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/shipments', $this->payload(['service' => 'intl_priority']))->assertSessionHasErrors('service');
        $this->post('/admin/shipments', $this->payload(['receiver_country' => 'GB']))->assertSessionHasErrors('service');
        $this->post('/admin/shipments', $this->payload(['service' => 'dom_freight', 'weight_lb' => 90]))->assertSessionHasErrors('weight_lb');
        $this->post('/admin/shipments', $this->payload(['sender_country' => 'NG', 'receiver_country' => 'GB', 'service' => 'intl_priority']))->assertSessionHasErrors('receiver_country');
        $this->assertSame(0, Shipment::count());

        $this->post('/admin/shipments', $this->payload(['receiver_country' => 'GB', 'receiver_state' => null, 'receiver_postcode' => 'SW1A 1AA', 'receiver_city' => 'London', 'service' => 'intl_priority']))->assertRedirect();
        $s = Shipment::firstOrFail();
        $this->assertTrue($s->stops()->where('status', 'customs')->exists());
        $this->assertTrue($s->stops()->where('description', 'Arrived in United Kingdom')->exists());
    }

    public function test_a_new_label_waits_until_start_shipping_then_the_route_moves_on_its_own(): void
    {
        $s = $this->create();
        $this->assertSame('booked', $s->status);
        $this->assertSame(1, $s->events()->count());
        $this->assertNull($s->shipped_at);

        // Days pass, but nothing moves while it is only a label.
        $this->travel(4)->days();
        $this->get("/admin/shipments/{$s->tracking_number}")->assertOk()->assertSee('Start shipping');
        $this->get('/track/'.$s->tracking_number)->assertOk()->assertSee('Label Created')->assertSee('once your package ships');
        $this->assertSame(1, $s->events()->count());
        $this->assertSame('booked', $s->fresh()->status);

        // Start shipping: it is picked up now, and the rest is timed from this moment.
        $this->post("/admin/shipments/{$s->tracking_number}/start")->assertRedirect();
        $s->refresh();
        $this->assertNotNull($s->shipped_at);
        $this->assertSame('picked_up', $s->status);
        $this->assertSame(2, $s->events()->count());
        $this->assertTrue($s->stops()->whereNull('reached_at')->get()->every(fn ($st) => $st->planned_at->greaterThan(now())));

        $this->travel(5)->days();
        $this->get("/admin/shipments/{$s->tracking_number}")->assertOk();
        $s->refresh();
        $this->assertSame('delivered', $s->status);
        $this->assertNotNull($s->delivered_at);
        $this->assertSame($s->stops()->count(), $s->events()->count());
        // Events are dated at their planned times, not at the moment of catching up.
        $this->assertTrue($s->events()->where('occurred_at', '<', now()->subDay())->exists());
    }

    public function test_auto_off_and_manual_advance(): void
    {
        $s = $this->create();
        $this->post("/admin/shipments/{$s->tracking_number}/auto", ['auto_advance' => '0']);
        $this->travel(5)->days();
        $this->assertSame(0, Mover::catchUp($s->fresh()));

        $this->post("/admin/shipments/{$s->tracking_number}/advance")->assertSessionHas('ok');
        $this->assertSame('picked_up', $s->fresh()->status);

        // Back on: overdue stops start from now instead of all landing at once.
        $this->post("/admin/shipments/{$s->tracking_number}/auto", ['auto_advance' => '1']);
        $this->assertSame(0, Mover::catchUp($s->fresh()));
        $this->assertTrue($s->stops()->whereNull('reached_at')->get()->every(fn ($st) => $st->planned_at->isFuture()));
    }

    public function test_hold_stops_movement_and_resume_pushes_route_back(): void
    {
        $s = $this->create();
        $next = $s->stops()->whereNull('reached_at')->first();
        $planned = $next->planned_at->copy();

        $this->post("/admin/shipments/{$s->tracking_number}/hold", ['reason' => 'Held at customs', 'instructions' => 'Customs needs the commercial invoice.'])->assertSessionHas('ok');
        $s->refresh();
        $this->assertTrue($s->isHeld());
        $this->assertSame('on_hold', $s->status);
        $this->assertSame('On hold: Held at customs', $s->events()->first()->description);

        $this->travel(2)->days();
        $this->assertSame(0, Mover::catchUp($s->fresh()));
        $this->post("/admin/shipments/{$s->tracking_number}/advance")->assertSessionHas('error');

        $this->post("/admin/shipments/{$s->tracking_number}/resume", ['note' => 'Cleared, moving again']);
        $s->refresh();
        $this->assertFalse($s->isHeld());
        $this->assertNull($s->hold_instructions);
        $this->assertSame('Cleared, moving again', $s->events()->first()->description);
        $this->assertTrue($next->fresh()->planned_at->greaterThan($planned->copy()->addDays(2)->subMinute()));
        $this->assertNull($next->fresh()->reached_at);
    }

    public function test_paying_the_last_invoice_resumes_a_held_shipment(): void
    {
        $s = $this->create();
        $this->post("/admin/shipments/{$s->tracking_number}/hold", ['reason' => 'Awaiting payment of charges']);
        $this->post("/admin/shipments/{$s->tracking_number}/charges", ['type' => 'duties_taxes', 'amount' => '84.20', 'reference' => 'ENT-1'])->assertSessionHas('ok');
        $this->post("/admin/shipments/{$s->tracking_number}/charges", ['type' => 'gift_card', 'amount' => '10'])->assertSessionHasErrors('type');

        $charge = Charge::firstOrFail();
        \App\Models\Setting::put(['brand_email' => 'help@courier.example']);
        $this->get('/track/'.$s->tracking_number)->assertOk()->assertSee('To pay, contact us at')->assertSee('help@courier.example')->assertSee('tell us your invoice number')->assertDontSee('quote your invoice');
        $this->assertMatchesRegularExpression('/^INV-\d{6}-[A-F0-9]{5}$/', $charge->number);
        $this->assertSame('Import duties and taxes', $charge->description);

        $this->post("/admin/shipments/{$s->tracking_number}/charges/{$charge->id}/paid", ['resume' => '1']);
        $this->assertSame('paid', $charge->fresh()->status);
        $this->assertFalse($s->fresh()->isHeld());

        $this->delete("/admin/shipments/{$s->tracking_number}/charges/{$charge->id}")->assertSessionHas('error');
    }

    public function test_manual_events_and_stops(): void
    {
        $s = $this->create();
        $this->post("/admin/shipments/{$s->tracking_number}/events", [
            'occurred_at' => now()->addMinute()->format('Y-m-d\TH:i'), 'status' => 'in_transit', 'location' => 'Macon, GA, US', 'description' => 'Departed regional facility',
        ])->assertSessionHas('ok');
        $e = $s->events()->first();
        $this->assertSame('manual', $e->source);
        $this->assertSame('in_transit', $s->fresh()->status);

        $this->put("/admin/shipments/{$s->tracking_number}/events/{$e->id}", [
            'occurred_at' => $e->occurred_at->format('Y-m-d\TH:i'), 'status' => 'exception', 'description' => 'Damaged label, relabelled',
        ]);
        $this->assertSame('exception', $s->fresh()->status);
        $this->delete("/admin/shipments/{$s->tracking_number}/events/{$e->id}");
        $this->assertSame('booked', $s->fresh()->status);

        $count = $s->stops()->count();
        $last = $s->stops()->get()->last();
        $this->post("/admin/shipments/{$s->tracking_number}/stops", [
            'planned_at' => now()->addHour()->format('Y-m-d\TH:i'), 'status' => 'in_transit', 'location' => 'Detroit, MI, US',
            'description' => 'Arrived at regional facility', 'before_stop' => $last->id,
        ]);
        $this->assertSame($count + 1, $s->stops()->count());
        $this->assertSame('Delivered', $s->stops()->get()->last()->description);

        $reached = $s->stops()->whereNotNull('reached_at')->first();
        $this->delete("/admin/shipments/{$s->tracking_number}/stops/{$reached->id}")->assertSessionHas('error');

        // Another shipment's event cannot be edited through this one.
        $other = $this->create();
        $this->delete("/admin/shipments/{$s->tracking_number}/events/{$other->events()->first()->id}")->assertNotFound();
    }

    public function test_drop_off_locations_can_be_in_any_state(): void
    {
        $this->actingAs(\App\Models\User::factory()->create(['is_admin' => true]));
        $base = ['brand_name' => 'X', 'brand_legal_name' => 'X', 'brand_color' => '#000000', 'brand_accent' => '#abcdef', 'tracking_prefix' => 'YC'];
        $this->post('/admin/settings/branding', $base + ['brand_dropoffs' => "1 Main St, Atlanta, GA\n5 Oak Ave, Austin, TX 78701\n9 Pine Rd, Denver, CO"])->assertSessionDoesntHaveErrors('brand_dropoffs');
    }

    public function test_admin_event_times_are_entered_and_shown_in_the_recipient_time_zone(): void
    {
        $s = $this->create(['receiver_country' => 'US', 'receiver_state' => 'TX', 'receiver_city' => 'Dallas']);
        $this->post("/admin/shipments/{$s->tracking_number}/events", [
            'occurred_at' => '2026-01-15T12:30', 'location' => 'Dallas, TX, US', 'status' => 'in_transit', 'description' => 'Arrived at facility',
        ])->assertRedirect();
        $e = $s->events()->where('description', 'Arrived at facility')->firstOrFail();
        $this->assertSame('2026-01-15 18:30', $e->occurred_at->utc()->format('Y-m-d H:i'));   // Dallas is UTC-6 in January
        $this->get("/admin/shipments/{$s->tracking_number}")->assertOk()->assertSee('12:30 pm')->assertSee('recipient time, ');
        $this->get('/track/'.$s->tracking_number)->assertSee('12:30 PM');
    }

    public function test_changing_a_hold_reason_adds_it_to_the_recipients_history_without_any_payment(): void
    {
        $s = $this->create();
        $this->post("/admin/shipments/{$s->tracking_number}/hold", ['reason' => 'Weather delay', 'instructions' => 'Roads are closed.'])->assertRedirect();
        $this->get('/track/'.$s->tracking_number)->assertOk()->assertSee('Weather delay')->assertSee('Roads are closed.')->assertDontSee('Amount Due');
        $this->post("/admin/shipments/{$s->tracking_number}/hold", ['reason' => 'Awaiting documents', 'instructions' => 'Send the invoice copy.'])->assertRedirect();
        $page = $this->get('/track/'.$s->tracking_number)->assertOk();
        $page->assertSee('On hold: Awaiting documents')->assertSee('On hold: Weather delay')->assertSee('Send the invoice copy.')->assertDontSee('Amount Due');
    }

    public function test_a_hold_set_up_in_advance_starts_when_that_stop_is_reached(): void
    {
        $s = $this->create(['service' => 'dom_budget']);
        $s->update(['shipped_at' => now()->subDays(3)]);
        $this->actingAs($this->admin());
        $s->stops()->delete();
        $s->events()->delete();
        $tz = $s->recipientTimezone();
        $base = now()->subDays(2);
        foreach ([['booked', 'Shipment information received'], ['in_transit', 'Arrived at sort facility'], ['in_transit', 'Departed sort facility'], ['delivered', 'Delivered']] as $i => [$status, $d]) {
            $s->stops()->create(['position' => $i, 'location' => 'Sparta, TN, US', 'status' => $status, 'description' => $d, 'planned_at' => $base->copy()->addHours($i * 4)]);
        }
        // Edit the third stop through the admin form: hold when it is reached.
        $third = $s->stops()->where('position', 2)->first();
        $this->put("/admin/shipments/{$s->tracking_number}/stops/{$third->id}", [
            'planned_at' => $third->planned_at->copy()->timezone($tz)->format('Y-m-d\TH:i'), 'location' => 'Sparta, TN, US', 'status' => 'in_transit', 'description' => 'Departed sort facility',
            'hold_reason' => 'Held at customs', 'hold_instructions' => 'Send us the commercial invoice.',
        ])->assertRedirect();
        $this->assertSame('Held at customs', $third->fresh()->hold_reason);

        // Every stop's time has passed, but the shipment must stop at the flagged one.
        $page = $this->get('/track/'.$s->tracking_number)->assertOk()->assertSee('Held at customs')->assertSee('Send us the commercial invoice.');
        $s->refresh();
        $this->assertSame('on_hold', $s->status);
        $this->assertNull($s->delivered_at);
        $this->assertNotNull($third->fresh()->reached_at);
        $this->assertNull($third->fresh()->hold_reason);                       // used once
        $this->assertNull($s->stops()->where('position', 3)->first()->reached_at);   // delivery waits
        $this->assertSame('On hold: Held at customs', $s->events()->first()->description);
        $this->assertTrue($s->held_at->equalTo($third->fresh()->planned_at));           // held from the moment of that stop

        // Releasing it lets the rest of the route continue.
        $this->post("/admin/shipments/{$s->tracking_number}/resume", ['note' => 'Documents received'])->assertRedirect();
        $this->assertNull($s->fresh()->held_at);
    }

    public function test_redrawing_the_route_keeps_holds_set_up_in_advance(): void
    {
        $s = $this->create(['service' => 'dom_budget']);
        $this->actingAs($this->admin());
        $stop = $s->stops()->where('description', 'Arrived at sort facility')->firstOrFail();
        $stop->update(['hold_reason' => 'Weather delay', 'hold_instructions' => 'We will update you.']);
        $this->post("/admin/shipments/{$s->tracking_number}/route/rebuild")->assertRedirect();
        $again = $s->stops()->where('description', 'Arrived at sort facility')->firstOrFail();
        $this->assertSame('Weather delay', $again->hold_reason);
    }

    public function test_branding_prefix_logo_and_payment_settings(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $this->post('/admin/settings/branding', [
            'brand_name' => 'Peach Express', 'brand_legal_name' => 'Peach Express LLC', 'brand_color' => '#123456',
            'brand_accent' => '#abcdef', 'tracking_prefix' => 'pe',
            'logo' => UploadedFile::fake()->image('logo.png', 400, 100),
        ])->assertSessionHas('ok');
        $this->assertSame('PE', Setting::get('tracking_prefix'));
        $this->get('/brand/logo')->assertOk()->assertHeader('content-type', 'image/png');

        $this->post('/admin/settings/branding', ['brand_name' => 'X', 'brand_legal_name' => 'X', 'brand_color' => 'red', 'brand_accent' => '#abcdef', 'tracking_prefix' => 'P'])
            ->assertSessionHasErrors(['brand_color', 'tracking_prefix']);
        $this->post('/admin/settings/branding', ['brand_name' => 'X', 'brand_legal_name' => 'X', 'brand_color' => '#000000', 'brand_accent' => '#abcdef', 'tracking_prefix' => 'PE', 'logo' => UploadedFile::fake()->create('x.svg', 5, 'image/svg+xml')])
            ->assertSessionHasErrors('logo');

        $s = $this->create();
        $this->assertStringStartsWith('PE', $s->tracking_number);

        $this->post('/admin/settings/payments', ['type' => 'bank_transfer', 'bank_name' => 'Truist', 'routing_number' => '061000104', 'account_number' => '1234567890', 'enabled' => '1'])->assertSessionHas('ok');
        $raw = DB::table('payment_methods')->value('config');
        $this->assertStringNotContainsString('1234567890', $raw);
        $this->assertSame('1234567890', PaymentMethod::first()->config['account_number']);
        $this->post('/admin/settings/payments', ['type' => 'crypto', 'wallet' => 'x'])->assertSessionHasErrors('type');
        $this->post('/admin/settings/payments', ['type' => 'bank_transfer', 'bank_name' => 'Truist', 'routing_number' => '12', 'account_number' => 'abc'])->assertSessionHasErrors(['routing_number', 'account_number']);

        $svc = \App\Models\Service::where('code', 'intl_value')->first();
        $this->put("/admin/settings/services/{$svc->id}", ['name' => 'Worldwide Value', 'label_name' => 'ww value', 'transit' => '1-3 business days', 'transit_days_min' => 1, 'transit_days_max' => 3, 'active' => '1'])->assertSessionHas('ok');
        $this->assertSame('WW VALUE', $svc->fresh()->label_name);

        foreach (['branding', 'services', 'payments'] as $page) {
            $this->get("/admin/settings/{$page}")->assertOk();
        }
    }
}
