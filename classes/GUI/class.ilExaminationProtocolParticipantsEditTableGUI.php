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
class ilExaminationProtocolParticipantsEditTableGUI extends ilTable2GUI
{
    protected ilExaminationProtocolPlugin $plugin;
    public array $current_filter;
    private array $locations;
    private array $participant_status;

    public function __construct(
        ?object $a_parent_obj,
        string $a_parent_cmd = '',
        string $a_template_context = '',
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
        $this->participant_status = ilExaminationProtocolParticipantStatusEnumeration::getAllOptionsInLanguage();
        $this->locations = $locations;
        $this->buildTable();
    }

    private function buildTable() : void
    {
        $this->setTitle($this->plugin->txt('participant_table_title'));
        $this->setLimit(5000);
        $this->setNoEntriesText($this->plugin->txt('table_empty'));
        $this->setRowTemplate('tpl.participant_edit_table_row.html',
            ilExaminationProtocolPlugin::getInstance()->getDirectory());
        $this->addCommandButton('save', $this->lng->txt('save'));
        $this->setShowRowsSelector(false);
        $this->setSelectAllCheckbox('participant');

        //$this->initFilter();
        //$this->addColumn('', 'participant', '1px', true);
        $this->addColumn($this->plugin->txt('participant_table_column_name'), 'name');
        $this->addColumn($this->plugin->txt('participant_table_column_login'), 'login');
        $this->addColumn($this->plugin->txt('participant_table_column_mrt'), 'matriculation');
        $this->addColumn($this->plugin->txt('participant_table_column_email'), 'email');
        $this->addColumn($this->plugin->txt('location_table_column_location'), 'participant_location');
        $this->addColumn($this->plugin->txt('participant_table_column_status'), 'participant_status');

        $this->setDefaultOrderField('matriculation');
        $this->setDefaultOrderDirection('asc');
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
        $this->tpl->setVariable('PARTICIPANT_ID', $a_set['participant_id']);
        //$this->tpl->setVariable('VAL_CHECKBOX', $a_set['participant_id']);
        $this->tpl->setVariable('NAME', $a_set['name']);
        $this->tpl->setVariable('LOGIN', $a_set['login']);
        $this->tpl->setVariable('MATRICULATION', $a_set['matriculation']);
        $this->tpl->setVariable('EMAIL', $a_set['email']);
        $this->tpl->setVariable('LOCATION_NAME', $a_set['location_designation']);
        $this->tpl->setVariable('STATUS_NAME', $a_set['participant_status']);
        $this->tpl->parseCurrentBlock();

        foreach ($this->locations as $location) {
            $this->tpl->setCurrentBlock('LOCATION');
            $this->tpl->setVariable('LOCATION_ID', $location['location_id']);
            $this->tpl->setVariable('LOCATION_NAME', $location['designation']);

            if ($location['designation'] == $a_set['location_designation']) {
                $this->tpl->setVariable('LOCATION_CHECKED', 'selected="selected"');
            }
            $this->tpl->parseCurrentBlock();
        }

        foreach ($this->participant_status as $status) {
            $this->tpl->setCurrentBlock('STATUS');
            $this->tpl->setVariable('STATUS_ID', ilExaminationProtocolParticipantStatusEnumeration::getKeyForLanguageString($status));
            $this->tpl->setVariable('STATUS_NAME', $status);

            if ($status == $a_set['participant_status']) {
                $this->tpl->setVariable('STATUS_CHECKED', 'selected="selected"');
            }
            $this->tpl->parseCurrentBlock();
        }
    }
}
