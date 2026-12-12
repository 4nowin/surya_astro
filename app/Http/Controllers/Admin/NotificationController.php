<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SendTestFcmRequest;
use App\Models\Admin;
use App\Models\User;
use App\Services\FirebaseNotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotificationController extends Controller
{
    public function __construct(
        protected ?FirebaseNotificationService $firebaseService = null
    ) {
        $this->firebaseService = $firebaseService ?? app(FirebaseNotificationService::class);
    }

    public function create()
    {
        $astroSetuRecipients = User::query()
            ->select(['id', 'name', 'email', 'fcm_token'])
            ->orderByRaw('CASE WHEN fcm_token IS NOT NULL AND fcm_token != "" THEN 0 ELSE 1 END')
            ->orderBy('name')
            ->limit(250)
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name ?: 'User #' . $u->id,
                'email' => $u->email ?? '',
                'has_token' => !empty($u->fcm_token),
                'token_preview' => !empty($u->fcm_token) ? substr((string) $u->fcm_token, 0, 18) . '...' : null,
            ])
            ->values();

        $panditSetuRecipients = Admin::query()
            ->select(['id', 'name', 'email', 'fcm_token'])
            ->orderByRaw('CASE WHEN fcm_token IS NOT NULL AND fcm_token != "" THEN 0 ELSE 1 END')
            ->orderBy('name')
            ->limit(250)
            ->get()
            ->map(fn (Admin $a) => [
                'id' => $a->id,
                'name' => $a->name ?: 'Admin #' . $a->id,
                'email' => $a->email ?? '',
                'has_token' => !empty($a->fcm_token),
                'token_preview' => !empty($a->fcm_token) ? substr((string) $a->fcm_token, 0, 18) . '...' : null,
            ])
            ->values();

        return view('admin.notification.send', [
            'astroSetuRecipients' => $astroSetuRecipients,
            'panditSetuRecipients' => $panditSetuRecipients,
        ]);
    }

    public function send(SendTestFcmRequest $request)
    {
        $validated = $request->validated();
        $appTarget = $validated['app_target'];
        $rawToken = trim((string) ($validated['token'] ?? ''));
        $recipientId = $validated['recipient_id'] ?? null;

        $targetToken = $rawToken;
        $recipientLabel = 'Raw FCM Token';

        if ($targetToken === '' && $recipientId) {
            if ($appTarget === 'astro_setu') {
                $recipient = User::find($recipientId);
                $recipientLabel = $recipient ? "{$recipient->name} ({$recipient->email})" : "User #{$recipientId}";
                $targetToken = trim((string) ($recipient?->fcm_token ?? ''));
            } else {
                $recipient = Admin::find($recipientId);
                $recipientLabel = $recipient ? "{$recipient->name} ({$recipient->email})" : "Admin #{$recipientId}";
                $targetToken = trim((string) ($recipient?->fcm_token ?? ''));
            }
        }

        if ($targetToken === '') {
            $result = [
                'success' => false,
                'message_id' => null,
                'error' => "No FCM token registered for {$recipientLabel}.",
                'unregistered' => false,
                'app_target' => $appTarget,
                'recipient_label' => $recipientLabel,
            ];

            Log::warning('Super Admin FCM test dispatch skipped: no token', [
                'admin_id' => Auth::guard('admin')->id(),
                'app_target' => $appTarget,
                'recipient_id' => $recipientId,
            ]);

            return back()->withInput()->with('fcm_result', $result);
        }

        $data = [];
        $dataJson = trim((string) ($validated['data_json'] ?? ''));
        if ($dataJson !== '') {
            $decoded = json_decode($dataJson, true);
            if (is_array($decoded)) {
                foreach ($decoded as $k => $v) {
                    if ($v !== null) {
                        $data[(string) $k] = is_string($v) ? $v : json_encode($v);
                    }
                }
            }
        }

        try {
            $service = $this->firebaseService ?? app(FirebaseNotificationService::class);
            $dispatch = $service->sendToToken(
                $targetToken,
                $validated['title'],
                $validated['body'],
                $data
            );
        } catch (Throwable $e) {
            $dispatch = [
                'success' => false,
                'message_id' => null,
                'error' => $e->getMessage(),
                'unregistered' => false,
            ];
        }

        $result = [
            'success' => (bool) ($dispatch['success'] ?? false),
            'message_id' => $dispatch['message_id'] ?? null,
            'error' => $dispatch['error'] ?? null,
            'unregistered' => (bool) ($dispatch['unregistered'] ?? false),
            'app_target' => $appTarget,
            'recipient_label' => $recipientLabel,
            'token_preview' => substr($targetToken, 0, 20) . '...',
        ];

        Log::info('Super Admin FCM Test Notification dispatched', [
            'admin_id' => Auth::guard('admin')->id(),
            'admin_email' => Auth::guard('admin')->user()?->email,
            'app_target' => $appTarget,
            'recipient_id' => $recipientId,
            'recipient_label' => $recipientLabel,
            'success' => $result['success'],
            'message_id' => $result['message_id'],
            'error' => $result['error'],
        ]);

        return back()->withInput()->with('fcm_result', $result);
    }
}
