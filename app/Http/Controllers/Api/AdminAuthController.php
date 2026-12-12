<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateAstrologerFcmTokenRequest;
use App\Models\Admin;
use App\Models\Astrologer;
use App\Models\Review;
use App\Services\Auth\EmailOtpService;
use Google_Client;
use Illuminate\Http\Request;
use App\Models\Chat;
use App\Models\ChatSession;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;
use Kreait\Firebase\Auth as FirebaseAuth;

class AdminAuthController extends Controller
{
  private EmailOtpService $otpService;

  public function __construct(?EmailOtpService $otpService = null)
  {
    $this->otpService = $otpService ?? app(EmailOtpService::class);
  }

  private function astroAuthResponse(Admin $admin, string $message = 'Login successful.')
  {
    $token = $admin->createToken('admin-token')->plainTextToken;

    // Firebase custom token generation (safe fallback)
    $firebaseToken = null;
    try {
      if (class_exists(\Kreait\Firebase\Auth::class)) {
        $uid = 'astrologer_' . $admin->id;
        $auth = app(\Kreait\Firebase\Auth::class);
        $firebaseToken = $auth->createCustomToken($uid)->toString();
      }
    } catch (\Throwable $e) {
      \Illuminate\Support\Facades\Log::warning('Firebase custom token generation skipped during login: ' . $e->getMessage());
    }

    $data = Astrologer::where('admin_id', $admin->id)->get();

    return response()->json([
      'message' => $message,
      'token' => $token,
      'admin' => $admin,
      'firebase_token' => $firebaseToken,
      'data' => $data,
    ]);
  }

  public function astrologerFirebaseToken(Request $request)
  {
    $admin = $request->user(); // Authenticated astrologer (admin)

    $uid = 'astrologer_' . $admin->id; // Unique UID for Firebase
    try {
      $auth = app(FirebaseAuth::class);
      $customToken = $auth->createCustomToken($uid);

      return response()->json([
        'firebase_token' => $customToken->toString(),
      ]);
    } catch (\Throwable $e) {
      \Illuminate\Support\Facades\Log::warning('Firebase token generation failed: ' . $e->getMessage());
      return response()->json([
        'firebase_token' => null,
        'message' => 'Firebase token currently unavailable.',
      ], 200);
    }
  }

  public function me(Request $request)
  {
    $admin = $request->user();

    if (!$admin->hasRole('Astrologer', 'admin')) {
      return response()->json(['message' => 'Unauthorized. Not an astrologer.'], 403);
    }

    $astrologer = Astrologer::where('admin_id', $admin->id)->first();

    return response()->json([
      'admin' => $admin,
      'astrologer' => $astrologer
    ]);
  }

  public function login(Request $request)
  {
    $validated = $request->validate([
      'email' => 'required|email',
      'password' => 'required|string'
    ]);

    $email = strtolower(trim($validated['email']));
    $admin = Admin::where('email', $email)->first()
      ?? Admin::where('email', trim($validated['email']))->first();

    if (! $admin || ! Hash::check($validated['password'], $admin->password)) {
      return response()->json([
        'message' => 'The provided credentials are incorrect.',
      ], 401);
    }

    if (! $admin->hasRole('Astrologer', 'admin')) {
      return response()->json(['message' => 'You are not authorized as an astrologer.'], 403);
    }

    if ($admin->email_verified_at === null) {
      return response()->json([
        'success' => false,
        'error_code' => 'email_not_verified',
        'email' => $admin->email,
        'message' => 'Please verify your email address before logging in.',
      ], 403);
    }

    return $this->astroAuthResponse($admin, 'Login successful.');
  }

  public function register(Request $request)
  {
    $validated = $request->validate([
      'name' => 'required|string|max:255',
      'email' => 'required|email|max:255|unique:admins,email',
      'password' => 'required|string|min:8',
    ]);

    $email = strtolower(trim($validated['email']));

    $admin = Admin::create([
      'name' => trim($validated['name']),
      'email' => $email,
      'email_verified_at' => null,
      'password' => bcrypt($validated['password']),
    ]);

    $astrologerRole = Role::firstOrCreate(['name' => 'Astrologer', 'guard_name' => 'admin']);
    $admin->assignRole($astrologerRole);

    $this->otpService->sendOtp($email, 'admin', $admin->name);

    return response()->json([
      'success' => true,
      'requires_verification' => true,
      'email' => $admin->email,
      'message' => 'Registration successful. Please verify your email with the OTP sent to your email address.',
    ], 201);
  }

  public function verifyEmailOtp(Request $request)
  {
    $validated = $request->validate([
      'email' => 'required|email',
      'otp' => 'required|string|size:6',
    ]);

    $email = strtolower(trim($validated['email']));
    $admin = Admin::where('email', $email)->first();

    if (! $admin) {
      return response()->json([
        'success' => false,
        'message' => 'Account not found.',
      ], 404);
    }

    if ($admin->email_verified_at !== null) {
      return response()->json([
        'success' => false,
        'message' => 'Email is already verified. Please log in.',
      ], 422);
    }

    $result = $this->otpService->verifyOtp($email, 'admin', $validated['otp']);
    if (! $result['valid']) {
      return response()->json([
        'success' => false,
        'error_code' => $result['code'],
        'message' => $result['message'],
      ], $result['status']);
    }

    $admin->email_verified_at = now();
    $admin->save();

    if (! $admin->hasRole('Astrologer', 'admin')) {
      $astrologerRole = Role::firstOrCreate(['name' => 'Astrologer', 'guard_name' => 'admin']);
      $admin->assignRole($astrologerRole);
    }

    return $this->astroAuthResponse($admin, 'Email verified successfully.');
  }

  public function resendEmailOtp(Request $request)
  {
    $validated = $request->validate([
      'email' => 'required|email',
    ]);

    $email = strtolower(trim($validated['email']));
    $admin = Admin::where('email', $email)->first();

    if (! $admin) {
      return response()->json([
        'success' => false,
        'message' => 'Account not found.',
      ], 404);
    }

    if ($admin->email_verified_at !== null) {
      return response()->json([
        'success' => false,
        'message' => 'Email is already verified.',
      ], 422);
    }

    $result = $this->otpService->sendOtp($email, 'admin', $admin->name);
    if (! $result['sent']) {
      return response()->json([
        'success' => false,
        'error_code' => 'cooldown_active',
        'retry_after' => $result['retry_after'],
        'message' => "Please wait {$result['retry_after']} seconds before requesting a new code.",
      ], 429);
    }

    return response()->json([
      'success' => true,
      'message' => 'Verification code sent successfully.',
      'expires_in' => $result['expires_in'],
    ], 200);
  }

  public function loginWithGoogle(Request $request)
  {
    $request->validate([
      'id_token' => 'required|string',
    ]);

    $payload = null;
    try {
      if (app()->bound(Google_Client::class)) {
        $client = app(Google_Client::class);
        $payload = $client->verifyIdToken($request->id_token);
      } else {
        $rawIds = array_filter([
          config('services.google.pandit_client_id'),
          config('services.google.client_id'),
        ]);
        $clientIds = [];
        foreach ($rawIds as $raw) {
          foreach (explode(',', (string) $raw) as $part) {
            $trimmed = trim($part);
            if ($trimmed !== '') {
              $clientIds[] = $trimmed;
            }
          }
        }
        $clientIds = array_values(array_unique($clientIds));

        foreach ($clientIds as $cid) {
          $client = new Google_Client(['client_id' => $cid]);
          $candidate = $client->verifyIdToken($request->id_token);
          if ($candidate) {
            $payload = $candidate;
            break;
          }
        }
      }

      if (! $payload || empty($payload['email'])) {
        \Illuminate\Support\Facades\Log::warning('Pandit Setu Google ID token verification failed');
        return response()->json([
          'success' => false,
          'message' => 'Invalid Google ID token',
        ], 401);
      }
    } catch (\Throwable $e) {
      \Illuminate\Support\Facades\Log::error('Pandit Setu Google authentication exception', [
        'exception' => get_class($e),
        'message' => $e->getMessage(),
      ]);
      return response()->json([
        'success' => false,
        'message' => 'Google authentication failed',
      ], 401);
    }

    $email = strtolower(trim($payload['email']));
    $name = trim((string) ($payload['name'] ?? '')) ?: explode('@', $email)[0];
    $googleId = $payload['sub'] ?? null;

    $admin = Admin::where('email', $email)->first();

    if ($admin) {
      $dirty = false;
      if ($admin->email_verified_at === null) {
        $admin->email_verified_at = now();
        $dirty = true;
      }
      if ($googleId && empty($admin->google_id)) {
        $admin->google_id = $googleId;
        $dirty = true;
      }
      if ($dirty) {
        $admin->save();
      }
    } else {
      $admin = Admin::create([
        'name' => $name,
        'email' => $email,
        'email_verified_at' => now(),
        'google_id' => $googleId,
        'password' => Hash::make(Str::random(32)),
      ]);
    }

    if (! $admin->hasRole('Astrologer', 'admin')) {
      $astrologerRole = Role::firstOrCreate(['name' => 'Astrologer', 'guard_name' => 'admin']);
      $admin->assignRole($astrologerRole);
    }

    return $this->astroAuthResponse($admin, 'Login successful.');
  }

  public function updateFcmToken(UpdateAstrologerFcmTokenRequest $request)
  {
    /** @var Admin $admin */
    $admin = $request->user();
    $admin->fcm_token = $request->validated('fcm_token');
    $admin->save();

    return response()->json([
      'success' => true,
      'message' => 'FCM token updated successfully.',
      'fcm_token' => $admin->fcm_token,
    ]);
  }

  public function logout(Request $request)
  {
    $admin = $request->user();
    if ($admin) {
      $admin->fcm_token = null;
      $admin->save();
      $admin->tokens()->delete();
    }
    return response()->json(['message' => 'Logged out successfully']);
  }
}
