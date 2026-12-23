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

/**
 * Review one course question and explicitly authorize a mySaylor submission.
 *
 * @package local_ai_course_assistant
 * @copyright 2026 Saylor University
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_ai_course_assistant\rate_limiter;
use local_ai_course_assistant\sis_support;
use local_ai_course_assistant\support_mode;

require_once(__DIR__ . '/../../config.php');
require_login();
$component = 'local_ai_course_assistant';
$offer = required_param('offer', PARAM_RAW);
$unavailable = new moodle_exception('sis:unavailable', $component);
if (isguestuser() || is_siteadmin() || \core\session\manager::is_loggedinas() || empty($USER->confirmed)
        || !empty($USER->suspended) || !empty($USER->deleted) || strlen($offer) > 85) {
    throw $unavailable;
}

$turn = sis_support::review($offer, (int)$USER->id);
if (!$turn) {
    throw $unavailable;
}
$courseid = (int)$turn->courseid;
$context = context_course::instance($courseid);
support_mode::require_use($courseid, $context);
$course = get_course($courseid);
$label = '';
if (!support_mode::is_support_turn($courseid)) {
    if (!is_enrolled($context, $USER, '', true)) {
        throw $unavailable;
    }
    $label = trim((string)($course->idnumber ?: $course->shortname));
    if (mb_strlen($label) > 120 || preg_match('/[\r\n\t]/', $label)) {
        $label = '';
    }
}
$stamp = sis_support::review_stamp($turn, $USER, $label);
$url = new moodle_url('/local/ai_course_assistant/sis_support.php');
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('embedded');
$PAGE->set_cacheable(false);
$PAGE->set_title(get_string('sis:heading', $component));
$PAGE->set_heading(get_string('sis:heading', $component));
header('Referrer-Policy: no-referrer');
$notice = '';
$id = null;
if (data_submitted()) {
    require_sesskey();
    if (!required_param('consent', PARAM_BOOL) || !hash_equals($stamp, required_param('stamp', PARAM_ALPHANUM))) {
        throw $unavailable;
    }
    if (rate_limiter::is_rate_limited((int)$USER->id, 'escalation', 2, 3600)) {
        $notice = get_string('sis:limited', $component);
    } else {
        $id = sis_support::submit($turn, $USER, $label, $stamp);
        $notice = $id ? get_string('sis:sent', $component, $id) : get_string('sis:uncertain', $component);
    }
}

echo $OUTPUT->header();
echo html_writer::start_div('container py-4');
echo $OUTPUT->heading(get_string('sis:heading', $component));
if ($notice !== '') {
    echo $OUTPUT->notification($notice, $id ? 'success' : 'warning');
    echo html_writer::link('https://my.saylor.org/support', get_string('sis:check', $component),
        ['class' => 'btn btn-primary', 'rel' => 'noreferrer']);
} else {
    echo html_writer::tag('p', get_string('sis:details', $component));
    echo html_writer::tag('p', get_string('sis:warning', $component), ['class' => 'alert alert-warning']);
    echo html_writer::tag('p', s(implode(' | ', array_filter([sis_support::site(), '#' . $USER->id, $USER->email, $label]))));
    echo html_writer::tag('div', nl2br(s($turn->message)), ['class' => 'border p-3 mb-3 text-break']);
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false)]);
    foreach (['offer' => $offer, 'stamp' => $stamp, 'sesskey' => sesskey()] as $name => $value) {
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $name, 'value' => $value]);
    }
    echo html_writer::tag('label', html_writer::empty_tag('input',
        ['type' => 'checkbox', 'name' => 'consent', 'value' => '1', 'required' => 'required'])
        . ' ' . get_string('sis:confirm', $component), ['class' => 'd-block mb-3']);
    echo html_writer::tag('button', get_string('sis:send', $component), ['class' => 'btn btn-primary', 'type' => 'submit']);
    echo html_writer::link(new moodle_url('/my/'), get_string('cancel'), ['class' => 'btn btn-secondary mx-2']);
    echo html_writer::end_tag('form');
}
echo html_writer::end_div();
echo $OUTPUT->footer();
