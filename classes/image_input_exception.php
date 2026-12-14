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
 * An attached image was refused (8.7.0, issue #384).
 *
 * A refusal, not a failure: it extends chat_refused_exception, so a turn stopped by it is stored as 'blocked' and
 * audited as chat_blocked, never counted as a provider error. The message is what the learner reads: the reason in
 * plain words, then how to carry on in text. $reason is a short code (see image_input::REASONS) for the audit row
 * and the browser; it never carries image data.
 *
 * @package    local_ai_course_assistant
 * @copyright  2026 Tom Caswell / Saylor University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class image_input_exception extends provider\chat_refused_exception {
    /** @var string One of image_input::REASONS. */
    public string $reason;

    /**
     * Constructor.
     *
     * @param string $reason One of image_input::REASONS.
     */
    public function __construct(string $reason) {
        $this->reason = in_array($reason, image_input::REASONS, true) ? $reason : 'unreadable';
        parent::__construct(image_input::refusal_text($this->reason));
    }
}
