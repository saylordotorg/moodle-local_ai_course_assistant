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

use local_ai_course_assistant\external\send_message;
use local_ai_course_assistant\external\set_personalization_pause;
use local_ai_course_assistant\provider\stub_provider;

/**
 * Pausing saved personalization for one chat (8.5.0, issue #383).
 *
 * Saved personalization is exactly three sources: saved goals, the learning profile and the carryover memory notes.
 * While a chat is paused none of them reaches the prompt and nothing is written to the profile or the memory notes
 * from that chat. Counting, audit rows and storage carry on as for any other turn. An unpaused chat gets exactly the
 * prompt it always got.
 *
 * @package    local_ai_course_assistant
 * @copyright  2026 Saylor University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_course_assistant\personalization_pause
 * @covers     \local_ai_course_assistant\context_builder
 * @covers     \local_ai_course_assistant\struggle_classifier
 * @covers     \local_ai_course_assistant\student_profile_manager
 * @covers     \local_ai_course_assistant\external\set_personalization_pause
 */
final class personalization_pause_test extends \advanced_testcase {
    /** Heading of the goals section. */
    private const GOALS_HEADER = '## What this learner is working toward';

    /** Heading of the memory notes section. */
    private const MEMORY_HEADER = '## What you have learned about this learner over time';

    /** Heading of the profile section. */
    private const PROFILE_HEADER = '## Student Learning Profile';

    /**
     * Offline provider, no retrieval, and the three features on.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
        stub_provider::reset();
        set_config('provider', 'stub', 'local_ai_course_assistant');
        set_config('apikey', 'stub-key', 'local_ai_course_assistant');
        set_config('rag_enabled', 0, 'local_ai_course_assistant');
        set_config('history_mode', 'recency', 'local_ai_course_assistant');
        set_config('memory_feature_enabled', '1', 'local_ai_course_assistant');
        set_config('goals_feature_enabled', '1', 'local_ai_course_assistant');
        set_config('struggle_classifier_enabled', '1', 'local_ai_course_assistant');
        set_config('personalization_pause_enabled', '1', 'local_ai_course_assistant');
    }

    /**
     * A course and an enrolled student who has saved goals, memory notes and a profile.
     *
     * @return array{0: \stdClass, 1: \stdClass}
     */
    private function learner_with_saved_personalization(): array {
        global $DB;
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $user = $gen->create_user(['firstname' => 'Ada']);
        $gen->enrol_user($user->id, $course->id, 'student');
        learner_goals_manager::save($user->id, $course->id, 'GOALTEXT refresh statistics', 'Data analyst');
        learner_memory_manager::record_sticking_point($user->id, $course->id, 'MEMTEXT standard deviation');
        $DB->insert_record('local_ai_course_assistant_profiles', (object) [
            'userid' => $user->id,
            'courseid' => $course->id,
            'profile_summary' => '**Strengths:** PROFTEXT algebra',
            'timecreated' => 1000,
            'timemodified' => 1000,
        ]);
        return [$course, $user];
    }

    /**
     * Pause the learner's chat in the course, creating the chat row as the toggle does.
     *
     * @param int $userid
     * @param int $courseid
     * @param bool $paused
     * @return \stdClass the chat row
     */
    private function pause(int $userid, int $courseid, bool $paused = true): \stdClass {
        $conv = conversation_manager::get_or_create_conversation($userid, $courseid);
        personalization_pause::set_paused((int) $conv->id, $userid, $paused);
        return $conv;
    }

    /**
     * A paused chat's prompt carries none of the three saved sources; the same learner unpaused gets all three.
     *
     * @return void
     */
    public function test_a_paused_chat_gets_none_of_the_three_sources(): void {
        [$course, $user] = $this->learner_with_saved_personalization();

        $unpaused = context_builder::build_system_prompt((int) $course->id, (int) $user->id);
        foreach ([self::GOALS_HEADER, 'GOALTEXT', self::MEMORY_HEADER, 'MEMTEXT', self::PROFILE_HEADER, 'PROFTEXT'] as $s) {
            $this->assertStringContainsString($s, $unpaused, "Fixture problem: the unpaused prompt lacks '{$s}'.");
        }
        $this->assertSame(['goals', 'profile', 'memory'], context_builder::$lastpersonalizationused);

        $this->pause((int) $user->id, (int) $course->id);
        $this->assertTrue(personalization_pause::is_paused((int) $user->id, (int) $course->id));

        $paused = context_builder::build_system_prompt(
            (int) $course->id,
            (int) $user->id,
            '',
            [],
            0,
            '',
            '',
            '',
            '',
            true
        );
        foreach ([self::GOALS_HEADER, 'GOALTEXT', self::MEMORY_HEADER, 'MEMTEXT', self::PROFILE_HEADER, 'PROFTEXT'] as $s) {
            $this->assertStringNotContainsString($s, $paused, "A paused chat's prompt still carries '{$s}'.");
        }
        $this->assertSame([], context_builder::$lastpersonalizationused);
        // Everything else is still built: the first name, the conversation-memory rules, the safety block.
        $this->assertStringContainsString('Ada', $paused);
        $this->assertStringContainsString('## Conversation memory', $paused);
    }

    /**
     * The cached paused prompt is never served to an unpaused turn, and the other way round.
     *
     * @return void
     */
    public function test_paused_and_unpaused_prompts_never_share_a_cache_entry(): void {
        [$course, $user] = $this->learner_with_saved_personalization();
        $cid = (int) $course->id;
        $uid = (int) $user->id;

        context_builder::build_system_prompt($cid, $uid);
        $paused = context_builder::build_system_prompt($cid, $uid, '', [], 0, '', '', '', '', true);
        $this->assertStringNotContainsString('GOALTEXT', $paused, 'The cached unpaused prompt was served to a paused turn.');
        $again = context_builder::build_system_prompt($cid, $uid);
        $this->assertStringContainsString('GOALTEXT', $again, 'The cached paused prompt was served to an unpaused turn.');
        $this->assertSame(
            ['goals', 'profile', 'memory'],
            context_builder::$lastpersonalizationused,
            'A cache hit must still report what the cached prompt carried.'
        );
    }

    /**
     * Unpaused, the prompt is byte-identical to the prompt built without the new argument, cached or not.
     *
     * The comparison against the code before this change was made out of band (see the PR): the same fixture built on
     * 8.4.3 and on this branch, unpaused, produced identical bytes.
     *
     * @return void
     */
    public function test_an_unpaused_prompt_is_unchanged(): void {
        [$course, $user] = $this->learner_with_saved_personalization();
        $cid = (int) $course->id;
        $uid = (int) $user->id;

        \cache_helper::purge_by_definition('local_ai_course_assistant', 'systemprompt');
        $legacy = context_builder::build_system_prompt($cid, $uid, '', [], 0, '', '', '', '');
        \cache_helper::purge_by_definition('local_ai_course_assistant', 'systemprompt');
        $explicit = context_builder::build_system_prompt($cid, $uid, '', [], 0, '', '', '', '', false);
        $cached = context_builder::build_system_prompt($cid, $uid, '', [], 0, '', '', '', '', false);
        $this->assertSame($legacy, $explicit);
        $this->assertSame($legacy, $cached);

        // A stale paused flag on a site that has turned the control off changes nothing either.
        $this->pause($uid, $cid);
        set_config('personalization_pause_enabled', '0', 'local_ai_course_assistant');
        $this->assertFalse(personalization_pause::is_paused($uid, $cid));
    }

    /**
     * Nothing from a paused chat reaches the memory notes or the profile.
     *
     * @return void
     */
    public function test_a_paused_chat_writes_no_memory_note(): void {
        global $DB;
        [$course, $user] = $this->learner_with_saved_personalization();
        $cid = (int) $course->id;
        $uid = (int) $user->id;
        // A profile due for regeneration: one learner message since it was written, interval 1.
        set_config('profile_update_interval', '1', 'local_ai_course_assistant');
        $conv = conversation_manager::get_or_create_conversation($uid, $cid);
        conversation_manager::add_message((int) $conv->id, $uid, $cid, 'user', 'I am stuck on variance');
        $this->assertTrue(student_profile_manager::needs_update($uid, $cid), 'Fixture problem: no update was due.');

        $this->pause($uid, $cid);

        struggle_classifier::record_stage1($uid, $cid, 'sess-paused', 'Variance', 3);
        $this->assertSame(
            0,
            $DB->count_records(struggle_classifier::TABLE_SIGNAL, ['userid' => $uid]),
            'A paused chat recorded a struggle signal, the first step towards a memory note.'
        );

        $this->assertFalse(
            student_profile_manager::needs_update($uid, $cid),
            'A paused chat would regenerate the learning profile.'
        );
    }

    /**
     * Messages sent while paused do not count towards a profile update, even once the learner resumes.
     *
     * Skipping the regeneration while paused is not enough on its own: the paused messages stay in the chat, and the
     * first check after resuming would count them. They are marked when stored and left out of the count.
     *
     * @return void
     */
    public function test_messages_sent_while_paused_do_not_count_towards_a_profile_update(): void {
        global $DB;
        [$course, $user] = $this->learner_with_saved_personalization();
        $cid = (int) $course->id;
        $uid = (int) $user->id;
        set_config('profile_update_interval', '2', 'local_ai_course_assistant');
        $conv = conversation_manager::get_or_create_conversation($uid, $cid);
        // Two messages from before the profile was written (it is dated 1000), so the total passes the interval.
        foreach ([500, 501] as $t) {
            $id = conversation_manager::add_message((int) $conv->id, $uid, $cid, 'user', 'early');
            $DB->set_field('local_ai_course_assistant_msgs', 'timecreated', $t, ['id' => $id]);
        }
        $this->pause($uid, $cid);
        conversation_manager::add_message((int) $conv->id, $uid, $cid, 'user', 'PAUSEDSECRET one');
        conversation_manager::add_message((int) $conv->id, $uid, $cid, 'user', 'PAUSEDSECRET two');
        $this->assertSame(2, $DB->count_records(
            'local_ai_course_assistant_msgs',
            ['conversationid' => $conv->id, 'personalization_paused' => 1]
        ), 'Messages sent while paused are not marked.');

        $this->pause($uid, $cid, false);
        $this->assertFalse(
            student_profile_manager::needs_update($uid, $cid),
            'After resuming, messages sent while paused counted towards a profile update.'
        );
        conversation_manager::add_message((int) $conv->id, $uid, $cid, 'user', 'open one');
        conversation_manager::add_message((int) $conv->id, $uid, $cid, 'user', 'open two');
        $this->assertTrue(student_profile_manager::needs_update($uid, $cid));
    }

    /**
     * A profile generated after resuming is not built from messages sent while paused.
     *
     * @return void
     */
    public function test_messages_sent_while_paused_never_reach_the_profile(): void {
        global $DB;
        [$course, $user] = $this->learner_with_saved_personalization();
        $cid = (int) $course->id;
        $uid = (int) $user->id;
        $conv = $this->pause($uid, $cid);
        $times = [];
        $times[conversation_manager::add_message((int) $conv->id, $uid, $cid, 'user', 'PAUSEDSECRET one')] = 2000;
        $times[conversation_manager::add_message((int) $conv->id, $uid, $cid, 'user', 'PAUSEDSECRET two')] = 2001;
        $this->pause($uid, $cid, false);
        $times[conversation_manager::add_message((int) $conv->id, $uid, $cid, 'user', 'OPENTEXT one')] = 3000;
        $times[conversation_manager::add_message((int) $conv->id, $uid, $cid, 'user', 'OPENTEXT two')] = 3001;
        foreach ($times as $id => $t) {
            $DB->set_field('local_ai_course_assistant_msgs', 'timecreated', $t, ['id' => $id]);
        }

        student_profile_manager::generate_profile($uid, $cid);
        // The query in generate_profile() is keyed on the role column, a defect older than this test that keeps one row
        // per role (the oldest of the 40 it reads) and raises a developer debugging notice. Out of scope here; the
        // dates above make the oldest readable row a paused one unless the filter removes it.
        $this->resetDebugging();
        $sent = end(stub_provider::$calls)['messages'][0]['content'];
        $this->assertStringContainsString('OPENTEXT', $sent);
        $this->assertStringNotContainsString(
            'PAUSEDSECRET',
            $sent,
            'A message sent while paused was summarized into the learning profile.'
        );
    }

    /**
     * The scheduled review does not turn signals into a memory note while the learner's chat is paused.
     *
     * @return void
     */
    public function test_the_scheduled_review_writes_no_memory_note_while_paused(): void {
        global $DB;
        [$course, $user] = $this->learner_with_saved_personalization();
        $cid = (int) $course->id;
        $uid = (int) $user->id;
        for ($i = 0; $i < 3; $i++) {
            struggle_classifier::record_stage1($uid, $cid, 'sess-x', 'Variance', 3);
        }
        $this->pause($uid, $cid);

        $this->assertSame(0, struggle_classifier::process_pending());
        $topics = array_column(learner_memory_manager::get_notes($uid, $cid)['sticking'], 'topic');
        $this->assertNotContains('Variance', $topics, 'A memory note was written while the chat was paused.');
        $this->assertSame(
            0,
            $DB->count_records(struggle_classifier::TABLE_SIGNAL, ['stage2_label' => 'unprocessed']),
            'The session was left unprocessed, so it would be written as a note after resuming.'
        );
    }

    /**
     * Unpaused, the scheduled review still writes the note, so the guard is the pause and nothing else.
     *
     * @return void
     */
    public function test_the_scheduled_review_still_writes_when_not_paused(): void {
        [$course, $user] = $this->learner_with_saved_personalization();
        $cid = (int) $course->id;
        $uid = (int) $user->id;
        for ($i = 0; $i < 3; $i++) {
            struggle_classifier::record_stage1($uid, $cid, 'sess-y', 'Variance', 3);
        }
        $this->assertSame(1, struggle_classifier::process_pending());
        $topics = array_column(learner_memory_manager::get_notes($uid, $cid)['sticking'], 'topic');
        $this->assertContains('Variance', $topics);
    }

    /**
     * Resuming reads the saved information fresh: an edit and a deletion made while paused both show.
     *
     * The deletion is the case the old cache marker missed. It held only the newest of the goals and memory
     * timestamps, so deleting the older goals row left it unchanged and the deleted goals came back from the cache.
     *
     * @return void
     */
    public function test_resuming_reads_what_changed_while_paused(): void {
        global $DB;
        [$course, $user] = $this->learner_with_saved_personalization();
        $cid = (int) $course->id;
        $uid = (int) $user->id;
        $key = ['userid' => $uid, 'courseid' => $cid];
        $DB->set_field('local_ai_course_assistant_learner_goals', 'timemodified', 1000, $key);
        $DB->set_field('local_ai_course_assistant_learner_memory', 'timemodified', 2000, $key);

        $before = context_builder::build_system_prompt($cid, $uid);
        $this->assertStringContainsString('GOALTEXT', $before);
        $this->assertStringContainsString('PROFTEXT', $before);

        $this->pause($uid, $cid);
        context_builder::build_system_prompt($cid, $uid, '', [], 0, '', '', '', '', true);
        // While paused the learner deletes their goals and their profile changes.
        $DB->delete_records('local_ai_course_assistant_learner_goals', $key);
        $DB->set_field('local_ai_course_assistant_profiles', 'profile_summary', '**Strengths:** NEWPROF', $key);
        $DB->set_field('local_ai_course_assistant_profiles', 'timemodified', 3000, $key);
        $this->pause($uid, $cid, false);
        $this->assertFalse(personalization_pause::is_paused($uid, $cid));

        $after = context_builder::build_system_prompt($cid, $uid);
        $this->assertStringNotContainsString('GOALTEXT', $after, 'Goals deleted while paused came back on resume.');
        $this->assertStringNotContainsString('PROFTEXT', $after, 'The old profile came back on resume.');
        $this->assertStringContainsString('NEWPROF', $after);
        $this->assertStringContainsString('MEMTEXT', $after);
    }

    /**
     * Nobody can pause or resume someone else's chat.
     *
     * @return void
     */
    public function test_a_learner_cannot_toggle_another_learners_chat(): void {
        [$course, $owner] = $this->learner_with_saved_personalization();
        $other = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($other->id, $course->id, 'student');
        $conv = conversation_manager::get_or_create_conversation((int) $owner->id, (int) $course->id);

        try {
            personalization_pause::set_paused((int) $conv->id, (int) $other->id, true);
            $this->fail('A learner paused another learner\'s chat.');
        } catch (\moodle_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
        $this->assertFalse(personalization_pause::is_paused((int) $owner->id, (int) $course->id));

        // Through the web service the other learner can only ever reach their own chat.
        $this->setUser($other);
        $result = set_personalization_pause::execute((int) $course->id, true);
        $this->assertTrue($result['paused']);
        $this->assertTrue(personalization_pause::is_paused((int) $other->id, (int) $course->id));
        $this->assertFalse(
            personalization_pause::is_paused((int) $owner->id, (int) $course->id),
            'Pausing one learner\'s chat paused another\'s.'
        );
    }

    /**
     * The web service pauses and resumes the caller's chat, survives a reload, and refuses where it must.
     *
     * @return void
     */
    public function test_the_web_service_round_trip(): void {
        global $DB;
        [$course, $user] = $this->learner_with_saved_personalization();
        $this->setUser($user);

        $result = set_personalization_pause::execute((int) $course->id, true);
        $result = \core_external\external_api::clean_returnvalue(set_personalization_pause::execute_returns(), $result);
        $this->assertTrue($result['paused']);
        // Stored on the chat row, so a reload shows it.
        $this->assertSame(1, (int) $DB->get_field(
            'local_ai_course_assistant_convs',
            'personalization_paused',
            ['userid' => $user->id, 'courseid' => $course->id]
        ));
        $this->assertNotEmpty($DB->get_records(
            'local_ai_course_assistant_audit',
            ['userid' => $user->id, 'action' => 'personalization_paused']
        ));

        $result = set_personalization_pause::execute((int) $course->id, false);
        $this->assertFalse($result['paused']);

        // Not enrolled: refused.
        $stranger = $this->getDataGenerator()->create_user();
        $this->setUser($stranger);
        try {
            set_personalization_pause::execute((int) $course->id, true);
            $this->fail('A user not enrolled in the course toggled personalization in it.');
        } catch (\moodle_exception $e) {
            $this->assertFalse(personalization_pause::is_paused((int) $stranger->id, (int) $course->id));
        }

        // Control turned off: refused.
        $this->setUser($user);
        set_config('personalization_pause_enabled', '0', 'local_ai_course_assistant');
        $this->expectException(\moodle_exception::class);
        set_personalization_pause::execute((int) $course->id, true);
    }

    /**
     * Clearing the chat deletes its row, so the next chat starts unpaused.
     *
     * @return void
     */
    public function test_a_new_chat_starts_unpaused(): void {
        global $DB;
        [$course, $user] = $this->learner_with_saved_personalization();
        $conv = $this->pause((int) $user->id, (int) $course->id);
        conversation_manager::clear_conversation((int) $conv->id, (int) $user->id);
        $this->assertFalse(personalization_pause::is_paused((int) $user->id, (int) $course->id));
        $fresh = conversation_manager::get_or_create_conversation((int) $user->id, (int) $course->id);
        $this->assertSame(0, (int) $DB->get_field(
            'local_ai_course_assistant_convs',
            'personalization_paused',
            ['id' => $fresh->id]
        ));
    }

    /**
     * The control is shown only while at least one of goals, memory notes and the profile is on, and the site
     * setting is on.
     *
     * @return void
     */
    public function test_availability_follows_the_settings(): void {
        $this->assertTrue(personalization_pause::available());
        set_config('goals_feature_enabled', '0', 'local_ai_course_assistant');
        set_config('memory_feature_enabled', '0', 'local_ai_course_assistant');
        set_config('profile_update_interval', '0', 'local_ai_course_assistant');
        $this->assertFalse(personalization_pause::available(), 'Shown with all three features off.');
        $this->assertNull(personalization_pause::done_payload(1, false, ['goals']));
        set_config('profile_update_interval', '10', 'local_ai_course_assistant');
        $this->assertTrue(personalization_pause::available());
        set_config('personalization_pause_enabled', '0', 'local_ai_course_assistant');
        $this->assertFalse(personalization_pause::available());
        unset_config('personalization_pause_enabled', 'local_ai_course_assistant');
        $this->assertTrue(personalization_pause::available(), 'An unset setting must mean its default, on.');
    }

    /**
     * The note names the kinds of saved information used, never their text, and says nothing when nothing was used
     * or the chat is paused.
     *
     * @return void
     */
    public function test_the_note_names_kinds_only(): void {
        $note = personalization_pause::describe_used(['memory', 'goals']);
        $this->assertSame('This reply used your saved learning goals, memory notes.', $note);
        $this->assertSame('', personalization_pause::describe_used([]));

        $done = personalization_pause::done_payload(5, false, ['profile']);
        $this->assertSame(['profile'], $done['used']);
        $this->assertStringContainsString('learning profile', $done['note']);
        $this->assertStringContainsString('/local/ai_course_assistant/settings_user.php', $done['manageurl']);

        $paused = personalization_pause::done_payload(5, true, ['profile']);
        $this->assertTrue($paused['paused']);
        $this->assertSame([], $paused['used']);
        $this->assertSame('', $paused['note']);

        // Paused mid-reply: the switch shows the state now, the note still describes the turn that used the data.
        $mid = personalization_pause::done_payload(5, true, ['profile'], false);
        $this->assertTrue($mid['paused']);
        $this->assertSame(['profile'], $mid['used']);
        $this->assertStringContainsString('learning profile', $mid['note']);
        // Resumed mid-reply: the turn was paused, so it used nothing, and the switch shows the chat is live.
        $resumed = personalization_pause::done_payload(5, false, ['profile'], true);
        $this->assertFalse($resumed['paused']);
        $this->assertSame([], $resumed['used']);
        $this->assertSame('', $resumed['note']);
    }

    /**
     * A paused turn is stored, counted and audited exactly like any other; only the prompt differs.
     *
     * Driven through send_message, the chat transport PHPUnit can reach (sse.php is a page script).
     *
     * @return void
     */
    public function test_a_paused_turn_is_still_stored_counted_and_audited(): void {
        global $DB;
        [$course, $user] = $this->learner_with_saved_personalization();
        $this->setUser($user);
        $this->pause((int) $user->id, (int) $course->id);

        $result = send_message::execute((int) $course->id, 'What is variance?', 0);
        $this->assertTrue($result['success']);

        $this->assertNotEmpty(stub_provider::$calls);
        $prompt = stub_provider::$calls[0]['systemprompt'];
        $this->assertStringNotContainsString('GOALTEXT', $prompt);
        $this->assertStringNotContainsString('MEMTEXT', $prompt);
        $this->assertStringNotContainsString('PROFTEXT', $prompt);

        $key = ['userid' => $user->id, 'courseid' => $course->id];
        $this->assertSame(
            1,
            $DB->count_records('local_ai_course_assistant_msgs', $key + ['role' => 'user']),
            'The paused learner\'s question was not stored.'
        );
        $reply = $DB->get_record('local_ai_course_assistant_msgs', $key + ['role' => 'assistant'], '*', MUST_EXIST);
        $this->assertSame(100, (int) $reply->prompt_tokens, 'A paused turn was not counted.');
        $this->assertSame(50, (int) $reply->completion_tokens, 'A paused turn was not counted.');
        $this->assertNotEmpty(
            $DB->get_records(
                'local_ai_course_assistant_audit',
                ['userid' => $user->id, 'courseid' => $course->id, 'action' => 'message_sent']
            ),
            'A paused turn wrote no audit row.'
        );
        // The chat is still paused afterwards: a turn never resets it.
        $this->assertTrue(personalization_pause::is_paused((int) $user->id, (int) $course->id));
    }
}
