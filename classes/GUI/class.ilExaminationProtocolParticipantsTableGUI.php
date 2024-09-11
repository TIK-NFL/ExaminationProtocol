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

use ILIAS\Plugin\ExaminationProtocol\ilExaminationProtocolParticipantStatusEnumeration;

/**
 * @author Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 */
class ilExaminationProtocolParticipantsTableGUI extends ilTable2GUI
{
    protected ilExaminationProtocolPlugin $plugin;
    public array $current_filter;

    public function __construct(
        ?object $a_parent_obj,
        string $a_parent_cmd = '',
        string $a_template_context = '',
        bool $disabled = false,
        array $locations = []
    ) {
        parent::__construct($a_parent_obj, $a_parent_cmd, $a_template_context);
        global $DIC;
        $ilCtrl = $DIC['ilCtrl'];
        $this->plugin = ilExaminationProtocolPlugin::getInstance();
        $this->setId('texa_participant');
        $this->setFormName('form_texa_participant');
        $this->setEnableHeader(true);
        $this->setFormAction($ilCtrl->getFormAction($a_parent_obj, $a_parent_cmd));
        $this->buildTable($disabled, $locations);
    }

    private function buildTable(bool $disabled, array $locations) : void
    {
        $this->setTitle($this->plugin->txt('participant_table_title'));
        $this->setLimit(5000);
        $this->setNoEntriesText($this->plugin->txt('table_empty'));
        $this->setRowTemplate('tpl.participant_table_row.html',
            ilExaminationProtocolPlugin::getInstance()->getDirectory());

        if (!$disabled) {
            $this->addMultiCommand('delete', $this->lng->txt('delete'));
        }
        $this->addCommandButton('edit', $this->lng->txt('edit'));

        $status_options = ilExaminationProtocolParticipantStatusEnumeration::getAllOptionsInLanguage();
        $location_options = $this->buildLocationMapping($locations);
        $this->addMultiItemSelectionButton('participant_status', $status_options,'save_status', $this->plugin->txt('participant_execute_status'));
        $this->addMultiItemSelectionButton('participant_location', $location_options,'save_location', $this->plugin->txt('participant_execute_location'));
        $this->setShowRowsSelector(true);
        $this->setSelectAllCheckbox('participant');

        $this->initFilter();

        $this->addColumn('', 'participant', '1px', true);
        $this->addColumn($this->plugin->txt('participant_table_column_name'), 'name');
        $this->addColumn($this->plugin->txt('participant_table_column_login'), 'login');
        $this->addColumn($this->plugin->txt('participant_table_column_mrt'), 'matriculation');
        $this->addColumn($this->plugin->txt('participant_table_column_email'), 'email');
        $this->addColumn($this->plugin->txt('location_table_column_location'), 'participant_location');
        $this->addColumn($this->plugin->txt('participant_table_column_status'), 'participant_status');

        $this->setDefaultOrderField('matriculation');
        $this->setDefaultOrderDirection('asc');
    }

    private function buildLocationMapping(array $locations): array
    {
        $locationMap = [];
        foreach ($locations as $location) {
            $locationMap[$location['location_id']] = $location['designation'];
        }
        return $locationMap;
    }

    /**
     * @throws Exception
     */
    public function initFilter() : void
    {
        $this->setDefaultFilterVisiblity(true);

        $name = $this->addFilterItemByMetaType(
            'name',
            ilTable2GUI::FILTER_TEXT,
            false,
            $this->lng->txt('name')
        );
        $this->current_filter['name'] = $name->getValue();

        $login = $this->addFilterItemByMetaType(
            'login',
            ilTable2GUI::FILTER_TEXT,
            false,
            $this->lng->txt('login')
        );
        $this->current_filter['login'] = $login->getValue();

        $mrt = $this->addFilterItemByMetaType(
            'matriculation',
            ilTable2GUI::FILTER_TEXT,
            false,
            $this->lng->txt('matriculation')
        );
        $this->current_filter['matriculation'] = $mrt->getValue();

        $location = $this->addFilterItemByMetaType(
            'participant_location',
            ilTable2GUI::FILTER_TEXT,
            false,
            $this->plugin->txt('location_table_column_location')
        );
        $this->current_filter['participant_location'] = $location->getValue();

        $status = $this->addFilterItemByMetaType(
            'participant_status',
            ilTable2GUI::FILTER_TEXT,
            false,
            $this->plugin->txt('status')
        );
        $this->current_filter['participant_status'] = $status->getValue();
    }

    protected function fillRow(array $a_set) : void
    {
        $this->tpl->setCurrentBlock('REGULARS');
        $this->tpl->setVariable('CHECKBOX', $a_set['participant_id']);
        $this->tpl->setVariable('NAME', $a_set['name']);
        $this->tpl->setVariable('LOGIN', $a_set['login']);
        $this->tpl->setVariable('MATRICULATION', $a_set['matriculation']);
        $this->tpl->setVariable('EMAIL', $a_set['email']);
        $this->tpl->setVariable('LOCATION_NAME', $a_set['location_designation']);
        $this->tpl->setVariable('STATUS_NAME', $a_set['participant_status']);
        $this->tpl->parseCurrentBlock();
    }
}
