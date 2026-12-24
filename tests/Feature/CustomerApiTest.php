<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_and_update_customer(): void
    {
        $create = $this->postJson('/api/customers', [
            'name' => 'Arun Kumar',
            'email' => 'arun@example.com',
            'mobile' => '9840011223',
            'city' => 'Chennai',
            'state' => 'Tamil Nadu',
            'gst_number' => '33ABCDE1234F1Z5',
        ]);

        $create->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', 'arun@example.com');

        $id = $create->json('data.id');

        $this->putJson("/api/customers/{$id}", [
            'city' => 'Coimbatore',
        ])->assertOk()
            ->assertJsonPath('data.city', 'Coimbatore');
    }

    public function test_rejects_duplicate_customer_email(): void
    {
        Customer::factory()->create(['email' => 'same@example.com']);

        $this->postJson('/api/customers', [
            'name' => 'Second User',
            'email' => 'same@example.com',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_can_fetch_orders_by_customer_email(): void
    {
        Customer::factory()->create(['email' => 'history@example.com']);

        $this->getJson('/api/customers/history@example.com/orders')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', 'history@example.com');
    }
}
