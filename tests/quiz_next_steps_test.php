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

use local_ai_course_assistant\external\get_quiz_next_steps;
use local_ai_course_assistant\external\respond_quiz_next_step;

/**
 * Suggested next steps in the practice-quiz summary (8.6.0, issue #382).
 *
 * @package    local_ai_course_assistant
 * @copyright  2026 Saylor University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_course_assistant\quiz_next_steps
 * @covers     \local_ai_course_assistant\study_planner
 * @covers     \local_ai_course_assistant\external\get_quiz_next_steps
 * @covers     \local_ai_course_assistant\external\respond_quiz_next_step
 * @covers     \local_ai_course_assistant\context_builder
 * @covers     \local_ai_course_assistant\analytics
 */
final class quiz_next_steps_test extends \advanced_testcase {
    /** @var \stdClass */
    private $course;

    /** @var \stdClass */
    private $student;

    /** @var int[] objective ids by short name */
    private $obj = [];

    /** @var int[] cmids by short name */
    private $cm = [];

    /**
     * A course with mastery on, four objectives and one matching page for each.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest(true);
        $CFG->enableavailability = 1;
        set_config('studyplan_enabled', 1, 'local_ai_course_assistant');
        set_config('personalization_pause_enabled', 1, 'local_ai_course_assistant');
        set_config('goals_feature_enabled', 1, 'local_ai_course_assistant');
        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course();
        objective_manager::set_enabled_for_course((int) $this->course->id, true);
        $this->student = $gen->create_user();
        $gen->enrol_user($this->student->id, $this->course->id, 'student');

        $topics = [
            'ci' => ['Interpreting confidence intervals', 'Confidence intervals explained'],
            'ht' => ['Hypothesis testing basics', 'Hypothesis testing walkthrough'],
            'reg' => ['Linear regression models', 'Linear regression lesson'],
            'prob' => ['Conditional probability rules', 'Conditional probability reading'],
        ];
        foreach ($topics as $key => [$objtitle, $pagename]) {
            $this->obj[$key] = objective_manager::create((int) $this->course->id, $objtitle);
            $page = $gen->create_module('page', ['course' => $this->course->id, 'name' => $pagename]);
            $this->cm[$key] = (int) $page->cmid;
        }
        $this->setUser($this->student);
    }

    /**
     * Quiz results: [objective key => [correct, correct, ...]].
     *
     * @param array $spec
     * @return array
     */
    private function results(array $spec): array {
        $out = [];
        foreach ($spec as $key => $answers) {
            foreach ($answers as $correct) {
                $out[] = ['objectiveid' => $key === 0 ? 0 : $this->obj[$key], 'correct' => $correct];
            }
        }
        return $out;
    }

    /**
     * Earlier quiz practice that has not reached mastery.
     *
     * @param string $key
     * @param int $n
     * @return void
     */
    private function earlier_misses(string $key, int $n): void {
        for ($i = 0; $i < $n; $i++) {
            objective_manager::record_attempt((int) $this->student->id, (int) $this->course->id, $this->obj[$key], false);
        }
    }

    /**
     * Suggest for the current student.
     *
     * @param array $results
     * @return array
     */
    private function suggest(array $results): array {
        return quiz_next_steps::suggest((int) $this->student->id, (int) $this->course->id, $results);
    }

    public function test_at_most_three_actions_ordered_by_evidence(): void {
        // Objective ci: 3 misses; ht: 2 misses backed by earlier practice; reg: 2 misses; prob: 2 misses.
        $this->earlier_misses('ht', 4);
        $out = $this->suggest($this->results([
            'reg' => [false, false, true],
            'prob' => [false, false],
            'ht' => [false, false],
            'ci' => [false, false, false],
        ]));
        $this->assertTrue($out['enabled']);
        $this->assertCount(3, $out['actions']);
        $this->assertSame(
            [$this->obj['ci'], $this->obj['ht'], $this->obj['reg']],
            array_column($out['actions'], 'objectiveid'),
            'more misses first, then backed by earlier practice, then the course objective order'
        );
        $this->assertSame(
            [$this->cm['ci'], $this->cm['ht'], $this->cm['reg']],
            array_column($out['actions'], 'cmid')
        );
        foreach ($out['actions'] as $a) {
            $this->assertSame('activity', $a['kind']);
            $this->assertNotSame('', $a['token']);
            $this->assertStringContainsString('/mod/page/view.php?id=' . $a['cmid'], $a['url']);
        }
        $this->assertStringContainsString('3 of 3', $out['actions'][0]['reason']);
        $this->assertStringContainsString('earlier practice', $out['actions'][1]['reason']);
    }

    public function test_links_only_activities_this_learner_can_open(): void {
        global $DB;
        $gen = $this->getDataGenerator();
        // Page ci: hidden. ht: restricted to a group the student is not in. reg: restricted to a group the student IS in.
        set_coursemodule_visible($this->cm['ci'], 0);
        $mine = $gen->create_group(['courseid' => $this->course->id]);
        $other = $gen->create_group(['courseid' => $this->course->id]);
        $gen->create_group_member(['groupid' => $mine->id, 'userid' => $this->student->id]);
        $avail = function ($groupid) {
            return json_encode(['op' => '&', 'c' => [['type' => 'group', 'id' => (int) $groupid]], 'showc' => [true]]);
        };
        $DB->set_field('course_modules', 'availability', $avail($other->id), ['id' => $this->cm['ht']]);
        $DB->set_field('course_modules', 'availability', $avail($mine->id), ['id' => $this->cm['reg']]);
        rebuild_course_cache((int) $this->course->id, true);

        $results = $this->results(['ci' => [false, false], 'ht' => [false, false], 'reg' => [false, false]]);
        $out = $this->suggest($results);
        $this->assertSame(
            [$this->cm['reg']],
            array_column($out['actions'], 'cmid'),
            'the hidden page and the page restricted to another group are never linked'
        );

        // Per user: a classmate in the other group gets the other restricted page and not this one.
        $classmate = $gen->create_user();
        $gen->enrol_user($classmate->id, $this->course->id, 'student');
        $gen->create_group_member(['groupid' => $other->id, 'userid' => $classmate->id]);
        $this->setUser($classmate);
        $theirs = quiz_next_steps::suggest((int) $classmate->id, (int) $this->course->id, $results);
        $this->assertSame([$this->cm['ht']], array_column($theirs['actions'], 'cmid'));

        // Someone who cannot access the course gets nothing at all.
        $outsider = $gen->create_user();
        $this->setUser($outsider);
        $none = quiz_next_steps::suggest((int) $outsider->id, (int) $this->course->id, $results);
        $this->assertFalse($none['enabled']);
        $this->assertSame([], $none['actions']);
    }

    public function test_no_openable_link_gives_the_general_option(): void {
        foreach ($this->cm as $cmid) {
            set_coursemodule_visible($cmid, 0);
        }
        $out = $this->suggest($this->results(['ci' => [false, false, false]]));
        $this->assertCount(1, $out['actions']);
        $this->assertSame('general', $out['actions'][0]['kind']);
        $this->assertSame('nolink', $out['actions'][0]['general']);
        $this->assertSame('', $out['actions'][0]['url']);
        $this->assertSame('', $out['actions'][0]['token']);
    }

    public function test_thin_evidence_gives_the_labelled_general_option_and_names_no_gap(): void {
        $labels = get_string('nextsteps:general_label', 'local_ai_course_assistant');

        // Two answers: too short a quiz to name anything, even with both missed on one objective.
        $short = $this->suggest($this->results(['ci' => [false, false]]));
        // Three answers, one miss per objective, no earlier practice: no objective has enough evidence.
        $spread = $this->suggest($this->results(['ci' => [false], 'ht' => [false], 'reg' => [false]]));
        // Untagged questions only.
        $untagged = $this->suggest($this->results([0 => [false, false, false, true]]));

        foreach (['short' => $short, 'spread' => $spread, 'untagged' => $untagged] as $name => $out) {
            $this->assertTrue($out['enabled'], $name);
            $this->assertCount(1, $out['actions'], $name);
            $a = $out['actions'][0];
            $this->assertSame('general', $a['kind'], $name);
            $this->assertSame('thin', $a['general'], $name);
            $this->assertSame($labels, $a['label'], $name);
            $this->assertSame(0, $a['objectiveid'], $name);
            $this->assertSame('', $a['url'], $name);
            $blob = json_encode($out);
            foreach (['confidence', 'Hypothesis', 'regression', 'probability'] as $topic) {
                $this->assertStringNotContainsStringIgnoringCase($topic, $blob, "$name must not name a topic");
            }
            foreach (['struggle', 'weak', 'gap'] as $claim) {
                $this->assertStringNotContainsStringIgnoringCase($claim, $blob, "$name must not claim a skill gap");
            }
        }
    }

    public function test_nothing_missed_shows_nothing(): void {
        $out = $this->suggest($this->results(['ci' => [true, true, true]]));
        $this->assertTrue($out['enabled']);
        $this->assertSame([], $out['actions']);
    }

    public function test_off_unless_mastery_and_the_setting_are_on(): void {
        $results = $this->results(['ci' => [false, false, false]]);
        set_config(quiz_next_steps::SETTING, 0, 'local_ai_course_assistant');
        $this->assertFalse($this->suggest($results)['enabled']);
        set_config(quiz_next_steps::SETTING, 1, 'local_ai_course_assistant');
        objective_manager::set_enabled_for_course((int) $this->course->id, false);
        $this->assertFalse($this->suggest($results)['enabled']);
        $this->assertSame([], $this->suggest($results)['actions']);
        objective_manager::set_enabled_for_course((int) $this->course->id, true);
        $this->assertCount(1, $this->suggest($results)['actions']);
    }

    public function test_a_paused_chat_uses_only_the_quiz_and_the_course(): void {
        // One miss this quiz, backed only by earlier practice (learner history).
        $this->earlier_misses('ci', 2);
        // The quiz's own two answers are recorded too, as onAnswer does, so they are not counted as earlier practice.
        objective_manager::record_attempt((int) $this->student->id, (int) $this->course->id, $this->obj['ci'], false);
        objective_manager::record_attempt((int) $this->student->id, (int) $this->course->id, $this->obj['ci'], true);
        learner_goals_manager::save((int) $this->student->id, (int) $this->course->id, 'GOALSENTINEL statistics');
        $results = $this->results(['ci' => [false, true], 'ht' => [true]]);

        $unpaused = $this->suggest($results);
        $this->assertSame([$this->obj['ci']], array_column($unpaused['actions'], 'objectiveid'));

        $conv = conversation_manager::get_or_create_conversation((int) $this->student->id, (int) $this->course->id);
        personalization_pause::set_paused((int) $conv->id, (int) $this->student->id, true);
        $paused = $this->suggest($results);
        $this->assertCount(1, $paused['actions']);
        $this->assertSame(
            'general',
            $paused['actions'][0]['kind'],
            'paused: earlier mastery is not read, and one miss alone is too little evidence'
        );
        $this->assertStringNotContainsString('GOALSENTINEL', json_encode([$unpaused, $paused]));

        // Two misses in this quiz are enough without any history, paused or not.
        $this->assertSame([$this->obj['ci']], array_column(
            $this->suggest($this->results(['ci' => [false, false], 'ht' => [true]]))['actions'],
            'objectiveid'
        ));
    }

    public function test_names_are_plain_text(): void {
        global $DB;
        $DB->set_field('course_modules', 'availability', null, ['id' => $this->cm['ci']]);
        $page = $DB->get_record('course_modules', ['id' => $this->cm['ci']]);
        $DB->set_field(
            'page',
            'name',
            '<img src=x onerror=alert(1)>Confidence intervals <b>explained</b>',
            ['id' => $page->instance]
        );
        $DB->set_field(
            objective_manager::TABLE_OBJS,
            'title',
            'Interpreting <script>x()</script>confidence intervals',
            ['id' => $this->obj['ci']]
        );
        rebuild_course_cache((int) $this->course->id, true);

        $out = $this->suggest($this->results(['ci' => [false, false, true]]));
        $this->assertCount(1, $out['actions']);
        $a = $out['actions'][0];
        foreach (['label', 'reason', 'objective', 'activityname'] as $field) {
            $this->assertStringNotContainsString('<', $a[$field], $field);
            $this->assertStringNotContainsString('>', $a[$field], $field);
        }
        $this->assertSame('Confidence intervals explained', $a['activityname']);

        // The web service's own return cleaning accepts it unchanged.
        $ws = get_quiz_next_steps::execute((int) $this->course->id, $this->results(['ci' => [false, false, true]]));
        $clean = \core_external\external_api::clean_returnvalue(get_quiz_next_steps::execute_returns(), $ws);
        $this->assertSame($a['label'], $clean['actions'][0]['label']);
    }

    public function test_add_to_plan_is_the_owner_only_and_dismiss_changes_nothing(): void {
        global $DB;
        $out = $this->suggest($this->results(['ci' => [false, false, true]]));
        $a = $out['actions'][0];
        $courseid = (int) $this->course->id;

        // Dismiss with no plan: still no plan.
        $res = respond_quiz_next_step::execute($courseid, $a['objectiveid'], $a['cmid'], $a['token'], 'dismiss');
        $this->assertFalse($res['added']);
        $this->assertFalse($DB->record_exists('local_ai_course_assistant_plans', ['userid' => $this->student->id]));

        // Another enrolled learner cannot use this learner's suggestion, for either response.
        $gen = $this->getDataGenerator();
        $other = $gen->create_user();
        $gen->enrol_user($other->id, $courseid, 'student');
        $this->setUser($other);
        foreach (['add', 'dismiss'] as $response) {
            try {
                respond_quiz_next_step::execute($courseid, $a['objectiveid'], $a['cmid'], $a['token'], $response);
                $this->fail("another learner's token was accepted for $response");
            } catch (\moodle_exception $e) {
                $this->assertSame('nopermissions', $e->errorcode);
            }
        }
        $this->assertSame(0, $DB->count_records('local_ai_course_assistant_plans'));

        // The owner adds it: one plan, one action, nothing else invented.
        $this->setUser($this->student);
        // The session key changes with setUser, so re-issue the token in this session as the browser would.
        $a = $this->suggest($this->results(['ci' => [false, false, true]]))['actions'][0];
        $res = respond_quiz_next_step::execute($courseid, $a['objectiveid'], $a['cmid'], $a['token'], 'add');
        $this->assertTrue($res['added']);
        $plan = study_planner::get_plan((int) $this->student->id, $courseid);
        $this->assertNotNull($plan);
        $actions = study_planner::get_actions($plan);
        $this->assertCount(1, $actions);
        $this->assertSame([$this->obj['ci'], $this->cm['ci']], [$actions[0]['objectiveid'], $actions[0]['cmid']]);

        // Adding again does not duplicate; dismissing leaves the stored plan byte for byte.
        respond_quiz_next_step::execute($courseid, $a['objectiveid'], $a['cmid'], $a['token'], 'add');
        $before = $DB->get_record('local_ai_course_assistant_plans', ['id' => $plan->id]);
        $this->assertCount(1, study_planner::get_actions($before));
        respond_quiz_next_step::execute($courseid, $a['objectiveid'], $a['cmid'], $a['token'], 'dismiss');
        $this->assertEquals($before, $DB->get_record('local_ai_course_assistant_plans', ['id' => $plan->id]));

        // A tampered activity id, or one the learner can no longer open, is refused.
        foreach ([$this->cm['ht'], $this->cm['ci']] as $i => $cmid) {
            if ($i === 1) {
                set_coursemodule_visible($cmid, 0);
            }
            try {
                respond_quiz_next_step::execute(
                    $courseid,
                    $a['objectiveid'],
                    $cmid,
                    quiz_next_steps::token((int) $this->student->id, $courseid, $a['objectiveid'], $cmid),
                    'add'
                );
                if ($i === 0) {
                    // A properly issued token for another openable page is fine; the forged one below is not.
                    continue;
                }
                $this->fail('a hidden activity was added');
            } catch (\moodle_exception $e) {
                $this->assertSame('nopermissions', $e->errorcode);
            }
        }
        try {
            respond_quiz_next_step::execute($courseid, $a['objectiveid'], $this->cm['reg'], $a['token'], 'add');
            $this->fail('a token was accepted for an activity it was not issued for');
        } catch (\moodle_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
    }

    public function test_saving_the_plan_keeps_added_steps(): void {
        $courseid = (int) $this->course->id;
        study_planner::add_action(
            (int) $this->student->id,
            $courseid,
            ['objectiveid' => $this->obj['ci'], 'cmid' => $this->cm['ci']]
        );
        study_planner::save_plan((int) $this->student->id, $courseid, 4.0, ['schedule' => ['mon' => 'Unit 1']], 'mon', 'evening');
        $plan = study_planner::get_plan((int) $this->student->id, $courseid);
        $this->assertCount(1, study_planner::get_actions($plan));
        $this->assertEquals(4.0, (float) $plan->hours_per_week);
        $context = study_planner::get_plan_context((int) $this->student->id, $courseid);
        $this->assertStringContainsString('Confidence intervals explained', $context);
        $this->assertStringContainsString('Hours per week: 4', $context);
    }

    /**
     * Record this quiz's own answers as attempts, as the quiz's onAnswer hook does while it runs.
     *
     * @param string $key
     * @param bool[] $answers
     * @return void
     */
    private function record_quiz_answers(string $key, array $answers): void {
        foreach ($answers as $correct) {
            objective_manager::record_attempt((int) $this->student->id, (int) $this->course->id, $this->obj[$key], $correct);
        }
    }

    public function test_earlier_correct_answers_do_not_back_a_single_miss(): void {
        // Two earlier correct answers, then one miss now: the earlier practice shows no weakness.
        $this->record_quiz_answers('ci', [true, true]);
        $this->waitForSecond();
        $this->record_quiz_answers('ci', [false]);
        $out = $this->suggest($this->results(['ci' => [false], 'ht' => [true], 'reg' => [true]]));
        $this->assertCount(1, $out['actions']);
        $this->assertSame('general', $out['actions'][0]['kind'], 'one miss with clean earlier practice names no topic');
        $this->assertSame('thin', $out['actions'][0]['general']);
    }

    public function test_earlier_misses_back_a_single_miss(): void {
        // One earlier miss and one earlier correct answer, then one miss now.
        $this->record_quiz_answers('ci', [false, true]);
        $this->waitForSecond();
        $this->record_quiz_answers('ci', [false]);
        $out = $this->suggest($this->results(['ci' => [false], 'ht' => [true], 'reg' => [true]]));
        $this->assertSame([$this->obj['ci']], array_column($out['actions'], 'objectiveid'));
        $this->assertStringContainsString('earlier practice', $out['actions'][0]['reason']);
    }

    public function test_the_mastery_window_does_not_hide_earlier_practice(): void {
        // A window of two: this quiz's two answers would fill it, leaving no earlier attempts, unless it is widened.
        set_config('mastery_window', 2, 'local_ai_course_assistant');
        $this->record_quiz_answers('ci', [false, false]);
        $this->waitForSecond();
        $this->record_quiz_answers('ci', [false, true]);
        $out = $this->suggest($this->results(['ci' => [false, true], 'ht' => [true]]));
        $this->assertSame([$this->obj['ci']], array_column($out['actions'], 'objectiveid'));
    }

    public function test_respond_is_refused_while_a_graded_attempt_is_open(): void {
        global $DB;
        $a = $this->suggest($this->results(['ci' => [false, false, true]]))['actions'][0];
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $this->course->id]);
        $DB->insert_record('quiz_attempts', (object) [
            'quiz' => $quiz->id, 'userid' => $this->student->id, 'attempt' => 1, 'uniqueid' => random_int(100000, 999999),
            'layout' => '', 'state' => 'inprogress', 'timestart' => time(), 'preview' => 0, 'timemodified' => time(),
            'timemodifiedoffline' => 0, 'sumgrades' => null,
        ]);
        set_config('quiz_lock_enabled', 1, 'local_ai_course_assistant');
        try {
            respond_quiz_next_step::execute((int) $this->course->id, $a['objectiveid'], $a['cmid'], $a['token'], 'add');
            $this->fail('a step was added while a graded attempt was open');
        } catch (\moodle_exception $e) {
            $this->assertSame('nextsteps:unavailable', $e->errorcode);
        }
        $this->assertFalse($DB->record_exists('local_ai_course_assistant_plans', ['userid' => $this->student->id]));
        $this->assertFalse($this->suggest($this->results(['ci' => [false, false, true]]))['enabled']);
    }

    public function test_the_prompt_cache_key_follows_the_plan_and_the_course(): void {
        $fp = new \ReflectionMethod(context_builder::class, 'personalisation_fingerprint');
        $fp->setAccessible(true);
        $userid = (int) $this->student->id;
        $courseid = (int) $this->course->id;
        $before = $fp->invoke(null, $userid, $courseid);
        $this->waitForSecond();
        study_planner::add_action($userid, $courseid, ['objectiveid' => $this->obj['ci'], 'cmid' => $this->cm['ci']]);
        $added = $fp->invoke(null, $userid, $courseid);
        $this->assertNotSame($before, $added, 'adding a step must change the cache key');
        set_coursemodule_visible($this->cm['ci'], 0);
        $hidden = $fp->invoke(null, $userid, $courseid);
        $this->assertNotSame($added, $hidden, 'hiding an activity must change the key while a plan lists steps');
        $this->assertStringNotContainsString(
            'Confidence intervals explained',
            study_planner::get_plan_context($userid, $courseid)
        );
    }

    public function test_plans_with_only_saved_steps_are_not_counted_as_study_plans(): void {
        $courseid = (int) $this->course->id;
        study_planner::add_action(
            (int) $this->student->id,
            $courseid,
            ['objectiveid' => $this->obj['ci'], 'cmid' => $this->cm['ci']]
        );
        $this->assertSame(0, (int) analytics::get_overview($courseid)['studyplan_adoption']);
        $this->assertSame(0, (int) analytics::get_overview(0)['studyplan_adoption'], 'site-wide too');
        study_planner::save_plan((int) $this->student->id, $courseid, 3.0);
        $this->assertSame(1, (int) analytics::get_overview($courseid)['studyplan_adoption']);
        $this->assertSame(1, (int) analytics::get_overview(0)['studyplan_adoption']);
    }
}
