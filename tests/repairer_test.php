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

namespace local_plugin999;

use core_competency\api;
use core_competency\competency;
use core_competency\competency_framework;
use local_plugin999\local\completer;
use local_plugin999\local\repairer;

/**
 * Names that were cut: repaired from the description, listed, completed with a file, put back.
 *
 * @package    local_plugin999
 * @copyright  2026 Jean-Louis Martinez <jeanlouis@martinez.pro>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(repairer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(completer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(observer::class)]
final class repairer_test extends \advanced_testcase {
    /** @var string A published label of 139 characters. */
    private const WHOLE = 'Rechercher, traiter et transmettre les données pertinentes pour assurer la continuité et la traçabilité'
        . ' des soins et des activités de la journée';

    /** @var string The same, as the CSV import of Moodle cuts it. */
    private const CUT = 'Rechercher, traiter et transmettre les données pertinentes pour assurer la continuité et la ...';

    /** @var int */
    private int $frameworkid;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        // The events reach the plugin once the transaction is over: the tests must not run in one.
        $this->preventResetByRollback();
        $this->setAdminUser();
        $this->frameworkid = (int) $this->getDataGenerator()->get_plugin_generator('core_competency')
            ->create_framework(['shortname' => 'Diplôme', 'idnumber' => 'DIP'])->get('id');
    }

    /**
     * Creates a competency.
     *
     * @param string $code
     * @param string $name
     * @param string $description
     * @param int $parentid
     * @return int
     */
    private function competency(string $code, string $name, string $description = '', int $parentid = 0): int {
        return (int) api::create_competency((object) ['competencyframeworkid' => $this->frameworkid, 'idnumber' => $code,
            'shortname' => $name, 'description' => $description, 'descriptionformat' => FORMAT_HTML,
            'parentid' => $parentid])->get('id');
    }

    /**
     * Creates a competency while the automatic repair is off.
     *
     * @param string $code
     * @param string $name
     * @param string $description
     * @return int
     */
    private function old_competency(string $code, string $name, string $description = ''): int {
        set_config('repairnames', 0, 'local_plugin999');
        $id = $this->competency($code, $name, $description);
        repairer::recheck();
        set_config('repairnames', 1, 'local_plugin999');
        return $id;
    }

    /**
     * The name of a competency in the database.
     *
     * @param int $id
     * @return string
     */
    private function shortname(int $id): string {
        return (new competency($id))->get('shortname');
    }

    /**
     * Names and descriptions, and what comes out.
     *
     * @return array[]
     */
    public static function whole_provider(): array {
        $w = self::WHOLE;
        $c = self::CUT;
        return [
            'cut by Moodle' => [$c, "<p>$w</p>", $w],
            'one character for the dots' => [str_replace(' ...', '…', $c), "<p>$w</p><p>Suite</p>", $w],
            'cut inside a word' => [substr($c, 0, -6) . '...', $w, $w],
            'typographic marks' => [
                'L’accompagnement de la personne dans les actes de la vie quotidienne ...',
                "<div>L'accompagnement de la\u{a0}personne&nbsp;dans les actes de la vie quotidienne et sociale</div>",
                "L'accompagnement de la personne dans les actes de la vie quotidienne et sociale"],
            'exactly 100 characters, without dots' => [\core_text::substr($w, 0, 100), "<p>$w</p>", $w],
            'line break' => [$c, "$w<br />Détail", $w],
            'not cut' => ['Transmettre', '<p>Transmettre les données du jour à toute l’équipe de soins</p>', null],
            'another text' => [$c, '<p>Autre chose</p>', null],
            'no description' => [$c, '', null],
            'nothing more in the description' => [$c, '<p>' . substr($c, 0, -4) . '</p>', null],
            'cut in the description too' => [$c, "<p>$c</p>", null],
            'too short to be sure' => ['Exemples ...', '<p>Exemples de travaux de la personne</p>', null],
            'official text that ends with dots' => [$c, "<p>$w, et d’autres soins…</p>", "$w, et d’autres soins…"],
            'list after the label' => [$c, "$w<ul><li>Recueillir</li></ul>", $w],
            'paragraph inside a block' => [$c, "<div>$w<p>Détail</p></div>", $w],
            'definition list' => [$c, "<dl><dt>$w</dt><dd>Détail</dd></dl>", $w],
            'words in bold' => [$c, '<p><b>Rechercher</b>, traiter' . substr($w, 19) . '</p>', $w],
            'lines of a plain text' => [$c, "$w\nCritères : le dossier est à jour", $w],
            'line break inside the tags' => [$c, '<p>' . str_replace(' soins', "\nsoins", $w) . '</p>', $w],
            'several languages' => [$c, '<span lang="fr" class="multilang">' . $w . '</span>', null],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('whole_provider')]
    public function test_whole(string $name, string $description, ?string $expected): void {
        $this->assertSame($expected, repairer::whole($name, $description));
    }

    /**
     * Descriptions that go on from the name, but may hold more than the name.
     *
     * @return array[]
     */
    public static function doubt_provider(): array {
        $w = self::WHOLE;
        $c = self::CUT;
        $hundred = \core_text::substr($w, 0, 98) . 'xx';
        return [
            'nothing to doubt' => [$c, "<p>$w</p>", false],
            'explained in the same paragraph' => [$c, "<p>$w. Le candidat explique ses choix.</p>", true],
            'a plain text in several lines' => [$c, "$w\nCritères : le dossier est à jour", true],
            'a line break in the label' => [$c, '<p>' . str_replace(' des soins', '<br />des soins', $w) . '</p>', true],
            'explained after a bold label' => [$c, "<p><strong>$w</strong> Le candidat explique</p>", true],
            'explained right after the tag' => [$c, "<p><strong>$w.</strong>Le candidat explique</p>", true],
            'explained after a colon' => [$c, "<p>$w : le candidat explique ses choix</p>", true],
            'explained after a dash' => [$c, "<p>$w. - Le candidat explique</p>", true],
            'explained on the next line, before a list' => [$c, "$w\nCritères : dossier\n<ul><li>x</li></ul>", true],
            'only a full stop at the end' => [$c, "<p>$w.</p>", false],
            '100 characters, cut inside a word' => [\core_text::substr($w, 0, 100), "<p>$w</p>", false],
            '100 characters that may be whole' => [$hundred, "<p>$hundred : explication</p>", true],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('doubt_provider')]
    public function test_a_doubtful_text_waits_for_somebody(string $name, string $description, bool $doubt): void {
        $this->assertNotNull(repairer::whole($name, $description));
        $id = $this->competency('C1', $name, $description);
        repairer::run();
        $this->assertSame($doubt, $this->shortname($id) === $name);
        $this->assertSame($doubt ? 1 : 0, repairer::run()->check);
        repairer::accept('competency', $id);
        $this->assertSame(repairer::whole($name, $description), $this->shortname($id));
    }

    public function test_every_doubtful_text_of_a_framework_can_be_accepted(): void {
        $id = $this->competency('C1', self::CUT, '<p>' . self::WHOLE . '. Le candidat explique ses choix.</p>');
        $this->assertSame(1, repairer::run(false, $this->frameworkid, true)->repaired);
        $this->assertSame(self::WHOLE . '. Le candidat explique ses choix.', $this->shortname($id));
    }

    public function test_a_name_that_really_ends_with_dots_can_be_kept(): void {
        $name = 'Intervenir dans le cadre de conférences, colloques…';
        $id = $this->competency('C1', $name, "<p>$name</p>");
        $this->assertSame(1, repairer::run()->missing);
        repairer::keep('competency', $id);
        $run = repairer::run();
        $this->assertSame([0, 1], [$run->missing, $run->kept]);
        $this->assertSame($name, $this->shortname($id));
    }

    public function test_a_long_official_text_that_ends_with_dots_is_not_listed_once_repaired(): void {
        $id = $this->competency('C1', self::CUT, '<p>' . self::WHOLE . ', et d’autres soins…</p>');
        $this->assertSame(self::WHOLE . ', et d’autres soins…', $this->shortname($id));
        $this->assertSame([], repairer::cut_names());
    }

    public function test_a_name_in_several_languages_is_listed(): void {
        $this->competency('C1', '<span lang="fr" class="multilang">' . self::CUT . '</span>');
        $this->assertSame(['missing'], array_column(repairer::cut_names(), 'state'));
    }

    public function test_a_repair_is_logged_once(): void {
        global $DB;
        // A framework: the core sends the event before it writes.
        set_config('repairnames', 0, 'local_plugin999');
        $record = (new competency_framework($this->frameworkid))->to_record();
        $record->shortname = self::CUT;
        $record->description = '<p>' . self::WHOLE . '</p>';
        api::update_framework($record);
        set_config('repairnames', 1, 'local_plugin999');
        $this->assertSame(1, repairer::run()->repaired);
        $this->assertSame(1, $DB->count_records(repairer::LOG, ['itemtype' => 'framework']));
        // A competency that the core writes back without an event.
        $id = $this->competency('C1', self::CUT, '<p>' . self::WHOLE . '</p>');
        $DB->set_field('competency', 'shortname', self::CUT, ['id' => $id]);
        repairer::recheck();
        $this->assertSame(self::WHOLE, $this->shortname($id));
        $this->assertSame(1, $DB->count_records(repairer::LOG, ['itemtype' => 'competency']));
    }

    public function test_only_the_framework_that_is_shown_is_repaired(): void {
        $id = $this->old_competency('C1', self::CUT, '<p>' . self::WHOLE . '</p>');
        $other = $this->getDataGenerator()->get_plugin_generator('core_competency')->create_framework();
        $this->assertSame(0, repairer::run(false, (int) $other->get('id'))->repaired);
        $this->assertSame(self::CUT, $this->shortname($id));
    }

    /**
     * Files that would write a wrong name.
     *
     * @return array[]
     */
    public static function bad_file_provider(): array {
        $w = self::WHOLE;
        return [
            'delimiter in the label, without quotes' => ["code;intitulé\nC1;$w; et de la nuit\n", 'columns'],
            'label in several lines' => ["code;intitulé\nC1;\"$w\nC2;Autre\nC3;Encore\"\n", 'lines'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('bad_file_provider')]
    public function test_a_line_that_is_not_sure_is_refused(string $csv, string $reason): void {
        $this->old_competency('C1', self::CUT);
        $plan = completer::plan($this->frameworkid, $csv);
        $this->assertSame([[], [$reason]], [$plan->changes, array_column($plan->refused, 'reason')]);
    }

    /**
     * Files that cannot be read.
     *
     * @return array[]
     */
    public static function unreadable_file_provider(): array {
        $w = self::WHOLE;
        return [
            'missing quote' => ["code;intitulé\nC1;\"$w\nC2;Autre\n"],
            'one bad byte' => ["code;nom\nC1;$w\nC2;caf\xE9\n"],
            'written for MS-DOS' => [mb_convert_encoding("code;nom\nC1;$w\n", 'CP850', 'UTF-8')],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('unreadable_file_provider')]
    public function test_a_damaged_file_is_refused(string $csv): void {
        $this->expectException(\moodle_exception::class);
        completer::plan($this->frameworkid, $csv);
    }

    public function test_a_framework_and_a_competency_with_the_same_code(): void {
        $id = $this->old_competency('DIP', self::CUT);
        $csv = "ID number,Short name,Is framework\nDIP,Diplôme,1\nDIP,\"" . self::WHOLE . "\",\n";
        $this->assertSame(1, completer::apply($this->frameworkid, $csv));
        $this->assertSame(self::WHOLE, $this->shortname($id));
    }

    public function test_a_file_completes_a_name_cut_without_dots(): void {
        $id = $this->competency('C1', \core_text::substr(self::WHOLE, 0, 100));
        $this->assertSame(1, completer::apply($this->frameworkid, "code;intitulé\nC1;" . self::WHOLE . "\n"));
        $this->assertSame(self::WHOLE, $this->shortname($id));
    }

    public function test_a_name_cut_at_the_creation_is_repaired_at_once(): void {
        global $DB;
        $id = $this->competency('C1', self::CUT, '<p>' . self::WHOLE . '</p>');
        $this->assertSame(self::WHOLE, $this->shortname($id));
        // Nothing else changed, and the former name is kept.
        $this->assertSame('<p>' . self::WHOLE . '</p>', (new competency($id))->get('description'));
        $log = $DB->get_record(repairer::LOG, ['itemid' => $id], '*', MUST_EXIST);
        $this->assertSame([self::CUT, self::WHOLE, 'competency', 'description'], [$log->oldname, $log->newname, $log->itemtype,
            $log->source]);
    }

    public function test_a_name_cut_at_an_update_is_repaired_at_once(): void {
        $id = $this->competency('C1', 'Transmettre', '<p>' . self::WHOLE . '</p>');
        $record = (new competency($id))->to_record();
        $record->shortname = self::CUT;
        api::update_competency($record);
        $this->assertSame(self::WHOLE, $this->shortname($id));
    }

    public function test_the_end_of_the_request_repairs_what_the_core_wrote_back_without_an_event(): void {
        // The CSV import keeps the competency in memory, and writes it again with its rule: no event is sent.
        $competency = api::create_competency((object) ['competencyframeworkid' => $this->frameworkid, 'idnumber' => 'C1',
            'shortname' => self::CUT, 'description' => '<p>' . self::WHOLE . '</p>', 'descriptionformat' => FORMAT_HTML,
            'parentid' => 0]);
        $competency->update();
        $this->assertSame(self::CUT, $this->shortname($competency->get('id')));
        repairer::recheck();
        $this->assertSame(self::WHOLE, $this->shortname($competency->get('id')));
    }

    public function test_a_framework_is_repaired_too(): void {
        $framework = new competency_framework($this->frameworkid);
        $record = $framework->to_record();
        $record->shortname = self::CUT;
        $record->description = '<p>' . self::WHOLE . '</p>';
        // The core sends the event before it writes.
        api::update_framework($record);
        repairer::recheck();
        $after = (new competency_framework($this->frameworkid))->to_record();
        $this->assertSame(self::WHOLE, $after->shortname);
        foreach (['idnumber', 'scaleid', 'scaleconfiguration', 'taxonomies', 'visible', 'contextid'] as $field) {
            $this->assertEquals($record->$field, $after->$field, $field);
        }
    }

    public function test_the_hourly_run_repairs_the_old_ones_and_counts_the_others(): void {
        $repairable = $this->old_competency('C1', self::CUT, '<p>' . self::WHOLE . '</p>');
        $missing = $this->old_competency('C2', self::CUT);
        $long = $this->old_competency('C3', self::CUT, '<p>' . self::WHOLE . str_repeat(' et la suite', 100) . '</p>');
        $fine = $this->old_competency('C4', 'Transmettre');
        $this->assertSame(self::CUT, $this->shortname($repairable));

        $check = repairer::run(true);
        $this->assertSame([1, 0, 1, 1], [$check->repairable, $check->repaired, $check->missing, $check->toolong]);
        $this->assertSame(self::CUT, $this->shortname($repairable));

        $this->expectOutputRegex('~1~');
        (new task\widen_columns())->execute();
        $this->assertSame(self::WHOLE, $this->shortname($repairable));
        $this->assertSame(self::CUT, $this->shortname($missing));
        $this->assertSame(self::CUT, $this->shortname($long));
        $this->assertSame('Transmettre', $this->shortname($fine));
        $after = repairer::run();
        $this->assertSame([0, 0, 1, 1], [$after->repairable, $after->repaired, $after->missing, $after->toolong]);
    }

    public function test_nothing_is_repaired_while_the_setting_is_off(): void {
        $id = $this->old_competency('C1', self::CUT, '<p>' . self::WHOLE . '</p>');
        set_config('repairnames', 0, 'local_plugin999');
        $this->expectOutputRegex('~.~');
        (new task\widen_columns())->execute();
        $this->assertSame(self::CUT, $this->shortname($id));
    }

    public function test_the_repair_is_on_from_the_start(): void {
        unset_config('repairnames', 'local_plugin999');
        $this->assertTrue(repairer::enabled());
    }

    public function test_a_name_put_back_stays_as_it_was(): void {
        global $DB;
        $id = $this->competency('C1', self::CUT, '<p>' . self::WHOLE . '</p>');
        repairer::put_back((int) $DB->get_field(repairer::LOG, 'id', ['itemid' => $id]));
        $this->assertSame(self::CUT, $this->shortname($id));
        repairer::recheck();
        $run = repairer::run();
        $this->assertSame([0, 1], [$run->repaired, $run->kept]);
        $this->assertSame(self::CUT, $this->shortname($id));
    }

    public function test_an_older_repair_put_back_stays_too(): void {
        global $DB;
        $id = $this->competency('C1', self::CUT, '<p>' . self::WHOLE . '</p>');
        $record = (new competency($id))->to_record();
        $record->shortname = \core_text::substr(self::WHOLE, 0, 70) . '...';
        api::update_competency($record);
        $this->assertSame(self::WHOLE, $this->shortname($id));
        $logs = array_keys($DB->get_records(repairer::LOG, ['itemid' => $id], 'id'));
        $this->assertCount(2, $logs);
        repairer::put_back($logs[0]);
        repairer::recheck();
        repairer::run();
        $this->assertSame(self::CUT, $this->shortname($id));
    }

    public function test_a_name_changed_since_is_not_put_back(): void {
        global $DB;
        $id = $this->competency('C1', self::CUT, '<p>' . self::WHOLE . '</p>');
        $record = (new competency($id))->to_record();
        $record->shortname = 'Choisi par une personne';
        api::update_competency($record);
        $this->expectException(\moodle_exception::class);
        repairer::put_back((int) $DB->get_field(repairer::LOG, 'id', ['itemid' => $id]));
    }

    public function test_someone_without_the_right_changes_nothing_by_the_event(): void {
        $id = $this->old_competency('C1', self::CUT, '<p>' . self::WHOLE . '</p>');
        $this->setUser($this->getDataGenerator()->create_user());
        \core\event\competency_updated::create_from_competency(new competency($id))->trigger();
        $this->assertSame(self::CUT, $this->shortname($id));
        $this->assertDebuggingNotCalled();
    }

    public function test_a_file_completes_what_the_description_does_not_hold(): void {
        $c1 = $this->old_competency('C1', self::CUT);
        $c2 = $this->old_competency('C2', self::CUT);
        $c3 = $this->old_competency('C3', 'Transmettre');
        $c4 = $this->old_competency('C4', self::CUT);
        $csv = "code;intitulé complet\nC1;\"" . self::WHOLE . "\"\nC2;Un tout autre texte\nC3;Transmettre autrement\nC9;Inconnu\n"
            . 'C4;' . self::WHOLE . str_repeat(' suite', 200) . "\n";
        $plan = completer::plan($this->frameworkid, $csv);
        $this->assertSame([self::WHOLE], array_column($plan->changes, 'newname'));
        $this->assertEqualsCanonicalizing(
            [['C2', 'other'], ['C4', 'toolong'], ['C9', 'unknown']],
            array_map(fn($row) => [$row->code, $row->reason], $plan->refused)
        );
        $this->assertSame(1, $plan->unchanged);
        // Reading the file changed nothing.
        $this->assertSame(self::CUT, $this->shortname($c1));
        $this->assertSame(1, completer::apply($this->frameworkid, $csv));
        $names = array_map(fn($id) => $this->shortname($id), [$c1, $c2, $c3, $c4]);
        $this->assertSame([self::WHOLE, self::CUT, 'Transmettre', self::CUT], $names);
    }

    public function test_the_import_file_of_moodle_is_understood(): void {
        $id = $this->old_competency('C1', self::CUT);
        $csv = "\u{feff}\"Parent ID number\",\"ID number\",\"Short name\",Description\n,DIP,Diplôme,\n"
            . ",C1,\"" . self::CUT . "\",\"<p>" . self::WHOLE . "</p>\"\n";
        $this->assertSame(1, completer::apply($this->frameworkid, $csv));
        $this->assertSame(self::WHOLE, $this->shortname($id));
    }

    public function test_a_doubtful_description_of_a_file_is_refused(): void {
        $this->old_competency('C1', self::CUT);
        $csv = "ID number,Short name,Description\nC1,\"" . self::CUT . '","<p>' . self::WHOLE . ". Le candidat explique.</p>\"\n";
        $plan = completer::plan($this->frameworkid, $csv);
        $this->assertSame([[], ['check']], [$plan->changes, array_column($plan->refused, 'reason')]);
    }

    public function test_a_hard_space_after_an_accent_is_understood(): void {
        $id = $this->old_competency('C1', self::CUT);
        $csv = mb_convert_encoding("Code;Intitulé\nC1;" . self::WHOLE . " de qualité\u{a0}: suivi\n", 'Windows-1252', 'UTF-8');
        $this->assertSame(1, completer::apply($this->frameworkid, $csv));
        $this->assertSame(self::WHOLE . ' de qualité : suivi', $this->shortname($id));
    }

    public function test_the_list_to_complete_can_be_uploaded_again(): void {
        $id = $this->old_competency('DIP', self::CUT);
        $kept = $this->old_competency('C2', self::CUT, '<p>' . self::WHOLE . '. Explication.</p>');
        repairer::keep('competency', $kept);
        $record = (new competency_framework($this->frameworkid))->to_record();
        $record->shortname = self::CUT;
        api::update_framework($record);
        $rows = completer::to_complete(repairer::cut_names($this->frameworkid));
        // The heading, the competency and the framework: not the name that somebody chose.
        $this->assertSame(['DIP', 'DIP'], array_column(array_slice($rows, 1), 0));
        $csv = '';
        foreach ($rows as $i => $row) {
            $row[2] = $i ? self::WHOLE . ($row[3] ? '' : ' et de la nuit') : $row[2];
            $csv .= implode(';', $row) . "\n";
        }
        $this->assertSame(2, completer::apply($this->frameworkid, $csv));
        $this->assertSame(self::WHOLE . ' et de la nuit', $this->shortname($id));
        $this->assertSame(self::WHOLE, (new competency_framework($this->frameworkid))->get('shortname'));
    }

    public function test_a_file_saved_by_excel_is_understood(): void {
        $id = $this->old_competency('C1', self::CUT);
        $csv = mb_convert_encoding("Code;Intitulé\r\nC1;" . self::WHOLE . "\r\n", 'Windows-1252', 'UTF-8');
        $this->assertSame(1, completer::apply($this->frameworkid, $csv));
        $this->assertSame(self::WHOLE, $this->shortname($id));
    }

    public function test_a_file_without_the_two_columns_is_refused(): void {
        $this->expectException(\moodle_exception::class);
        completer::plan($this->frameworkid, "a;b\n1;2\n");
    }

    public function test_a_code_given_twice_with_two_texts_is_refused(): void {
        $this->old_competency('C1', self::CUT);
        $csv = "code;intitulé\nC1;" . self::WHOLE . "\nC1;" . self::WHOLE . " bis\n";
        $plan = completer::plan($this->frameworkid, $csv);
        $this->assertSame([[], ['twice']], [$plan->changes, array_column($plan->refused, 'reason')]);
    }

    public function test_the_import_of_moodle_ends_with_whole_names(): void {
        global $CFG;
        require_once($CFG->libdir . '/csvlib.class.php');
        $scale = $this->getDataGenerator()->create_scale(['scale' => 'Non,Oui', 'courseid' => 0]);
        $config = json_encode([['scaleid' => $scale->id], ['id' => 1, 'scaledefault' => 1, 'proficient' => 0],
            ['id' => 2, 'scaledefault' => 0, 'proficient' => 1]]);
        $columns = ['Parent ID number', 'ID number', 'Short name', 'Description', 'Description format', 'Scale values',
            'Scale configuration', 'Rule type (optional)', 'Rule outcome (optional)', 'Rule config (optional)',
            'Cross-referenced competency ID numbers', 'Exported ID (optional)', 'Is framework', 'Taxonomy'];
        $rule = \core_competency\competency_rule_all::class;
        $html = '<p>' . self::WHOLE . '</p>';
        $out = fopen('php://temp', 'w+');
        foreach (
            [
                $columns,
                ['', 'IMP', 'Référentiel importé', '', 1, 'Non,Oui', $config, '', '', '', '', '', 1, 'competency'],
                ['', 'B1', self::WHOLE, $html, 1, '', '', $rule, competency::OUTCOME_COMPLETE, 'null', '', 10, '', ''],
                ['B1', 'C1', self::WHOLE, $html, 1, '', '', '', '', '', '', 11, '', ''],
            ] as $row
        ) {
            fputcsv($out, $row, ',', '"', '');
        }
        rewind($out);
        $importer = new \tool_lpimportcsv\framework_importer(stream_get_contents($out), 'utf-8', 'comma');
        $importer = new \tool_lpimportcsv\framework_importer(null, null, null, $importer->get_importid(), (object) array_combine(
            array_map(fn($i) => "header$i", array_keys($columns)),
            array_keys($columns)
        ));
        $this->assertSame('', (string) $importer->get_error());
        $framework = $importer->import();
        repairer::recheck();
        $names = competency::get_records(['competencyframeworkid' => $framework->get('id')]);
        $this->assertCount(2, $names);
        foreach ($names as $competency) {
            $this->assertSame(self::WHOLE, $competency->get('shortname'));
        }
    }
}
