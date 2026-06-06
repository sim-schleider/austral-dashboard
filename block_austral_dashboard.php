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
 * @package    block_austral_dashboard
 * @copyright  2026 Cauquén
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

class block_austral_dashboard extends block_base {

    public function init() {
        $this->title = $this->get_local_string('dashboard_title');
    }

    protected function get_local_string($identifier) {
        $string = get_string($identifier, 'block_austral_dashboard');
        if (strpos($string, '[[') === 0 && substr($string, -2) === ']]') {
            $fallbacks = array(
                'austral_dashboard' => 'Criticality Dashboard',
                'dashboard_title' => 'Criticality Dashboard',
                'nostudents' => 'No students found.',
                'nocriticalstudents' => 'No critical students found.',
                'studentlist' => 'All Students:',
                'sortby' => 'Sort by:',
                'sortnameasc' => 'Name (A-Z)',
                'sortnamedesc' => 'Name (Z-A)',
                'sortcritdesc' => 'Criticality (High-Low)',
                'sortcritasc' => 'Criticality (Low-High)',
                'criticidad' => 'Criticality',
                'notdefined' => 'Not defined',
                'tabstudents' => 'Students',
                'tabgraphs' => 'Graphs',
                'tabresponses' => 'Feedback Responses',
                'selectstudent' => 'Select a student from the list to view their feedback responses here.',
                'nofeedback' => 'No feedback activity responses found for this student.',
                'criticidaddistribution' => 'Criticality Distribution',
                'feedbackcompletions' => 'Feedback Activity Progress',
                'viewresponses' => 'View Responses',
                'feedbackactivity' => 'Feedback',
                'question' => 'Question',
                'response' => 'Response',
                'return' => 'Back',
                'critical' => 'Critical',
                'notcritical' => 'Not critical',
                'indicatorstate' => 'State by Indicator',
                'determinedbygrade' => 'Determined by Grade',
                'determinedbydb' => 'Determined by Dealbreaker',
                'crit_threshold' => 'Criticality Threshold',
                'threshold_desc' => 'Value from which a student is considered "Critical".',
                'indicatorweights' => 'Weights by Indicator:',
                'restoredefault' => 'Restore Default',
                'confirmreset' => 'Are you sure you want to restore default values?',
                'savechanges' => 'Save Changes',
                'general' => 'General',
                'indicators' => 'Indicators',
                'tutor' => 'Tutor'
            );
            if (isset($fallbacks[$identifier])) {
                return $fallbacks[$identifier];
            }
            return ucwords(str_replace('_', ' ', $identifier));
        }
        return $string;
    }

    public function get_content() {
        global $DB, $OUTPUT;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new stdClass();
        $this->content->text = '';
        $this->content->footer = '';

        $indicators = $DB->get_records('austral_secciones', null, 'id ASC');
        if (optional_param('save_crit_config', 0, PARAM_BOOL) && confirm_sesskey()) {
            $threshold = optional_param('crit_threshold', 100, PARAM_INT);
            set_config('crit_threshold', $threshold, 'block_austral_dashboard');
            foreach ($indicators as $ind) {
                $w = optional_param('crit_weight_' . $ind->id, 25, PARAM_INT);
                set_config('crit_weight_' . $ind->id, $w, 'block_austral_dashboard');
            }
        }
        if (optional_param('reset_crit_config', 0, PARAM_BOOL) && confirm_sesskey()) {
            unset_config('crit_threshold', 'block_austral_dashboard');
            foreach ($indicators as $ind) {
                unset_config('crit_weight_' . $ind->id, 'block_austral_dashboard');
            }
        }

        $threshold = (int)get_config('block_austral_dashboard', 'crit_threshold') ?: 100;
        $indicator_weights = array();
        foreach ($indicators as $ind) {
            $w = get_config('block_austral_dashboard', 'crit_weight_' . $ind->id);
            $indicator_weights[$ind->id] = ($w !== false) ? (int)$w : 25;
        }

        $studentroles = get_archetype_roles('student');
        $studentroleids = !empty($studentroles) ? array_keys($studentroles) : array();
        if (empty($studentroleids)) {
            if ($role = $DB->get_record('role', array('shortname' => 'student'))) {
                $studentroleids[] = $role->id;
            }
        }

        if (empty($studentroleids)) {
            $this->content->text = html_writer::div($this->get_local_string('nostudents'), 'alert alert-info');
            return $this->content;
        }

        $course = $this->page->course;
        $contexts = array();
        if ($course && $course->id != SITEID) {
            $coursecontext = context_course::instance($course->id);
            $contexts = array_merge(array((int)$coursecontext->id), array_map('intval', $coursecontext->get_child_contexts()));
        }

        list($roleidsql, $roleidparams) = $DB->get_in_or_equal(array_values($studentroleids), SQL_PARAMS_NAMED, 'role');

        if (!empty($contexts)) {
            list($contextsql, $contextparams) = $DB->get_in_or_equal(array_values($contexts), SQL_PARAMS_NAMED, 'ctx');
            $params = array_merge($roleidparams, $contextparams);
            $sql = "SELECT DISTINCT u.id, u.firstname, u.lastname, u.email, u.picture, u.imagealt
                    FROM {user} u
                    JOIN {role_assignments} ra ON ra.userid = u.id
                    WHERE ra.roleid $roleidsql AND ra.contextid $contextsql AND u.deleted = 0
                    ORDER BY u.firstname ASC, u.lastname ASC";
        } else {
            $params = $roleidparams;
            $sql = "SELECT DISTINCT u.id, u.firstname, u.lastname, u.email, u.picture, u.imagealt
                    FROM {user} u
                    JOIN {role_assignments} ra ON ra.userid = u.id
                    WHERE ra.roleid $roleidsql AND u.deleted = 0
                    ORDER BY u.firstname ASC, u.lastname ASC";
        }

        $students = $DB->get_records_sql($sql, $params);
        if (empty($students)) {
            $this->content->text = html_writer::div($this->get_local_string('nostudents'), 'alert alert-info');
            return $this->content;
        }

        $studentids = array_keys($students);
        list($gradestidsql, $gradestidparams) = $DB->get_in_or_equal($studentids, SQL_PARAMS_NAMED, 'gsid');
        $sql_grades = "SELECT userid, finalgrade FROM {grade_grades} WHERE itemid = 2 AND userid $gradestidsql";
        $user_grades = $DB->get_records_sql($sql_grades, $gradestidparams);
        $grade_overrides = array();
        foreach ($user_grades as $ug) {
            $grade_overrides[$ug->userid] = $ug->finalgrade;
        }

        list($stidsql, $stidparams) = $DB->get_in_or_equal($studentids, SQL_PARAMS_NAMED, 'sid');
        
        $user_crit_scores = array_fill_keys($studentids, 0);
        $user_indicators = array_fill_keys($studentids, array());

        $feedbackresponses = array();
        list($studentidsql, $studentidparams) = $DB->get_in_or_equal(array_values($studentids), SQL_PARAMS_NAMED, 'stu');
        
        $sql_fb = "SELECT fv.id, fc.userid, f.name AS feedbackname, fi.id AS itemid, fi.name AS questionname, fv.value AS responsevalue,
                          fi.typ AS questiontype, fi.presentation AS questionpresentation,
                          s.id as seccion_id, s.nombre as indicator, p.valor_critico, p.depende_de_itemid
                     FROM {feedback} f
                     JOIN {feedback_completed} fc ON fc.feedback = f.id
                     JOIN {feedback_item} fi ON fi.feedback = f.id
                     JOIN {feedback_value} fv ON fv.completed = fc.id AND fv.item = fi.id
                     LEFT JOIN {austral_preguntas} p ON p.itemid = fi.id
                     LEFT JOIN {austral_secciones} s ON s.id = p.seccion_id
                    WHERE fc.userid $studentidsql
                 ORDER BY f.name ASC, fi.position ASC, fv.id ASC";
        
        $user_dealbreakers = array_fill_keys($studentids, null);

        try {
            // Fetch all dealbreaker definitions and their items.
            $db_rules_raw = $DB->get_records_sql("
                SELECT dbi.id as dbi_id, dbi.dealbreaker_id, dbi.itemid, dbi.valor_critico,
                       db.estado_resultado, db.sortorder,
                       cp.depende_de_itemid as rule_item_parent
                  FROM {austral_dealbreakers} db
                  JOIN {austral_dealbreaker_items} dbi ON dbi.dealbreaker_id = db.id
                  LEFT JOIN {austral_preguntas} cp ON cp.itemid = dbi.itemid
            ");
            $db_definitions = [];
            $db_rules_by_item = []; // Map rules to items for optimization
            foreach ($db_rules_raw as $r) {
                $r->vals = array_map('trim', explode(',', $r->valor_critico));
                $db_definitions[$r->dealbreaker_id]['items'][$r->itemid] = $r;
                $db_definitions[$r->dealbreaker_id]['estado_resultado'] = $r->estado_resultado;
                $db_rules_by_item[$r->itemid][] = $r;
            }

            $raw_responses = $DB->get_records_sql($sql_fb, $studentidparams);

            $consolidated_responses = array();
            if ($raw_responses) {
                foreach ($raw_responses as $response) {
                    $userid = $response->userid;
                    $base_itemid = (!empty($response->depende_de_itemid)) ? $response->depende_de_itemid : $response->itemid;
                    
                    if (!isset($consolidated_responses[$userid][$base_itemid])) {
                        $consolidated_responses[$userid][$base_itemid] = $response;
                    } else {
                        $prev = $consolidated_responses[$userid][$base_itemid];
                        $is_new_orig = empty($response->depende_de_itemid);
                        $is_prev_orig = empty($prev->depende_de_itemid);
                        $meta = $is_new_orig ? $response : ($is_prev_orig ? $prev : $prev);

                        if ($response->id > $prev->id) {
                            $consolidated_responses[$userid][$base_itemid] = $response;
                        }
                        
                        $consolidated_responses[$userid][$base_itemid]->feedbackname = $meta->feedbackname;
                        $consolidated_responses[$userid][$base_itemid]->questionname = $meta->questionname;
                        $consolidated_responses[$userid][$base_itemid]->indicator    = $meta->indicator;
                        $consolidated_responses[$userid][$base_itemid]->seccion_id   = $meta->seccion_id;
                    }
                }
            }

            foreach ($consolidated_responses as $userid => $user_responses) {
                $indicator_counts = array();
                $indicator_critical_counts = array();
                $met_db_conditions = [];

                foreach ($user_responses as $rec) {
                    $resp_itemid = $rec->itemid;
                    $resp_baseid = (!empty($rec->depende_de_itemid)) ? $rec->depende_de_itemid : $rec->itemid;
                    
                    $iscritical = false;
                    if (!empty($rec->valor_critico)) {
                        $critical_values = array_map('trim', explode(',', $rec->valor_critico));
                        if (in_array(trim($rec->responsevalue), $critical_values)) {
                            $iscritical = true;
                        }
                        
                        if (!empty($rec->seccion_id)) {
                            $sid = $rec->seccion_id;
                            if (!isset($indicator_counts[$sid])) {
                                $indicator_counts[$sid] = 0;
                                $indicator_critical_counts[$sid] = 0;
                            }
                            $indicator_counts[$sid]++;
                            if ($iscritical) {
                                $indicator_critical_counts[$sid]++;
                            }
                        }
                    }

                    // Track potential dealbreaker matches.
                    $relevant_rules = [];
                    if (isset($db_rules_by_item[$resp_itemid])) {
                        $relevant_rules = array_merge($relevant_rules, $db_rules_by_item[$resp_itemid]);
                    }
                    if ($resp_itemid != $resp_baseid && isset($db_rules_by_item[$resp_baseid])) {
                        foreach ($db_rules_by_item[$resp_baseid] as $r) {
                            if (empty($r->rule_item_parent)) {
                                $relevant_rules[] = $r;
                            }
                        }
                    }

                    foreach ($relevant_rules as $rule) {
                        if (in_array(trim($rec->responsevalue), $rule->vals)) {
                            $met_db_conditions[$rule->dealbreaker_id][$rule->itemid] = true;
                        }
                    }
                }

                $triggered_dbids = [];
                foreach ($db_definitions as $dbid => $def) {
                    $is_triggered = true;
                    foreach ($def['items'] as $req_itemid => $rule_info) {
                        if (!isset($met_db_conditions[$dbid][$req_itemid])) {
                            $is_triggered = false;
                            break;
                        }
                    }
                    if ($is_triggered) {
                        $triggered_dbids[] = $dbid;
                        $db_type = (int)$def['estado_resultado'];
                        if ($user_dealbreakers[$userid] === null || $db_type == 1) {
                            $user_dealbreakers[$userid] = $db_type;
                        }
                    }
                }

                foreach ($user_responses as $rec) {
                    $resp_itemid = $rec->itemid;
                    $resp_baseid = (!empty($rec->depende_de_itemid)) ? $rec->depende_de_itemid : $rec->itemid;
                    $responsetext = $rec->responsevalue;
                    
                    $iscritical = false;
                    if (!empty($rec->valor_critico)) {
                        $critical_values = array_map('trim', explode(',', $rec->valor_critico));
                        if (in_array(trim($rec->responsevalue), $critical_values)) {
                            $iscritical = true;
                        }
                    }

                    $is_db = false;
                    $db_type = null;
                    foreach ($triggered_dbids as $dbid) {
                        $def = $db_definitions[$dbid];
                        foreach ($def['items'] as $rule_itemid => $rule) {
                            $is_rule_on_base = empty($rule->rule_item_parent);
                            $applies = ($rule_itemid == $resp_itemid) || ($is_rule_on_base && $rule_itemid == $resp_baseid);
                            
                            if ($applies && in_array(trim($rec->responsevalue), $rule->vals)) {
                                $is_db = true;
                                $db_type = (int)$def['estado_resultado'];
                                break 2;
                            }
                        }
                    }

                    if (strpos($rec->questiontype, 'multichoice') === 0) {
                        $presentation = $rec->questionpresentation;
                        $parts = explode('>>>>>', $presentation);
                        $optionsstr = isset($parts[1]) ? $parts[1] : $parts[0];
                        $options = explode('|', $optionsstr);
                        
                        $vals = explode('|', $rec->responsevalue);
                        $texts = array();
                        foreach ($vals as $v) {
                            $index = (int)$v - 1;
                            if ($index >= 0 && isset($options[$index])) {
                                $opt = $options[$index];
                                if (strpos($opt, '####') !== false) {
                                    $optparts = explode('####', $opt);
                                    $texts[] = isset($optparts[1]) ? $optparts[1] : $optparts[0];
                                } else {
                                    $texts[] = $opt;
                                }
                            } else {
                                $texts[] = $v;
                            }
                        }
                        $responsetext = implode(', ', $texts);
                    }

                    $feedbackresponses[$rec->userid][] = array(
                        'feedbackname' => $rec->feedbackname,
                        'questionname' => $rec->questionname,
                        'responsevalue' => $responsetext,
                        'iscritical' => (bool)$iscritical,
                        'is_dealbreaker' => $is_db,
                        'db_type' => $db_type,
                        'indicator' => $rec->indicator ?: $this->get_local_string('general')
                    );
                }

                foreach ($indicator_counts as $sid => $total_qs) {
                    if ($total_qs > 0) {
                        $is_indicator_critical = ($indicator_critical_counts[$sid] >= ($total_qs / 2.0));
                        $user_indicators[$userid][$sid] = $is_indicator_critical;
                        if ($is_indicator_critical && isset($indicator_weights[$sid])) {
                            $user_crit_scores[$userid] += $indicator_weights[$sid];
                        }
                    }
                }
            }
        } catch (Exception $e) {}

        foreach ($students as $student) {
            $student->criticidad = $user_crit_scores[$student->id];
        }

        $student_vectors = array();
        foreach ($students as $student) {
            $uid = $student->id;
            $score = (int)$student->criticidad;
            $grade = isset($grade_overrides[$uid]) ? (int)$grade_overrides[$uid] : null;
            $db_val = $user_dealbreakers[$uid];

            $is_crit = ($score >= $threshold);
            if ($grade === 1 || $grade === 2) {
                $is_crit = ($grade === 1);
            } else if ($db_val !== null) {
                $is_crit = ($db_val === 1);
            }

            $student_vectors[] = array(
                'userid' => $uid,
                'is_critical' => $is_crit ? 1 : 0,
                'criticidad' => $score,
                'has_dealbreaker' => ($db_val === 1) ? 1 : 0,
                'has_review' => ($grade !== null) ? 1 : 0
            );
        }

        $display_students = $students;

        $totalstudents = count($students);
        $feedbackcompletedcount = 0;
        foreach ($students as $student) {
            if (!empty($feedbackresponses[$student->id])) $feedbackcompletedcount++;
        }
        $completionpct = $totalstudents > 0 ? round(($feedbackcompletedcount / $totalstudents) * 100) : 0;

        $html = '<style>
            #austral-dashboard-student-items-container .student-item-wrapper { transition: border-color 0.2s ease, box-shadow 0.2s ease; }
            #austral-dashboard-student-items-container .student-item-wrapper:hover { border-color: #adb5bd !important; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
            .crit-toggle-icon { transition: transform 0.2s ease; }
            .feedback-question { color: #495057 !important; }
            .indicator-box { border-radius: 6px; padding: 10px; transition: all 0.2s ease; }
        </style>';

        $html .= '<ul class="nav nav-tabs mb-3" id="critDashboardTabs" role="tablist">';
        $html .= '  <li class="nav-item"><button class="nav-link active py-1 px-2 small" id="students-tab" data-toggle="tab" data-bs-toggle="tab" data-target="#crit-tab-students" data-bs-target="#crit-tab-students" type="button" role="tab">' . $this->get_local_string('tabstudents') . '</button></li>';
        $html .= '  <li class="nav-item"><button class="nav-link py-1 px-2 small" id="graphs-tab" data-toggle="tab" data-bs-toggle="tab" data-target="#crit-tab-graphs" data-bs-target="#crit-tab-graphs" type="button" role="tab">' . $this->get_local_string('tabgraphs') . '</button></li>';
        $html .= '  <li class="nav-item"><button class="nav-link py-1 px-2 small" id="config-tab" data-toggle="tab" data-bs-toggle="tab" data-target="#crit-tab-config" data-bs-target="#crit-tab-config" type="button" role="tab">' . $this->get_local_string('criticidad') . '</button></li>';
        $html .= '</ul>';

        $html .= '<div class="tab-content" id="critDashboardTabsContent">';
        $html .= '<div class="tab-pane fade show active" id="crit-tab-students" role="tabpanel">';
        
        $html .= '<div class="sorting-controls mb-2 d-flex align-items-center justify-content-between">
                    <span class="text-muted small font-weight-bold fw-bold">' . $this->get_local_string('sortby') . '</span>
                    <select class="form-control form-control-sm form-select form-select-sm w-auto py-0 pr-4 pe-4" id="austral-dashboard-sort-select">
                        <option value="crit-desc" selected>' . $this->get_local_string('sortcritdesc') . '</option>
                        <option value="crit-asc">' . $this->get_local_string('sortcritasc') . '</option>
                        <option value="name-asc">' . $this->get_local_string('sortnameasc') . '</option>
                        <option value="name-desc">' . $this->get_local_string('sortnamedesc') . '</option>
                    </select>
                  </div>';

        $html .= html_writer::start_div('block_austral_dashboard-student-list border-0 p-0', array('style' => 'max-height: 380px; overflow-y: auto;', 'id' => 'austral-dashboard-student-items-container'));
        foreach ($display_students as $student) {
            $up = $OUTPUT->user_picture($student, array('size' => 35, 'link' => true));
            $fullname_raw = fullname($student);
            $profileurl = new moodle_url('/user/view.php', array('id' => $student->id, 'course' => $course->id));
            $fullname_link = html_writer::link($profileurl, s($fullname_raw), array('class' => 'font-weight-bold fw-bold text-truncate d-block', 'style' => 'max-width: 140px; color: inherit; text-decoration: none;'));
            $crit = (int)$student->criticidad;
            
            $grade_val = isset($grade_overrides[$student->id]) ? (int)$grade_overrides[$student->id] : null;
            $db_val = $user_dealbreakers[$student->id];
            $is_crit_final = ($crit >= $threshold);
            $status_icon = '';

            if ($grade_val === 1 || $grade_val === 2) {
                $is_crit_final = ($grade_val === 1);
                $status_icon = '<i class="fa fa-user mr-1 me-1" title="' . $this->get_local_string('determinedbygrade') . '"></i> ';
            } else if ($db_val !== null) {
                $is_crit_final = ($db_val === 1);
                $status_icon = '<i class="fa fa-exclamation-circle mr-1 me-1" title="' . $this->get_local_string('determinedbydb') . '"></i> ';
            }

            $html .= html_writer::start_div('student-item d-flex align-items-center justify-content-between p-2', array(
                'data-fullname' => s($fullname_raw), 
                'data-critweight' => $crit, 
                'data-iscritical' => $is_crit_final ? 1 : 0,
                'data-userid' => $student->id, 
                'style' => 'cursor: pointer;'
            ));
            $html .= '<div class="d-flex align-items-center">
                        <div class="student-avatar mr-2 me-2">'.$up.'</div>
                        <div class="student-info">
                            <div class="student-name">'.$fullname_link.'</div>
                            <div class="student-email text-muted small text-truncate" style="max-width: 140px;">'.s($student->email).'</div>
                        </div>
                      </div>';
            $badgeclass = $is_crit_final ? 'badge-danger bg-danger text-white' : 'badge-success bg-success text-white';
            $iconcolor  = $is_crit_final ? 'text-danger' : 'text-success';
            $html .= html_writer::start_div('d-flex align-items-center');
            $html .= html_writer::span($status_icon, 'me-1 mr-1 ' . $iconcolor);
            $html .= html_writer::div(($is_crit_final ? $this->get_local_string('critical') : $this->get_local_string('notcritical')), 'badge ' . $badgeclass . ' text-wrap p-1', array('style' => 'min-width: 80px; font-size: 0.75rem;'));
            $html .= html_writer::end_div();
            $html .= html_writer::end_div();
        }
        $html .= html_writer::end_div();

        $html .= '<div class="mt-2 text-right text-end">
                    <button class="btn btn-sm btn-outline-info" id="austral-dashboard-export-btn" data-vectors="' . s(json_encode($student_vectors)) . '">
                        <i class="fa fa-download"></i> ' . $this->get_local_string('listexport') . ' (CSV)
                    </button>
                  </div>';

        $html .= html_writer::start_div('d-none border rounded p-2 bg-white', array('id' => 'austral-dashboard-detail-container', 'style' => 'max-height: 380px; overflow-y: auto;'));
        $html .= '<button class="btn btn-sm btn-outline-secondary mb-3" id="crit-detail-return-btn"><i class="fa fa-arrow-left"></i> ' . $this->get_local_string('return') . '</button>';
        foreach ($display_students as $student) {
            $crit = (int)$student->criticidad;
            $grade_val = isset($grade_overrides[$student->id]) ? (int)$grade_overrides[$student->id] : null;
            $db_val = $user_dealbreakers[$student->id];
            $is_crit_final = ($crit >= $threshold);
            $header_badge = '';

            if ($grade_val === 1 || $grade_val === 2) {
                $is_crit_final = ($grade_val === 1);
                $header_badge = ' <span class="badge ' . ($is_crit_final ? 'bg-danger' : 'bg-success') . ' text-white ml-1 ms-1" style="font-size: 0.7em;">' . $this->get_local_string('tutor') . '</span>';
            } else if ($db_val !== null) {
                $is_crit_final = ($db_val === 1);
                $header_badge = ' <span class="badge ' . ($db_val === 1 ? 'bg-danger' : 'bg-success') . ' text-white ml-1 ms-1" style="font-size: 0.7em;">Dealbreaker</span>';
            }

            $html .= html_writer::start_div('crit-student-detail d-none', array('id' => 'crit-detail-user-' . $student->id));
            $html .= '<div class="selected-student-header d-flex align-items-center mb-3 pb-2 border-bottom">
                        <div class="mr-2 me-2">' . $OUTPUT->user_picture($student, ['size'=>40]) . '</div>
                        <div><h6 class="mb-0 font-weight-bold fw-bold">' . s(fullname($student)) . '</h6>
                        <small class="text-muted">' . $this->get_local_string('criticidad') . ': <strong>' . ($is_crit_final ? $this->get_local_string('critical') : $this->get_local_string('notcritical')) . ' (' . $crit . ')</strong>' . $header_badge . '</small></div>
                      </div>';

            if (!empty($indicators)) {
                $html .= '<div class="student-indicators mb-3 border-bottom pb-3"><h6 class="font-weight-bold fw-bold text-muted small mb-2 text-center">' . $this->get_local_string('indicatorstate') . '</h6><div class="d-flex w-100 flex-row flex-nowrap justify-content-between">';
                foreach ($indicators as $ind) {
                    $isCrit = isset($user_indicators[$student->id][$ind->id]) ? $user_indicators[$student->id][$ind->id] : false;
                    $boxClass = $isCrit ? 'bg-danger text-white border-danger shadow-sm' : 'bg-light text-muted border';
                    $icon = $isCrit ? 'fa-exclamation-triangle' : 'fa-check';
                    $html .= '<div class="indicator-box text-center flex-fill mx-1 border ' . $boxClass . '"><i class="fa ' . $icon . ' mb-1" style="font-size: 1.1rem;"></i><br><span style="font-size: 0.75rem; font-weight: bold; line-height: 1;">' . s($ind->nombre) . '</span></div>';
                }
                $html .= '</div></div>';
            }

            if (!empty($feedbackresponses[$student->id])) {
                $currentfb = '';
                foreach ($feedbackresponses[$student->id] as $resp) {
                    if ($currentfb !== $resp['feedbackname']) {
                        $currentfb = $resp['feedbackname'];
                        $html .= '<div class="feedback-name font-weight-bold fw-bold mt-2 text-primary border-bottom pb-1"><i class="fa fa-comments"></i> ' . s($currentfb) . '</div>';
                    }
                    $icon = $resp['iscritical'] ? ' <i class="fa fa-exclamation-triangle text-danger"></i>' : '';
                    $db_badge = '';
                    if ($resp['is_dealbreaker']) {
                        $db_badge = ' <span class="badge ' . ($resp['db_type'] == 1 ? 'bg-danger' : 'bg-success') . ' text-white ml-1 ms-1" style="font-size: 0.7em;">Dealbreaker</span>';
                    }
                    $html .= '<div class="feedback-item-response mb-2 pl-2 ps-2 border-left border-start border-3">
                                <div class="feedback-question fw-semibold text-dark">' . s($resp['questionname']) . ' <span class="badge badge-light bg-light text-secondary border" style="font-size: 0.7em;">' . s($resp['indicator']) . '</span>' . $db_badge . '</div>
                                <div class="feedback-answer font-weight-bold text-dark">' . s($resp['responsevalue']) . $icon . '</div>
                              </div>';
                }
            }
            $html .= html_writer::end_div();
        }
        $html .= html_writer::end_div();
        $html .= '</div>';

        $html .= '<div class="tab-pane fade" id="crit-tab-graphs" role="tabpanel">';
        $html .= '<div class="graphs-container p-2 border rounded" style="max-height: 380px; overflow-y: auto;">';
        $bins = array_fill(0, 10, 0);
        foreach ($students as $student) { $bin = min(9, (int)((int)$student->criticidad / 25)); $bins[$bin]++; }
        $html .= '<h6 class="mb-2 font-weight-bold fw-bold border-bottom pb-1">' . $this->get_local_string('criticidaddistribution') . '</h6>';
        $chart = new \core\chart_bar();
        $series = new \core\chart_series($this->get_local_string('criticidad'), $bins);
        $colors = array_fill(0, 10, '#9B5239'); 
        $threshold_bin = floor($threshold / 25);
        for ($i = $threshold_bin; $i <= 9; $i++) { $colors[$i] = '#C83525'; }
        $series->set_colors($colors); $chart->add_series($series);
        $chart->set_labels(['0-24', '25-49', '50-74', '75-99', '100-124', '125-149', '150-174', '175-199', '200-224', '225+']);
        $html .= $OUTPUT->render($chart);
        $html .= '</div></div>';

        $html .= '<div class="tab-pane fade" id="crit-tab-config" role="tabpanel">';
        $html .= '<div class="config-container p-2 border rounded" style="max-height: 380px; overflow-y: auto;">';
        $html .= '<form method="POST" action="" class="small">';
        $html .= '<input type="hidden" name="sesskey" value="' . sesskey() . '">';
        $html .= '<div class="form-group mb-3">
                    <label class="font-weight-bold fw-bold">' . $this->get_local_string('crit_threshold') . ':</label>
                    <input type="number" name="crit_threshold" value="' . $threshold . '" class="form-control form-control-sm">
                    <small class="text-muted">' . $this->get_local_string('threshold_desc') . '</small>
                  </div>';
        $html .= '<h6 class="font-weight-bold fw-bold border-bottom pb-1 mb-2">' . $this->get_local_string('indicatorweights') . '</h6>';
        foreach ($indicators as $ind) {
            $w = isset($indicator_weights[$ind->id]) ? $indicator_weights[$ind->id] : 25;
            $html .= '<div class="form-group mb-2 d-flex align-items-center justify-content-between">
                        <label class="mb-0">' . s($ind->nombre) . '</label>
                        <input type="number" name="crit_weight_' . $ind->id . '" value="' . $w . '" class="form-control form-control-sm w-25">
                      </div>';
        }
        $html .= '<div class="mt-3 d-flex justify-content-between">
                    <button type="submit" name="save_crit_config" value="1" class="btn btn-sm btn-primary">' . $this->get_local_string('savechanges') . '</button>
                    <button type="submit" name="reset_crit_config" value="1" class="btn btn-sm btn-outline-danger" onclick="return confirm(\'' . $this->get_local_string('confirmreset') . '\');">' . $this->get_local_string('restoredefault') . '</button>
                  </div>';
        $html .= '</form></div></div>';
        
        $html .= '</div>';

        $html .= '<script>
        (function() {
            const sortSelect = document.getElementById("austral-dashboard-sort-select");
            const itemsContainer = document.getElementById("austral-dashboard-student-items-container");
            const detailContainer = document.getElementById("austral-dashboard-detail-container");
            const returnBtn = document.getElementById("crit-detail-return-btn");
            const detailBlocks = document.querySelectorAll(".crit-student-detail");

            const sortStrategies = {
                "crit-desc": (a, b) => (b.iscritical - a.iscritical) || (b.weight - a.weight) || a.name.localeCompare(b.name),
                "crit-asc": (a, b) => (a.iscritical - b.iscritical) || (a.weight - b.weight) || a.name.localeCompare(b.name),
                "name-asc": (a, b) => a.name.localeCompare(b.name),
                "name-desc": (b, a) => a.name.localeCompare(b.name)
            };

            function applySort(sortBy) {
                if (!sortStrategies[sortBy] || !itemsContainer) return;
                const items = Array.from(itemsContainer.getElementsByClassName("student-item"));
                const mappedItems = items.map(item => ({
                    element: item,
                    name: item.getAttribute("data-fullname") || "",
                    weight: parseInt(item.getAttribute("data-critweight"), 10) || 0,
                    iscritical: parseInt(item.getAttribute("data-iscritical"), 10) || 0
                }));
                mappedItems.sort(sortStrategies[sortBy]);
                mappedItems.forEach(({ element }) => itemsContainer.appendChild(element));
            }
            
            const exportBtn = document.getElementById("austral-dashboard-export-btn");
            
            sortSelect?.addEventListener("change", (e) => applySort(e.target.value));

            exportBtn?.addEventListener("click", () => {
                const data = JSON.parse(exportBtn.getAttribute("data-vectors"));
                const csvRows = [
                    ["userid", "is_critical", "criticidad", "has_dealbreaker", "has_review"]
                ];
                data.forEach(row => {
                    csvRows.push([row.userid, row.is_critical, row.criticidad, row.has_dealbreaker, row.has_review]);
                });
                
                const csvContent = "data:text/csv;charset=utf-8," 
                    + csvRows.map(e => e.join(",")).join("\n");
                
                const encodedUri = encodeURI(csvContent);
                const link = document.createElement("a");
                link.setAttribute("href", encodedUri);
                link.setAttribute("download", "criticidad_estudiantil_export.csv");
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            });

            itemsContainer?.addEventListener("click", (e) => {
                const link = e.target.closest("a");
                if (link) return;

                const studentItem = e.target.closest(".student-item");
                if (!studentItem) return;
                
                const userid = studentItem.getAttribute("data-userid");
                const targetBlock = document.getElementById(`crit-detail-user-${userid}`);
                if (targetBlock) {
                    itemsContainer.classList.add("d-none");
                    if (sortSelect) sortSelect.parentElement.classList.add("d-none");
                    if (exportBtn) exportBtn.parentElement.classList.add("d-none");
                    detailContainer.classList.remove("d-none");
                    detailBlocks.forEach(block => block.classList.add("d-none"));
                    targetBlock.classList.remove("d-none");
                }
            });

            returnBtn?.addEventListener("click", () => {
                detailContainer.classList.add("d-none");
                itemsContainer.classList.remove("d-none");
                if (sortSelect) sortSelect.parentElement.classList.remove("d-none");
                if (exportBtn) exportBtn.parentElement.classList.remove("d-none");
            });

            if (sortSelect) applySort(sortSelect.value);
        })();
        </script>';

        $this->content->text = $html;
        return $this->content;
    }

    public function applicable_formats() { return array('all' => true, 'my' => true); }
}
