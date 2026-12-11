<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Astrologer;
use Illuminate\Support\Facades\Auth;
use App\Models\Review;
use Illuminate\Http\Request;
use App\Models\Chat;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ChatSession;
use App\Services\Chat\ChatServiceProvisioner;
use App\Services\Pricing\PricingService;

class AstrologerController extends Controller
{
  public function index(Request $request, $lang = 'en')
  {
    if ($request->route('lang')) {
      $lang = $request->route('lang');
    }

    $validLanguages = ['en', 'hi']; // Add supported languages here
    if (!in_array($lang, $validLanguages)) {
      return response()->json(['error' => 'Invalid language selected'], 400);
    }

    $query = Astrologer::where([
      ['active', 1],
      ['language', $lang]
    ])->with(['chatService', 'activeChatService', 'admin.publicProfile']);

    // Optional specialisation / expertise filter
    $expertise = $request->query('expertise') ?? $request->query('specialisation');
    $disciplineParam = $request->query('discipline');
    $strictDisciplineFilter = !empty($disciplineParam);
    $canonicalDiscipline = ChatServiceProvisioner::normalizeDiscipline($disciplineParam ?: $expertise);

    if (!empty($expertise) && !$strictDisciplineFilter) {
      $expertiseStr = trim($expertise);

      // Supported taxonomy mapping (canonical => aliases)
      $supportedTaxonomy = [
        'kundli' => ['kundli', 'कुंडली', 'horoscope'],
        'muhurat' => ['muhurat', 'मुहूर्त', 'panchang', 'पंचांग'],
        'vastu' => ['vastu', 'vastu shastra', 'वास्तु', 'वास्तु शास्त्र'],
        'vedic astrology' => ['vedic astrology', 'वैदिक ज्योतिष'],
        'numerology' => ['numerology', 'अंक ज्योतिष'],
        'tarot reading' => ['tarot reading', 'टैरो रीडिंग'],
        'palmistry' => ['palmistry', 'हस्तरेखा शास्त्र'],
        'face reading' => ['face reading', 'फेस रीडिंग'],
        'astrology' => ['astrology', 'ज्योतिष'],
        'western astrology' => ['western astrology', 'पश्चिमी ज्योतिष'],
        'kp astrology' => ['kp astrology', 'के.पी. ज्योतिष'],
        'lal kitab' => ['lal kitab', 'लाल किताब'],
        'nadi astrology' => ['nadi astrology', 'नाड़ी ज्योतिष'],
      ];

      $lowerInput = mb_strtolower($expertiseStr, 'UTF-8');

      // Find matching group
      $searchKeywords = [];
      foreach ($supportedTaxonomy as $canonical => $aliases) {
        foreach ($aliases as $alias) {
          if (mb_stripos($alias, $lowerInput) !== false || mb_stripos($lowerInput, $alias) !== false) {
            $searchKeywords = array_merge($searchKeywords, $aliases);
            break;
          }
        }
      }

      if (empty($searchKeywords)) {
        return response()->json(['error' => 'Invalid specialisation filter'], 422);
      }

      $searchKeywords = array_unique($searchKeywords);

      $query->where(function ($q) use ($searchKeywords) {
        foreach ($searchKeywords as $keyword) {
          $q->orWhere('expertise', 'LIKE', '%' . $keyword . '%');
        }
      });
    }

    // Show online astrologers first, then order by price ascending
    $astrologers = $query
      ->with(['activeChatService', 'chatService'])
      ->orderByRaw("CASE WHEN status = 'online' THEN 1 ELSE 2 END")
      ->orderBy('price', 'asc')
      ->get();

    $provisioner = app(ChatServiceProvisioner::class);
    $pricingService = app(PricingService::class);

    $filtered = $astrologers->map(function ($astrologer) use ($canonicalDiscipline, $strictDisciplineFilter, $provisioner, $pricingService) {
      $matchedService = null;
      if ($astrologer->admin_id) {
        $matchedService = $canonicalDiscipline !== null
          ? $provisioner->resolveActiveChatServiceForDiscipline((int) $astrologer->admin_id, $canonicalDiscipline)
          : $provisioner->resolveActiveChatService((int) $astrologer->admin_id);
      }

      // When filtering explicitly by discipline, exclude astrologers without an active chat service covering it
      if ($strictDisciplineFilter && $matchedService === null) {
        return null;
      }

      if ($matchedService !== null) {
        $breakdown = $pricingService->calculateServicePrice((float) $matchedService->price, (bool) $matchedService->is_free_chat);
        $astrologer->setAttribute('service_id', (int) $matchedService->id);
        $astrologer->setAttribute('price', (float) $matchedService->price);
        $astrologer->setAttribute('customer_price', (float) $breakdown['customer_price']);
        $astrologer->setAttribute('is_free_chat', (bool) $matchedService->is_free_chat);
        $astrologer->setAttribute('free_messages_limit', (int) ($matchedService->free_messages_limit ?? 5));
        $astrologer->setAttribute('has_active_chat', true);
      } else {
        $astrologer->setAttribute('service_id', null);
        $astrologer->setAttribute('free_messages_limit', 5);
        $astrologer->setAttribute('has_active_chat', false);
      }

      if ($canonicalDiscipline !== null) {
        $astrologer->setAttribute('matched_discipline', $canonicalDiscipline);
      }

      return $astrologer;
    })->filter()->values();

    if ($filtered->isEmpty()) {
      return response()->json(['message' => 'No Astrologer found'], 404);
    }

    // Append reviews and average rating
    $data = $filtered->map(function ($astrologer) {
      $reviews = $astrologer->reviews()->with('user')->get();
      $averageRating = round($reviews->avg('rating'), 1);

      return [
        'astrologer' => $astrologer,
        'reviews' => $reviews,
        'average_rating' => $averageRating,
      ];
    });

    return response()->json($data, 200);
  }

  public function updateFcmToken(Request $request)
  {
    $request->validate([
      'fcm_token' => 'required|string',
    ]);

    $astrologer = Auth::user();

    $astrologer->fcm_token = $request->fcm_token;
    $astrologer->save();

    return response()->json(['status' => 'token_updated']);
  }

  public function getBookedPoojas()
  {
    $orders = Order::with(['payment.user', 'payment'])
      ->whereHas('payment', function ($query) {
        $query->where('payment_type', 'Pooja')
          ->where('status', 'CONFIRMED');
      })->get();

    return response()->json(['data' => $orders]);
  }

  public function getDonations()
  {
    $donations = Payment::with(['user'])->where('payment_type', 'Donation')->where('status', 'CONFIRMED')->get();

    return response()->json(['data' => $donations]);
  }
}
