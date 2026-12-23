<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_ai_course_assistant;

use core_cache\cache;
use core_cache\store;

defined('MOODLE_INTERNAL') || die();

/**
 * Optional, turn-specific reference from the public mySaylor help library.
 *
 * Only anonymous public catalog pages and an article slug go over the wire.
 * Questions, matches and article bodies never go into the metadata cache.
 *
 * @package    local_ai_course_assistant
 * @copyright  2026 Saylor University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sis_knowledge {
    /** @var string Fixed anonymous endpoint, never the authenticated student route. */
    private const API = 'https://api.my.saylor.org/help/articles';

    /** @var string[] Exact locale allowlist accepted by the SIS. */
    private const LOCALES = [
        'en', 'es', 'fr', 'pt', 'ar', 'hi', 'bn', 'ur', 'sw', 'ha', 'yo', 'ig', 'pcm', 'de', 'id', 'tl', 'vi',
    ];

    /** @var int Bound catalog requests even if a server reports more pages indefinitely. */
    private const MAX_PAGES = 5;

    /** @var int Limit decoded response bytes, including chunked or compressed responses. */
    private const MAX_BYTES = 262144;

    /** @var int Maximum Unicode characters in the excerpt. */
    private const EXCERPT = 1300;

    /**
     * Common help topics in ordinary chat, independently of any request for a human.
     *
     * @param string $message The current text turn.
     * @return bool Whether to try local article matching.
     */
    public static function mentions_help_topic(string $message): bool {
        return (bool)preg_match('/\b(?:mysaylor|transcripts?|certificates?|enroll?ment|graduation|student portal|'
            . 'transfer credit|name change|degree audit|academic records?|(?:sign|log)[ -]?in|mfa|2fa|'
            . 'two[ -]step|multi[ -]factor|account deletion|delete (?:my |an )?account)\b/iu', $message);
    }

    /**
     * Find one relevant approved article. An empty result leaves the existing FAQ path intact.
     *
     * @param string $message Current question, matched locally only.
     * @param string $language Moodle or SOLA language code.
     * @return string A fenced reference and canonical citation, or an empty string.
     */
    public static function for_prompt(string $message, string $language = 'en'): string {
        try {
            if ((string)get_config('local_ai_course_assistant', 'sis_knowledge_enabled') !== '1') {
                return '';
            }
            $words = self::words(mb_substr($message, 0, 4096));
            if (!$words) {
                return '';
            }
            $locale = strtolower(preg_split('/[-_]/', trim($language), 2)[0]);
            $languages = $locale !== 'en' && in_array($locale, self::LOCALES, true) ? [$locale, 'en'] : ['en'];
            $cache = cache::make_from_params(store::MODE_APPLICATION, 'local_ai_course_assistant', 'sis_knowledge');
            $deadline = microtime(true) + 2.5;
            $client = static::client();
            foreach ($languages as $lang) {
                $data = $cache->get($lang);
                if (!is_array($data) || ($data['expires'] ?? 0) <= time()) {
                    $rows = self::catalog($client, $lang, $deadline);
                    if ($rows === null) {
                        return '';
                    }
                    $data = ['expires' => time() + 120, 'articles' => $rows];
                    $cache->set($lang, $data);
                }
                $match = self::best_match($words, $data['articles']);
                if (!$match) {
                    continue;
                }

                // Revalidate the slug even on a warm cache. The anonymous detail route enforces
                // publication, review expiry, withdrawal and the public audience on every request.
                $slug = $match['slug'];
                $detail = self::fetch($client, ['action' => 'view', 'slug' => $slug, 'locale' => $lang], $deadline);
                $article = $detail['article'] ?? null;
                if (!self::eligible($article, $lang) || $article['slug'] !== $slug
                        || $article['revision'] !== $match['revision'] || $article['title'] !== $match['title']) {
                    $cache->delete($lang);
                    return '';
                }
                $doc = $article['doc'] ?? null;
                if (!is_array($doc) || ($doc['type'] ?? null) !== 'doc') {
                    return '';
                }
                $title = self::clean($article['title']);
                $excerpt = self::clean(self::plain_text($doc));
                if ($title === '' || $excerpt === '') {
                    return '';
                }
                $body = mb_substr($excerpt, 0, self::EXCERPT);
                if ($body !== $excerpt) {
                    $body = rtrim($body) . '…';
                }
                $url = 'https://my.saylor.org/help?article=' . $slug . '&lang=' . $lang;
                return "Use this public help excerpt only if relevant. Cite its source when using it: " . $url
                    . "\n" . security::fence_untrusted($title . "\n" . $body, 'mySaylor help');
            }
        } catch (\Throwable $e) {
            // Optional context must never break chat or print request details to the stream.
        }
        return '';
    }

    /**
     * Create a dedicated Moodle HTTP client with no user cookies or credentials.
     *
     * @return \curl
     */
    protected static function client(): \curl {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        // Moodle's curl constructor raises a fatal user error if the extension is absent.
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('cURL unavailable');
        }
        $client = new \curl();
        $client->setHeader(['Accept: application/json', 'Cache-Control: no-cache']);
        return $client;
    }

    /**
     * Fetch one anonymous page within the shared turn deadline.
     *
     * @param \curl $client Moodle HTTP client.
     * @param array $params Only a catalog offset, approved locale, or validated public slug.
     * @param float $deadline End of the time budget.
     * @return array|null Decoded object, or null on HTTP, size or schema errors.
     */
    private static function fetch(\curl $client, array $params, float $deadline): ?array {
        $remaining = (int)(($deadline - microtime(true)) * 1000);
        if ($remaining < 1) {
            return null;
        }
        $body = '';
        $result = $client->get(self::API, $params, [
            'CURLOPT_USERAGENT' => 'SOLA public help reader',
            'CURLOPT_FOLLOWLOCATION' => false,
            'CURLOPT_MAXREDIRS' => 0,
            'CURLOPT_SSL_VERIFYPEER' => true,
            'CURLOPT_SSL_VERIFYHOST' => 2,
            'CURLOPT_CONNECTTIMEOUT_MS' => min(500, $remaining),
            'CURLOPT_TIMEOUT_MS' => min(1000, $remaining),
            'CURLOPT_WRITEFUNCTION' => static function ($handle, string $chunk) use (&$body): int {
                if (strlen($body) + strlen($chunk) > self::MAX_BYTES) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        if ($result === false || $client->errno || ($client->get_info()['http_code'] ?? 0) !== 200) {
            return null;
        }
        // Moodle's mocked transport can also return the response directly.
        if (is_string($result) && $body === '') {
            $body = $result;
        }
        if ($body === '' || strlen($body) > self::MAX_BYTES) {
            return null;
        }
        $data = json_decode($body, true, 32);
        return is_array($data) ? $data : null;
    }

    /**
     * Project only allowed metadata from the public index.
     *
     * @param \curl $client HTTP client.
     * @param string $locale Allowlisted language.
     * @param float $deadline End of the time budget.
     * @return array|null Bounded metadata, or null if a page failed.
     */
    private static function catalog(\curl $client, string $locale, float $deadline): ?array {
        $rows = [];
        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            $data = self::fetch($client, ['locale' => $locale, 'offset' => 12 * $page], $deadline);
            if (!is_array($data['articles'] ?? null) || !array_is_list($data['articles'])
                    || count($data['articles']) > 12 || !is_bool($data['more'] ?? null)) {
                return null;
            }
            foreach ($data['articles'] as $row) {
                if (self::eligible($row, $locale)) {
                    $rows[$row['slug']] = [
                        'slug' => $row['slug'],
                        'title' => $row['title'],
                        'revision' => $row['revision'],
                    ];
                }
            }
            if (!$data['more'] || !$data['articles']) {
                break;
            }
        }
        return $rows;
    }

    /**
     * The anonymous SIS response normally omits audience and state. Reject contradictory values.
     *
     * @param mixed $row Untrusted API row.
     * @param string $locale Requested language.
     * @return bool
     */
    private static function eligible($row, string $locale): bool {
        return is_array($row) && ($row['locale'] ?? null) === $locale
            && is_string($row['slug'] ?? null) && strlen($row['slug']) <= 90
            && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $row['slug'])
            && is_string($row['title'] ?? null) && trim($row['title']) !== '' && mb_strlen($row['title']) <= 160
            && is_int($row['revision'] ?? null) && $row['revision'] > 0
            && (!array_key_exists('audience', $row) || $row['audience'] === 'public')
            && (!array_key_exists('approved', $row) || $row['approved'] === true)
            && empty($row['withdrawn']) && empty($row['expired'])
            && (!array_key_exists('state', $row) || in_array($row['state'], ['approved', 'published'], true));
    }

    /**
     * Normalize local search terms. Generic site and course words alone are not a help match.
     *
     * @param string $text Question or title.
     * @return string[]
     */
    private static function words(string $text): array {
        $text = mb_strtolower($text);
        $text = preg_replace('/\b(?:sign|log)[ -]?in\b/u', 'login', $text);
        $text = preg_replace('/\b(?:two[ -]step|multi[ -]factor|2fa)\b/u', 'mfa', $text);
        $text = preg_replace('/\b(?:set[ -]?up|enable)\b/u', 'setup', $text);
        $text = preg_replace('/\b(?:delete|deleting)\b/u', 'deletion', $text);
        $text = preg_replace('/\bdownloading\b/u', 'download', $text);
        $text = preg_replace('/\bverification\b/u', 'verify', $text);
        $text = preg_replace('/\benrolment\b/u', 'enrollment', $text);
        $text = preg_replace('/\b(account|certificate|transcript|grade|exam|password|passkey|notification)s\b/u', '$1', $text);
        preg_match_all('/[\p{L}\p{M}\p{N}]{3,}/u', $text, $matches);
        $ignore = ['about', 'all', 'and', 'are', 'can', 'course', 'courses', 'degree', 'for', 'from', 'get',
            'have', 'help', 'how', 'learn', 'moodle', 'mysaylor', 'need', 'please', 'saylor', 'student', 'the',
            'this', 'university', 'use', 'what', 'when', 'where', 'which', 'why', 'will', 'with', 'you', 'your',
            'como', 'cómo', 'para', 'por', 'con', 'los', 'las', 'une', 'les', 'pour', 'comment', 'des', 'que',
        ];
        return array_slice(array_unique(array_diff($matches[0], $ignore)), 0, 64);
    }

    /**
     * Keep the requested topic and action together. Avoid guessing from one generic
     * word or using a specialist article for a different type of record.
     *
     * @param array $words Distinct question terms.
     * @param array $rows Cached public metadata.
     * @return array|null Best matching row.
     */
    private static function best_match(array $words, array $rows): ?array {
        $best = null;
        $score = 0;
        $required = array_intersect($words, [
            'transcript', 'certificate', 'ace', 'grade', 'enrollment', 'graduation', 'transfer', 'credit',
            'audit', 'name', 'mfa', 'password', 'verify', 'download', 'deletion',
        ]);
        foreach ($rows as $row) {
            $title = self::words($row['title']);
            $slug = self::words($row['slug']);
            $terms = array_unique(array_merge($title, $slug));
            if (array_diff($required, $terms)
                    || array_diff(array_intersect($terms, ['ace', 'certificate', 'mfa', 'alert']), $words)) {
                continue;
            }
            $shared = array_intersect($words, $terms);
            if (!array_diff($shared, ['check', 'find', 'request', 'send', 'start', 'setup', 'new', 'change'])) {
                continue;
            }
            $hits = 3 * count(array_intersect($words, $title)) + count(array_intersect($words, $slug));
            if ($hits > $score) {
                $score = $hits;
                $best = $row;
            } else if ($hits === $score) {
                // Catalog order is not evidence that one of two equal matches is the right answer.
                $best = null;
            }
        }
        return $best;
    }

    /**
     * Extract visible text only, without rich link targets, markup, unknown nodes or model metadata.
     *
     * @param array $node Public editor document or a child node.
     * @return string
     */
    private static function plain_text(array $node): string {
        $type = $node['type'] ?? null;
        if ($type === 'text' && is_string($node['text'] ?? null)) {
            return $node['text'];
        }
        if ($type === 'hardBreak') {
            return ' ';
        }
        $blocks = ['doc', 'heading', 'paragraph', 'bulletList', 'orderedList', 'listItem'];
        if (!in_array($type, $blocks, true) || !is_array($node['content'] ?? null)) {
            return '';
        }
        $parts = array_map([self::class, 'plain_text'], $node['content']);
        return implode(in_array($type, ['paragraph', 'heading'], true) ? '' : ' ', $parts);
    }

    /**
     * Strip control tokens and link text. Only a URL constructed from the verified slug is citable.
     *
     * @param string $text Untrusted text.
     * @return string
     */
    private static function clean(string $text): string {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[\p{Cf}\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u', '', $text);
        $text = protocol_markers::strip($text);
        $text = security::sanitize_rag_chunk($text)['text'];
        $text = preg_replace('~(?:[a-z][a-z0-9+.-]*://|//|mailto:|data:|javascript:)\S+~iu', ' ', $text);
        $text = preg_replace('~\b(?:[\pL\pN_-]+\.)+[\pL]{2,}\b\S*~u', ' ', $text);
        $text = preg_replace('/[\[\]<>]/u', ' ', strip_tags($text));
        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}
