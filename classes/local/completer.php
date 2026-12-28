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
 * Completes the names that were cut with the texts of a file.
 *
 * @package    local_plugin999
 * @copyright  2026 Jean-Louis Martinez <jeanlouis@martinez.pro>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_plugin999\local;

use core_text;
use moodle_exception;
use stdClass;

/**
 * Reads a CSV file holding the ID number and the whole label of competencies, and completes the names that were cut.
 *
 * Only a name that was cut is changed, and only by a text that goes on from it: a wrong file changes nothing.
 *
 * @package    local_plugin999
 * @copyright  2026 Jean-Louis Martinez <jeanlouis@martinez.pro>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class completer {
    /** @var string[] Headings of the column of the ID number, folded. */
    private const CODES = ['code', 'id number', 'idnumber', 'rang', "numero d'identification"];

    /** @var string[] Headings of the column of the label, folded, the best one first. */
    private const NAMES = ['intitule complet', 'whole name', 'intitule', 'nom court', 'nom abrege', 'short name', 'shortname',
        'nom', 'name'];

    /**
     * What a file would change in a framework. Nothing is written.
     *
     * @param int $frameworkid
     * @param string $content
     * @return stdClass changes (items with newname), refused (code, name, text, reason: other, toolong, unknown, twice,
     *     columns, lines, check), unchanged (number of lines whose name is not cut)
     */
    public static function plan(int $frameworkid, string $content): stdClass {
        global $DB;
        $plan = (object) ['changes' => [], 'refused' => [], 'unchanged' => 0];
        $fields = 'id, idnumber, shortname';
        $framework = $DB->get_record('competency_framework', ['id' => $frameworkid], $fields, MUST_EXIST);
        $known = $DB->get_records('competency', ['competencyframeworkid' => $frameworkid], 'id', $fields);
        $items = [];
        foreach (['framework' => [$framework], 'competency' => $known] as $type => $rows) {
            foreach ($rows as $row) {
                // A framework and one of its competencies may bear the same ID number.
                $items[(string) $row->idnumber][$type] = (object) ['type' => $type, 'id' => (int) $row->id,
                    'code' => (string) $row->idnumber, 'name' => (string) $row->shortname];
            }
        }
        foreach (self::read($content) as $line) {
            $found = $items[$line->code] ?? [];
            if ($line->type !== null) {
                $found = array_intersect_key($found, [$line->type => true]);
            }
            $cut = array_filter($found, fn($item) => repairer::is_cut($item->name)
                || (core_text::strlen($item->name) === form_patcher::CORE_LIMIT && repairer::goes_on($item->name, $line->text)));
            // Several names bear this code: the text says which one it completes.
            $fitting = array_filter($cut, fn($item) => repairer::goes_on($item->name, $line->text));
            $item = reset($fitting) ?: reset($cut);
            $line->name = $item->name ?? '';
            if (!$found) {
                $line->reason = 'unknown';
            } else if (!$item || $line->text === $item->name) {
                $plan->unchanged++;
                continue;
            } else if ($line->reason === '' && count($fitting) > 1) {
                $line->reason = 'twice';
            } else if ($line->reason === '' && !$fitting) {
                $line->reason = 'other';
            } else if ($line->reason === '' && !repairer::fits($item->type, $line->text)) {
                $line->reason = 'toolong';
            }
            if ($line->reason !== '') {
                $plan->refused[] = $line;
                continue;
            }
            $item->newname = $line->text;
            $plan->changes[] = $item;
        }
        return $plan;
    }

    /**
     * The list of the names that a file must complete, ready to be filled in and uploaded.
     *
     * @param stdClass[] $cut what {@see repairer::cut_names()} returned
     * @return string[][] the headings, then the lines
     */
    public static function to_complete(array $cut): array {
        $rows = [[get_string('colcode', 'local_plugin999'), get_string('colname', 'local_plugin999'),
            get_string('colwhole', 'local_plugin999'), 'Is framework']];
        foreach ($cut as $item) {
            // Neither what is repaired without a file, nor the names that somebody chose.
            if (!in_array($item->state, ['repairable', 'kept'], true)) {
                $rows[] = [$item->code, $item->name, (string) $item->whole, $item->type === 'framework' ? '1' : ''];
            }
        }
        return $rows;
    }

    /**
     * Completes the names.
     *
     * @param int $frameworkid
     * @param string $content
     * @return int number of names completed
     */
    public static function apply(int $frameworkid, string $content): int {
        $changes = self::plan($frameworkid, $content)->changes;
        foreach ($changes as $item) {
            repairer::write($item->type, $item->id, $item->newname, 'file');
        }
        return count($changes);
    }

    /**
     * Reads the file.
     *
     * @param string $content
     * @return stdClass[] code, type (null when the file does not say), text, reason (why the line cannot be used, or '')
     */
    private static function read(string $content): array {
        $content = self::decode($content);
        if (substr_count($content, '"') % 2) {
            // The reader would take the lines after a missing quote for the end of a label.
            throw new moodle_exception('errorfilequotes', 'local_plugin999');
        }
        foreach ([';', ',', "\t"] as $delimiter) {
            $lines = self::lines($content, $delimiter);
            $heads = array_map([self::class, 'heading'], $lines[0] ?? []);
            $code = self::column($heads, array_merge(self::CODES, [self::heading(get_string('idnumber', 'tool_lpimportcsv'))]));
            $name = self::column($heads, array_merge(self::NAMES, [self::heading(get_string('shortname', 'tool_lpimportcsv'))]));
            if ($code !== null && $name !== null) {
                break;
            }
        }
        if ($code === null || $name === null) {
            throw new moodle_exception('errorfilecolumns', 'local_plugin999');
        }
        $description = self::column($heads, ['description', self::heading(get_string('description', 'tool_lpimportcsv'))]);
        $isframework = self::column($heads, ['is framework', self::heading(get_string('isframework', 'tool_lpimportcsv'))]);
        $read = [];
        foreach (array_slice($lines, 1) as $cells) {
            $key = trim((string) ($cells[$code] ?? ''));
            $label = trim((string) ($cells[$name] ?? ''));
            if ($key === '' || $label === '') {
                continue;
            }
            $text = repairer::first_paragraph($label);
            // The import files of Moodle often hold the cut name too, and the whole one in the description.
            $html = (string) ($cells[$description ?? -1] ?? '');
            $whole = repairer::is_cut($text) ? repairer::whole($text, $html) : null;
            $doubt = $whole !== null && repairer::is_doubtful($text, $whole, $html);
            $text = $whole ?? $text;
            $type = $isframework === null ? null : (trim((string) ($cells[$isframework] ?? '')) ? 'framework' : 'competency');
            $line = (object) ['code' => $key, 'type' => $type, 'text' => $text, 'reason' => ''];
            if (implode('', array_slice($cells, count($heads))) !== '') {
                $line->reason = 'columns';
            } else if (preg_match('~\R~u', $label)) {
                $line->reason = 'lines';
            } else if ($doubt) {
                $line->reason = 'check';
            } else if (isset($read["$key/$type"]) && $read["$key/$type"]->text !== $text) {
                $read["$key/$type"]->reason = 'twice';
                continue;
            }
            $read["$key/$type"] = $line;
        }
        return array_values($read);
    }

    /**
     * The file as UTF-8. A file that would give wrong letters is refused.
     *
     * @param string $content
     * @return string
     */
    private static function decode(string $content): string {
        $content = preg_replace('~^\xEF\xBB\xBF~', '', $content);
        if (mb_check_encoding($content, 'UTF-8')) {
            return $content;
        }
        // What Excel writes on a French or English computer. Not when some letters are UTF-8 already.
        $mixed = preg_match('~\xC3[\x80-\xBF]|\xC5[\x92\x93]|\xE2\x80[\x80-\xBF]~', $content);
        $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        // Letters that no label holds: they are the accents of another encoding (MS-DOS, old Mac).
        if ($mixed || preg_match('~[‚ƒ„†‡ˆ‰Š‹Žš›ž\x{80}-\x{9f}]~u', $content)) {
            throw new moodle_exception('errorfileencoding', 'local_plugin999');
        }
        return $content;
    }

    /**
     * The lines of a CSV text.
     *
     * @param string $content
     * @param string $delimiter
     * @return string[][]
     */
    private static function lines(string $content, string $delimiter): array {
        $handle = fopen('php://temp', 'w+');
        fwrite($handle, $content);
        rewind($handle);
        $lines = [];
        while (($line = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            if ($line !== [null]) {
                $lines[] = $line;
            }
        }
        fclose($handle);
        return $lines;
    }

    /**
     * A heading made comparable.
     *
     * @param string|null $text
     * @return string
     */
    private static function heading(?string $text): string {
        return trim(str_replace('’', "'", core_text::strtolower(core_text::specialtoascii((string) $text))));
    }

    /**
     * The first column that bears one of the headings.
     *
     * @param string[] $heads
     * @param string[] $names
     * @return int|null
     */
    private static function column(array $heads, array $names): ?int {
        foreach ($names as $name) {
            $index = array_search($name, $heads, true);
            if ($index !== false) {
                return $index;
            }
        }
        return null;
    }
}
