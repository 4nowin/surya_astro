<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use App\Services\FirebaseNotificationService;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class FcmTokenAndSuperAdminCenterTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $webmaster;
    protected Admin $practitioner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AdminSeeder::class);

        $this->webmaster = Admin::where('email', 'webmaster@astrosetu.com')->firstOrFail();
        $this->practitioner = Admin::where('email', 'ravinder@astrosetu.com')->firstOrFail();
    }

    public function test_astrologer_can_save_fcm_token_and_logout_clears_it(): void
    {
        Sanctum::actingAs($this->practitioner, ['*']);

        $response = $this->postJson('/api/astrologer/fcm-token', [
            'fcm_token' => 'pandit_fcm_token_abc123',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'fcm_token' => 'pandit_fcm_token_abc123',
            ]);

        $this->assertDatabaseHas('admins', [
            'id' => $this->practitioner->id,
            'fcm_token' => 'pandit_fcm_token_abc123',
        ]);

        $logoutResponse = $this->postJson('/api/astrologer/logout');
        $logoutResponse->assertOk();

        $this->assertDatabaseHas('admins', [
            'id' => $this->practitioner->id,
            'fcm_token' => null,
        ]);
    }

    public function test_non_astrologer_or_unauthenticated_cannot_save_astrologer_fcm_token(): void
    {
        $this->postJson('/api/astrologer/fcm-token', [
            'fcm_token' => 'unauth_token',
        ])->assertUnauthorized();

        Sanctum::actingAs($this->webmaster, ['*']);
        $this->postJson('/api/astrologer/fcm-token', [
            'fcm_token' => 'non_astrologer_token',
        ])->assertForbidden();
    }

    public function test_super_admin_can_access_test_fcm_center_and_non_super_admin_is_denied(): void
    {
        // Non-super-admin (Astrologer) is denied
        $this->actingAs($this->practitioner, 'admin')
            ->get('/admin/fcm/send')
            ->assertForbidden();

        // Super admin (webmaster@astrosetu.com) can access
        $this->practitioner->update(['fcm_token' => 'pandit_device_token_xyz']);
        $user = User::factory()->create([
            'name' => 'Test Seeker',
            'email' => 'seeker@example.com',
            'fcm_token' => 'astro_device_token_123',
        ]);

        $response = $this->actingAs($this->webmaster, 'admin')
            ->get('/admin/fcm/send');

        $response->assertOk()
            ->assertSee('Test FCM Notification Center')
            ->assertSee($this->practitioner->email)
            ->assertSee($user->email);
    }

    public function test_super_admin_can_dispatch_test_fcm_notification_with_mocked_transport(): void
    {
        $this->practitioner->update(['fcm_token' => 'pandit_device_token_xyz']);

        $mockFcm = Mockery::mock(FirebaseNotificationService::class);
        $mockFcm->shouldReceive('sendToToken')
            ->once()
            ->with(
                'pandit_device_token_xyz',
                'Hello Pandit',
                'Test body content',
                ['type' => 'test_notification']
            )
            ->andReturn([
                'success' => true,
                'message_id' => 'projects/astrosetu/messages/99999',
                'error' => null,
                'unregistered' => false,
            ]);
        $this->app->instance(FirebaseNotificationService::class, $mockFcm);

        $response = $this->actingAs($this->webmaster, 'admin')
            ->post('/admin/fcm/send', [
                'app_target' => 'pandit_setu',
                'recipient_id' => $this->practitioner->id,
                'title' => 'Hello Pandit',
                'body' => 'Test body content',
                'data_json' => '{"type":"test_notification"}',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('fcm_result', function (array $result) {
            return $result['success'] === true
                && $result['message_id'] === 'projects/astrosetu/messages/99999'
                && $result['app_target'] === 'pandit_setu';
        });
    }
}
