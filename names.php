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
 * The names that were cut: what can be repaired, what a file must complete, what was repaired.
 *
 * @package    local_plugin999
 * @copyright  2026 Jean-Louis Martinez <jeanlouis@martinez.pro>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_plugin999\form\complete_form;
use local_plugin999\local\completer;
use local_plugin999\local\repairer;

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$frameworkid = optional_param('frameworkid', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$page = optional_param('page', 0, PARAM_INT);
$done = optional_param('done', 0, PARAM_INT);
$perpage = 50;

// Asks for a site administrator.
admin_externalpage_setup('local_plugin999_names', '', ['frameworkid' => $frameworkid]);
$plugin = 'local_plugin999';
$url = new moodle_url('/local/plugin999/names.php', $frameworkid ? ['frameworkid' => $frameworkid] : []);
$ok = \core\output\notification::NOTIFY_SUCCESS;
$bad = \core\output\notification::NOTIFY_ERROR;

// Every change is a POST with the session key: an address alone does nothing.
$changes = ['repair', 'acceptall', 'accept', 'keep', 'putback', 'complete'];
if (in_array($action, $changes, true) && data_submitted() && confirm_sesskey()) {
    if ($action === 'repair' || $action === 'acceptall') {
        core_php_time_limit::raise();
        $counts = repairer::run(false, $frameworkid, $action === 'acceptall');
        redirect(
            $url,
            get_string('namesrepaired', $plugin, $counts->repaired) . ' ' . implode(' ', array_map('s', $counts->errors)),
            null,
            $counts->errors ? $bad : $ok
        );
    }
    try {
        if ($action === 'putback') {
            repairer::put_back(required_param('logid', PARAM_INT));
            redirect(new moodle_url($url, ['done' => 1]), get_string('putbackdone', $plugin), null, $ok);
        }
        if ($action === 'accept' || $action === 'keep') {
            repairer::$action(required_param('type', PARAM_ALPHA), required_param('id', PARAM_INT));
            redirect(new moodle_url($url, ['page' => $page]), get_string($action . 'done', $plugin), null, $ok);
        }
        $files = get_file_storage()->get_area_files(
            context_user::instance($USER->id)->id,
            'user',
            'draft',
            required_param('draftid', PARAM_INT),
            'id DESC',
            false
        );
        $file = reset($files);
        if (!$file) {
            throw new moodle_exception('errorfilegone', $plugin);
        }
        core_php_time_limit::raise();
        $count = completer::apply($frameworkid, $file->get_content());
        redirect($url, get_string('namescompleted', $plugin, $count), null, $ok);
    } catch (moodle_exception $e) {
        redirect($url, s($e->getMessage()), null, $bad);
    }
}
$frameworks = $DB->get_records_menu('competency_framework', null, 'shortname', 'id, shortname');
$cut = repairer::cut_names($frameworkid);
if ($action === 'download') {
    require_sesskey();
    require_once($CFG->libdir . '/csvlib.class.php');
    $csv = new csv_export_writer('semicolon', '"', 'text/csv', true);
    $csv->set_filename('intitules-a-completer');
    foreach (completer::to_complete($cut) as $row) {
        $csv->add_data($row);
    }
    $csv->download_file();
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('names', $plugin));
echo $OUTPUT->tabtree([
    new tabobject('0', $url, get_string('namestodo', $plugin)),
    new tabobject('1', new moodle_url($url, ['done' => 1]), get_string('namesdone', $plugin)),
], (string) $done);

if ($done) {
    $total = $DB->count_records_select(repairer::LOG, 'source <> ?', ['kept']);
    $table = new html_table();
    $table->attributes['class'] = 'generaltable';
    $table->head = [get_string('date'), get_string('colname', $plugin), get_string('colwhole', $plugin),
        get_string('colsource', $plugin), ''];
    foreach ($DB->get_records_select(repairer::LOG, 'source <> ?', ['kept'], 'id DESC', '*', $page * $perpage, $perpage) as $log) {
        $button = $log->timeundone ? get_string('putbackon', $plugin, userdate($log->timeundone)) : $OUTPUT->single_button(
            new moodle_url($url, ['action' => 'putback', 'logid' => $log->id]),
            get_string('putback', $plugin)
        );
        $table->data[] = [userdate($log->timecreated), s($log->oldname), s($log->newname),
            get_string('source' . $log->source, $plugin), $button];
    }
    echo $total ? html_writer::table($table) : $OUTPUT->notification(get_string('namesnonedone', $plugin), 'info');
    echo $OUTPUT->paging_bar($total, $page, $perpage, new moodle_url($url, ['done' => 1]));
    echo $OUTPUT->footer();
    exit;
}

echo html_writer::start_div('d-flex flex-wrap align-items-center gap-3 mb-3');
echo $OUTPUT->single_select(
    new moodle_url('/local/plugin999/names.php'),
    'frameworkid',
    array_map('format_string', $frameworks),
    $frameworkid,
    [0 => get_string('allframeworks', $plugin)],
    null,
    ['label' => get_string('framework', $plugin)]
);
echo html_writer::end_div();

$states = array_count_values(array_column($cut, 'state'));
$lines = [];
foreach (['repairable', 'check', 'missing', 'toolong', 'kept'] as $state) {
    if (!empty($states[$state])) {
        $lines[] = get_string('msg_names' . $state, $plugin, $states[$state]);
    }
}
echo $lines ? html_writer::alist($lines) : $OUTPUT->notification(get_string('msg_namesok', $plugin), 'success');
echo html_writer::start_div('d-flex flex-wrap gap-2 mb-3');
if (!empty($states['repairable'])) {
    echo $OUTPUT->single_button(new moodle_url($url, ['action' => 'repair']), get_string('repairnow', $plugin));
}
if ($frameworkid && !empty($states['check'])) {
    echo $OUTPUT->single_button(
        new moodle_url($url, ['action' => 'acceptall']),
        get_string('acceptall', $plugin, $states['check'])
    );
}

echo html_writer::end_div();

if ($frameworkid && isset($frameworks[$frameworkid])) {
    // Closed at first: the list below matters more.
    $open = optional_param('_qf__local_plugin999_form_complete_form', 0, PARAM_BOOL) ? ['open' => 'open'] : [];
    echo html_writer::start_tag('details', $open + ['class' => 'mb-4']);
    echo html_writer::tag('summary', get_string('complete', $plugin), ['class' => 'h4']);
    echo html_writer::div(get_string('complete_help', $plugin), 'mb-2');
    $form = new complete_form($url->out(false), ['frameworkid' => $frameworkid]);
    $data = $form->get_data();
    $plan = null;
    if ($data) {
        try {
            $plan = completer::plan($frameworkid, (string) $form->get_file_content('file'));
        } catch (moodle_exception $e) {
            echo $OUTPUT->notification(s($e->getMessage()), $bad);
        }
    }
    if ($plan) {
        $table = new html_table();
        $table->attributes['class'] = 'generaltable';
        $table->head = [get_string('colcode', $plugin), get_string('colname', $plugin), get_string('colwhole', $plugin), ''];
        foreach ($plan->changes as $item) {
            $table->data[] = [s($item->code), s($item->name), s($item->newname), get_string('willcomplete', $plugin)];
        }
        foreach ($plan->refused as $row) {
            $table->data[] = [s($row->code), s($row->name), s($row->text), get_string('refused' . $row->reason, $plugin)];
        }
        echo html_writer::div(get_string('completecounts', $plugin, (object) ['changes' => count($plan->changes),
            'refused' => count($plan->refused), 'unchanged' => $plan->unchanged]), 'mb-2');
        echo html_writer::table($table);
        if ($plan->changes) {
            echo $OUTPUT->single_button(
                new moodle_url($url, ['action' => 'complete', 'draftid' => $data->file]),
                get_string('completeapply', $plugin, count($plan->changes))
            );
        }
        echo html_writer::link($url, get_string('cancel'));
        echo html_writer::end_tag('details');
        echo $OUTPUT->footer();
        exit;
    }
    $form->display();
    echo html_writer::div(html_writer::link(
        new moodle_url($url, ['action' => 'download', 'sesskey' => sesskey()]),
        get_string('downloadlist', $plugin)
    ), 'mb-3');
    echo html_writer::end_tag('details');
}

if ($cut) {
    $table = new html_table();
    $table->attributes['class'] = 'generaltable';
    $table->head = [get_string('framework', $plugin), get_string('colcode', $plugin), get_string('colname', $plugin),
        get_string('colwhole', $plugin), get_string('status', $plugin), ''];
    foreach (array_slice($cut, $page * $perpage, $perpage) as $item) {
        $buttons = '';
        $params = ['type' => $item->type, 'id' => $item->id, 'page' => $page];
        if ($item->state === 'check') {
            $accept = new moodle_url($url, $params + ['action' => 'accept']);
            $buttons .= $OUTPUT->single_button($accept, get_string('accept', $plugin));
        }
        if ($item->state === 'check' || $item->state === 'missing') {
            $buttons .= $OUTPUT->single_button(new moodle_url($url, $params + ['action' => 'keep']), get_string('keep', $plugin));
        }
        $table->data[] = [format_string($frameworks[$item->frameworkid] ?? ''), s($item->code), s($item->name),
            s((string) $item->whole), get_string('state' . $item->state, $plugin), $buttons];
    }
    echo html_writer::table($table);
    echo $OUTPUT->paging_bar(count($cut), $page, $perpage, $url);
}
echo $OUTPUT->footer();
