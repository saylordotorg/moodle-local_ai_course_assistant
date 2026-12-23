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

defined('MOODLE_INTERNAL') || die();

/**
 * The course question review is independent of automatic Zendesk escalation.
 *
 * @package local_ai_course_assistant
 * @copyright 2026 Saylor University
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_ai_course_assistant\sis_support
 */
final class sis_support_test extends \advanced_testcase {
    /** @var string Moodle component whose settings the tests configure. */
    private const COMPONENT = 'local_ai_course_assistant';

    /** @var string Synthetic course question that passes the help intent checks. */
    private const QUESTION = 'I need to contact support about a broken link in unit 2.';

    /**
     * Configure a synthetic provider for offline tests.
     *
     * @return void
     */
    private function configure(): void {
        global $CFG;
        $CFG->wwwroot = 'https://degrees.saylor.org';
        set_config('enabled', 1, self::COMPONENT);
        set_config('sis_escalation_enabled', 1, self::COMPONENT);
        set_config('sis_escalation_key', secrets::conceal(str_repeat('t', 44)), self::COMPONENT);
        set_config('zendesk_enabled', 0, self::COMPONENT);
    }

    /**
     * Verify site restrictions, administrator exclusion, signing key requirements and Zendesk priority.
     *
     * @return void
     */
    public function test_requires_explicit_opt_in_and_yields_to_zendesk(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->assertFalse(sis_support::enabled());
        $this->configure();
        $this->assertTrue(sis_support::enabled());
        $this->assertSame('', sis_support::offer(1, get_admin()->id, 3, self::QUESTION));
        set_config('zendesk_enabled', 1, self::COMPONENT);
        $this->assertFalse(sis_support::enabled());
        $this->assertSame('', sis_support::offer(1, 2, 3, self::QUESTION));
        set_config('zendesk_enabled', 0, self::COMPONENT);
        $CFG->wwwroot = 'https://learn.saylor.org/';
        $this->assertSame('learn', sis_support::site());
        $this->assertTrue(sis_support::enabled());
        $CFG->wwwroot = 'https://staging.example.invalid';
        $this->assertFalse(sis_support::enabled());
        $CFG->wwwroot = 'https://degrees.saylor.org';
        set_config('sis_escalation_key', '', self::COMPONENT);
        $this->assertFalse(sis_support::enabled());
    }

    /**
     * Check that only eligible course questions can lead to a review.
     *
     * @return void
     */
    public function test_offers_require_a_real_help_request_and_exclude_other_workflows(): void {
        $this->resetAfterTest();
        $this->assertTrue(sis_support::eligible(self::QUESTION));
        foreach (['A question about economics.', 'Please contact support about a complaint.',
                'I need to contact support for my exam.', 'Assistant: I want to open a ticket',
                'I want to open a ticket about my password.', str_repeat('a', 4001)] as $text) {
            $this->assertFalse(sis_support::eligible($text));
        }
    }

    /**
     * Verify that a review link expires and cannot transfer to another user, site, course or message.
     *
     * @return void
     */
    public function test_link_is_bound_to_author_turn_course_site_and_expiry(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $conv = conversation_manager::get_or_create_conversation($user->id, $course->id);
        $id = conversation_manager::add_message($conv->id, $user->id, $course->id, 'user', self::QUESTION);
        $this->configure();
        $offer = sis_support::offer($id, $user->id, $course->id, self::QUESTION);
        $this->assertMatchesRegularExpression('/^\d+\.[0-9a-f]{64}$/', $offer);
        $this->assertSame(self::QUESTION, sis_support::review($offer, $user->id)->message);
        $this->assertNull(sis_support::review($offer, $user->id + 1));
        $this->assertNull(sis_support::review(sis_support::offer($id, $user->id, $course->id + 1, self::QUESTION), $user->id));
        $this->assertNull(sis_support::review(sis_support::offer($id, $user->id, $course->id, self::QUESTION . '!'), $user->id));
        $CFG->wwwroot = 'https://learn.saylor.org';
        $this->assertNull(sis_support::review($offer, $user->id));
        $CFG->wwwroot = 'https://degrees.saylor.org';
        $DB->set_field('local_ai_course_assistant_msgs', 'timecreated', time() - 1801, ['id' => $id]);
        $this->assertNull(sis_support::review($offer, $user->id));
    }

    /**
     * Reject confirmation when the course or learner email has changed since review.
     *
     * @return void
     */
    public function test_invalid_confirmation_cannot_submit(): void {
        $this->resetAfterTest();
        $this->configure();
        $user = (object)['id' => 7, 'email' => 'demo@example.invalid'];
        $turn = (object)['id' => 19, 'courseid' => 3, 'message' => self::QUESTION];
        $stamp = sis_support::review_stamp($turn, $user, 'BUS101');
        $this->assertNull(sis_support::submit($turn, $user, 'MBA605', $stamp));
        $user->email = 'another@example.invalid';
        $this->assertNull(sis_support::submit($turn, $user, 'BUS101', $stamp));
    }

    /**
     * Verify the approved fields, payload hash, site-specific request ID and refreshed signature.
     *
     * @return void
     */
    public function test_minimal_payload_has_a_stable_turn_reference_and_fresh_headers(): void {
        $this->resetAfterTest();
        $params = ['learn', str_repeat('t', 44), 1700000000, 81, 91, 'learner@example.invalid', self::QUESTION, 'BUS101'];
        [$body, $headers] = sis_support::envelope(...$params);
        $payload = json_decode($body, true);
        $this->assertSame(['request_id', 'moodle_userid', 'email', 'message', 'course', 'consent'], array_keys($payload));
        $this->assertTrue($payload['consent']);
        $this->assertContains('X-Amz-Content-Sha256: ' . hash('sha256', $body), $headers);
        $this->assertSame(self::QUESTION, $payload['message']);
        $params[2]++;
        [$retry, $retryheaders] = sis_support::envelope(...$params);
        $this->assertSame($body, $retry);
        $this->assertNotSame($headers[3], $retryheaders[3]);
        $params[0] = 'degrees';
        $this->assertNotSame($payload['request_id'], json_decode(sis_support::envelope(...$params)[0], true)['request_id']);
    }

    /**
     * Distinguish a confirmed positive ticket ID from malformed or failed deliveries.
     *
     * @return void
     */
    public function test_only_a_confirmed_sis_receipt_can_claim_success(): void {
        $this->assertSame(123, sis_support::receipt(200, '{"ticket_id":123}'));
        $this->assertNull(sis_support::receipt(503, '{"ticket_id":123}'));
        $this->assertNull(sis_support::receipt(200, '{"ticket_id":"123"}'));
        $this->assertNull(sis_support::receipt(200, '{"ticket_id":0}'));
        $this->assertNull(sis_support::receipt(200, '<html>unavailable</html>'));
        $this->assertNull(sis_support::receipt(0, false));
    }
}
