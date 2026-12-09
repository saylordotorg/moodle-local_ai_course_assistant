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

/**
 * Splits extracted module text into overlapping chunks for embedding.
 *
 * Strategy:
 *  1. Split on paragraph boundaries (\n\n).
 *  2. Merge paragraphs until target word count is reached.
 *  3. Prefix each chunk with "[{section}] {title}: " for retrieval context.
 *  4. Overlap: last N words of previous chunk prepended to next chunk.
 *
 * @package    local_ai_course_assistant
 * @copyright  2025 AI Course Assistant
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class content_chunker {
    /**
     * Chunk a block of text into overlapping segments ready for embedding.
     *
     * @param string $text    The plain-text content to chunk.
     * @param string $title   Module title — prepended to each chunk.
     * @param string $section Section name — prepended to each chunk.
     * @param int    $wordsize Target words per chunk (default 400).
     * @param int    $overlap  Words from previous chunk to prepend (default 50).
     * @return array Array of ['content' => string, 'contenthash' => string]
     */
    public static function chunk(
        string $text,
        string $title,
        string $section,
        int $wordsize = 400,
        int $overlap = 50
    ): array {
        $labelled = [];
        foreach (self::paragraphs($text) as $para) {
            $labelled[] = [$para, $section];
        }
        return self::assemble($labelled, $title, $wordsize, $overlap);
    }

    /**
     * Chunk a document made of headed parts, labelling each chunk with the
     * heading of the part its own text starts in.
     *
     * The course-level document (course summary plus every section summary) is
     * one document, so with chunk() every one of its chunks carried only the
     * course name. A chunk that began part-way through a section lost that
     * section's name: on BUS 101 the credit exam's "3 attempts, 14 days" sat
     * in a chunk headed just "BUS 101: Introduction to Business", and models
     * attached it to the certificate exam. The text and the chunk boundaries
     * are exactly what chunk() produces for the same parts joined by blank
     * lines; only the "[heading] " prefix differs per chunk.
     *
     * @param array  $parts    List of ['heading' => string, 'text' => string], in order.
     * @param string $title    Document title — prepended to each chunk.
     * @param int    $wordsize Target words per chunk (default 400).
     * @param int    $overlap  Words from previous chunk to prepend (default 50).
     * @return array Array of ['content' => string, 'contenthash' => string]
     */
    public static function chunk_parts(
        array $parts,
        string $title,
        int $wordsize = 400,
        int $overlap = 50
    ): array {
        $labelled = [];
        foreach ($parts as $part) {
            $heading = trim(preg_replace('/\s+/', ' ', (string) ($part['heading'] ?? '')));
            foreach (self::paragraphs((string) ($part['text'] ?? '')) as $para) {
                $labelled[] = [$para, $heading];
            }
        }
        return self::assemble($labelled, $title, $wordsize, $overlap);
    }

    /**
     * Chunk one extracted module: headed parts when the extractor gave them
     * (the course-level document), otherwise its text under its section.
     *
     * @param array $mod      An entry from content_extractor::extract_course_modules().
     * @param int   $wordsize Target words per chunk.
     * @return array Array of ['content' => string, 'contenthash' => string]
     */
    public static function chunk_module(array $mod, int $wordsize = 400): array {
        if (!empty($mod['parts']) && is_array($mod['parts'])) {
            return self::chunk_parts($mod['parts'], (string) ($mod['title'] ?? ''), $wordsize);
        }
        return self::chunk(
            (string) ($mod['text'] ?? ''),
            (string) ($mod['title'] ?? ''),
            (string) ($mod['section'] ?? ''),
            $wordsize
        );
    }

    /**
     * The "[{section}] {title}: " context prefix for one chunk.
     *
     * @param string $section
     * @param string $title
     * @return string
     */
    private static function prefix(string $section, string $title): string {
        $prefix = '';
        if (!empty($section) && $section !== 'General') {
            $prefix = "[{$section}] ";
        }
        return $prefix . (!empty($title) ? "{$title}: " : '');
    }

    /**
     * Split text on paragraph breaks, dropping empty paragraphs.
     *
     * @param string $text
     * @return string[]
     */
    private static function paragraphs(string $text): array {
        return array_values(array_filter(
            preg_split('/\n{2,}/', $text),
            fn($p) => strlen(trim($p)) > 0
        ));
    }

    /**
     * Merge labelled paragraphs into overlapping, prefixed chunks.
     *
     * @param array  $labelled List of [paragraph, section label].
     * @param string $title
     * @param int    $wordsize
     * @param int    $overlap
     * @return array Array of ['content' => string, 'contenthash' => string]
     */
    private static function assemble(array $labelled, string $title, int $wordsize, int $overlap): array {
        if (empty($labelled)) {
            return [];
        }

        // Merge paragraphs into chunks of approximately $wordsize words. Each
        // chunk takes the label of the paragraph it starts with.
        $rawchunks  = [];
        $current    = '';
        $currentwc  = 0;
        $currentlabel = '';

        foreach ($labelled as [$para, $label]) {
            $para   = trim($para);
            $parawc = str_word_count($para);

            if ($currentwc > 0 && ($currentwc + $parawc) > $wordsize) {
                // Flush current accumulation as a chunk.
                $rawchunks[] = [$current, $currentlabel];
                $current     = $para;
                $currentwc   = $parawc;
                $currentlabel = $label;
            } else {
                if ($current === '') {
                    $currentlabel = $label;
                }
                $current   = $current === '' ? $para : $current . "\n\n" . $para;
                $currentwc += $parawc;
            }
        }

        if (!empty($current)) {
            $rawchunks[] = [$current, $currentlabel];
        }

        // Add overlapping tail words from previous chunk and prepend context prefix.
        $chunks       = [];
        $prevtailwords = [];

        foreach ($rawchunks as [$raw, $label]) {
            $prefix = self::prefix($label, $title);
            $words = preg_split('/\s+/', $raw, -1, PREG_SPLIT_NO_EMPTY);

            // Prepend overlap from previous chunk.
            if (!empty($prevtailwords)) {
                $content = $prefix . implode(' ', $prevtailwords) . ' ' . $raw;
            } else {
                $content = $prefix . $raw;
            }

            // Store last $overlap words as next chunk's tail.
            $prevtailwords = array_slice($words, -$overlap);

            $chunks[] = [
                'content'     => $content,
                'contenthash' => sha1($content),
            ];
        }

        return $chunks;
    }

    /**
     * Reconstruct a module's chunks into one passage: keep the shared
     * "[Section] Title:" prefix once, and remove the word overlap between
     * consecutive chunks. Pure (no DB/provider) so it is unit-testable.
     *
     * @param string[] $contents Ordered chunk `content` strings for one module.
     * @return string
     */
    public static function reconstruct(array $contents): string {
        $contents = array_values($contents);
        $n = count($contents);
        if ($n === 0) {
            return '';
        }
        if ($n === 1) {
            return $contents[0];
        }

        // Longest common prefix across all chunks, cut at the last ": " so we
        // only strip the "[Section] Title: " header, never shared body text.
        $prefix = $contents[0];
        foreach ($contents as $c) {
            $max = min(strlen($prefix), strlen($c));
            $i = 0;
            while ($i < $max && $prefix[$i] === $c[$i]) {
                $i++;
            }
            $prefix = substr($prefix, 0, $i);
            if ($prefix === '') {
                break;
            }
        }
        $cut = strrpos($prefix, ': ');
        $prefix = ($cut !== false) ? substr($prefix, 0, $cut + 2) : '';
        $plen = strlen($prefix);

        $result    = $contents[0];
        $prevwords = preg_split('/\s+/', trim(substr($contents[0], $plen)), -1, PREG_SPLIT_NO_EMPTY);

        for ($k = 1; $k < $n; $k++) {
            $body     = trim(substr($contents[$k], $plen));
            $curwords = preg_split('/\s+/', $body, -1, PREG_SPLIT_NO_EMPTY);
            if (empty($curwords)) {
                continue;
            }
            // Largest o such that the last o words of prev equal the first o of cur.
            $cap = min(count($prevwords), count($curwords), 100);
            $ov  = 0;
            for ($o = $cap; $o >= 1; $o--) {
                if (array_slice($prevwords, -$o) === array_slice($curwords, 0, $o)) {
                    $ov = $o;
                    break;
                }
            }
            $newwords = array_slice($curwords, $ov);
            if (!empty($newwords)) {
                $result .= ' ' . implode(' ', $newwords);
            }
            $prevwords = $curwords;
        }
        return $result;
    }
}
