<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReportsAndBrandingSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_astrologer_can_fetch_branding_and_reports_without_500(): void
    {
        $admin = Admin::create([
            'name' => 'Brand New Pandit',
            'email' => 'newpandit@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password123'),
        ]);

        $role = Role::firstOrCreate(['name' => 'Astrologer', 'guard_name' => 'admin']);
        $admin->assignRole($role);

        Sanctum::actingAs($admin, ['*']);

        $brandingResponse = $this->getJson('/api/astrologer/branding');
        $brandingResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.practitioner_id', $admin->id);

        $reportsResponse = $this->getJson('/api/astrologer/reports?page=1');
        $reportsResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0);
    }
}
