<?php

namespace Tests\Feature;

use App\Jobs\RescoreCustomer;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class InvoiceRescoreTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function seedCustomer(): void
    {
        Customer::create(['id' => 14590, 'country' => 'United Kingdom']);
        Product::create(['stock_code' => '22423', 'description' => 'REGENCY CAKESTAND 3 TIER', 'unit_price' => 12.75]);
        Invoice::create(['invoice_no' => '500000', 'customer_id' => 14590, 'invoice_date' => '2011-01-01 10:00:00', 'source' => 'dataset']);
    }

    public function test_invoice_is_capped_and_rescored_with_toast(): void
    {
        $this->seedCustomer();
        $after = ['segment' => ['code' => 'LOYAL', 'name' => 'x'], 'rfm' => ['name_id' => 'Juara', 'segment_code' => 'champions'],
            'churn' => ['probability' => 0.12, 'risk_level' => 'RENDAH'], 'priority' => ['urgency' => 'RUTIN']];
        Http::fake([
            '*/model' => Http::response(['cap_upper' => ['Quantity' => 42, 'Price' => 11.25]]),
            '*/score/customer/*' => Http::response(['customer_id' => 14590, 'model_version' => 'v1', 'before' => null, 'after' => $after]),
            '*' => Http::response(['model_version' => 'v1']),
        ]);
        $res = $this->actingAs(User::first())->post(route('invoice.store'), ['customer_id' => 14590, 'items' => [
            ['stock_code' => '22423', 'description' => 'REGENCY CAKESTAND 3 TIER', 'quantity' => 100, 'unit_price' => 50]]]);
        $res->assertRedirect(route('pelanggan.show', 14590))->assertSessionHas('rescore');
        $item = Invoice::where('source', 'web')->first()->items()->first();
        $this->assertSame(42, $item->quantity);              // capping Quantity
        $this->assertEquals(11.25, $item->unit_price);       // capping Price
        $this->assertEquals('2011-01-01 10:00:00', Invoice::where('source', 'web')->first()->invoice_date->toDateTimeString());
        Http::assertSent(fn ($r) => str_contains($r->url(), '/score/customer/14590') && str_contains($r->url(), 'trigger=invoice'));
    }

    public function test_invoice_is_queued_when_ml_offline(): void
    {
        $this->seedCustomer();
        Queue::fake();
        Http::fake(['*' => Http::response(null, 500)]);
        $this->actingAs(User::first())->post(route('invoice.store'), ['customer_id' => 14590, 'items' => [
            ['stock_code' => '22423', 'description' => 'REGENCY CAKESTAND 3 TIER', 'quantity' => 2, 'unit_price' => 12.75]]])
            ->assertSessionHas('warning');
        Queue::assertPushed(RescoreCustomer::class);
    }
}
