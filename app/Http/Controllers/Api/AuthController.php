<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Auth\EmailOtpService;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Google_Client;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
  private EmailOtpService $otpService;

  public function __construct(?EmailOtpService $otpService = null)
  {
    $this->otpService = $otpService ?? app(EmailOtpService::class);
  }

  private function authResponse(User $user, string $token)
  {
    return response()->json([
      'success' => true,
      'message' => 'Login successful',
      'token' => $token,
      'user' => [
        'id' => $user->id,
        'name' => $user->name,
        'language' => $user->language,
        'wallet_balance' => $user->wallet_balance,
        'email' => $user->email,
        'mobile' => $user->mobile,
        'gender' => $user->gender,
        'birth_time' => $user->birth_time,
        'date_of_birth' => $user->date_of_birth,
        'place_of_birth' => $user->place_of_birth,
        'country' => $user->country,
        'role' => $user->role,
        'status' => $user->status,
        'fcm_token' => $user->fcm_token,
        'referral_code' => $user->referral_code,
        'profile_image' => $user->profile_image,
      ]
    ], 200);
  }

  public function register($lang = 'en', Request $request)
  {
    $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
      'name' => 'required|string|max:255',
      'email' => 'required|string|email|max:255|unique:users,email',
      'password' => 'required|string|min:6|confirmed',
    ]);

    if ($validator->fails()) {
      return response()->json([
        'success' => false,
        'message' => $validator->errors()->first(),
        'errors' => $validator->errors(),
      ], 422);
    }

    $email = trim(strtolower($request->email));

    $user = User::create([
      'name' => trim($request->name),
      'email' => $email,
      'email_verified_at' => null,
      'password' => Hash::make($request->password),
      'language' => $lang,
      'wallet_balance' => 0.00,
      'status' => 'active',
      'role' => 'free',
      'referral_code' => User::generateReferralCode(),
    ]);

    if ($request->has('referred_by') && !empty($request->referred_by)) {
      $referrer = User::where('referral_code', trim($request->input('referred_by')))->first();
      if ($referrer) {
        $user->referred_by = $referrer->referral_code;
        $user->save();
      }
    }

    $this->otpService->sendOtp($email, 'user', $user->name);

    return response()->json([
      'success' => true,
      'requires_verification' => true,
      'email' => $user->email,
      'message' => 'Registration successful. Please verify your email with the OTP sent to your email address.',
    ], 201);
  }

  public function verifyEmailOtp($lang = 'en', Request $request)
  {
    $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
      'email' => 'required|string|email',
      'otp' => 'required|string|size:6',
    ]);

    if ($validator->fails()) {
      return response()->json([
        'success' => false,
        'message' => $validator->errors()->first(),
        'errors' => $validator->errors(),
      ], 422);
    }

    $email = strtolower(trim($request->email));
    $user = User::where('email', $email)->first();

    if (!$user) {
      return response()->json([
        'success' => false,
        'message' => 'User not found',
      ], 404);
    }

    if ($user->email_verified_at !== null) {
      return response()->json([
        'success' => false,
        'message' => 'Email is already verified. Please log in.',
      ], 422);
    }

    $result = $this->otpService->verifyOtp($email, 'user', $request->otp);
    if (!$result['valid']) {
      return response()->json([
        'success' => false,
        'error_code' => $result['code'],
        'message' => $result['message'],
      ], $result['status']);
    }

    $user->email_verified_at = now();
    $user->language = $lang;
    $user->save();

    if (!empty($user->referred_by)) {
      $referrer = User::where('referral_code', $user->referred_by)->first();
      if ($referrer && $referrer->id !== $user->id) {
        $referrer->wallet_balance += 10;
        $referrer->save();
      }
    }

    $token = $user->createToken('authToken')->plainTextToken;

    return $this->authResponse($user, $token);
  }

  public function resendEmailOtp($lang = 'en', Request $request)
  {
    $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
      'email' => 'required|string|email',
    ]);

    if ($validator->fails()) {
      return response()->json([
        'success' => false,
        'message' => $validator->errors()->first(),
        'errors' => $validator->errors(),
      ], 422);
    }

    $email = strtolower(trim($request->email));
    $user = User::where('email', $email)->first();

    if (!$user) {
      return response()->json([
        'success' => false,
        'message' => 'User not found',
      ], 404);
    }

    if ($user->email_verified_at !== null) {
      return response()->json([
        'success' => false,
        'message' => 'Email is already verified.',
      ], 422);
    }

    $result = $this->otpService->sendOtp($email, 'user', $user->name);
    if (!$result['sent']) {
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

  public function login($lang = 'en', Request $request)
  {
    // Validate the request
    $request->validate([
      'email' => 'required|string',
      'password' => 'required|string',
    ]);

    $email = trim($request->email);

    // Check if user exists
    $user = User::where('email', $email)->first();

    if (!$user) {
      return response()->json([
        'success' => false,
        'message' => 'User not found'
      ], 404);
    }

    if (!$user || !Hash::check($request->password, $user->password)) {
      return response()->json([
        'success' => false,
        'message' => 'Invalid credentials'
      ], 401);
    }

    if ($user && $user->status === 'blocked') {
      return response()->json([
        'success' => false,
        'message' => 'Your account has been blocked. Contact support.'
      ], 403);
    }

    if ($user->email_verified_at === null) {
      return response()->json([
        'success' => false,
        'error_code' => 'email_not_verified',
        'email' => $user->email,
        'message' => 'Please verify your email address before logging in.',
      ], 403);
    }

    if (!$user->referral_code) {
      $user->referral_code = User::generateReferralCode();
      $user->save();
    }

    if ($request->has('referred_by')) {
      $referrer = User::where('referral_code', $request->input('referred_by'))->first();
      if ($referrer) {
        $user->referred_by = $referrer->referral_code;
        $referrer->wallet_balance += 10; // reward
        $referrer->save();
      }
    }

    // Generate API token for the user
    $token = $user->createToken('authToken')->plainTextToken;
    $user->update(['language' => $lang]);

    return $this->authResponse($user, $token);
  }

  public function loginWithGoogle($lang = 'en', Request $request)
  {
    $request->validate([
      'id_token' => 'required|string',
    ]);

    try {
      $client = new Google_Client([
        'client_id' => config('services.google.client_id'),
      ]);

      $payload = $client->verifyIdToken($request->id_token);

      if (!$payload) {
        \Log::warning('Google ID token verification failed');

        return response()->json([
          'success' => false,
          'message' => 'Invalid Google ID token',
        ], 401);
      }
    } catch (\Throwable $e) {

      \Log::error('Google authentication exception', [
        'exception' => get_class($e),
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Google authentication failed',
      ], 401);
    }

    // Use data from the verified Google token
    $email = $payload['email'];
    $name = $payload['name'] ?? '';
    $profileImage = $payload['picture'] ?? null;

    $user = User::updateOrCreate(
      ['email' => $email],
      [
        'name' => $name,
        'profile_image' => $profileImage,
        'language' => $lang,
      ]
    );

    if ($user->email_verified_at === null) {
      $user->email_verified_at = now();
      $user->save();
    }

    if (!$user->referral_code) {
      $user->referral_code = User::generateReferralCode();
      $user->save();
    }

    if ($request->has('referred_by')) {
      $referrer = User::where(
        'referral_code',
        $request->input('referred_by')
      )->first();

      if ($referrer) {
        $user->referred_by = $referrer->referral_code;
        $referrer->wallet_balance += 10;
        $referrer->save();
        $user->save();
      }
    }

    if ($user->status === 'blocked') {
      return response()->json([
        'success' => false,
        'message' => 'Your account has been blocked. Contact support.',
      ], 403);
    }

    $token = $user
      ->createToken('google_token')
      ->plainTextToken;

    return $this->authResponse($user, $token);
  }

  public function redirectToGoogle()
  {
    return Socialite::driver('google')->stateless()->redirect();
  }

  public function handleGoogleCallback()
  {
    $googleUser = Socialite::driver('google')->stateless()->user();

    $email = $googleUser->getEmail();
    $name = $googleUser->getName();
    $avatar = $googleUser->getAvatar();

    // Create or update the user
    $user = User::updateOrCreate(
      ['email' => $email],
      [
        'name' => $name,
        'profile_image' => $avatar,
      ]
    );

    // Generate a token
    $token = $user->createToken('google_token')->plainTextToken;

    // Redirect to frontend with token as query param
    return redirect()->away(env('APP_URL') . "/oauth-success?token=$token");
  }

  public function logout(Request $request)
  {
    $request->user()->currentAccessToken()->delete();

    return response()->json([
      'success' => true,
      'message' => 'Logged out successfully',
    ]);
  }
}
