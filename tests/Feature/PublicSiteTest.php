<?php

namespace Tests\Feature;

use App\Models\PaymentMethod;
use App\Models\Shipment;
use App\Models\User;
use App\Support\Mover;
use App\Support\RoutePlanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    private function request(array $over = []): array
    {
        return array_merge([
            'service' => 'dom_same_day', 't' => time() - 60,
            'sender_name' => 'Ada Obi', 'sender_phone' => '404 555 0101', 'sender_address' => 'Ponce de Leon Ave', 'sender_city' => 'Atlanta', 'sender_state' => 'GA', 'sender_postcode' => '30301', 'sender_country' => 'US',
            'receiver_name' => 'Tom Reed', 'receiver_phone' => '313 555 0199', 'receiver_address' => 'Woodward Ave', 'receiver_city' => 'Detroit', 'receiver_state' => 'MI', 'receiver_postcode' => '48201', 'receiver_country' => 'US',
            'pieces' => 1, 'weight_lb' => 4, 'contents' => 'Books', 'handover' => 'pickup',
        ], $over);
    }

    private function shipment(): Shipment
    {
        $s = Shipment::create([
            'service' => 'intl_priority', 'sender_name' => 'Ada Obi', 'sender_address' => 'Secret Lane 7', 'sender_city' => 'Atlanta', 'sender_state' => 'GA', 'sender_country' => 'US',
            'receiver_name' => 'Hidden Person', 'receiver_address' => 'Private Road 12', 'receiver_city' => 'London', 'receiver_country' => 'GB',
            'weight_lb' => 3, 'ship_date' => now(), 'shipped_at' => now(),
        ]);
        foreach (RoutePlanner::draft($s->load('serviceRow')) as $i => $st) {
            $s->stops()->create([...$st, 'position' => $i]);
        }
        Mover::catchUp($s);

        return $s;
    }

    public function test_public_pages_render(): void
    {
        foreach (['/', '/shipping', '/services', '/track'] as $url) {
            $this->get($url)->assertOk()->assertSee('Your Courier');
        }
        $this->get('/')->assertSee('Shipping Made Simple')->assertSee('West Africa');
        $this->get('/shipping')->assertSee('Ground with Freight Pricing')->assertSee('Next Day Air Saver')->assertSee('Worldwide Express');
    }

    public function test_tracking_lookup_shows_progress_without_private_details(): void
    {
        $s = $this->shipment();

        $this->get('/track?number='.urlencode(strtolower($s->prettyNumber())))->assertRedirect('/track/'.$s->tracking_number);
        $page = $this->get('/track/'.$s->tracking_number)->assertOk();
        $page->assertSee('Shipment information received')->assertSee('LONDON GB')->assertSee('Scheduled Delivery');
        $page->assertDontSee('Hidden Person')->assertDontSee('Private Road')->assertDontSee('Secret Lane');

        $this->get('/track?number=hello')->assertOk()->assertSee('doesn&#039;t look like a tracking number', false);
        $this->get('/track/GW0000000000000000')->assertNotFound()->assertSee('couldn&#039;t find', false);
    }

    public function test_held_shipment_shows_notice_invoice_and_bank_details(): void
    {
        $s = $this->shipment();
        PaymentMethod::create(['type' => 'bank_transfer', 'enabled' => true, 'config' => ['bank_name' => 'Truist', 'routing_number' => '061000104', 'account_number' => '99887766', 'swift' => null]]);
        Mover::hold($s, 'Held at customs', "Customs needs the invoice.\n<script>alert(1)</script>");
        $charge = $s->charges()->create(['type' => 'duties_taxes', 'description' => 'Import duties and taxes', 'amount' => 84.2]);

        $page = $this->get('/track/'.$s->tracking_number)->assertOk();
        $page->assertSee('Held at customs')->assertSee('Customs needs the invoice.')->assertSee('$84.20')
            ->assertSee($charge->number)->assertSee('99887766')->assertSee('Your Courier LLC')
            ->assertDontSee('<script>alert(1)</script>', false);

        // Bank details only appear while something is owed.
        $charge->forceFill(['status' => 'paid', 'paid_at' => now()])->save();
        $this->get('/track/'.$s->tracking_number)->assertDontSee('99887766');
    }

    public function test_customer_creates_a_request_that_waits_for_admin(): void
    {
        $this->post('/shipping', $this->request())->assertRedirect();
        $s = Shipment::firstOrFail();
        $this->assertSame('requested', $s->status);
        $this->assertSame('website', $s->source);
        $this->assertSame(0, $s->stops()->count());
        $this->assertStringContainsString('pickup', $s->customer_notes);

        $this->get('/track/'.$s->tracking_number)->assertOk()->assertSee('Request Received');

        $this->travel(3)->days();
        $this->get('/track/'.$s->tracking_number);
        $this->assertSame('requested', $s->fresh()->status);

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->get('/admin/shipments')->assertSee('1 new website request');
        $this->post("/admin/shipments/{$s->tracking_number}/confirm")->assertSessionHas('ok');
        $s->refresh();
        $this->assertSame('booked', $s->status);
        $this->assertGreaterThan(3, $s->stops()->count());
    }

    public function test_request_validation_and_spam_guards(): void
    {
        $this->post('/shipping', $this->request(['receiver_country' => 'GB']))->assertSessionHasErrors('service');
        $this->post('/shipping', $this->request(['contents' => '']))->assertSessionHasErrors('contents');
        $this->post('/shipping', $this->request(['website' => 'http://spam.example']))->assertSessionHasErrors();
        $this->post('/shipping', $this->request(['t' => time()]))->assertSessionHasErrors();
        $this->assertSame(0, Shipment::count());

        cache()->flush(); // start the rate limit afresh
        for ($i = 0; $i < 5; $i++) {
            $this->post('/shipping', $this->request());
        }
        $this->post('/shipping', $this->request())->assertStatus(429);
        $this->assertSame(5, Shipment::count());
    }

    public function test_several_numbers_show_a_list_and_unknown_ones_are_marked(): void
    {
        $a = $this->shipment();
        $this->get('/track?number='.urlencode($a->tracking_number."\nGW0000000000000000\nhello"))
            ->assertOk()->assertSee('3 Tracking Numbers')->assertSee($a->tracking_number)->assertSee('Not found')->assertSee('View Details')
            ->assertDontSee('Secret Lane 7')->assertDontSee('Hidden Person');
        $many = implode("\n", array_map(fn ($i) => 'GW'.str_pad((string) $i, 16, '0', STR_PAD_LEFT), range(1, 26)));
        $this->get('/track?number='.urlencode($many))->assertOk()->assertSee('up to 25 numbers');
    }

    public function test_tracking_pages_have_no_fraud_card_and_use_five_steps(): void
    {
        $s = $this->shipment();
        $page = $this->get('/track/'.$s->tracking_number)->assertOk();
        $page->assertSee('Latest Update')->assertSee('Show Details')->assertSee('Shipped / Billed On')->assertSee('We Have Your Package')
            ->assertDontSee('Stay Safe')->assertDontSee('Avoid Fraud')->assertDontSee('Picked Up</div>', false);
        $this->get('/track')->assertOk()->assertSee('up to 25 tracking numbers')->assertSee('Recently Tracked');
    }

    public function test_support_and_legal_pages_render_and_the_footer_links_to_them(): void
    {
        \App\Models\Setting::put(['brand_email' => 'help@yourcourier.example', 'brand_dropoffs' => "Atlanta Hub, 1 Main St\nDecatur Shop, 2 Elm St"]);
        $this->get('/support')->assertOk()->assertSee('Help and Support Center')->assertSee('How do I pay?')->assertSee('Decatur Shop, 2 Elm St')->assertSee('help@yourcourier.example')
            ->assertSee('bank transfer')->assertDontSee('Stay Safe')->assertDontSee('Saturday');
        foreach (['terms' => 'Terms and Conditions', 'privacy' => 'Privacy Notice', 'cookies' => 'Cookie Settings'] as $url => $title) {
            $this->get('/'.$url)->assertOk()->assertSee($title);
        }
        $this->get('/cookies')->assertSee('Clear Recently Tracked');
        $this->get('/')->assertOk()->assertSee(route('terms'), false)->assertSee(route('privacy'), false)->assertSee(route('cookies'), false)->assertSee(route('support'), false);
    }

    public function test_top_bar_has_location_alerts_language_and_support(): void
    {
        $this->get('/')->assertOk()->assertSee('Find Closest')->assertSee('Service Alerts')->assertSee('United States - English')->assertSee(route('support'), false)
            ->assertSee('There are no service alerts right now.')->assertDontSee('aria-label="1 alert"', false);
        \App\Models\Setting::put(['brand_alert' => 'Snow may delay deliveries.', 'brand_dropoffs' => "Atlanta Hub, 1 Main St, Atlanta, GA\nSeattle Shop, 4 Pike St, Seattle, WA"]);
        $this->get('/')->assertSee('Snow may delay deliveries.')->assertSee('aria-label="1 alert"', false)->assertSee('Seattle Shop, 4 Pike St, Seattle, WA')->assertSee('ZIP code, city or state')->assertDontSee('Georgia only');
    }

    public function test_recipient_time_zone_is_picked_from_country_and_state(): void
    {
        $this->assertSame('America/Chicago', \App\Support\Timezones::for('US', 'TX'));
        $this->assertSame('America/Los_Angeles', \App\Support\Timezones::for('us', 'wa'));
        $this->assertSame('America/Phoenix', \App\Support\Timezones::for('US', 'AZ'));
        $this->assertSame('America/Vancouver', \App\Support\Timezones::for('CA', 'BC'));
        $this->assertSame('Africa/Lagos', \App\Support\Timezones::for('NG'));
        $this->assertSame('Europe/London', \App\Support\Timezones::for('GB'));
        $this->assertSame('UTC', \App\Support\Timezones::for(null));
    }

    public function test_package_history_uses_the_recipient_time_zone(): void
    {
        $s = $this->shipment();
        $s->update(['receiver_country' => 'US', 'receiver_state' => 'TX']);
        $s->events()->update(['occurred_at' => '2026-01-15 18:30:00']);
        $this->get('/track/'.$s->tracking_number)->assertOk()->assertSee('12:30 PM')->assertDontSee('6:30 PM')->assertSee('(CST)');
        $s->update(['receiver_country' => 'GB', 'receiver_state' => null]);
        $this->get('/track/'.$s->tracking_number)->assertSee('6:30 PM')->assertSee('(GMT)');
    }

    public function test_city_decides_the_time_zone_inside_split_states(): void
    {
        $tz = fn ($st, $city) => \App\Support\Timezones::for('US', $st, $city);
        $this->assertSame('America/Denver', $tz('TX', 'El Paso'));
        $this->assertSame('America/Chicago', $tz('TX', 'Dallas'));
        $this->assertSame('America/Chicago', $tz('FL', 'Pensacola'));
        $this->assertSame('America/New_York', $tz('FL', 'Miami'));
        $this->assertSame('America/Chicago', $tz('MO', 'Saint Louis'));
        $this->assertSame('America/Chicago', $tz('MO', 'St. Louis'));
        $this->assertSame('America/Boise', $tz('ID', 'Boise'));
        $this->assertSame('America/Chicago', $tz('TX', 'Portland'));       // not Portland, Oregon
        $this->assertSame('America/Los_Angeles', $tz('OR', 'Portland'));
        $this->assertSame('America/Vancouver', \App\Support\Timezones::for('CA', 'BC', 'Vancouver'));
        $this->assertSame('America/Manaus', \App\Support\Timezones::for('BR', 'AM', 'Manaus'));
        $this->assertSame('Asia/Vladivostok', \App\Support\Timezones::for('RU', null, 'Vladivostok'));
    }

    public function test_footer_shows_no_contact_details_or_hints(): void
    {
        \App\Models\Setting::put(['brand_phone' => '404 555 0100', 'brand_email' => 'help@yourcourier.example']);
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('~<footer.*</footer>~s', $html, $m);
        $this->assertStringNotContainsString('404 555 0100', $m[0]);
        $this->assertStringNotContainsString('help@yourcourier.example', $m[0]);
        $this->assertStringNotContainsString('Add your links in Branding settings', $html);
        $this->assertStringNotContainsString('Pay at Drop-Off', $html);
        $this->assertStringContainsString('Door-to-Door Pickup', $html);
        $this->assertStringContainsString('Can I track several packages at once?', $html);
    }

    public function test_demo_command_creates_and_removes_four_sample_shipments(): void
    {
        $this->artisan('courier:demo')->assertSuccessful();
        $demo = Shipment::where('source', 'demo')->get();
        $this->assertCount(4, $demo);
        $this->assertEqualsCanonicalizing(['delivered', 'on_hold'], $demo->pluck('status')->intersect(['delivered', 'on_hold'])->values()->all());
        foreach ($demo as $s) {
            $this->get('/track/'.$s->tracking_number)->assertOk();
        }
        $this->artisan('courier:demo')->assertSuccessful();   // running again replaces, never piles up
        $this->assertCount(4, Shipment::where('source', 'demo')->get());
        $this->artisan('courier:demo --remove')->assertSuccessful();
        $this->assertCount(0, Shipment::where('source', 'demo')->get());
    }

    public function test_shipment_details_service_starts_with_the_courier_name(): void
    {
        $s = $this->shipment();
        $this->get('/track/'.$s->tracking_number)->assertOk()->assertSee('Your Courier Worldwide Express');
    }

    public function test_us_shipments_go_through_sparta_tn_before_the_recipient(): void
    {
        $route = function (array $over) {
            $s = Shipment::create($over + [
                'service' => 'dom_budget', 'sender_name' => 'A', 'sender_address' => 'x', 'sender_city' => 'Atlanta', 'sender_state' => 'GA', 'sender_country' => 'US',
                'receiver_name' => 'B', 'receiver_address' => 'y', 'receiver_city' => 'Dallas', 'receiver_state' => 'TX', 'receiver_country' => 'US',
                'weight_lb' => 3, 'ship_date' => now(),
            ]);

            return collect(RoutePlanner::draft($s->load('serviceRow')))->pluck('location')->values()->all();
        };
        $domestic = $route([]);
        $this->assertSame('Atlanta, GA, US', $domestic[0]);
        $this->assertSame('Sparta, TN, US', $domestic[2]);
        $this->assertSame('Dallas, TX, US', end($domestic));
        $this->assertNotContains('Atlanta, GA, US', array_slice($domestic, 2, -1));

        $export = $route(['service' => 'intl_priority', 'receiver_city' => 'Lagos', 'receiver_state' => null, 'receiver_country' => 'NG']);
        $this->assertSame('Sparta, TN, US', $export[2]);

        $import = $route(['service' => 'intl_priority', 'sender_city' => 'Lagos', 'sender_state' => null, 'sender_country' => 'NG']);
        $this->assertContains('Sparta, TN, US', $import);
    }

    public function test_unknown_pages_show_the_styled_not_found_page(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee("We Can't Find That Page", false)->assertSee('Back on Track');
    }

    public function test_declined_request_disappears_from_tracking(): void
    {
        $this->post('/shipping', $this->request());
        $s = Shipment::firstOrFail();
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->post("/admin/shipments/{$s->tracking_number}/decline")->assertRedirect();
        $this->get('/track/'.$s->tracking_number)->assertNotFound();
    }
}
