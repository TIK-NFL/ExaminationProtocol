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
        bool $disabled = false
    ) {
        parent::__construct($a_parent_obj, $a_parent_cmd, $a_template_context);

        global $DIC;
        $ilCtrl = $DIC['ilCtrl'];
        $this->plugin = ilExaminationProtocolPlugin::getInstance();
        $this->setId('texa_participant');
        $this->setFormName('form_texa_participant');
        $this->setEnableHeader(true);
        $this->setFormAction($ilCtrl->getFormAction($a_parent_obj, $a_parent_cmd));
        $this->buildTable($disabled);
    }

    private function buildTable(bool $disabled): void
    {
        $this->setTitle($this->plugin->txt('participant_table_title'));
        $this->setLimit(5000);
        $this->setNoEntriesText($this->plugin->txt('table_empty'));
        $this->setShowRowsSelector(true);
        $this->setSelectAllCheckbox('participant');
        if (!$disabled) {
            $this->addMultiCommand('delete', $this->lng->txt('delete'));
        }

        $this->addMultiCommand('0', ilExaminationProtocolParticipantStatusEnumeration::getLanguageStringForKey(0));
        $this->addMultiCommand('1', ilExaminationProtocolParticipantStatusEnumeration::getLanguageStringForKey(1));
        $this->addMultiCommand('2', ilExaminationProtocolParticipantStatusEnumeration::getLanguageStringForKey(2));
        $this->addMultiCommand('3', ilExaminationProtocolParticipantStatusEnumeration::getLanguageStringForKey(3));
        $this->addMultiCommand('4', ilExaminationProtocolParticipantStatusEnumeration::getLanguageStringForKey(4));
        $this->addMultiCommand('5', ilExaminationProtocolParticipantStatusEnumeration::getLanguageStringForKey(5));

        $this->setRowTemplate('tpl.participant_table_row.html',
            ilExaminationProtocolPlugin::getInstance()->getDirectory());
        $this->initFilter();
        $this->addColumn('', 'participant', '1px', true);
        $this->addColumn($this->plugin->txt('participant_table_column_name'), 'name');
        $this->addColumn($this->plugin->txt('participant_table_column_login'), 'login');
        $this->addColumn($this->plugin->txt('participant_table_column_mrt'), 'matriculation');
        $this->addColumn($this->plugin->txt('participant_table_column_email'), 'email');
        $this->addColumn($this->plugin->txt('participant_tabel_column_status'), 'participant_status');
        $this->setDefaultOrderField('matriculation');
        $this->setDefaultOrderDirection('asc');
    }

    /**
     * @throws Exception
     */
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
        $this->current_filter['matriculation'] = $mrt->getValue();
        $status = $this->addFilterItemByMetaType(
            'participant_status',
            ilTable2GUI::FILTER_TEXT,
            false,
            $this->plugin->txt('status')
        );
        $this->current_filter['participant_status'] = $status->getValue();
    }

    protected function fillRow(array $a_set): void
    {
        parent::fillRow([
            'CHECKBOX' => $a_set['participant_id'],
            'NAME' => $a_set['name'],
            'LOGIN' => $a_set['login'],
            'MATRICULATION' => $a_set['matriculation'],
            'EMAIL' => $a_set['email'],
            'STATUS' => $a_set['participant_status'],
        ]);
    }
}
