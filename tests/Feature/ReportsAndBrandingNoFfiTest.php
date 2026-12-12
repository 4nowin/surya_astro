<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Astrologer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use JmeEph\FFI\JmeEphFFI;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReportsAndBrandingNoFfiTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'name' => 'Pandit Acharya',
            'email' => 'acharya.reports@example.com',
            'password' => bcrypt('password123'),
        ]);

        Role::findOrCreate('Astrologer', 'admin');
        $this->admin->assignRole('Astrologer');

        Astrologer::create([
            'admin_id' => $this->admin->id,
            'name' => 'Pandit Acharya',
            'language' => 'en',
            'astrologer_language' => 'Hindi, English',
            'expertise' => 'Vedic Astrology',
            'experience' => '10 years',
            'price' => 50,
            'status' => 'online',
            'active' => 1,
        ]);

        // Fail loudly if anything attempts to instantiate JmeEphFFI
        $this->app->bind(JmeEphFFI::class, function () {
            throw new \RuntimeException('JmeEphFFI must not be instantiated on DB/storage routes.');
        });
    }

    public function test_get_astrologer_reports_returns_200_without_instantiating_ffi(): void
    {
        Sanctum::actingAs($this->admin, ['*']);

        $response = $this->getJson('/api/astrologer/reports');

        $response->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_get_and_update_astrologer_branding_return_200_without_instantiating_ffi(): void
    {
        Sanctum::actingAs($this->admin, ['*']);

        $getResponse = $this->getJson('/api/astrologer/branding');
        $getResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['success', 'data' => ['practitioner_id', 'practitioner_name']]);

        $postResponse = $this->postJson('/api/astrologer/branding', [
            'display_name' => 'Acharya Vashishtha',
            'headline' => 'Jyotish Ratna',
        ]);
        $postResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.practitioner_name', 'Acharya Vashishtha');
    }
}
