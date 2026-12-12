<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Appointment;
use App\Models\Astrologer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Pooja;
use App\Models\ProfessionalService;
use App\Models\User;
use App\Services\FirebaseNotificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PushNotificationFlowsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Admin $admin;
    protected Astrologer $astrologer;
    protected ProfessionalService $appointmentService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Rohan Sharma',
            'email' => 'rohan@example.com',
            'password' => bcrypt('password123'),
            'wallet_balance' => 5000.00,
            'role' => 'free',
            'status' => 'active',
            'language' => 'en',
            'fcm_token' => 'user_fcm_token_123',
        ]);

        $this->admin = Admin::create([
            'name' => 'Acharya Dev',
            'email' => 'acharya@example.com',
            'password' => bcrypt('password123'),
            'fcm_token' => 'admin_fcm_token_456',
        ]);

        Role::findOrCreate('Astrologer', 'admin');
        $this->admin->assignRole('Astrologer');

        $this->astrologer = Astrologer::create([
            'admin_id' => $this->admin->id,
            'name' => 'Acharya Dev',
            'language' => 'en',
            'astrologer_language' => 'Hindi, English',
            'expertise' => 'Vedic Astrology',
            'experience' => '12 years',
            'price' => 50,
            'status' => 'online',
            'active' => 1,
        ]);

        $this->appointmentService = ProfessionalService::create([
            'admin_id' => $this->admin->id,
            'name' => '1-on-1 Kundli Consultation',
            'description' => 'Detailed birth chart consultation',
            'category' => 'astrology',
            'offering_type' => 'appointment',
            'pricing_model' => 'fixed',
            'price' => 500.00,
            'currency' => 'INR',
            'duration_minutes' => 30,
            'delivery_methods' => ['online'],
            'is_active' => true,
            'is_public' => true,
        ]);
    }

    public function test_firebase_notification_service_formats_http_v1_payload_with_high_priority_and_channel(): void
    {
        Config::set('services.firebase.project_id', 'astro-setu-test');
        \Illuminate\Support\Facades\Cache::put('fcm_http_v1_access_token', 'mock_oauth_token', 60);

        Http::fake([
            'https://fcm.googleapis.com/v1/projects/astro-setu-test/messages:send' => Http::response([
                'name' => 'projects/astro-setu-test/messages/msg_001',
            ], 200),
        ]);

        $service = new FirebaseNotificationService();

        $result = $service->sendToToken(
            'device_token_xyz',
            'Test Title',
            'Test Body',
            ['type' => 'appointment_created', 'screen' => 'appointment_detail', 'appointment_id' => 42]
        );

        $this->assertTrue($result['success']);
        $this->assertSame('projects/astro-setu-test/messages/msg_001', $result['message_id']);

        Http::assertSent(function ($request) {
            $payload = $request->data();
            return $payload['message']['token'] === 'device_token_xyz'
                && $payload['message']['notification']['title'] === 'Test Title'
                && $payload['message']['notification']['body'] === 'Test Body'
                && $payload['message']['android']['priority'] === 'high'
                && $payload['message']['android']['notification']['channel_id'] === 'astro_setu_daily_notifications'
                && $payload['message']['data']['type'] === 'appointment_created'
                && $payload['message']['data']['screen'] === 'appointment_detail'
                && $payload['message']['data']['appointment_id'] === '42';
        });
    }

    public function test_start_chat_session_notifies_astrologer_and_skips_cleanly_when_token_missing(): void
    {
        $mockFcm = Mockery::mock(FirebaseNotificationService::class);
        $mockFcm->shouldReceive('sendToToken')
            ->once()
            ->withArgs(function ($token, $title, $body, $data) {
                return $token === 'admin_fcm_token_456'
                    && $title === 'New Chat Session Started'
                    && str_contains($body, 'Rohan Sharma')
                    && ($data['type'] ?? null) === 'chat_message'
                    && ($data['screen'] ?? null) === 'chat_message'
                    && !empty($data['session_id']);
            })
            ->andReturn(['success' => true, 'message_id' => 'msg_chat_start']);
        $this->app->instance(FirebaseNotificationService::class, $mockFcm);

        Sanctum::actingAs($this->user, ['*']);
        $response = $this->postJson('/api/chat/start-session', [
            'astrologer_id' => $this->astrologer->id,
            'admin_id' => $this->admin->id,
        ]);

        $response->assertOk()->assertJsonPath('status', 'new');

        // Missing token should not break API response
        $this->admin->update(['fcm_token' => null]);
        $user2 = User::create([
            'name' => 'Meera Nair',
            'email' => 'meera@example.com',
            'password' => bcrypt('password123'),
            'wallet_balance' => 500.00,
            'role' => 'free',
            'status' => 'active',
            'language' => 'en',
        ]);
        Sanctum::actingAs($user2, ['*']);
        $response2 = $this->postJson('/api/chat/start-session', [
            'astrologer_id' => $this->astrologer->id,
            'admin_id' => $this->admin->id,
        ]);
        $response2->assertOk()->assertJsonPath('status', 'new');
    }

    public function test_appointment_lifecycle_dispatches_bidirectional_fcm_notifications(): void
    {
        $dispatched = [];
        $mockFcm = Mockery::mock(FirebaseNotificationService::class);
        $mockFcm->shouldReceive('sendToToken')
            ->andReturnUsing(function ($token, $title, $body, $data) use (&$dispatched) {
                $dispatched[] = compact('token', 'title', 'body', 'data');
                return ['success' => true, 'message_id' => 'msg_' . count($dispatched)];
            });
        $this->app->instance(FirebaseNotificationService::class, $mockFcm);

        // 1. User books appointment -> Astrologer notified
        Sanctum::actingAs($this->user, ['*']);
        $startAt = Carbon::now()->addDays(2)->setTime(11, 0, 0);
        $bookRes = $this->postJson("/api/services/{$this->appointmentService->id}/book-appointment", [
            'start_at' => $startAt->toIso8601String(),
            'appointment_type' => 'online',
        ]);
        $bookRes->assertStatus(201);
        $appointmentId = (string) $bookRes->json('data.id');

        $this->assertCount(1, $dispatched);
        $this->assertSame('admin_fcm_token_456', $dispatched[0]['token']);
        $this->assertSame('appointment_created', $dispatched[0]['data']['type']);
        $this->assertSame($appointmentId, $dispatched[0]['data']['appointment_id']);

        // 2. Astrologer accepts appointment -> User notified
        Sanctum::actingAs($this->admin, ['*']);
        $this->postJson("/api/astrologer/appointments/{$appointmentId}/accept")->assertOk();

        $this->assertCount(2, $dispatched);
        $this->assertSame('user_fcm_token_123', $dispatched[1]['token']);
        $this->assertSame('appointment_updated', $dispatched[1]['data']['type']);
        $this->assertSame('confirmed', $dispatched[1]['data']['status']);

        // 3. Astrologer reschedules appointment -> User notified (NOT astrologer!)
        $newStart = Carbon::now()->addDays(3)->setTime(15, 0, 0);
        $this->postJson("/api/astrologer/appointments/{$appointmentId}/reschedule", [
            'start_at' => $newStart->toIso8601String(),
            'end_at' => $newStart->copy()->addMinutes(30)->toIso8601String(),
            'force_override' => true,
        ])->assertOk();

        $this->assertCount(3, $dispatched);
        $this->assertSame('user_fcm_token_123', $dispatched[2]['token']);
        $this->assertSame('appointment_updated', $dispatched[2]['data']['type']);
        $this->assertSame('rescheduled', $dispatched[2]['data']['status']);

        // 4. Astrologer completes appointment -> User notified + Astrologer earning_credited
        $this->postJson("/api/astrologer/appointments/{$appointmentId}/complete")->assertOk();

        $this->assertCount(5, $dispatched);
        $this->assertSame('user_fcm_token_123', $dispatched[3]['token']);
        $this->assertSame('appointment_updated', $dispatched[3]['data']['type']);
        $this->assertSame('completed', $dispatched[3]['data']['status']);

        $this->assertSame('admin_fcm_token_456', $dispatched[4]['token']);
        $this->assertSame('earning_credited', $dispatched[4]['data']['type']);
        $this->assertSame($appointmentId, $dispatched[4]['data']['appointment_id']);
    }

    public function test_user_cancelling_appointment_notifies_astrologer_and_fcm_errors_are_non_blocking(): void
    {
        $mockFcm = Mockery::mock(FirebaseNotificationService::class);
        $mockFcm->shouldReceive('sendToToken')
            ->twice()
            ->andThrow(new \RuntimeException('Simulated FCM transport outage'));
        $this->app->instance(FirebaseNotificationService::class, $mockFcm);

        Sanctum::actingAs($this->user, ['*']);
        $startAt = Carbon::now()->addDays(3)->setTime(11, 0, 0);
        $bookRes = $this->postJson("/api/services/{$this->appointmentService->id}/book-appointment", [
            'start_at' => $startAt->toIso8601String(),
            'appointment_type' => 'online',
        ]);
        $bookRes->assertStatus(201);
        $appointmentId = $bookRes->json('data.id');

        $cancelRes = $this->postJson("/api/user/appointments/{$appointmentId}/cancel", [
            'reason' => 'Schedule changed',
        ]);
        $cancelRes->assertOk();
    }

    public function test_wallet_recharge_and_pooja_booking_dispatch_fcm_notifications(): void
    {
        Config::set('services.razorpay.secret', 'rzp_test_secret');

        $dispatched = [];
        $mockFcm = Mockery::mock(FirebaseNotificationService::class);
        $mockFcm->shouldReceive('sendToToken')
            ->andReturnUsing(function ($token, $title, $body, $data) use (&$dispatched) {
                $dispatched[] = compact('token', 'title', 'body', 'data');
                return ['success' => true, 'message_id' => 'msg_pay_' . count($dispatched)];
            });
        $this->app->instance(FirebaseNotificationService::class, $mockFcm);

        Sanctum::actingAs($this->user, ['*']);

        // 1. Wallet recharge verification -> notifies User
        $walletPayment = Payment::create([
            'user_id' => $this->user->id,
            'order_id' => 0,
            'rzp_order_id' => 'order_wallet_001',
            'payment_type' => 'Wallet',
            'payment_method' => 'razorpay',
            'amount' => 1000,
            'currency' => 'INR',
            'status' => 'PENDING',
        ]);
        $walletSig = hash_hmac('sha256', 'order_wallet_001|pay_wallet_001', 'rzp_test_secret');

        $this->postJson('/api/en/razorpay/verify', [
            'razorpay_order_id' => 'order_wallet_001',
            'razorpay_payment_id' => 'pay_wallet_001',
            'razorpay_signature' => $walletSig,
        ])->assertOk();

        $this->assertCount(1, $dispatched);
        $this->assertSame('user_fcm_token_123', $dispatched[0]['token']);
        $this->assertSame('wallet_recharged', $dispatched[0]['data']['type']);
        $this->assertSame('wallet', $dispatched[0]['data']['screen']);

        // 2. Pooja booking verification -> notifies Astrologer
        $pooja = Pooja::create([
            'admin_id' => $this->admin->id,
            'title' => 'Rudrabhishek Pooja',
            'tag' => 'shiva',
            'price' => 2100,
            'active' => true,
        ]);

        $poojaPayment = Payment::create([
            'user_id' => $this->user->id,
            'order_id' => 0,
            'rzp_order_id' => 'order_pooja_001',
            'payment_type' => 'Pooja',
            'payment_method' => 'razorpay',
            'amount' => 2100,
            'currency' => 'INR',
            'status' => 'PENDING',
        ]);

        $order = Order::create([
            'payment_id' => $poojaPayment->id,
            'inquiry_id' => $pooja->id,
            'name' => $this->user->name,
            'mobile' => '9876543210',
            'email' => $this->user->email,
            'total_price' => 2100,
            'status' => 'PENDING',
        ]);
        $poojaPayment->update(['order_id' => $order->id]);

        $poojaSig = hash_hmac('sha256', 'order_pooja_001|pay_pooja_001', 'rzp_test_secret');
        $this->postJson('/api/en/razorpay/verify', [
            'razorpay_order_id' => 'order_pooja_001',
            'razorpay_payment_id' => 'pay_pooja_001',
            'razorpay_signature' => $poojaSig,
        ])->assertOk();

        $this->assertCount(2, $dispatched);
        $this->assertSame('admin_fcm_token_456', $dispatched[1]['token']);
        $this->assertSame('pooja_booked', $dispatched[1]['data']['type']);
        $this->assertSame((string) $order->id, $dispatched[1]['data']['booking_id']);
    }
}
