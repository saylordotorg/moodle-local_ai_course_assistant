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
 * Unit tests for apply-once deployment presets (v5.10.0).
 *
 * @package    local_ai_course_assistant
 * @copyright  2026 Saylor
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_course_assistant\deployment_profile
 */
final class deployment_profile_test extends \advanced_testcase {
    public function test_apply_small_context_writes_expected_keys(): void {
        $this->resetAfterTest();
        deployment_profile::apply('self_hosted_small');
        $this->assertSame('8192', get_config('local_ai_course_assistant', 'backend_context_tokens'));
        $this->assertSame('768', get_config('local_ai_course_assistant', 'max_tokens'));
        $this->assertSame('6', get_config('local_ai_course_assistant', 'maxhistory'));
        $this->assertSame('4', get_config('local_ai_course_assistant', 'rag_topk'));
        $this->assertSame('self_hosted_small', get_config('local_ai_course_assistant', 'deployment_profile'));
    }

    public function test_apply_hosted_resets_window(): void {
        $this->resetAfterTest();
        deployment_profile::apply('hosted_large');
        $this->assertSame('0', get_config('local_ai_course_assistant', 'backend_context_tokens'));
        $this->assertSame('1024', get_config('local_ai_course_assistant', 'max_tokens'));
        $this->assertSame('hosted_large', get_config('local_ai_course_assistant', 'deployment_profile'));
    }

    public function test_unknown_profile_throws(): void {
        $this->resetAfterTest();
        $this->expectException(\coding_exception::class);
        deployment_profile::apply('nope');
    }

    /** Put a key in Providers and keys the way an admin would (plain text is accepted and read back as is). */
    private function give_keys(array $providers): void {
        $rows = [];
        foreach ($providers as $p) {
            $rows[] = $p . '|test-key-' . $p . '-0123456789';
        }
        set_config('comparison_providers', implode("\n", $rows), 'local_ai_course_assistant');
    }

    public function test_recommended_start_needs_a_key_for_both_vendors(): void {
        $this->resetAfterTest();
        $this->assertSame(['gemini', 'openai'], deployment_profile::missing_keys('recommended_start'));
        $this->give_keys(['gemini']);
        $this->assertSame(['openai'], deployment_profile::missing_keys('recommended_start'));
        $this->give_keys(['gemini', 'openai']);
        $this->assertSame([], deployment_profile::missing_keys('recommended_start'));
        // The other presets never need a key.
        $this->assertSame([], deployment_profile::missing_keys('hosted_large'));
    }

    public function test_recommended_start_refuses_without_keys_and_writes_nothing(): void {
        $this->resetAfterTest();
        set_config('model', 'keep-me', 'local_ai_course_assistant');
        try {
            deployment_profile::apply('recommended_start');
            $this->fail('applied without keys');
        } catch (\moodle_exception $e) {
            $this->assertStringContainsString('gemini', $e->a);
        }
        $this->assertSame('keep-me', get_config('local_ai_course_assistant', 'model'));
        $this->assertEmpty(get_config('local_ai_course_assistant', 'deployment_profile'));
    }

    public function test_recommended_start_writes_the_low_cost_bundle(): void {
        $this->resetAfterTest();
        $this->give_keys(['gemini', 'openai']);
        deployment_profile::apply('recommended_start');
        $cfg = fn(string $k) => get_config('local_ai_course_assistant', $k);
        $this->assertSame('gemini', $cfg('provider'));
        $this->assertSame('gemini-2.5-flash', $cfg('model'));
        $this->assertSame('1', $cfg('failover_per_call_enabled'));
        $this->assertSame('chat:openai', $cfg('spend_failover_chain'));
        $this->assertSame('10', $cfg('spend_cap_per_course_default'));
        $this->assertSame('monthly', $cfg('spend_cap_period'));
        $this->assertSame('1', $cfg('cost_anomaly_enabled'));
        $this->assertSame('1', $cfg('socratic_mode_enabled'));
        $this->assertSame('recommended_start', $cfg('deployment_profile'));
        // It never turns on the costly extras or sets a site-wide cap (that setting is not a site total).
        foreach (['rerank_enabled', 'premium_escalation_enabled', 'realtime_enabled', 'spend_cap_site'] as $off) {
            $this->assertEmpty($cfg($off), $off);
        }
    }

    public function test_preset_keys_exist_in_the_defaults_snapshot(): void {
        $snapshot = json_decode(file_get_contents(__DIR__ . '/fixtures/settings_defaults_snapshot.json'), true);
        foreach (deployment_profile::profiles() as $profile) {
            foreach (array_keys(deployment_profile::values($profile)) as $key) {
                $this->assertArrayHasKey($key, $snapshot, "{$profile} writes {$key}, which is not a plugin setting");
            }
        }
    }
}
