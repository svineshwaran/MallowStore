<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BusinessProfileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_save_business_profile_and_upload_logo(): void
    {
        Storage::fake('public');

        $this->putJson('/api/business-profile', [
            'business_name' => 'Sri Murugan Traders',
            'owner_name' => 'Murugan',
            'mobile' => '9876543210',
            'email' => 'shop@example.com',
            'gst_number' => '33AAACM1234A1Z1',
            'city' => 'Madurai',
            'state' => 'Tamil Nadu',
            'pincode' => '625001',
            'invoice_prefix' => 'smt',
            'invoice_footer_text' => 'Thank you!',
        ])->assertOk()
            ->assertJsonPath('data.business_name', 'Sri Murugan Traders')
            ->assertJsonPath('data.invoice_prefix', 'SMT');

        $file = UploadedFile::fake()->image('logo.png', 200, 200);

        $upload = $this->postJson('/api/business-profile/logo', [
            'logo' => $file,
        ])->assertOk();

        $logoPath = $upload->json('data.logo_path');
        $this->assertNotNull($logoPath);
        Storage::disk('public')->assertExists($logoPath);

        $this->deleteJson('/api/business-profile/logo')
            ->assertOk()
            ->assertJsonPath('data.logo_path', null);
    }
}
