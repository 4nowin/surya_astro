<?php

declare(strict_types=1);

namespace App\Services\Chat;

use App\Models\Astrologer;
use App\Models\ProfessionalService;

class ChatServiceProvisioner
{
    public const DEFAULT_BASE_PRICE = 0.10;
    public const DEFAULT_MAX_CHARS = 1000;
    public const DEFAULT_FREE_MESSAGES_LIMIT = 5;

    /**
     * Canonical discipline IDs mapped from IDs, display names, short labels,
     * and Astro Setu section/expertise keywords.
     */
    public const DISCIPLINE_ALIASES = [
        'astrologer' => [
            'astrologer',
            'astrologer (jyotishi)',
            'astrology',
            'ज्योतिष',
            'vedic astrology',
            'वैदिक ज्योतिष',
            'kundli',
            'कुंडली',
            'horoscope',
            'kp astrology',
            'के.पी. ज्योतिष',
            'lal kitab',
            'लाल किताब',
            'nadi astrology',
            'नाड़ी ज्योतिष',
            'western astrology',
            'पश्चिमी ज्योतिष',
            'jyotish',
        ],
        'pandit_purohit' => [
            'pandit_purohit',
            'pandit / purohit',
            'pandit',
            'purohit',
            'puja',
            'pooja',
            'muhurat',
            'मुहूर्त',
            'panchang',
            'पंचांग',
        ],
        'vastu_consultant' => [
            'vastu_consultant',
            'vastu consultant',
            'vastu',
            'vastu shastra',
            'वास्तु',
            'वास्तु शास्त्र',
        ],
        'numerologist' => [
            'numerologist',
            'numerology',
            'अंक ज्योतिष',
        ],
        'palmist' => [
            'palmist',
            'palmist (hastrekha)',
            'palmistry',
            'हस्तरेखा शास्त्र',
            'hastrekha',
        ],
        'spiritual_consultant' => [
            'spiritual_consultant',
            'spiritual consultant',
            'spiritual',
            'gemstone',
        ],
        'other' => [
            'other',
            'other spiritual discipline',
            'tarot',
            'tarot reading',
            'टैरो रीडिंग',
            'face reading',
            'फेस रीडिंग',
            'reiki',
        ],
    ];

    /**
     * Normalize any discipline ID, label, or Astro Setu expertise term to its canonical ID.
     */
    public static function normalizeDiscipline(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }
        $clean = mb_strtolower(trim($input), 'UTF-8');
        if ($clean === '' || $clean === 'all' || $clean === 'सभी') {
            return null;
        }

        foreach (self::DISCIPLINE_ALIASES as $canonical => $aliases) {
            if ($clean === $canonical) {
                return $canonical;
            }
            foreach ($aliases as $alias) {
                if ($clean === mb_strtolower($alias, 'UTF-8')) {
                    return $canonical;
                }
            }
        }

        return null;
    }

    /**
     * Extract canonical discipline IDs from raw category + specialization fields.
     *
     * @return array<int, string>
     */
    public static function extractDisciplinesFromAttributes(?string $category, ?string $specialization): array
    {
        $disciplines = [];

        $primary = self::normalizeDiscipline($category);
        if ($primary !== null) {
            $disciplines[] = $primary;
        }

        $spec = trim((string) $specialization);
        if ($spec !== '') {
            if (str_starts_with($spec, 'Disciplines:')) {
                $spec = substr($spec, strlen('Disciplines:'));
            }
            foreach (explode(',', $spec) as $part) {
                $normalized = self::normalizeDiscipline($part);
                if ($normalized !== null && !in_array($normalized, $disciplines, true)) {
                    $disciplines[] = $normalized;
                }
            }
        }

        return $disciplines;
    }

    /**
     * Extract all canonical discipline IDs covered by a ProfessionalService.
     *
     * @return array<int, string>
     */
    public static function extractServiceDisciplines(ProfessionalService $service): array
    {
        return self::extractDisciplinesFromAttributes($service->category, $service->specialization);
    }

    /**
     * Return a map of canonical discipline => ProfessionalService for an admin's chat services.
     *
     * @return array<string, ProfessionalService>
     */
    public function getClaimedChatDisciplines(int $adminId, ?int $excludeServiceId = null): array
    {
        $query = ProfessionalService::where('admin_id', $adminId)
            ->where(function ($q) {
                $q->where('offering_type', 'chat')
                  ->orWhere('pricing_model', 'per_message')
                  ->orWhereJsonContains('delivery_methods', 'chat');
            });

        if ($excludeServiceId !== null) {
            $query->where('id', '!=', $excludeServiceId);
        }

        $claimed = [];
        foreach ($query->get() as $service) {
            foreach (self::extractServiceDisciplines($service) as $disc) {
                if (!isset($claimed[$disc])) {
                    $claimed[$disc] = $service;
                }
            }
        }

        return $claimed;
    }

    /**
     * Resolve the active chat consultation service covering a specific discipline for an admin.
     */
    public function resolveActiveChatServiceForDiscipline(int $adminId, string $discipline): ?ProfessionalService
    {
        $canonical = self::normalizeDiscipline($discipline) ?? mb_strtolower(trim($discipline), 'UTF-8');

        $activeServices = ProfessionalService::where('admin_id', $adminId)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('offering_type', 'chat')
                  ->orWhere('pricing_model', 'per_message')
                  ->orWhereJsonContains('delivery_methods', 'chat');
            })
            ->orderBy('id')
            ->get();

        foreach ($activeServices as $service) {
            if (in_array($canonical, self::extractServiceDisciplines($service), true)) {
                return $service;
            }
        }

        return null;
    }

    /**
     * Resolve the active chat consultation service deterministically for an admin.
     * Returns an active service matching optional $serviceId first, otherwise the
     * first active chat service for the admin.
     */
    public function resolveActiveChatService(int $adminId, ?int $serviceId = null): ?ProfessionalService
    {
        $chatScope = function ($q): void {
            $q->where('offering_type', 'chat')
              ->orWhere('pricing_model', 'per_message')
              ->orWhereJsonContains('delivery_methods', 'chat');
        };

        if ($serviceId !== null) {
            $preferred = ProfessionalService::where('admin_id', $adminId)
                ->where('id', $serviceId)
                ->where('is_active', true)
                ->where($chatScope)
                ->first();
            if ($preferred) {
                return $preferred;
            }
        }

        return ProfessionalService::where('admin_id', $adminId)
            ->where('is_active', true)
            ->where($chatScope)
            ->orderByRaw("CASE WHEN offering_type = 'chat' THEN 0 WHEN pricing_model = 'per_message' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->first();
    }

    /**
     * Check whether the admin has any chat service configured (active or inactive).
     */
    public function hasAnyChatService(int $adminId): bool
    {
        return ProfessionalService::where('admin_id', $adminId)
            ->where(function ($q) {
                $q->where('offering_type', 'chat')
                  ->orWhere('pricing_model', 'per_message')
                  ->orWhereJsonContains('delivery_methods', 'chat');
            })
            ->exists();
    }

    /**
     * Ensure the admin/astrologer has a default Chat Consultation service configured.
     * Idempotent: Does not create duplicates if one already exists.
     */
    public function provisionForAdmin(int $adminId, bool $force = false): ProfessionalService
    {
        $existing = ProfessionalService::where('admin_id', $adminId)
            ->where(function ($q) {
                $q->where('offering_type', 'chat')
                  ->orWhere('pricing_model', 'per_message')
                  ->orWhereJsonContains('delivery_methods', 'chat');
            })
            ->first();

        if ($existing && !$force) {
            return $existing;
        }

        if ($existing && $force) {
            $existing->update([
                'offering_type' => 'chat',
                'pricing_model' => 'per_message',
                'price' => self::DEFAULT_BASE_PRICE,
                'delivery_methods' => ['chat', 'online'],
                'is_active' => true,
                'is_public' => true,
                'is_free_chat' => false,
                'free_messages_limit' => self::DEFAULT_FREE_MESSAGES_LIMIT,
                'max_message_characters' => self::DEFAULT_MAX_CHARS,
            ]);
            return $existing;
        }

        return ProfessionalService::create([
            'admin_id' => $adminId,
            'name' => 'Chat Consultation',
            'description' => 'Direct real-time Vedic astrological consultation via chat.',
            'category' => 'astrologer',
            'specialization' => 'Vedic Astrology Consultation',
            'offering_type' => 'chat',
            'pricing_model' => 'per_message',
            'price' => self::DEFAULT_BASE_PRICE,
            'currency' => 'INR',
            'duration_minutes' => 30,
            'delivery_methods' => ['chat', 'online'],
            'is_active' => true,
            'is_public' => true,
            'is_free_chat' => false,
            'free_messages_limit' => self::DEFAULT_FREE_MESSAGES_LIMIT,
            'max_message_characters' => self::DEFAULT_MAX_CHARS,
            'preparation_instructions' => 'Please have your birth date, time, and birthplace ready before initiating the chat.',
        ]);
    }

    /**
     * Convenience method to provision default chat consultation for an Astrologer model.
     */
    public function provisionForAstrologer(Astrologer $astrologer, bool $force = false): ProfessionalService
    {
        return $this->provisionForAdmin((int) $astrologer->admin_id, $force);
    }

    /**
     * Backfill all active astrologers with a default Chat Consultation service.
     */
    public function provisionAllActiveAstrologers(): int
    {
        $astrologers = Astrologer::whereNotNull('admin_id')
            ->where('active', 1)
            ->get();

        $count = 0;
        foreach ($astrologers as $astro) {
            $service = $this->provisionForAdmin((int) $astro->admin_id);
            if ($service->wasRecentlyCreated) {
                $count++;
            }
        }

        return $count;
    }
}
