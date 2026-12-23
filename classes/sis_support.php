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
 * A reviewed, single-question handoff. The chat never sends a request itself.
 *
 * @package local_ai_course_assistant
 * @copyright 2026 Saylor University
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sis_support {
    /** @var string Fixed endpoint for learner-approved requests. */
    private const URL = 'https://api.my.saylor.org/support/sola/escalate';

    /** @var string Moodle component that owns the integration settings. */
    private const PLUGIN = 'local_ai_course_assistant';

    /**
     * Identify the Moodle site from its configured HTTPS root.
     *
     * @return string The site name, or an empty string for staging and other unrecognized hosts.
     */
    public static function site(): string {
        global $CFG;
        return match (rtrim($CFG->wwwroot, '/')) {
            'https://degrees.saylor.org' => 'degrees',
            'https://learn.saylor.org' => 'learn',
            default => '',
        };
    }

    /**
     * Check the site's opt-in and signing key while giving the Zendesk switch priority.
     *
     * @return bool Whether SOLA may offer a mySaylor review on this site.
     */
    public static function enabled(): bool {
        return (bool)get_config(self::PLUGIN, 'sis_escalation_enabled')
            && !(bool)get_config(self::PLUGIN, 'zendesk_enabled')
            && (bool)get_config(self::PLUGIN, 'enabled')
            && self::site() !== ''
            && strlen(trim(secrets::get('sis_escalation_key'))) >= 32;
    }

    /**
     * Screen the learner's own question for help intent, length and restricted topics.
     *
     * @param string $message Text from one learner turn.
     * @return bool Whether the question passes the local Course Support checks.
     */
    public static function eligible(string $message): bool {
        $length = mb_strlen(trim($message));
        return $length >= 15 && $length <= 4000
            && !preg_match('/\b(?:exams?|examinations?|quizzes|quiz|proctor\w*|smarterproctoring|accommodations?'
                . '|disabilit(?:y|ies)|appeals?|complaints?|grievances?|disciplinary|harassment|suspicious|passwords?'
                . '|hacked|transcripts?|withdraw(?:al)?|leave of absence)\b/iu', $message)
            && !preg_match('/(?:^|\n)\s*(?:\[?(?:student|ai tutor|assistant|user|sola|system)\]?\s*:|--- conversation summary ---)/iu',
                $message)
            && zendesk_client::learner_requested_help($message);
    }

    /**
     * Bind a review link to one learner turn without including the question in the URL.
     *
     * @param int $id Stored message ID.
     * @param int $userid Moodle user ID of the author.
     * @param int $courseid Course where the question was asked.
     * @param string $message Original learner text.
     * @return string Signed review reference, or an empty string when no offer is available.
     */
    public static function offer(int $id, int $userid, int $courseid, string $message): string {
        if ($id < 1 || $userid < 1 || $courseid < 1 || !self::enabled() || is_siteadmin($userid) || !self::eligible($message)) {
            return '';
        }
        $text = implode("\n", ['offer-v1', self::site(), $id, $userid, $courseid, $message]);
        return $id . '.' . hash_hmac('sha256', $text, secrets::get('sis_escalation_key'));
    }

    /**
     * Reload the learner's message and verify its signature and age.
     *
     * @param string $offer Signed reference from the review link.
     * @param int $userid Moodle user ID of the signed-in learner.
     * @return \stdClass|null Original message record if the link is valid, otherwise null.
     */
    public static function review(string $offer, int $userid): ?\stdClass {
        global $DB;
        if (!self::enabled() || !preg_match('/^([1-9]\d{0,17})\.[a-f0-9]{64}$/D', $offer, $match)) {
            return null;
        }
        $turn = $DB->get_record('local_ai_course_assistant_msgs', [
            'id' => (int)$match[1], 'role' => 'user', 'userid' => $userid,
        ], 'id,courseid,message,timecreated');
        if (!$turn || $turn->timecreated < time() - 1800 ||
                !hash_equals(self::offer((int)$turn->id, $userid, (int)$turn->courseid, $turn->message), $offer)) {
            return null;
        }
        return $turn;
    }

    /**
     * Bind confirmation to the message and account details displayed at review time.
     *
     * @param \stdClass $turn Reviewed learner message.
     * @param \stdClass $user Moodle account of the learner.
     * @param string $course Course label shown on the form, or an empty string.
     * @return string Signature for the confirmation form.
     */
    public static function review_stamp(\stdClass $turn, \stdClass $user, string $course): string {
        return hash_hmac('sha256', implode("\n", ['confirmed-v1', self::site(), $user->id, $user->email, $turn->id,
            $turn->courseid, $course, $turn->message]), secrets::get('sis_escalation_key'));
    }

    /**
     * Sign the exact request body and preserve the turn reference across retries.
     *
     * @param string $site Recognized Moodle site name.
     * @param string $key Signing key for this site.
     * @param int $time Request time in Unix seconds.
     * @param int $userid Moodle user ID of the learner.
     * @param int $messageid Stored learner message ID.
     * @param string $email Learner email address shown during review.
     * @param string $question Learner-approved text.
     * @param string $course Reviewed course label, or an empty string.
     * @return array JSON request body followed by the list of HTTP headers.
     * @throws \JsonException If the request cannot be encoded.
     */
    public static function envelope(string $site, string $key, int $time, int $userid, int $messageid, string $email,
            string $question, string $course): array {
        $body = json_encode([
            'request_id' => hash('sha256', "sola-v1\n{$site}\n{$userid}\n{$messageid}"),
            'moodle_userid' => $userid,
            'email' => $email,
            'message' => $question,
            'course' => $course,
            'consent' => true,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        return [$body, [
            'Content-Type: application/json',
            'X-Sola-Site: ' . $site,
            'X-Sola-Timestamp: ' . $time,
            'X-Sola-Signature: ' . hash_hmac('sha256', $site . "\n" . $time . "\n" . $body, $key),
            // CloudFront validates the exact POST payload before it forwards the request.
            'X-Amz-Content-Sha256: ' . hash('sha256', $body),
        ]];
    }

    /**
     * Extract a ticket ID only from a confirmed SIS response.
     *
     * @param int $status HTTP status code.
     * @param mixed $response Raw transport result.
     * @return int|null Confirmed ticket ID, or null when the outcome is uncertain.
     */
    public static function receipt(int $status, $response): ?int {
        if ($status !== 200 || !is_string($response) || strlen($response) > 1024) {
            return null;
        }
        $data = json_decode($response, true);
        $id = $data['ticket_id'] ?? null;
        return is_int($id) && $id > 0 ? $id : null;
    }

    /**
     * Send the reviewed question after the page checks login, course access, sesskey and consent.
     *
     * @param \stdClass $turn Verified learner message.
     * @param \stdClass $user Signed-in Moodle account.
     * @param string $course Current course label, or an empty string.
     * @param string $stamp Signature submitted with the confirmation form.
     * @return int|null Confirmed ticket ID, or null if submission could not be confirmed.
     */
    public static function submit(\stdClass $turn, \stdClass $user, string $course, string $stamp): ?int {
        global $CFG;
        if (!self::enabled() || is_siteadmin($user->id) || !self::eligible($turn->message) ||
                !hash_equals(self::review_stamp($turn, $user, $course), $stamp)) {
            return null;
        }
        $status = 0;
        $id = null;
        try {
            require_once($CFG->libdir . '/filelib.php');
            if (!security::is_safe_provider_url(self::URL)) {
                return null;
            }
            [$body, $headers] = self::envelope(self::site(), secrets::get('sis_escalation_key'), time(),
                (int)$user->id, (int)$turn->id, $user->email, $turn->message, $course);
            $client = new \curl();
            $client->setHeader($headers);
            $client->setopt([
                'CURLOPT_FOLLOWLOCATION' => false,
                'CURLOPT_MAXREDIRS' => 0,
                'CURLOPT_CONNECTTIMEOUT' => 3,
                'CURLOPT_TIMEOUT' => 10,
                'CURLOPT_RETURNTRANSFER' => true,
            ]);
            $response = $client->post(self::URL, $body, security::resolve_pin_options(self::URL));
            $status = (int)($client->get_info()['http_code'] ?? 0);
            $id = self::receipt($status, $response);
        } catch (\Throwable $e) {
            // Neither exception text nor server responses belong in learner-facing output or logs.
        }
        audit_logger::log($id ? 'sis_ticket_created' : 'sis_ticket_unconfirmed', (int)$user->id,
            (int)$turn->courseid, ['http_status' => $status, 'site' => self::site()]);
        return $id;
    }
}
