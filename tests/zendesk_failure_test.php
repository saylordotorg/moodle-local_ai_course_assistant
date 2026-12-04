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
 * A lost Zendesk ticket must leave a record and tell the learner (8.4.2).
 *
 * Until 8.4.2 a failed ticket call wrote to debugging(DEBUG_DEVELOPER), which
 * production never prints. The learner saw nothing, no administrator saw
 * anything, and a revoked token looked the same as "nobody asked". Learn went
 * from 19 tickets in ten weeks to none in the following twelve and SOLA could
 * not say whether the desk was reachable.
 *
 * @package    local_ai_course_assistant
 * @copyright  2026 Saylor
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_course_assistant\zendesk_client
 */
final class zendesk_failure_test extends \advanced_testcase {

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
        set_config('zendesk_enabled', 1, 'local_ai_course_assistant');
        set_config('zendesk_subdomain', 'example', 'local_ai_course_assistant');
        set_config('zendesk_email', 'desk@example.test/token', 'local_ai_course_assistant');
        set_config('zendesk_token', 'dummy-test-token-not-real', 'local_ai_course_assistant');
    }

    /**
     * The audit rows a failed ticket left, newest last.
     *
     * @return array
     */
    private function failures(): array {
        global $DB;
        return array_values($DB->get_records(
            'local_ai_course_assistant_audit',
            ['action' => zendesk_client::FAILED_ACTION],
            'id ASC'
        ));
    }

    public function test_a_missing_course_leaves_a_record_instead_of_throwing(): void {
        // Courseid 0: a chat outside any course. MUST_EXIST used to throw after the
        // learner had been answered, and nothing recorded the lost ticket.
        $user = $this->getDataGenerator()->create_user();
        $this->assertNull(zendesk_client::create_ticket((int) $user->id, 0, 'My page is frozen', 'summary'));
        $rows = $this->failures();
        $this->assertCount(1, $rows);
        $this->assertSame((int) $user->id, (int) $rows[0]->userid);
        $this->assertSame('record_missing', json_decode($rows[0]->details, true)['reason']);
    }

    public function test_a_rejected_url_leaves_a_record(): void {
        // A private address in the subdomain fails the SSRF check before any request is made.
        set_config('zendesk_subdomain', '127.0.0.1#', 'local_ai_course_assistant');
        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $this->assertNull(zendesk_client::create_ticket((int) $user->id, (int) $course->id, 'q', 's'));
        $rows = $this->failures();
        $this->assertCount(1, $rows);
        $this->assertSame('url_rejected', json_decode($rows[0]->details, true)['reason']);
        $this->assertDebuggingCalled();
    }

    public function test_the_record_holds_no_token_email_or_transcript(): void {
        set_config('zendesk_subdomain', '127.0.0.1#', 'local_ai_course_assistant');
        $user = $this->getDataGenerator()->create_user(['email' => 'learner.secret@example.test']);
        $course = $this->getDataGenerator()->create_course();
        zendesk_client::create_ticket(
            (int) $user->id,
            (int) $course->id,
            'a question with a private detail 7391',
            "[Student]: a question with a private detail 7391"
        );
        $this->assertDebuggingCalled();
        $stored = json_encode($this->failures());
        $this->assertStringNotContainsString('dummy-test-token-not-real', $stored);
        $this->assertStringNotContainsString('learner.secret@example.test', $stored);
        $this->assertStringNotContainsString('7391', $stored);
        $this->assertStringNotContainsString('desk@example.test', $stored);
    }

    public function test_failure_reason_names_the_cause_an_admin_can_act_on(): void {
        $this->assertSame('no_response', zendesk_client::failure_reason(0));
        $this->assertSame('unauthorized', zendesk_client::failure_reason(401));
        $this->assertSame('forbidden', zendesk_client::failure_reason(403));
        $this->assertSame('rejected_ticket', zendesk_client::failure_reason(422));
        $this->assertSame('rate_limited', zendesk_client::failure_reason(429));
        $this->assertSame('zendesk_server_error', zendesk_client::failure_reason(503));
        $this->assertSame('http_418', zendesk_client::failure_reason(418));
    }

    public function test_only_a_short_plain_error_code_is_kept_from_a_zendesk_body(): void {
        $this->assertSame('RecordInvalid', zendesk_client::zendesk_error_code('{"error":"RecordInvalid","description":"x"}'));
        $this->assertSame(
            'Couldn\'t authenticate you',
            zendesk_client::zendesk_error_code('{"error":"Couldn\'t authenticate you"}')
        );
        // A body that quotes the learner's address back must not reach the audit log.
        $this->assertSame('', zendesk_client::zendesk_error_code('{"error":"bad email ana@example.com"}'));
        $this->assertSame('', zendesk_client::zendesk_error_code('{"error":{"nested":"x"}}'));
        $this->assertSame('', zendesk_client::zendesk_error_code('not json'));
        $this->assertSame('', zendesk_client::zendesk_error_code('{"error":"' . str_repeat('a', 61) . '"}'));
    }

    public function test_the_learner_is_told_when_no_ticket_was_made(): void {
        // sse.php cannot be run here, so pin its wiring: a null ticket reference has a branch
        // that sends and stores a message instead of falling silent.
        $sse = file_get_contents(__DIR__ . '/../sse.php');
        $this->assertStringContainsString("get_string('chat:escalation_failed'", $sse);
        $this->assertStringContainsString("get_string('chat:escalation_failed_noemail'", $sse);
        $this->assertMatchesRegularExpression(
            '/if \(\$ticketref\) \{.*?\} else \{.*?escalation_failed.*?add_message\(/s',
            $sse,
            'a failed ticket must send and store the fallback message'
        );
        // The support route is the site's own configured contact, not a Saylor value.
        $this->assertStringContainsString('branding::contact_email()', $sse);
        $this->assertStringNotContainsString('contact@saylor.org', $sse);
    }

    public function test_the_fallback_strings_exist_and_carry_the_address(): void {
        $this->assertStringContainsString(
            'help@example.test',
            get_string('chat:escalation_failed', 'local_ai_course_assistant', 'help@example.test')
        );
        $this->assertNotSame('', get_string('chat:escalation_failed_noemail', 'local_ai_course_assistant'));
    }

    public function test_the_learner_message_is_still_the_only_gate(): void {
        // 8.4.2 added failure phrases to the default patterns. They must still be tested on the
        // LEARNER's message, which retrieved course text cannot write, and never on model output.
        $sse = file_get_contents(__DIR__ . '/../sse.php');
        $this->assertStringContainsString(
            'zendesk_client::learner_requested_help((string) ($message ?? \'\'))',
            $sse
        );
        $this->assertStringNotContainsString('learner_requested_help($fullresponse', $sse);
        $this->assertStringNotContainsString('learner_requested_help($cleanresponse', $sse);
    }
}
