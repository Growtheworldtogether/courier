<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\PaymentMethod;
use App\Models\Rate;
use App\Models\Service;
use App\Models\Shipment;
use App\Models\User;
use App\Support\Pricing;
use App\Support\ZipZones;
use App\Support\Zones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatesAndPaymentTest extends TestCase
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

    private function svc(string $code): Service
    {
        return Service::where('code', $code)->firstOrFail();
    }

    public function test_rate_data_is_loaded_by_the_migration(): void
    {
        $this->assertGreaterThan(14000, \DB::table('rate_rows')->count());
        $this->assertGreaterThan(190, \DB::table('country_zones')->distinct()->count('country'));
        $this->assertGreaterThan(850, \DB::table('zip3')->count());
    }

    public function test_domestic_zone_comes_from_zip_distance(): void
    {
        $this->assertSame(2, ZipZones::zone('30301', '30303'));          // Atlanta to Atlanta
        $this->assertSame(8, ZipZones::zone('30301', '90001'));          // Atlanta to Los Angeles
        $this->assertSame(2, ZipZones::zone('30301-1234', '30303'));     // ZIP+4 is accepted
        $this->assertNull(ZipZones::zone('30301', '99501'));             // Alaska is priced by hand
        $this->assertNull(ZipZones::zone('30301', 'abc'));
        $this->assertNull(ZipZones::zone(null, '30303'));
    }

    public function test_domestic_prices_match_the_printed_tables(): void
    {
        $ground = $this->svc('dom_budget');
        $this->assertEquals(13.76, Pricing::quote($ground, 'US', 'US', '30301', '30303', 4)['price']);   // zone 2, 4 lbs
        $this->assertEquals(20.51, Pricing::quote($ground, 'US', 'US', '30301', '90001', 4)['price']);   // zone 8, 4 lbs
        // two packages are priced one by one: 2 x (4 lb package)
        $this->assertEquals(27.52, Pricing::quote($ground, 'US', 'US', '30301', '30303', 8, 2)['price']);
        // 20 x 20 x 20 in is 8000 / 166 = 48.2, billed as 49 lbs
        $this->assertEquals(29.52, Pricing::quote($ground, 'US', 'US', '30301', '30303', 4, 1, 20, 20, 20)['price']);
        // above 150 lbs in one package: price per pound x weight (zone 5 is 0.91 per lb); 30301 to 60601 (Chicago) is 600+ miles
        $heavy = Pricing::quote($ground, 'US', 'US', '30301', '60601', 160);
        $this->assertSame('ok', $heavy['state']);
        $this->assertGreaterThan(100, $heavy['price']);
    }

    public function test_export_prices_match_the_printed_tables(): void
    {
        $express = $this->svc('intl_priority');
        $this->assertEquals(448.80, Pricing::quote($express, 'US', 'NG', null, null, 5)['price']);          // zone 908, 5 lbs
        $this->assertEquals(488.80, Pricing::quote($this->svc('intl_early'), 'US', 'NG', null, null, 5)['price']);  // Express Plus adds $40
        $this->assertEquals(421.40, Pricing::quote($this->svc('intl_value'), 'US', 'GH', null, null, 5)['price']);  // Saver zone 408
        $this->assertEquals(7886.00, Pricing::quote($express, 'US', 'NG', null, null, 200)['price']);        // 200 x 39.43 per lb
        $this->assertEquals(7608.00, Pricing::quote($this->svc('intl_freight'), 'US', 'NG', null, null, 200)['price']); // pallet freight 151-999 lbs, 38.04 per lb
    }

    public function test_availability_follows_the_zone_chart(): void
    {
        $this->assertSame('unavailable', Pricing::quote($this->svc('intl_priority'), 'US', 'GH', null, null, 5)['state']);   // no Express to Ghana
        $this->assertSame('unavailable', Pricing::quote($this->svc('intl_freight'), 'US', 'NG', null, null, 5)['state']);    // pallets start above 150 lbs
        $this->assertSame('unavailable', Pricing::quote($this->svc('dom_budget'), 'US', 'NG', null, null, 5)['state']);      // domestic service on an international route
        $this->assertSame('on_request', Pricing::quote($this->svc('dom_budget'), 'US', 'US', '30301', '99501', 5)['state']); // Alaska
        $this->assertSame('on_request', Pricing::quote($this->svc('intl_priority'), 'NG', 'US', null, null, 5)['state']); // inbound is confirmed by us
    }

    public function test_the_ups_style_domestic_services_are_priced_from_the_tables(): void
    {
        // 4 lbs, Atlanta to Atlanta (zone 2), read from the Daily Rates data
        $price = fn (string $code) => Pricing::quote($this->svc($code), 'US', 'US', '30301', '30303', 4);
        $this->assertEquals(84.31, $price('dom_nda_early')['price']);
        $this->assertEquals(51.65, $price('dom_nda_saver')['price']);
        $this->assertEquals(32.02, $price('dom_2da_am')['price']);
        $this->assertEquals(29.28, $price('dom_2da')['price']);
        $this->assertEquals(21.01, $price('dom_accelerated')['price']);   // 3 Day Select
        $this->assertSame(['Next Day Air Early', 'Next Day Air', 'Next Day Air Saver', '2nd Day Air A.M.', '2nd Day Air', '3 Day Select', 'Ground', 'Same Day Delivery', 'Ground with Freight Pricing'],
            Service::where('region', 'domestic')->orderBy('sort')->pluck('name')->all());
    }

    public function test_bulk_service_needs_its_minimum_weight(): void
    {
        $bulk = $this->svc('dom_freight');
        $this->assertSame('unavailable', Pricing::quote($bulk, 'US', 'US', '30301', '30303', 4)['state']);
        $this->assertSame('ok', Pricing::quote($bulk, 'US', 'US', '30301', '30303', 200)['state']);
    }

    public function test_manual_services_use_the_admin_rates(): void
    {
        $same = $this->svc('dom_same_day');
        $this->assertSame('on_request', Pricing::quote($same, 'US', 'US', '30301', '30303', 4)['state']);
        Rate::create(['service_code' => 'dom_same_day', 'zone' => 'domestic', 'base' => 10, 'per_lb' => 2]);
        $this->assertEquals(18.0, Pricing::quote($same, 'US', 'US', '30301', '30303', 4)['price']);
        $this->assertSame('west_africa', Zones::for('US', 'NG'));
    }

    public function test_quote_endpoint_prices_every_service_for_a_route(): void
    {
        $json = $this->getJson('/shipping/quote?from=US&to=US&from_zip=30301&to_zip=30303&weight=4')->assertOk()->json();
        $this->assertSame('ok', $json['dom_budget']['state']);
        $this->assertEquals(13.76, $json['dom_budget']['price']);
        $this->assertSame('unavailable', $json['intl_priority']['state']);

        $intl = $this->getJson('/shipping/quote?from=US&to=NG&weight=5')->assertOk()->json();
        $this->assertEquals(448.80, $intl['intl_priority']['price']);
        $this->getJson('/shipping/quote?from=US&to=US')->assertStatus(422);
    }

    public function test_booking_needs_a_zip_for_us_addresses(): void
    {
        $this->post('/shipping', $this->request(['sender_postcode' => '']))->assertSessionHasErrors('sender_postcode');
        $this->post('/shipping', $this->request(['receiver_postcode' => 'abc']))->assertSessionHasErrors('receiver_postcode');
        $this->assertSame(0, Shipment::count());
    }

    public function test_booking_with_a_price_creates_an_unpaid_charge_and_needs_confirmation(): void
    {
        $this->post('/shipping', $this->request(['service' => 'dom_budget']))->assertSessionHasErrors('accept');
        $this->assertSame(0, Shipment::count());

        $this->post('/shipping', $this->request(['service' => 'dom_budget', 'accept' => 1]))->assertRedirect();
        $s = Shipment::first();
        $charge = $s->charges->first();
        $this->assertSame('shipping', $charge->type);
        $this->assertSame('unpaid', $charge->status);
        $this->assertGreaterThan(10, (float) $charge->amount);
        $this->assertSame('requested', $s->status);
    }

    public function test_booking_a_service_that_is_not_offered_is_refused(): void
    {
        $this->post('/shipping', $this->request(['service' => 'intl_priority', 'receiver_country' => 'GH', 'receiver_postcode' => '', 'accept' => 1]))->assertSessionHasErrors('service');
        $this->assertSame(0, Shipment::count());
    }

    public function test_booking_without_a_price_has_no_charge_and_needs_no_confirmation(): void
    {
        $this->post('/shipping', $this->request())->assertRedirect();   // Same Day has no rate yet
        $this->assertSame(0, Charge::count());
        $this->assertSame(1, Shipment::count());
    }

    public function test_tracking_page_shows_payment_details_for_a_request_until_paid(): void
    {
        PaymentMethod::create(['type' => 'bank_transfer', 'enabled' => true, 'config' => ['bank_name' => 'Truist', 'routing_number' => '061000104', 'account_number' => '99887766', 'swift' => null]]);
        $this->post('/shipping', $this->request(['service' => 'dom_budget', 'sender_postcode' => '30301', 'receiver_postcode' => '30303', 'accept' => 1]));
        $s = Shipment::first();

        $page = $this->get('/track/'.$s->tracking_number)->assertOk();
        $page->assertSee('Payment needed to start your shipment')->assertSee('$13.76')->assertSee('Truist')->assertSee('99887766');

        $s->charges->first()->forceFill(['status' => 'paid', 'paid_at' => now()])->save();
        $this->get('/track/'.$s->tracking_number)->assertDontSee('Payment needed to start your shipment')->assertDontSee('99887766');
    }

    public function test_shipping_page_has_payment_step_and_no_fraud_warnings(): void
    {
        $this->get('/shipping')->assertOk()->assertSee('Payment')->assertSee('Review and Confirm');
        foreach (['/', '/shipping', '/services', '/track'] as $url) {
            $this->get($url)->assertDontSee('Stay Safe')->assertDontSee('gift cards')->assertDontSee('Protect Against Fraud');
        }
    }

    public function test_admin_can_save_and_clear_manual_rates(): void
    {
        $admin = User::factory()->create(['password' => 'secret-password-1']);
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->post('/admin/settings/rates', ['rates' => [
            'dom_same_day' => ['domestic' => ['base' => '12.50', 'per_lb' => '1.25']],
            'intl_same_day' => ['west_africa' => ['base' => '80', 'per_lb' => ''], 'domestic' => ['base' => '5']],
        ]])->assertSessionHasNoErrors();

        $this->assertSame(1, Rate::where('service_code', 'dom_same_day')->count());
        $this->assertEquals(80.0, (float) Rate::where('service_code', 'intl_same_day')->where('zone', 'west_africa')->value('base'));
        $this->assertSame(0, Rate::where('service_code', 'intl_same_day')->where('zone', 'domestic')->count());

        $this->actingAs($admin)->post('/admin/settings/rates', ['rates' => ['dom_same_day' => ['domestic' => ['base' => '', 'per_lb' => '']]]]);
        $this->assertSame(0, Rate::where('service_code', 'dom_same_day')->count());
        $this->actingAs($admin)->get('/admin/settings/rates')->assertOk()->assertSee('Rates');
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['password' => 'secret-password-1']);
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_admin_can_switch_a_service_between_a_ups_table_and_hand_pricing(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/settings/rates')->assertOk()->assertSee('Rate data loaded')->assertSee('How each service is priced');

        $this->actingAs($admin)->post('/admin/settings/rates/sources', ['src' => [
            'dom_same_day' => ['table' => 'nda', 'surcharge' => '5'],
            'dom_budget' => ['table' => '', 'surcharge' => '0'],
        ]])->assertSessionHasNoErrors();

        $this->assertSame('nda', $this->svc('dom_same_day')->rate_table);
        $this->assertNull($this->svc('dom_budget')->rate_table);
        $this->assertSame('on_request', Pricing::quote($this->svc('dom_budget'), 'US', 'US', '30301', '30303', 4)['state']);

        $this->actingAs($admin)->post('/admin/settings/rates/sources', ['src' => ['dom_same_day' => ['table' => 'nope']]])->assertSessionHasErrors('src.dom_same_day.table');
    }

    public function test_admin_can_replace_rate_data_from_a_csv_and_bad_files_are_refused(): void
    {
        $admin = $this->admin();
        $before = \DB::table('rate_rows')->count();

        $bad = \Illuminate\Http\UploadedFile::fake()->createWithContent('rates.csv', "wrong,header\n1,2\n");
        $this->actingAs($admin)->post('/admin/settings/rates/import', ['kind' => 'rates', 'file' => $bad])->assertSessionHasErrors('file');
        $this->assertSame($before, \DB::table('rate_rows')->count());

        $good = \Illuminate\Http\UploadedFile::fake()->createWithContent('rates.csv', "table_key,zone,kind,weight,price\nground,2,w,1,9.99\nground,2,w,2,11.50\n");
        $this->actingAs($admin)->post('/admin/settings/rates/import', ['kind' => 'rates', 'file' => $good])->assertSessionHas('ok');
        $this->assertSame(2, \DB::table('rate_rows')->count());
    }
}
