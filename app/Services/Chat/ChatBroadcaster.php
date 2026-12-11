<?php

declare(strict_types=1);

namespace App\Services\Chat;

use App\Models\Chat;
use App\Models\ChatBroadcastOutbox;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ChatBroadcaster
{
    protected mixed $ablyClient;

    public function __construct(mixed $client = null)
    {
        $this->ablyClient = $client;
    }

    /**
     * Resolve the Ably REST client instance if available.
     */
    protected function getAblyClient(): mixed
    {
        if ($this->ablyClient !== null) {
            return $this->ablyClient;
        }

        $apiKey = config('broadcasting.connections.ably.key') 
            ?: config('services.ably.key') 
            ?: env('ABLY_KEY');

        if (empty($apiKey) || !str_contains($apiKey, ':')) {
            Log::warning('ABLY_KEY is missing or invalid. Live broadcasting skipped.');
            return null;
        }

        if (class_exists(\Ably\AblyRest::class)) {
            try {
                $timeoutMs = max(1000, (int) config('services.ably.http_timeout', 10) * 1000);
                $this->ablyClient = new \Ably\AblyRest([
                    'key' => $apiKey,
                    'httpRequestTimeout' => $timeoutMs,
                ]);
                return $this->ablyClient;
            } catch (Throwable $e) {
                Log::error('Could not initialize AblyRest: ' . $e->getMessage());
                return null;
            }
        }

        return null;
    }

    /**
     * Build the standard message payload broadcast to both mobile applications.
     *
     * @param Chat $chat
     * @return array<string, mixed>
     */
    public function formatPayload(Chat $chat): array
    {
        // Ensure relationships are available
        if (!$chat->relationLoaded('user') && $chat->user_id) {
            $chat->load('user:id,name');
        }
        if (!$chat->relationLoaded('astrologer') && $chat->astrologer_id) {
            $chat->load('astrologer:id,name');
        }

        $senderName = $chat->sender === 'user'
            ? ($chat->user?->name ?? 'User')
            : ($chat->astrologer?->name ?? 'Astrologer');

        $senderId = $chat->sender === 'user'
            ? (int) $chat->user_id
            : (int) $chat->astrologer_id;

        $sentAt = $chat->sent_at
            ? (is_string($chat->sent_at) ? $chat->sent_at : $chat->sent_at->toIso8601String())
            : ($chat->created_at ? $chat->created_at->toIso8601String() : now()->toIso8601String());

        return [
            'id' => (int) $chat->id,
            'chat_session_id' => (int) $chat->chat_session_id,
            'sender' => (string) $chat->sender,
            'sender_id' => $senderId,
            'sender_name' => $senderName,
            'user_id' => (int) $chat->user_id,
            'admin_id' => (int) $chat->admin_id,
            'astrologer_id' => (int) $chat->astrologer_id,
            'message' => (string) $chat->message,
            'client_nonce' => $chat->client_nonce,
            'billing_type' => (string) ($chat->billing_type ?? 'free'),
            'customer_price' => (float) ($chat->customer_price ?? 0.0),
            'sent_at' => $sentAt,
        ];
    }

    /**
     * Publish a chat message to Ably with automatic Outbox queuing on failure.
     *
     * @param Chat $chat
     * @return bool True if live publish succeeded, false if queued in outbox
     */
    public function publish(Chat $chat): bool
    {
        $payload = $this->formatPayload($chat);
        $channelName = 'chat:session:' . $chat->chat_session_id;

        $apiKey = config('broadcasting.connections.ably.key') 
            ?: config('services.ably.key') 
            ?: env('ABLY_KEY');

        if (empty($apiKey) || !str_contains($apiKey, ':')) {
            Log::warning("[ABLY-DIAG-LARAVEL] Publish skipped: ABLY_KEY is missing or invalid", [
                'session_id' => (int) $chat->chat_session_id,
                'chat_id' => (int) $chat->id,
                'channel' => $channelName,
                'event' => 'message.created',
                'sender' => $chat->sender,
            ]);
            $this->queueOutbox($chat, $payload, 'Ably client unavailable (missing or invalid API key)');
            return false;
        }

        $startTime = microtime(true);
        $httpStatus = null;

        try {
            Log::info("[ABLY-DIAG-LARAVEL] Initiating publish HTTP request to Ably", [
                'session_id' => (int) $chat->chat_session_id,
                'chat_id' => (int) $chat->id,
                'channel' => $channelName,
                'event' => 'message.created',
                'sender' => $chat->sender,
            ]);

            $published = false;

            if ($this->ablyClient !== null && isset($this->ablyClient->channels)) {
                try {
                    $channel = $this->ablyClient->channels->get($channelName);
                    $channel->publish('message.created', $payload);
                    $published = true;
                    $httpStatus = 201;
                } catch (\Throwable $sdkError) {
                    Log::warning("[ABLY-DIAG-LARAVEL] Injected Ably client publish fallback: " . $sdkError->getMessage());
                }
            } elseif (class_exists(\Ably\AblyRest::class)) {
                try {
                    $client = $this->getAblyClient();
                    if ($client !== null && isset($client->channels)) {
                        $channel = $client->channels->get($channelName);
                        $channel->publish('message.created', $payload);
                        $published = true;
                        $httpStatus = 201;
                    }
                } catch (\Throwable $sdkError) {
                    Log::warning("[ABLY-DIAG-LARAVEL] Ably SDK publish fallback: " . $sdkError->getMessage());
                }
            }

            if (!$published) {
                // Direct Ably REST API publish via HTTP with IPv4 resolution, retry, and fallback host
                [$keyName, $keySecret] = explode(':', $apiKey, 2);
                $timeout = max(1, (int) config('services.ably.http_timeout', 10));
                $connectTimeout = max(1, (int) config('services.ably.http_connect_timeout', 5));
                $hosts = ['rest.ably.io', 'a.ably-realtime.com'];
                $lastError = null;

                foreach ($hosts as $host) {
                    try {
                        $response = Http::withBasicAuth($keyName, $keySecret)
                            ->connectTimeout($connectTimeout)
                            ->timeout($timeout)
                            ->withOptions([
                                'force_ip_resolve' => 'v4',
                            ])
                            ->retry(2, 250, throw: false)
                            ->post("https://{$host}/channels/{$channelName}/messages", [
                                'name' => 'message.created',
                                'data' => $payload,
                            ]);

                        $httpStatus = $response->status();
                        if ($response->successful()) {
                            $published = true;
                            break;
                        }

                        $lastError = new \RuntimeException(
                            "Ably HTTP publish to {$host} returned status {$httpStatus}: " . $response->body()
                        );
                    } catch (Throwable $httpEx) {
                        $lastError = $httpEx;
                        Log::warning("[ABLY-DIAG-LARAVEL] Ably HTTP publish attempt to {$host} failed: " . $httpEx->getMessage());
                    }
                }

                if (!$published && $lastError !== null) {
                    throw $lastError;
                }
            }

            $durationMs = (int) round((microtime(true) - $startTime) * 1000);
            Log::info("[ABLY-DIAG-LARAVEL] Publish SUCCESS", [
                'session_id' => (int) $chat->chat_session_id,
                'chat_id' => (int) $chat->id,
                'channel' => $channelName,
                'event' => 'message.created',
                'http_status' => $httpStatus,
                'duration_ms' => $durationMs,
            ]);

            return true;
        } catch (Throwable $e) {
            $durationMs = (int) round((microtime(true) - $startTime) * 1000);
            Log::error("[ABLY-DIAG-LARAVEL] Publish FAILED", [
                'session_id' => (int) $chat->chat_session_id,
                'chat_id' => (int) $chat->id,
                'channel' => $channelName,
                'event' => 'message.created',
                'http_status' => $httpStatus,
                'duration_ms' => $durationMs,
                'error_code' => $e->getCode(),
                'error_message' => $e->getMessage(),
            ]);
            $this->queueOutbox($chat, $payload, $e->getMessage());
            return false;
        }
    }

    /**
     * Record a failed broadcast into the database-backed outbox for later retry.
     */
    public function queueOutbox(Chat $chat, array $payload, string $errorMessage): ChatBroadcastOutbox
    {
        return ChatBroadcastOutbox::updateOrCreate(
            ['chat_id' => $chat->id],
            [
                'chat_session_id' => $chat->chat_session_id,
                'payload' => $payload,
                'status' => 'pending',
                'attempts' => 1,
                'last_attempt_at' => now(),
                'last_error' => $errorMessage,
            ]
        );
    }

    /**
     * Retry publishing an item from the Outbox.
     */
    public function retryOutboxItem(ChatBroadcastOutbox $outbox): bool
    {
        $client = $this->getAblyClient();
        if ($client === null) {
            $outbox->increment('attempts');
            $outbox->update([
                'last_attempt_at' => now(),
                'last_error' => 'Ably client unavailable',
            ]);
            return false;
        }

        $channelName = 'chat:session:' . $outbox->chat_session_id;

        try {
            $channel = $client->channels->get($channelName);
            $channel->publish('message.created', $outbox->payload);

            $outbox->update([
                'status' => 'delivered',
                'delivered_at' => now(),
                'last_error' => null,
            ]);

            return true;
        } catch (Throwable $e) {
            $outbox->increment('attempts');
            $outbox->update([
                'status' => $outbox->attempts >= 5 ? 'failed' : 'pending',
                'last_attempt_at' => now(),
                'last_error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
