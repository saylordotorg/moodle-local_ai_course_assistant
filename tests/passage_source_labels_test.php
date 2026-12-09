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
 * Retrieved passages say which activity or section they come from.
 *
 * Found on dev 2026-12-08 with BUS 101: asked "How many times can I retake the
 * exam, and how long do I have to wait?", retrieval returned the Certificate
 * Final Exam (unlimited attempts, 7 days apart), the Saylor Direct Credit Final
 * Exam (3 attempts, 14 days) and a course-level chunk holding the credit exam's
 * details. That chunk began part-way through the "Saylor Direct Credit"
 * section summary, so its only header was the course name, and the prompt
 * labelled passages with a cmid number alone. gemini-2.5-flash and
 * gemini-3.5-flash-lite each gave the credit rule as the certificate exam's on
 * 2 of 3 runs.
 *
 * @package    local_ai_course_assistant
 * @copyright  2026 Saylor
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_course_assistant\content_chunker::chunk_parts
 * @covers     \local_ai_course_assistant\content_chunker::chunk_module
 * @covers     \local_ai_course_assistant\content_extractor::extract_course_level
 * @covers     \local_ai_course_assistant\context_builder::passage_source
 * @covers     \local_ai_course_assistant\context_builder::build_system_prompt
 */
final class passage_source_labels_test extends \advanced_testcase {

    /**
     * A paragraph of $n distinct words.
     *
     * @param string $stem
     * @param int $n
     * @return string
     */
    private static function words(string $stem, int $n): string {
        $out = [];
        for ($i = 0; $i < $n; $i++) {
            $out[] = $stem . $i;
        }
        return implode(' ', $out);
    }

    /**
     * Two headed parts where the second part's details start a new chunk.
     *
     * @return array
     */
    private static function exam_parts(): array {
        return [
            ['heading' => 'Certificate Final Exam',
                'text' => "Certificate Final Exam\nTake it as many times as you want, 7 days apart. "
                    . self::words('cert', 30)],
            ['heading' => 'Saylor Direct Credit',
                'text' => "Saylor Direct Credit\nThis exam is proctored. " . self::words('intro', 30)
                    . "\n\nEXAM DETAILS: You have up to three attempts. You must wait 14 DAYS between attempts. "
                    . self::words('detail', 30)],
        ];
    }

    /**
     * A chunk that starts inside a section is labelled with that section, not just the course.
     */
    public function test_a_chunk_starting_mid_section_carries_that_sections_name(): void {
        $chunks = content_chunker::chunk_parts(self::exam_parts(), 'BUS 101: Introduction to Business', 50, 5);

        $this->assertCount(3, $chunks);
        $this->assertStringStartsWith('[Certificate Final Exam] BUS 101: Introduction to Business: ', $chunks[0]['content']);
        $this->assertStringStartsWith('[Saylor Direct Credit] BUS 101: Introduction to Business: ', $chunks[1]['content']);
        // The failing chunk: only the exam details, no heading line in its own text.
        $this->assertStringContainsString('three attempts', $chunks[2]['content']);
        $this->assertStringNotContainsString("Saylor Direct Credit\n", $chunks[2]['content']);
        $this->assertStringStartsWith('[Saylor Direct Credit] BUS 101: Introduction to Business: ', $chunks[2]['content'],
            'the credit exam details lost their section name again');
        foreach ($chunks as $c) {
            $this->assertSame(sha1($c['content']), $c['contenthash']);
        }
    }

    /**
     * Headed parts change only the prefix: same boundaries and body text as chunk() on the joined text.
     */
    public function test_parts_keep_the_boundaries_and_text_of_the_joined_document(): void {
        $parts = self::exam_parts();
        $title = 'BUS 101: Introduction to Business';
        $joined = implode("\n\n", array_column($parts, 'text'));

        $plain = content_chunker::chunk($joined, $title, '', 50, 5);
        $headed = content_chunker::chunk_parts($parts, $title, 50, 5);

        $this->assertCount(count($plain), $headed);
        foreach ($plain as $i => $c) {
            $body = substr($c['content'], strlen($title . ': '));
            $this->assertStringEndsWith($body, $headed[$i]['content']);
        }
    }

    /**
     * The General section keeps the old rule (no tag), and chunk_module() picks the right path.
     */
    public function test_chunk_module_uses_parts_only_when_present(): void {
        $text = self::words('page', 20);
        $this->assertSame(
            content_chunker::chunk($text, 'Lesson 1', 'Unit 1', 400),
            content_chunker::chunk_module(['text' => $text, 'title' => 'Lesson 1', 'section' => 'Unit 1'], 400)
        );

        $general = content_chunker::chunk_module([
            'text' => 'ignored', 'title' => 'Course', 'section' => '',
            'parts' => [['heading' => 'General', 'text' => "General\n" . $text]],
        ], 400);
        $this->assertStringStartsWith('Course: General', $general[0]['content']);
    }

    /**
     * The extractor hands each section's name to the chunker with its text.
     */
    public function test_course_level_document_carries_its_section_headings(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course([
            'fullname' => 'BUS 101: Introduction to Business',
            'summary' => 'An introduction to business, long enough to be indexable on its own merits.',
            'numsections' => 2,
        ]);
        $DB->set_field('course_sections', 'name', 'Saylor Direct Credit', ['course' => $course->id, 'section' => 2]);
        $DB->set_field('course_sections', 'summary', 'You have up to three attempts, 14 days apart.',
            ['course' => $course->id, 'section' => 2]);
        rebuild_course_cache($course->id, true);

        $doc = content_extractor::extract_course_level((int) $course->id);

        $this->assertSame(['Course overview', 'Saylor Direct Credit'], array_column($doc['parts'], 'heading'));
        $this->assertSame(implode("\n\n", array_column($doc['parts'], 'text')), $doc['text'],
            'parts must add up to the text that was indexed before');
        $chunks = content_chunker::chunk_module($doc, 400);
        $this->assertStringStartsWith('[Course overview] BUS 101: Introduction to Business: ', $chunks[0]['content']);
    }

    /**
     * Every passage in the prompt names its source, and the prompt says to keep items apart.
     */
    public function test_prompt_names_each_passages_source_and_keeps_items_apart(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['fullname' => 'BUS 101: Introduction to Business']);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $quiz = $this->getDataGenerator()->create_module('quiz', [
            'course' => $course->id, 'name' => 'BUS101: Certificate Final Exam',
        ]);

        $chunks = [
            ['content' => 'You can retake it as many times as you need, 7 days apart.', 'cmid' => (int) $quiz->cmid,
                'modtype' => 'quiz', 'chunkindex' => 0, 'courseid' => (int) $course->id, 'score' => 0.9],
            ['content' => '[Saylor Direct Credit] BUS 101: Introduction to Business: up to three attempts, 14 DAYS.',
                'cmid' => null, 'modtype' => 'course', 'chunkindex' => 13, 'courseid' => (int) $course->id, 'score' => 0.8],
        ];
        $prompt = context_builder::build_system_prompt((int) $course->id, (int) $student->id, '', $chunks);

        $this->assertStringContainsString("[c:0] (cmid: {$quiz->cmid})", $prompt);
        $this->assertMatchesRegularExpression(
            '/\[c:0\] \(cmid: ' . $quiz->cmid . '\)\n\[\[UNTRUSTED[^\n]*\]\]\nSource: activity "BUS101: Certificate Final Exam"/',
            $prompt,
            'the activity name must lead the passage, inside its fence'
        );
        $this->assertMatchesRegularExpression('/\[c:1\]\n\[\[UNTRUSTED[^\n]*\]\]\nSource: course page/', $prompt);
        $this->assertStringContainsString(context_builder::PASSAGE_SOURCES_RULE, $prompt);
        $this->assertStringContainsString('never carry one item\'s rule over to another', $prompt);
    }

    /**
     * A source line is plain text on one line, and nothing is invented for an unknown cmid.
     */
    public function test_passage_source_is_one_line_and_empty_when_unknown(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', [
            'course' => $course->id, 'name' => "Unit 1\n<b>Reading</b>",
        ]);

        $label = context_builder::passage_source(['cmid' => (int) $page->cmid, 'courseid' => (int) $course->id], (int) $course->id);
        $this->assertStringStartsWith('activity "Unit 1 Reading"', $label);
        $this->assertStringNotContainsString("\n", $label);

        $this->assertSame('', context_builder::passage_source(['cmid' => 999999], (int) $course->id));
        $this->assertSame('', context_builder::passage_source(['cmid' => null, 'modtype' => 'faq'], (int) $course->id));
    }
}
