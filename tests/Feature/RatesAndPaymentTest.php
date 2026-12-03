<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\PaymentMethod;
use App\Models\Rate;
use App\Models\Shipment;
use App\Models\User;
use App\Support\Zones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatesAndPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function request(array $over = []): array
    {
        return array_merge([
            'service' => 'dom_accelerated', 't' => time() - 60,
            'sender_name' => 'Ada Obi', 'sender_phone' => '404 555 0101', 'sender_address' => 'Ponce de Leon Ave', 'sender_city' => 'Atlanta', 'sender_state' => 'GA', 'sender_country' => 'US',
            'receiver_name' => 'Tom Reed', 'receiver_phone' => '313 555 0199', 'receiver_address' => 'Woodward Ave', 'receiver_city' => 'Detroit', 'receiver_state' => 'MI', 'receiver_country' => 'US',
            'pieces' => 1, 'weight_lb' => 4, 'contents' => 'Books', 'handover' => 'pickup',
        ], $over);
    }

    public function test_zones_follow_the_non_us_end_of_the_route(): void
    {
        $this->assertSame('domestic', Zones::for('US', 'US'));
        $this->assertSame('west_africa', Zones::for('US', 'NG'));
        $this->assertSame('west_africa', Zones::for('GH', 'US'));
        $this->assertSame('europe', Zones::for('US', 'GB'));
        $this->assertSame('latam', Zones::for('US', 'MX'));
        $this->assertSame('africa', Zones::for('US', 'KE'));
        $this->assertSame('world', Zones::for('US', 'JP'));
    }

    public function test_quote_uses_base_plus_per_lb_and_dimensional_weight(): void
    {
        Rate::create(['service_code' => 'dom_accelerated', 'zone' => 'domestic', 'base' => 10, 'per_lb' => 2]);

        $this->assertSame(18.0, Rate::quote('dom_accelerated', 'US', 'US', 4));
        $this->assertSame(18.0, Rate::quote('dom_accelerated', 'US', 'US', 3.2)); // 3.2 lb rounds up to 4 lb
        // 20x20x20 in = 8000 / 139 = 57.6 lb dimensional, rounds up to 58 lb
        $this->assertSame(126.0, Rate::quote('dom_accelerated', 'US', 'US', 5, 1, 20, 20, 20));
        $this->assertNull(Rate::quote('dom_urgent', 'US', 'US', 4));
    }

    public function test_booking_with_a_rate_creates_an_unpaid_charge_and_needs_confirmation(): void
    {
        Rate::create(['service_code' => 'dom_accelerated', 'zone' => 'domestic', 'base' => 10, 'per_lb' => 2]);

        $this->post('/shipping', $this->request())->assertSessionHasErrors('accept');
        $this->assertSame(0, Shipment::count());

        $this->post('/shipping', $this->request(['accept' => 1]))->assertRedirect();
        $s = Shipment::first();
        $charge = $s->charges->first();
        $this->assertSame('shipping', $charge->type);
        $this->assertSame('unpaid', $charge->status);
        $this->assertEquals(18.0, (float) $charge->amount);
        $this->assertSame('requested', $s->status);
    }

    public function test_booking_without_a_rate_has_no_charge_and_needs_no_confirmation(): void
    {
        $this->post('/shipping', $this->request())->assertRedirect();
        $this->assertSame(0, Charge::count());
        $this->assertSame(1, Shipment::count());
    }

    public function test_tracking_page_shows_payment_details_for_a_request_until_paid(): void
    {
        Rate::create(['service_code' => 'dom_accelerated', 'zone' => 'domestic', 'base' => 10, 'per_lb' => 2]);
        PaymentMethod::create(['type' => 'bank_transfer', 'enabled' => true, 'config' => ['bank_name' => 'Truist', 'routing_number' => '061000104', 'account_number' => '99887766', 'swift' => null]]);
        $this->post('/shipping', $this->request(['accept' => 1]));
        $s = Shipment::first();

        $page = $this->get('/track/'.$s->tracking_number)->assertOk();
        $page->assertSee('Payment needed to start your shipment')->assertSee('$18.00')->assertSee('Truist')->assertSee('99887766');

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

    public function test_admin_can_save_and_clear_rates(): void
    {
        $admin = User::factory()->create(['password' => 'secret-password-1']);
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->post('/admin/settings/rates', ['rates' => [
            'dom_accelerated' => ['domestic' => ['base' => '12.50', 'per_lb' => '1.25']],
            'intl_priority' => ['west_africa' => ['base' => '80', 'per_lb' => ''], 'domestic' => ['base' => '5']],
        ]])->assertSessionHasNoErrors();

        $this->assertSame(1, Rate::where('service_code', 'dom_accelerated')->count());
        $this->assertEquals(80.0, (float) Rate::where('service_code', 'intl_priority')->where('zone', 'west_africa')->value('base'));
        $this->assertSame(0, Rate::where('service_code', 'intl_priority')->where('zone', 'domestic')->count());

        $this->actingAs($admin)->post('/admin/settings/rates', ['rates' => ['dom_accelerated' => ['domestic' => ['base' => '', 'per_lb' => '']]]]);
        $this->assertSame(0, Rate::where('service_code', 'dom_accelerated')->count());
        $this->actingAs($admin)->get('/admin/settings/rates')->assertOk()->assertSee('Rates');
    }
}
