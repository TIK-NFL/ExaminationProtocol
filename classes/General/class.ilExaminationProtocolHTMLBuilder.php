<?php
declare(strict_types=1);

/**
 * This file is part of ILIAS, a powerful learning management system
 * published by ILIAS open source e-Learning e.V.
 *
 * ILIAS is licensed with the GPL-3.0,
 * see https://www.gnu.org/licenses/gpl-3.0.en.html
 * You should have received a copy of said license along with the
 * source code, too.
 *
 * If this is not the case or you just want to try ILIAS, you'll find
 * us at:
 * https://www.ilias.de
 * https://github.com/ILIAS-eLearning
 *
 ********************************************************************
 */

namespace ILIAS\Plugin\ExaminationProtocol;

use ilDate;
use ilDateTime;
use ilExaminationProtocolPlugin;
use ilSystemStyleException;
use ilTemplate;
use ilTemplateException;
use RuntimeException;

/**
 * @author Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 */
class ilExaminationProtocolHTMLBuilder
{
    private const CSS = '/templates/default/export/css/export.css';
    public const MODE_TABLE_WITH_PARTICIPANTS = 0;
    public const MODE_LIST_WITH_PARTICIPANTS = 1;
    public const MODE_TABLE_EVENTS_ONLY = 2;
    public const MODE_LIST_EVENTS_ONLY = 3;

    private ilExaminationProtocolPlugin $plugin;
    private ilExaminationProtocolDBConnector $db_connector;
    private array $protocol_settings;
    private string $page_title;
    private array $supervisors;
    private array $locations;
    private array $location_mapping;
    private array $supervisor_mapping;
    private array $participant_user_mapping;
    private array $student_string_cache = [];
    private array $login_cache = [];
    private array $protocol;
    private array $participants;
    private ilTemplate $tpl;
    private $ilUser;

    public function __construct(int $test_id)
    {
        global $DIC;
        $this->ilUser = $DIC['ilUser'];
        $plugin = ilExaminationProtocolPlugin::getInstance();
        if ($plugin === null) {
            throw new RuntimeException('ExaminationProtocol plugin is not initialized.');
        }
        $this->plugin = $plugin;
        $this->db_connector = new ilExaminationProtocolDBConnector();
        $protocol_id = intval($this->db_connector->getProtocolIDByTestID($test_id));
        $this->protocol_settings = $this->db_connector->getSettingsByTestID($test_id);
        $this->page_title = $this->db_connector->getTestTitleById($test_id)
            . ' [obj_id: ' . $this->protocol_settings['test_id'] . ']';
        $this->protocol = $this->db_connector->getAllProtocolEntriesByProtocolID($protocol_id);
        $this->supervisors = $this->db_connector->getAllSupervisorsByProtocolID($protocol_id);
        $this->locations = $this->db_connector->getAllLocationsByProtocolID($protocol_id);
        $this->location_mapping = $this->buildLocationMapping();
        $this->supervisor_mapping = array_column($this->supervisors, 'designation', 'supervisor_id');
        $this->participants = $this->db_connector->getAllParticipantsByProtocolID($protocol_id);
        $this->participant_user_mapping = array_column($this->participants, 'usr_id', 'participant_id');
    }

    private function setBlock(ilTemplate $tpl, string $key, string $value): void
    {
        $tpl->setCurrentBlock($key);
        $tpl->setVariable($key, $value);
        $tpl->parseCurrentBlock();
    }

    /**
     * @return string html page
     */
    public function buildPage(int $table_mode): string
    {
        $this->tpl = new ilTemplate($this->plugin->getDirectory() . '/templates/default/export/tpl.construct.html',
            true, true);
        $this->buildHeader();
        $this->buildInfo();
        $this->buildEvents($table_mode);
        $this->buildParticipants($table_mode);
        return $this->tpl->get();
    }

    /**
     * @throws ilTemplateException
     */
    private function buildHeader(): void
    {
        $css = file_get_contents($this->plugin->getDirectory() . self::CSS);
        $this->setBlock($this->tpl, 'CSS_BLOCK', $css);
        $this->setBlock($this->tpl, 'TITLE', $this->page_title);
    }

    /**
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     * @throws \ilDateTimeException
     */
    private function buildInfo(): void
    {
        $info_tpl = new ilTemplate($this->plugin->getDirectory() . '/templates/default/export/tpl.info_block.html',
            true, true);
        $today = new ilDate(time(), IL_CAL_UNIX);
        $no_entry = $this->plugin->txt('no_entry');

        $blocks = [
            'EXAM_TITLE' => $this->page_title,
            'EXAM_RESPONSIBLE_TEXT' => $this->getPropertyValue('exam_responsible_persons',
                'settings_general_text_responsible_persons', $no_entry),
            'HEADLINE_INFO' => $this->plugin->txt('html_info_headline'),
            'EXAM_DESC_TEXT' => $this->plugin->txt('settings_general_text_examination_description'),
            'EXAM_DESC_VALUE' => $this->protocol_settings['exam_description'] ?: $no_entry,
            'SUPERVISION_TEXT' => $this->plugin->txt('settings_supervision_section_title'),
            'SUPERVISION_VALUE' => $this->getSupervisionText(),
            'EXPORT_DATE_TEXT' => $this->plugin->txt('protocol_creation_date'),
            'EXPORT_DATE_VALUE' => $today->get(2, 'Y.m.d', $this->ilUser->getTimezone()),
            'SUPERVISION_LIST_TEXT' => $this->plugin->txt('html_supervisors'),
            'SUPERVISION_LIST_VALUE' => $this->getSupervisorList($no_entry),
            'EXAM_MODE_TEXT' => $this->plugin->txt('settings_examination_type_radiobutton_title'),
            'EXAM_MODE_VALUE' => $this->getTypeText(),
            'RESOURCE_MODE_TEXT' => $this->plugin->txt('settings_material_radiobutton_title'),
            'RESOURCE_MODE_VALUE' => $this->getExamPolicyText(),
            'LOCATION_TEXT' => $this->plugin->txt('settings_location_section_title'),
            'LOCATION_VALUE' => $this->getLocationText(),
            'TOOLS_MODE_TEXT' => $this->plugin->txt('settings_examination_type_radiobutton_software_title'),
            'TOOLS_MODE_VALUE' => $this->getToolText(),
            'LOCATION_LIST_TEXT' => $this->plugin->txt('html_location'),
            'LOCATION_LIST_VALUE' => $this->getLocationsList(),
            'TOOLS_DESC_TEXT' => $this->plugin->txt('settings_examination_type_textarea_additional_software_title'),
            'TOOLS_DESC_VALUE' => $this->protocol_settings['tools_description'] ?: $no_entry,
            'RESOURCE_DESC_TEXT' => $this->plugin->txt('settings_material_textarea_additional_information_title'),
            'RESOURCE_DESC_VALUE' => $this->protocol_settings['resources_description'] ?: $no_entry,
        ];

        foreach ($blocks as $block => $value) {
            $this->setBlock($info_tpl, $block, $value);
        }

        $this->setBlock($this->tpl, 'INFO_BLOCK', $info_tpl->get());
    }

    private function getPropertyValue(string $property, string $prefix, string $default): string
    {
        $value = $this->protocol_settings[$property] ?: $default;
        return $prefix ? $this->plugin->txt($prefix) . ": " . $value : $value;
    }

    private function getSupervisionText(): string
    {
        switch ($this->protocol_settings['supervision_mode']) {
            case 0:
                return $this->plugin->txt('settings_supervision_radiobutton_option_onsite');
            case 1:
                return $this->plugin->txt('settings_supervision_radiobutton_option_remote');
            default:
                return $this->plugin->txt('settings_supervision_radiobutton_option_none');
        }
    }

    private function getSupervisorList(string $no_entry): string
    {
        if ($this->protocol_settings['supervision_mode'] != 2) {
            $supervisor_list = implode(", ", array_column($this->supervisors, 'designation'));
            return $supervisor_list ?: $no_entry;
        }
        return '';
    }

    private function getTypeText(): string
    {
        return $this->protocol_settings['examination_mode'] == 0
            ? $this->plugin->txt('settings_examination_type_radiobutton_option_online')
            : $this->plugin->txt('settings_examination_type_radiobutton_option_upload');
    }

    private function getExamPolicyText(): string
    {
        switch ($this->protocol_settings['resources_mode']) {
            case 0:
                return $this->plugin->txt('settings_material_radiobutton_option_closed_book');
            case 1:
                return $this->plugin->txt('settings_material_radiobutton_option_open_book');
            default:
                return $this->plugin->txt('settings_material_radiobutton_option_other');
        }
    }

    private function getLocationText(): string
    {
        return $this->protocol_settings['location_mode'] == 0
            ? $this->plugin->txt('settings_location_radiobutton_option_on_premise')
            : $this->plugin->txt('settings_location_radiobutton_option_remote');
    }

    private function getToolText(): string
    {
        return $this->protocol_settings['tools_mode'] == 0
            ? $this->plugin->txt('settings_examination_type_radiobutton_software_only_ilias_line')
            : $this->plugin->txt('settings_examination_type_radiobutton_software_additional_software_line');
    }

    private function getLocationsList(): string
    {
        $locations_list = implode(", ", array_column($this->locations, 'designation'));
        return $locations_list ?: $this->plugin->txt('no_entry');
        //return '';
    }

    private function buildLocationMapping(): array
    {
        return array_column($this->locations, 'designation', 'location_id');
    }

    private function getDesignationForLocationID(int $location_id): string
    {
        return $this->location_mapping[$location_id]
            ?? $this->plugin->txt('participant_no_location');
    }

    /**
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
    private function buildEvents(int $table_mode): void
    {
        $mode = in_array($table_mode, [self::MODE_TABLE_WITH_PARTICIPANTS, self::MODE_TABLE_EVENTS_ONLY], true);
        $event_options = ilExaminationProtocolEventEnumeration::getAllOptionsInLanguage();
        $event_tpl = $this->initializeTemplate($mode);
        $this->setBlock($event_tpl, 'HEADLINE_EVENTS', $this->plugin->txt('html_event_headline'));

        $rows_html = '';
        foreach ($this->protocol as $row) {
            $row_tpl = $this->initializeRowTemplate($mode);
            if (!$mode) {
                $this->header($row_tpl);
            }

            $row_data = [
                'start_datetime' => $this->formatDateTime($row['start_time']),
                'end_datetime' => $this->formatDateTime($row['end_time']),
                'student_ids' => $this->buildStudentIDs(intval($row['entry_id'])),
                'event_value' => $event_options[$row['event_category']],
                'event_desc_value' => $row['description'],
                'location' => $this->getLocation(intval($row['location_id'])),
                'supervisor_value' => $this->getSupervisor(intval($row['supervisor_id'])),
                'last_edit_datetime' => $this->formatDateTime($row['modified_time']),
                'editor' => $this->getUserLogin(intval($row['modified_by'])),
                'creation_datetime' => $this->formatDateTime($row['created_time']),
                'creator' => $this->getUserLogin(intval($row['created_by'])),
            ];
            $this->setRowBlocks($row_tpl, $row_data);
            $rows_html .= $row_tpl->get();
        }

        $this->setBlock($event_tpl, 'TABLE_ROWS', $rows_html);
        $this->setBlock($this->tpl, 'EVENT_BLOCK', $event_tpl->get());
    }

    /**
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
    private function initializeTemplate(bool $table): ilTemplate
    {
        $template_path = $table ? '/templates/default/export/tpl.table_block.html' : '/templates/default/export/tpl.list_block.html';
        $event_tpl = new ilTemplate($this->plugin->getDirectory() . $template_path, true, true);
        if ($table) {
            $this->header($event_tpl);
        }
        return $event_tpl;
    }

    /**
     * @param ilTemplate $template
     * @return void
     */
    private function header(ilTemplate $template): void
    {
        $this->setBlock($template, 'START_TEXT', $this->plugin->txt('event_table_column_start'));
        $this->setBlock($template, 'END_TEXT', $this->plugin->txt('event_table_column_end'));
        $this->setBlock($template, 'PARTICIPANT_TEXT', $this->plugin->txt('event_table_column_student_id'));
        $this->setBlock($template, 'EVENT_TEXT', $this->plugin->txt('event_table_column_typ'));
        $this->setBlock($template, 'EVENT_DESC_TEXT', $this->plugin->txt('event_table_column_event'));
        $this->setBlock($template, 'LOCATION_TEXT', $this->plugin->txt('event_table_column_location'));
        $this->setBlock($template, 'SUPERVISOR_TEXT', $this->plugin->txt('event_table_column_supervisor_id'));
        $this->setBlock($template, 'LAST_EDIT_TEXT', $this->plugin->txt('event_table_column_timestamp_edit'));
        $this->setBlock($template, 'LAST_EDIT_BY_TEXT', $this->plugin->txt('event_table_column_supervisor_id_edit'));
        $this->setBlock($template, 'CREATED_TEXT', $this->plugin->txt('event_table_column_timestamp'));
        $this->setBlock($template, 'CREATED_BY_TEXT', $this->plugin->txt('event_table_column_creator_id'));
    }

    /**
     * @throws ilTemplateException
     * @throws ilSystemStyleException
     */
    private function initializeRowTemplate(bool $table): ilTemplate
    {
        $template_path = $table ? '/templates/default/export/tpl.table_row.html' : '/templates/default/export/tpl.list_row.html';
        return new ilTemplate($this->plugin->getDirectory() . $template_path, true, true);
    }

    private function formatDateTime(string $datetime): ilDateTime
    {
        return new ilDateTime($datetime, IL_CAL_DATETIME, 'UTC');
    }

    private function buildStudentIDs(int $entry_id): string
    {
        $student_ids = [];
        foreach ($this->db_connector->getAllProtocolParticipants($entry_id) as $participant) {
            $participant_id = (int) $participant['participant_id'];
            $user_id = $this->participant_user_mapping[$participant_id] ?? null;
            if ($user_id !== null) {
                $student_ids[] = $this->buildStudentString((int) $user_id);
            }
        }
        return implode('<br>', $student_ids);
    }

    private function buildStudentString(int $usr_id): string
    {
        if (array_key_exists($usr_id, $this->student_string_cache)) {
            return $this->student_string_cache[$usr_id];
        }
        $matriculation = $this->db_connector->getMatriculationByUserID($usr_id);
        $user = $this->db_connector->getUsernameByUserID($usr_id);
        if ($user === null) {
            return $this->student_string_cache[$usr_id] = '';
        }
        return $this->student_string_cache[$usr_id] =
            $user['lastname'] . ', ' . $user['firstname']
            . ' (' . $matriculation . ', [' . $user['login'] . '])';
    }

    private function getLocation(int $location_id): string
    {
        if ((int) $this->protocol_settings['location_mode'] === 0 && $location_id !== 0) {
            return $this->location_mapping[$location_id]
                ?? $this->plugin->txt('entry_dropdown_location_no_location');
        }
        return $this->plugin->txt('entry_dropdown_location_no_location');
    }

    private function getSupervisor(int $supervisor_id): string
    {
        return $this->supervisor_mapping[$supervisor_id]
            ?? $this->plugin->txt('entry_dropdown_supervisor_no_supervisor');
    }

    private function getUserLogin(int $user_id): string
    {
        return $this->login_cache[$user_id]
            ??= $this->db_connector->getLoginByUserID($user_id);
    }

    private function setRowBlocks(ilTemplate $row_tpl, array $row_data): void
    {
        $this->setBlock($row_tpl, 'START_VALUE',
            $row_data['start_datetime']->get(IL_CAL_FKT_DATE, 'Y.m.d H:i', $this->ilUser->getTimezone()));
        $this->setBlock($row_tpl, 'END_VALUE',
            $row_data['end_datetime']->get(IL_CAL_FKT_DATE, 'Y.m.d H:i', $this->ilUser->getTimezone()));
        $this->setBlock($row_tpl, 'PARTICIPANT_VALUE', $row_data['student_ids']);
        $this->setBlock($row_tpl, 'EVENT_VALUE', $row_data['event_value']);
        $this->setBlock($row_tpl, 'EVENT_DESC_VALUE', $row_data['event_desc_value']);
        $this->setBlock($row_tpl, 'LOCATION_VALUE', $row_data['location']);
        $this->setBlock($row_tpl, 'SUPERVISOR_VALUE', $row_data['supervisor_value']);
        $this->setBlock($row_tpl, 'LAST_EDIT_VALUE',
            $row_data['last_edit_datetime']->get(IL_CAL_FKT_DATE, 'Y.m.d H:i', $this->ilUser->getTimezone()));
        $this->setBlock($row_tpl, 'LAST_EDIT_BY_VALUE', $row_data['editor']);
        $this->setBlock($row_tpl, 'CREATED_VALUE',
            $row_data['creation_datetime']->get(IL_CAL_FKT_DATE, 'Y.m.d H:i', $this->ilUser->getTimezone()));
        $this->setBlock($row_tpl, 'CREATED_BY_VALUE', $row_data['creator']);
    }

    /**
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
    private function buildParticipants(int $table_mode): void
    {
        if (in_array($table_mode, [self::MODE_TABLE_EVENTS_ONLY, self::MODE_LIST_EVENTS_ONLY], true)) {
            return;
        }

        $participant_tpl = new ilTemplate($this->plugin->getDirectory() . '/templates/default/export/tpl.participant_block.html',
            true, true);

        $this->setBlock($participant_tpl, 'HEADLINE_PARTICIPANTS', $this->plugin->txt('html_participant_headline'));
        $this->setBlock($participant_tpl, 'PARTICIPANT_ONE_TEXT', $this->plugin->txt('event_table_column_student_id'));
        $this->setBlock($participant_tpl, 'PARTICIPANT_ONE_STATUS_TEXT', $this->plugin->txt('html_participant_status'));
        $this->setBlock($participant_tpl, 'PARTICIPANT_ONE_LOCATION_TEXT', $this->plugin->txt('location_table_column_location'));
        $this->setBlock($participant_tpl, 'PARTICIPANT_TWO_TEXT', $this->plugin->txt('event_table_column_student_id'));
        $this->setBlock($participant_tpl, 'PARTICIPANT_TWO_STATUS_TEXT', $this->plugin->txt('html_participant_status'));
        $this->setBlock($participant_tpl, 'PARTICIPANT_TWO_LOCATION_TEXT', $this->plugin->txt('location_table_column_location'));
        $participant_rows = '';
        $sort_participants = [];
        foreach ($this->participants as $participant) {
            $participant['name'] = $this->buildStudentString(intval($participant['usr_id']));
            $sort_participants[] = $participant;
        }
        $names = array_column($sort_participants, 'name');
        $names_lower = array_map('strtolower', $names);
        array_multisort( $names_lower, SORT_STRING, $sort_participants);
        for ($i = 0; $i < count($sort_participants); $i += 2) {
            $participant_row_tpl = new ilTemplate($this->plugin->getDirectory() . '/templates/default/export/tpl.participant_row.html',
                true, true);
            $first = $sort_participants[$i];
            $second = $sort_participants[$i + 1] ?? null;

            $this->setBlock($participant_row_tpl, 'PARTICIPANT_ONE_STUDENT_VALUE',
                $first['name']);
            $this->setBlock($participant_row_tpl, 'PARTICIPANT_ONE_STATUS_VALUE',
                ilExaminationProtocolParticipantStatusEnumeration::getLanguageStringForKey(intval($first['participant_status'])));
            $this->setBlock($participant_row_tpl, 'PARTICIPANT_ONE_LOCATION_VALUE',
                $this->getDesignationForLocationID(intval($first['location_id'])));
            if ($second) {
                $this->setBlock($participant_row_tpl, 'PARTICIPANT_TWO_STUDENT_VALUE',
                    $second['name']);
                $this->setBlock($participant_row_tpl, 'PARTICIPANT_TWO_STATUS_VALUE',
                    ilExaminationProtocolParticipantStatusEnumeration::getLanguageStringForKey(intval($second['participant_status'])));
                $this->setBlock($participant_row_tpl, 'PARTICIPANT_TWO_LOCATION_VALUE',
                    $this->getDesignationForLocationID(intval($second['location_id'])));
            }
            $participant_rows .= $participant_row_tpl->get();
        }
        $this->setBlock($participant_tpl, 'TABLE_ROWS', $participant_rows);
        $this->setBlock($this->tpl, 'PARTICIPANT_BLOCK', $participant_tpl->get());
    }
}
