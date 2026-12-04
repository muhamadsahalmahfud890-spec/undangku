<?php

declare(strict_types=1);

namespace Services;

use Core\Logger;
use Models\Invitation;

/**
 * Adapter Google Cloud Translation API (Bahasa Indonesia -> Bahasa Inggris) di sisi server.
 * Menyimpan konten asli Bahasa Indonesia dan memperbarui terjemahan saat konten sumber berubah.
 * Jika API key belum dikonfigurasi di .env, menggunakan Mode Simulasi berlabel jelas.
 */
final class TranslationService
{
    public function isConfigured(): bool
    {
        return trim((string) config('services.google_translate.api_key', '')) !== '';
    }

    /**
     * @param array<int, string> $texts
     * @return array{mode: 'google_api'|'simulation', translations: array<int, string>}
     */
    public function translateBatchIdToEn(array $texts): array
    {
        if ($texts === []) {
            return ['mode' => $this->isConfigured() ? 'google_api' : 'simulation', 'translations' => []];
        }

        if (!$this->isConfigured()) {
            return [
                'mode' => 'simulation',
                'translations' => array_map(
                    static fn (string $t): string => trim($t) === '' ? '' : '[SIMULASI EN] ' . trim($t),
                    $texts
                ),
            ];
        }

        $apiKey = (string) config('services.google_translate.api_key', '');
        $endpoint = 'https://translation.googleapis.com/language/translate/v2?key=' . urlencode($apiKey);

        $payload = json_encode([
            'q' => array_values($texts),
            'source' => 'id',
            'target' => 'en',
            'format' => 'text',
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init($endpoint);
        if ($ch === false) {
            return $this->fallbackSimulation($texts, 'cURL init failed');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
        ]);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if (!is_string($raw) || $status >= 400) {
            return $this->fallbackSimulation($texts, "HTTP {$status}: {$err}");
        }

        $decoded = json_decode($raw, true);
        $items = $decoded['data']['translations'] ?? null;
        if (!is_array($items) || count($items) !== count($texts)) {
            return $this->fallbackSimulation($texts, 'Unexpected API response shape');
        }

        $out = [];
        foreach ($items as $item) {
            $out[] = html_entity_decode((string) ($item['translatedText'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return ['mode' => 'google_api', 'translations' => $out];
    }

    /**
     * Memeriksa perubahan konten sumber Bahasa Indonesia dan memperbarui translations_json di server.
     *
     * @param array<string, mixed> $invitation
     * @param array<int, array<string, mixed>> $events
     * @return array<string, mixed>
     */
    public function syncInvitationTranslations(int $invitationId, array $invitation, array $events): array
    {
        $stories = json_decode((string) ($invitation['love_story_json'] ?? '[]'), true);
        if (!is_array($stories)) {
            $stories = [];
        }

        $sourcePayload = [
            'title' => (string) ($invitation['title'] ?? ''),
            'opening_quote' => (string) ($invitation['opening_quote'] ?? ''),
            'stories' => array_map(static fn (array $s): array => [
                'title' => (string) ($s['title'] ?? ''),
                'story' => (string) ($s['story'] ?? ''),
            ], $stories),
            'events' => array_map(static fn (array $ev): array => [
                'event_title' => (string) ($ev['event_title'] ?? ''),
            ], $events),
        ];

        $sourceHash = hash('sha256', (string) json_encode($sourcePayload, JSON_UNESCAPED_UNICODE));
        $existing = json_decode((string) ($invitation['translations_json'] ?? ''), true);

        if (is_array($existing) && ($existing['source_hash'] ?? '') === $sourceHash) {
            return $existing;
        }

        $flatTexts = [
            $sourcePayload['title'],
            $sourcePayload['opening_quote'],
        ];
        foreach ($sourcePayload['stories'] as $st) {
            $flatTexts[] = $st['title'];
            $flatTexts[] = $st['story'];
        }
        foreach ($sourcePayload['events'] as $ev) {
            $flatTexts[] = $ev['event_title'];
        }

        $res = $this->translateBatchIdToEn($flatTexts);
        $translated = $res['translations'];

        $idx = 0;
        $titleEn = $translated[$idx++] ?? '';
        $quoteEn = $translated[$idx++] ?? '';

        $storiesEn = [];
        foreach ($stories as $st) {
            $storiesEn[] = [
                'year' => (string) ($st['year'] ?? ''),
                'title' => $translated[$idx++] ?? '',
                'story' => $translated[$idx++] ?? '',
            ];
        }

        $eventsEn = [];
        foreach ($events as $ev) {
            $eventsEn[] = [
                'id' => (int) ($ev['id'] ?? 0),
                'event_title' => $translated[$idx++] ?? '',
            ];
        }

        $translationData = [
            'source_lang' => 'id',
            'target_lang' => 'en',
            'mode' => $res['mode'],
            'source_hash' => $sourceHash,
            'translated_at' => date(DATE_ATOM),
            'title_en' => $titleEn,
            'opening_quote_en' => $quoteEn,
            'love_story_en' => $storiesEn,
            'events_en' => $eventsEn,
        ];

        (new Invitation())->update($invitationId, [
            'translations_json' => json_encode($translationData, JSON_UNESCAPED_UNICODE),
        ]);

        return $translationData;
    }

    /**
     * @param array<int, string> $texts
     * @return array{mode: 'simulation', translations: array<int, string>}
     */
    private function fallbackSimulation(array $texts, string $reason): array
    {
        Logger::error('Google Cloud Translation API fallback ke mode simulasi', ['reason' => $reason]);
        return [
            'mode' => 'simulation',
            'translations' => array_map(
                static fn (string $t): string => trim($t) === '' ? '' : '[SIMULASI EN] ' . trim($t),
                $texts
            ),
        ];
    }
}
