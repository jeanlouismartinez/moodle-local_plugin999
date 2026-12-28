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
 * Gives back their whole text to the names that were cut.
 *
 * @package    local_plugin999
 * @copyright  2026 Jean-Louis Martinez <jeanlouis@martinez.pro>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_plugin999\local;

use core_competency\api;
use core_competency\competency;
use core_competency\competency_framework;
use core_text;
use moodle_exception;
use stdClass;

/**
 * Finds the short names of competencies and frameworks that were cut, and repairs the ones whose description holds the
 * whole text.
 *
 * Widening a column does not bring back what was cut before. The CSV import of Moodle ends a name it cuts with three
 * dots, and many files keep the whole label at the start of the description: the name is then taken from there. When the
 * text is nowhere in Moodle nothing is guessed: the name is listed, and a file can complete it ({@see completer}).
 *
 * Every change goes through the API of Moodle and is kept in a log, from which the former name can be put back.
 *
 * @package    local_plugin999
 * @copyright  2026 Jean-Louis Martinez <jeanlouis@martinez.pro>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class repairer {
    /** @var string Table of the repairs. */
    public const LOG = 'local_plugin999_repair';

    /** @var string[] The classes of the core by type of item. */
    public const TYPES = ['competency' => competency::class, 'framework' => competency_framework::class];

    /**
     * @var int The shortest beginning that is enough to recognise a name in a description without anybody looking.
     * Moodle cuts at 100 characters, at the end of a word.
     */
    private const SURE = 40;

    /** @var string What ends a paragraph: any block tag, opening or closing. */
    private const BLOCK = '~</?(?:p|div|ul|ol|li|dl|dt|dd|table|thead|tbody|tfoot|tr|td|th|h[1-6]|blockquote|pre|section|article'
        . '|hr|br)\b[^>]*>~i';

    /** @var bool[] Items being written right now, by "type/id". */
    private static $busy = [];

    /** @var int[][] Items written during this request, by type, id => id. */
    private static $touched = [];

    /**
     * Whether names are repaired without being asked. On unless it was turned off.
     *
     * @return bool
     */
    public static function enabled(): bool {
        $value = get_config('local_plugin999', 'repairnames');
        return $value === false || (bool) $value;
    }

    /**
     * Whether a name ends like one that was cut.
     *
     * @param string $name
     * @return bool
     */
    public static function is_cut(string $name): bool {
        // The import closes the tag of the language after the dots.
        return (bool) preg_match('~(\.\.\.|…)\s*(</[a-z][^>]*>\s*)*$~ui', $name);
    }

    /**
     * Whether a text goes on from a name that was cut.
     *
     * Some official labels end with dots themselves: only a text that may have been cut like the name is refused.
     *
     * @param string $name
     * @param string $text
     * @return bool
     */
    public static function goes_on(string $name, string $text): bool {
        $stem = self::stem($name);
        $text = self::fold($text);
        return $stem !== '' && str_starts_with($text, $stem)
            && (!self::is_cut($text) || core_text::strlen($text) > form_patcher::CORE_LIMIT)
            && core_text::strlen($text) > core_text::strlen($stem);
    }

    /**
     * The whole text of a name that was cut, when the first paragraph of the description holds it.
     *
     * @param string $name
     * @param string $description
     * @param int $format format of the description
     * @return string|null null when the name is not cut, or when the description does not say how it goes on
     */
    public static function whole(string $name, string $description, int $format = FORMAT_HTML): ?string {
        // Some tools cut at exactly 100 characters, and leave no dots.
        if (!self::is_cut($name) && core_text::strlen(trim($name)) !== form_patcher::CORE_LIMIT) {
            return null;
        }
        // A description in several languages would be read as one text.
        if (preg_match('~multilang|\{mlang~i', $description) || core_text::strlen(self::stem($name)) < self::SURE) {
            return null;
        }
        $text = self::first_paragraph($description, $format);
        return $text !== trim($name) && self::goes_on($name, $text) ? $text : null;
    }

    /**
     * Whether the text found by {@see whole()} may hold more than the name, or the name may be whole already.
     *
     * @param string $name
     * @param string $whole
     * @param string $description
     * @return bool true when somebody must look at it
     */
    public static function is_doubtful(string $name, string $whole, string $description): bool {
        $rest = core_text::substr(self::fold($whole), core_text::strlen(self::stem($name)));
        if (!self::is_cut($name) && !preg_match('~[\pL\pN]$~u', trim($name))) {
            return true;
        }
        if (!self::is_cut($name) && !preg_match('~^[\pL\pN]~u', $rest)) {
            // Nothing says that these 100 characters were cut: the cut must at least fall inside a word.
            return true;
        }
        // What follows a sentence, a colon, a bold label or a line break may be an explanation, or the end of the label.
        if (preg_match('~[.!?]\W*\w|\s:\s~u', $rest)) {
            return true;
        }
        foreach (preg_split(self::BLOCK, preg_replace('~<br\b[^>]*>~i', "\n", $description)) as $block) {
            if (self::first_paragraph($block) !== '') {
                return (bool) preg_match('~\S\s*\R\s*\S|</[a-z][^>]*>[^<]*\w~u', trim($block));
            }
        }
        return false;
    }

    /**
     * Whether the line breaks of a text are shown as such.
     *
     * @param string $text
     * @param int $format
     * @return bool
     */
    private static function has_lines(string $text, int $format): bool {
        return $format !== (int) FORMAT_HTML || !preg_match(self::BLOCK, $text);
    }

    /**
     * The first paragraph of a text, without its tags.
     *
     * @param string $html
     * @param int $format
     * @return string
     */
    public static function first_paragraph(string $html, int $format = FORMAT_HTML): string {
        if (self::has_lines($html, $format)) {
            $html = preg_replace('~\r\n|\r|\n~', '<br>', $html);
        }
        foreach (preg_split(self::BLOCK, $html) as $part) {
            // A plain text may hold a "<" that is not a tag: only what looks like a tag is removed.
            $text = html_entity_decode(preg_replace('~</?[a-z][^>]*>~i', '', $part), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = self::tidy($text);
            if ($text !== '') {
                return $text;
            }
        }
        return '';
    }

    /**
     * Called for every competency and framework that the core says it wrote.
     *
     * The repair is made at once, then checked at the end of the request: the core writes some items again without
     * saying so (the rules at the end of an import), and says that a framework was changed before it writes it.
     *
     * @param string $type
     * @param int $id
     */
    public static function touched(string $type, int $id): void {
        if (!self::enabled()) {
            return;
        }
        if (!self::$touched && !PHPUNIT_TEST) {
            \core_shutdown_manager::register_function([self::class, 'recheck']);
        }
        self::$touched[$type][$id] = $id;
        self::repair_quietly($type, $id);
    }

    /**
     * Checks once more the items written during this request.
     */
    public static function recheck(): void {
        $touched = self::$touched;
        self::$touched = [];
        if (!self::enabled()) {
            return;
        }
        foreach ($touched as $type => $ids) {
            foreach ($ids as $id) {
                self::repair_quietly($type, $id);
            }
        }
        // Writing sent events of its own: these items are whole now.
        self::$touched = [];
    }

    /**
     * Repairs an item if it can be, and never disturbs the page that wrote it: the scheduled task tries again.
     *
     * @param string $type
     * @param int $id
     */
    private static function repair_quietly(string $type, int $id): void {
        global $DB;
        if (isset(self::$busy["$type/$id"])) {
            return;
        }
        try {
            $item = $DB->get_record(self::TYPES[$type]::TABLE, ['id' => $id], 'id, shortname, description, descriptionformat');
            if (!$item || self::state($type, $item) !== 'repairable' || !self::can_write($type, $id)) {
                return;
            }
            self::write($type, $id, self::whole_of($item), 'description');
        } catch (\Throwable $e) {
            debugging('local_plugin999: ' . $type . ' ' . $id . ': ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Whether the current user may change an item.
     *
     * @param string $type
     * @param int $id
     * @return bool
     */
    private static function can_write(string $type, int $id): bool {
        $class = self::TYPES[$type];
        return api::is_enabled() && has_capability('moodle/competency:competencymanage', (new $class($id))->get_context());
    }

    /**
     * What can be done for a name.
     *
     * @param string $type
     * @param stdClass $item id, shortname, description, descriptionformat
     * @return string|null null when the name is not cut; repairable; check: somebody must look at the text; toolong: the whole
     *     text does not fit; kept: somebody chose this name; missing: the whole text was not found
     */
    private static function state(string $type, stdClass $item): ?string {
        $name = (string) $item->shortname;
        $whole = self::whole_of($item);
        if ($whole === null && (!self::is_cut($name) || self::is_official($item))) {
            return null;
        }
        if (self::is_kept($type, (int) $item->id, $name)) {
            return 'kept';
        }
        if ($whole === null) {
            return 'missing';
        }
        if (!self::fits($type, $whole)) {
            return 'toolong';
        }
        return self::is_doubtful($name, $whole, (string) $item->description) ? 'check' : 'repairable';
    }

    /**
     * The whole text of an item.
     *
     * @param stdClass $item shortname, description, descriptionformat
     * @return string|null
     */
    private static function whole_of(stdClass $item): ?string {
        return self::whole((string) $item->shortname, (string) $item->description, (int) $item->descriptionformat);
    }

    /**
     * Whether a name that ends with dots is the whole text of the description, dots included.
     *
     * Up to 100 characters nothing tells it from a name that was cut in both places; near 255, the other usual width, neither.
     *
     * @param stdClass $item shortname, description, descriptionformat
     * @return bool
     */
    private static function is_official(stdClass $item): bool {
        $length = core_text::strlen($item->shortname);
        return $length > form_patcher::CORE_LIMIT && ($length < 235 || $length > 255)
            && self::tidy($item->shortname) === self::first_paragraph(
                (string) $item->description,
                (int) $item->descriptionformat
            );
    }

    /**
     * Whether somebody put this very name back after a repair.
     *
     * @param string $type
     * @param int $id
     * @param string $name
     * @return bool
     */
    private static function is_kept(string $type, int $id, string $name): bool {
        $last = self::last_log($type, $id);
        return $last && $last->timeundone && $last->oldname === $name;
    }

    /**
     * Whether a name can be written as it is.
     *
     * @param string $type
     * @param string $name
     * @return bool
     */
    public static function fits(string $type, string $name): bool {
        global $DB;
        $columns = $DB->get_columns(self::TYPES[$type]::TABLE);
        return core_text::strlen($name) <= min(widener::TARGET, (int) $columns['shortname']->max_length)
            && clean_param($name, PARAM_TEXT) === $name;
    }

    /**
     * Every name that was cut.
     *
     * @param int $frameworkid 0 for all the frameworks
     * @return stdClass[] type, id, frameworkid, code, name, whole (null when unknown), state
     */
    public static function cut_names(int $frameworkid = 0): array {
        global $DB;
        $found = [];
        foreach (array_keys(self::TYPES) as $type) {
            $where = '(' . $DB->sql_like('shortname', ':dots') . ' OR ' . $DB->sql_like('shortname', ':ellipsis')
                . ' OR ' . $DB->sql_length('shortname') . ' = ' . form_patcher::CORE_LIMIT . ')';
            $params = ['dots' => '%...%', 'ellipsis' => '%…%'];
            $owner = $type === 'competency' ? 'competencyframeworkid' : 'id';
            if ($frameworkid) {
                $where .= " AND $owner = :frameworkid";
                $params['frameworkid'] = $frameworkid;
            }
            $rows = $DB->get_recordset_select(
                self::TYPES[$type]::TABLE,
                $where,
                $params,
                "$owner, idnumber, id",
                "id, shortname, description, descriptionformat, idnumber, $owner AS frameworkid"
            );
            foreach ($rows as $row) {
                if ($state = self::state($type, $row)) {
                    $found[] = (object) ['type' => $type, 'id' => (int) $row->id, 'frameworkid' => (int) $row->frameworkid,
                        'code' => (string) $row->idnumber, 'name' => $row->shortname, 'state' => $state,
                        'whole' => self::whole_of($row)];
                }
            }
            $rows->close();
        }
        return $found;
    }

    /**
     * Repairs every name that can be, and counts the others.
     *
     * @param bool $checkonly True to count without changing anything.
     * @param int $frameworkid 0 for all the frameworks
     * @param bool $doubtful True when somebody looked at the doubtful texts and accepts them.
     * @return stdClass repairable (left to repair), repaired, check, missing, toolong, kept, errors (messages)
     */
    public static function run(bool $checkonly = false, int $frameworkid = 0, bool $doubtful = false): stdClass {
        $counts = (object) ['repairable' => 0, 'repaired' => 0, 'check' => 0, 'missing' => 0, 'toolong' => 0, 'kept' => 0,
            'errors' => []];
        foreach (self::cut_names($frameworkid) as $item) {
            if ($checkonly || !($item->state === 'repairable' || ($doubtful && $item->state === 'check'))) {
                $counts->{$item->state}++;
                continue;
            }
            try {
                self::write($item->type, $item->id, $item->whole, 'description');
                $counts->repaired++;
            } catch (\Throwable $e) {
                $counts->{$item->state}++;
                $counts->errors[] = $item->code . ': ' . $e->getMessage();
            }
        }
        return $counts;
    }

    /**
     * Writes a name through the API of Moodle, and keeps the former one.
     *
     * @param string $type
     * @param int $id
     * @param string $name
     * @param string $source description or file
     */
    public static function write(string $type, int $id, string $name, string $source): void {
        global $DB;
        if (!self::fits($type, $name)) {
            throw new moodle_exception('errornamefit', 'local_plugin999');
        }
        $old = self::rename($type, $id, $name);
        $last = self::last_log($type, $id);
        if ($last && !$last->timeundone && $last->oldname === $old && $last->newname === $name) {
            // The core wrote the cut name back without saying so: it is the same repair.
            return;
        }
        $DB->insert_record(self::LOG, (object) ['itemtype' => $type, 'itemid' => $id, 'oldname' => $old, 'newname' => $name,
            'source' => $source, 'timecreated' => time(), 'timeundone' => 0]);
    }

    /**
     * Writes the text of the description, once somebody looked at it.
     *
     * @param string $type
     * @param int $id
     */
    public static function accept(string $type, int $id): void {
        $item = self::item($type, $id);
        $whole = self::whole_of($item);
        if ($whole !== null) {
            self::write($type, $id, $whole, 'description');
        }
    }

    /**
     * Says that a name is right as it is: it is then left alone.
     *
     * @param string $type
     * @param int $id
     */
    public static function keep(string $type, int $id): void {
        self::log_kept($type, $id, self::item($type, $id)->shortname);
    }

    /**
     * Remembers that somebody chose a name.
     *
     * @param string $type
     * @param int $id
     * @param string $name
     * @return int
     */
    private static function log_kept(string $type, int $id, string $name): int {
        global $DB;
        return $DB->insert_record(self::LOG, (object) ['itemtype' => $type, 'itemid' => $id, 'oldname' => $name,
            'newname' => $name, 'source' => 'kept', 'timecreated' => time(), 'timeundone' => time()]);
    }

    /**
     * A competency or a framework, as it is in the database.
     *
     * @param string $type
     * @param int $id
     * @return stdClass
     */
    private static function item(string $type, int $id): stdClass {
        global $DB;
        if (!isset(self::TYPES[$type])) {
            throw new \coding_exception('Unknown type of item');
        }
        return $DB->get_record(self::TYPES[$type]::TABLE, ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * The last repair of an item.
     *
     * @param string $type
     * @param int $id
     * @return stdClass|false
     */
    private static function last_log(string $type, int $id) {
        global $DB;
        $rows = $DB->get_records(self::LOG, ['itemtype' => $type, 'itemid' => $id], 'id DESC', '*', 0, 1);
        return reset($rows);
    }

    /**
     * Puts back the name an item had before a repair. It is then left alone.
     *
     * @param int $logid
     */
    public static function put_back(int $logid): void {
        global $DB;
        $log = $DB->get_record(self::LOG, ['id' => $logid, 'timeundone' => 0], '*', MUST_EXIST);
        $name = $DB->get_field(self::TYPES[$log->itemtype]::TABLE, 'shortname', ['id' => $log->itemid]);
        if ($name !== $log->newname) {
            throw new moodle_exception('errornamechanged', 'local_plugin999');
        }
        // Said first, and last in the log: writing the cut name sends the event that repairs it.
        $DB->set_field(self::LOG, 'timeundone', time(), ['id' => $logid]);
        $keptid = self::log_kept($log->itemtype, (int) $log->itemid, $log->oldname);
        try {
            self::rename($log->itemtype, (int) $log->itemid, $log->oldname);
        } catch (\Throwable $e) {
            $DB->set_field(self::LOG, 'timeundone', 0, ['id' => $logid]);
            $DB->delete_records(self::LOG, ['id' => $keptid]);
            throw $e;
        }
    }

    /**
     * Changes the name of an item, and nothing else.
     *
     * @param string $type
     * @param int $id
     * @param string $name
     * @return string the former name
     */
    private static function rename(string $type, int $id, string $name): string {
        $class = self::TYPES[$type];
        $record = (new $class($id))->to_record();
        $old = $record->shortname;
        $record->shortname = $name;
        // The event of this very change must not start a second one: for a framework it is sent before anything is written.
        self::$busy["$type/$id"] = true;
        try {
            if ($type === 'competency') {
                api::update_competency($record);
            } else {
                api::update_framework($record);
            }
        } finally {
            unset(self::$busy["$type/$id"]);
        }
        return $old;
    }

    /**
     * Counts as rows of the report of the settings page, of the scheduled task and of the command line.
     *
     * @param stdClass $counts what run() returned
     * @return array[] Rows as {@see widener::run()}.
     */
    public static function report(stdClass $counts): array {
        $rows = [];
        $statuses = ['repaired' => widener::FIXED, 'repairable' => self::enabled() ? widener::TODO : widener::NOTICE,
            'check' => widener::NOTICE, 'missing' => widener::NOTICE, 'toolong' => widener::NOTICE, 'kept' => widener::NOTICE];
        foreach ($statuses as $key => $status) {
            if ($counts->$key) {
                $rows[] = ['table' => 'names', 'status' => $status, 'message' => widener::msg('names' . $key, $counts->$key)];
            }
        }
        foreach ($counts->errors as $error) {
            $rows[] = ['table' => 'names', 'status' => widener::ERROR, 'message' => $error];
        }
        return $rows ?: [['table' => 'names', 'status' => widener::OK, 'message' => widener::msg('namesok')]];
    }

    /**
     * The beginning that is left of a cut name.
     *
     * @param string $name
     * @return string
     */
    private static function stem(string $name): string {
        return self::fold(preg_replace('~\s*(\.\.\.|…)\s*$~u', '', $name));
    }

    /**
     * A text with single spaces.
     *
     * @param string $text
     * @return string
     */
    private static function tidy(string $text): string {
        return trim(preg_replace('~[\s\x{00a0}\x{202f}\x{2007}\x{200b}\x{feff}]+~u', ' ', $text) ?? '');
    }

    /**
     * A text made comparable: spaces, apostrophes and dashes are typed in several ways.
     *
     * @param string $text
     * @return string
     */
    private static function fold(string $text): string {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return strtr(self::tidy($text), ['’' => "'", '‘' => "'", 'ʼ' => "'", '–' => '-', '—' => '-', '‑' => '-', "\u{ad}" => '']);
    }
}
