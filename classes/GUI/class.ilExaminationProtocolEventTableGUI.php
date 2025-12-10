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

use ILIAS\Plugin\ExaminationProtocol\ilExaminationProtocolEventEnumeration;

/**
 * @author Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 */
class ilExaminationProtocolEventTableGUI extends ilTable2GUI
{
    protected ilExaminationProtocolPlugin $plugin;

    /**
     * @throws ilException
     */
    public function __construct(object $a_parent_obj, string $a_parent_cmd = '', string $a_template_context = '')
    {
        global $DIC;
        $ctrl = $DIC['ilCtrl'];
        $this->setId('texa_event_protocol');
        $this->setFormName('form_texa_event_protocol');
        $this->setFormAction($ctrl->getFormAction($a_parent_obj));
        parent::__construct($a_parent_obj, $a_parent_cmd, $a_template_context);
        $this->plugin = ilExaminationProtocolPlugin::getInstance();
        $this->buildTable();
    }

    protected function buildTable(): void
    {
        $this->setNoEntriesText($this->plugin->txt('table_empty'));
        $this->setEnableHeader(true);
        $this->setTitle($this->plugin->txt('protocol_tab_name'));
        $this->setRowTemplate('tpl.protocol_table_row.html', ilExaminationProtocolPlugin::getInstance()->getDirectory());
        $this->setLimit(5000);
        $this->addColumn($this->plugin->txt('event_table_column_start'), 'start_time');
        $this->addColumn($this->plugin->txt('event_table_column_end'), 'end_time');
        $this->addColumn($this->plugin->txt('event_table_column_typ'), 'event_type');
        $this->addColumn($this->plugin->txt('description'), 'description');
        $this->addColumn($this->plugin->txt('event_table_column_location'), 'location');
        $this->addColumn($this->plugin->txt('event_table_column_student_id'), 'student_id');
        $this->addColumn($this->plugin->txt('event_table_column_supervisor_id'), 'supervisor');

        foreach ($this->getSelectedColumns() as $column) {
            $this->addColumn($this->getSelectableColumns()[$column]['txt'], $column);
        }
        $this->addColumn($this->plugin->txt('event_table_column_btn_set_end'));
        $this->addColumn($this->plugin->txt('event_table_column_actions'), '', '90');
        $this->setDefaultOrderField('start_time');
        $this->setDefaultOrderDirection('asc');
    }

    public function getSelectableColumns(): array
    {
        $this->plugin = ilExaminationProtocolPlugin::getInstance();

        return [
            'modified_time' => [
                'txt' => $this->plugin->txt('event_table_column_timestamp_edit'),
                'a_sort_field' => 'modified_time',
                'default' => false,
            ],
            'modified_by' => [
                'txt' => $this->plugin->txt('event_table_column_supervisor_id_edit'),
                'a_sort_field' => 'modified_by',
                'default' => false,
            ],
            'created_time' => [
                'txt' => $this->plugin->txt('event_table_column_timestamp'),
                'a_sort_field' => 'created_time',
                'default' => false,
            ],
            'created_by' => [
                'txt' => $this->plugin->txt('event_table_column_creator_id'),
                'a_sort_field' => 'created_by',
                'default' => false,
            ],
        ];
    }

    /**
     * @throws ilTemplateException
     * @throws Exception
     */
    public function fillRow(array $a_set): void
    {
        $columns = $this->getColumnData($a_set);

        foreach ($columns as $column => $cell) {
            $this->tpl->setVariable($column, $cell);
        }
    }

    private function getColumnData(array $a_set): array
    {
        $columns = [
            'START_TIME' => $a_set['start_time'],
            'END_TIME' => $a_set['end_time'],
            'EVENT_TYPE' => $a_set['event_type'],
            'DESCRIPTION' => $a_set['description'],
            'LOCATION' => $a_set['location'],
            'STUDENT_ID' => $a_set['student_id'],
            'SUPERVISOR' => $a_set['supervisor'],
        ];
        $columns['CLASS'] = 'CSS_ROW';
        if ($a_set['event_type'] == ilExaminationProtocolEventEnumeration::getLanguageStringForKey(3)
            and $a_set['start_time'] == $a_set['end_time'])
        {
            $columns['CLASS'] = 'alert alert-danger';
        }

        foreach ($this->getSelectedColumns() as $column) {
            switch ($column) {
                case 'modified_time':
                    $columns['MODIFIED_TIME'] = $a_set['modified_time'];
                    break;
                case 'modified_by':
                    $columns['MODIFIED_BY'] = $a_set['modified_by'];
                    break;
                case 'created_time':
                    $columns['CREATED_TIME'] = $a_set['created_time'];
                    break;
                case 'created_by':
                    $columns['CREATED_BY'] = $a_set['created_by'];
                    break;
            }
        }
        $columns['END'] = $a_set['end'];
        $columns['ACTION'] = $a_set['action'];
        return $columns;
    }
}
