<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Admin;
use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Unified, non-blocking FCM push notification dispatcher for User (Astro Setu)
 * and Astrologer/Practitioner (Pandit Setu) recipients.
 */
class PushNotificationService
{
    public function __construct(
        protected ?FirebaseNotificationService $firebaseService = null
    ) {}

    protected function firebase(): FirebaseNotificationService
    {
        return $this->firebaseService ?? app(FirebaseNotificationService::class);
    }

    /**
     * Send a non-blocking FCM notification to all registered devices of a User.
     *
     * @param User|int $user
     * @param string $title
     * @param string $body
     * @param array<string, mixed> $data
     * @return int Number of successful dispatches
     */
    public function notifyUser(User|int $user, string $title, string $body, array $data = []): int
    {
        try {
            $userModel = $user instanceof User ? $user : User::find($user);
            if (!$userModel) {
                return 0;
            }

            $deviceTokens = UserDevice::where('user_id', $userModel->id)
                ->where('is_active', true)
                ->pluck('fcm_token')
                ->toArray();

            if (!empty($userModel->fcm_token) && !in_array($userModel->fcm_token, $deviceTokens, true)) {
                $deviceTokens[] = $userModel->fcm_token;
            }

            $validTokens = array_values(array_filter(array_unique(array_map('strval', $deviceTokens))));
            if (empty($validTokens)) {
                Log::info("FCM skipped for user {$userModel->id}: no active FCM token registered.");
                return 0;
            }

            $sentCount = 0;
            foreach ($validTokens as $token) {
                try {
                    $result = $this->firebase()->sendToToken($token, $title, $body, $data);
                    if ($result['success'] ?? false) {
                        $sentCount++;
                    }
                } catch (Throwable $e) {
                    Log::warning("FCM dispatch failed for user {$userModel->id}: " . $e->getMessage());
                }
            }

            return $sentCount;
        } catch (Throwable $e) {
            Log::warning('PushNotificationService::notifyUser failed: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Send a non-blocking FCM notification to an Astrologer/Admin practitioner.
     *
     * @param Admin|int $admin
     * @param string $title
     * @param string $body
     * @param array<string, mixed> $data
     * @return bool
     */
    public function notifyAdmin(Admin|int $admin, string $title, string $body, array $data = []): bool
    {
        try {
            $adminModel = $admin instanceof Admin ? $admin : Admin::find($admin);
            if (!$adminModel || empty($adminModel->fcm_token)) {
                Log::info('FCM skipped for admin: no FCM token registered.', [
                    'admin_id' => $admin instanceof Admin ? $admin->id : $admin,
                ]);
                return false;
            }

            $result = $this->firebase()->sendToToken((string) $adminModel->fcm_token, $title, $body, $data);
            return (bool) ($result['success'] ?? false);
        } catch (Throwable $e) {
            Log::warning('PushNotificationService::notifyAdmin failed: ' . $e->getMessage());
            return false;
        }
    }
}
