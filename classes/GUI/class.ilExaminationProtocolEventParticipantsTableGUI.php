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
use ILIAS\UI\Renderer;

/**
 * @author Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 */
class ilExaminationProtocolEventParticipantsTableGUI extends ilTable2GUI
{
    protected ilExaminationProtocolPlugin $plugin;
    public array $current_filter;
    protected Renderer $renderer;
    private array $locations;
    /**
     * @throws ilException
     */
    public function __construct(object $a_parent_obj, string $a_parent_cmd = '', string $a_template_context = '', array $locations = [])
    {
        global $DIC;
        $ilCtrl = $DIC['ilCtrl'];
        $this->plugin = ilExaminationProtocolPlugin::getInstance();
        $this->renderer = $DIC->ui()->renderer();
        $this->setId('texa_protocol_participant');
        parent::__construct($a_parent_obj, $a_parent_cmd, $a_template_context);
        $this->setTitle($this->plugin->txt('participant_table_title'));
        $this->setFormName('form_texa_protocol_participant');
        $this->setFormAction($ilCtrl->getFormAction($a_parent_obj, $a_parent_cmd));
        $this->addHiddenInput('entry_id', (string)$_SESSION['examination_protocol']['entry_id']);
        $this->locations = $locations;
        $this->buildTable();
    }

    private function buildTable(): void
    {
        $this->setNoEntriesText($this->plugin->txt('table_empty'));
        $this->setEnableHeader(true);
        $this->setShowRowsSelector(true);
        $this->setLimit(5000);
        $this->setSelectAllCheckbox('participant');
        $this->addMultiCommand('assign', $this->plugin->txt('participant_assign'));
        $this->addMultiCommand('unassign', $this->plugin->txt('participant_unassign'));
        $this->setRowTemplate('tpl.protocol_participant_table_row.html',
            ilExaminationProtocolPlugin::getInstance()->getDirectory());
        $this->initFilter();
        $this->addColumn('', 'participant', '1px', true);
        $this->addColumn($this->plugin->txt('participant_table_column_name'), 'name');
        $this->addColumn($this->plugin->txt('participant_table_column_login'), 'login');
        $this->addColumn($this->plugin->txt('participant_table_column_mrt'), 'matriculation');
        $this->addColumn($this->plugin->txt('participant_table_column_email'), 'email');
        $this->addColumn($this->plugin->txt('location_table_column_location'), 'location');
        $this->addColumn($this->plugin->txt('participant_table_column_status'), 'status');
        $this->addColumn($this->plugin->txt('participant_table_column_assigned'), 'assigned', '100');
        $this->setDefaultOrderField('matriculation');
        $this->setDefaultOrderDirection('asc');
    }

    public function initFilter(): void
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
        $this->current_filter['matriculation'] = $mrt->getValue();;

        $location = $this->addFilterItemByMetaType(
            'location',
            ilTable2GUI::FILTER_SELECT,
            false,
            $this->plugin->txt('location_table_column_location')
        );
        $location_options = [ -1 => $this->plugin->txt('all')] + $this->locations;
        $location->setOptions($location_options);
        $this->current_filter['location'] = $location->getValue();

        $status = $this->addFilterItemByMetaType(
            'status',
            ilTable2GUI::FILTER_SELECT,
            false,
            $this->plugin->txt('status')
        );
        $status_options = [ -1 => $this->plugin->txt('all')] + ilExaminationProtocolParticipantStatusEnumeration::getAllOptionsInLanguage();
        $status->setOptions($status_options);
        $this->current_filter['status'] = $status->getValue();
    }

    protected function fillRow(array $a_set): void
    {
        $this->tpl->setVariable('CHECKBOX', $a_set['participant_id']);
        $this->tpl->setVariable('NAME', $a_set['name']);
        $this->tpl->setVariable('LOGIN', $a_set['login']);
        $this->tpl->setVariable('MATRICULATION', $a_set['matriculation']);
        $this->tpl->setVariable('EMAIL', $a_set['email']);
        $this->tpl->setVariable('LOCATION', $a_set['location']);
        $this->tpl->setVariable('STATUS', $a_set['status']);
        $this->tpl->setVariable('CHECKED', $a_set['glyph']);
    }
}
