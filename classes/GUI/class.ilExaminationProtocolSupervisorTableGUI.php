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

/**
 * @author Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 */
class ilExaminationProtocolSupervisorTableGUI extends ilTable2GUI
{
    /** @var ilExaminationProtocolPlugin */
    protected $plugin;
    /** @var bool  */
    private $disabled;

    /**
     * @param object $a_parent_obj
     * @param string $a_parent_cmd
     * @param string $a_template_context
     * @param bool   $disabled
     */
    public function __construct($a_parent_obj, $a_parent_cmd = "", $a_template_context = "", bool $disabled = false)
    {
        global $DIC;
        $ilCtrl = $DIC['ilCtrl'];
        $this->plugin = ilExaminationProtocolPlugin::getInstance();
        $this->disabled = $disabled;
        $this->setId("texa_supervisor");
        parent::__construct($a_parent_obj, $a_parent_cmd, $a_template_context);
        $this->setTitle($this->plugin->txt('supervisor_table_title'));
        $this->setFormName('formSupervisor');
        $this->setNoEntriesText($this->plugin->txt('table_empty'));
        $this->setEnableHeader(true);

        if (!$this->disabled) {
            $this->setShowRowsSelector(true);
            $this->setSelectAllCheckbox('designations');
            $this->addMultiCommand("delete", $this->lng->txt('delete'));
        }
        $this->setRowTemplate('tpl.supervisor_table_row.html', ilExaminationProtocolPlugin::getInstance()->getDirectory());
        $this->setFormAction($ilCtrl->getFormAction($a_parent_obj, $a_parent_cmd));
        $this->addColumn('', 'designation_id', '1px', true);
        $this->addColumn($this->plugin->txt("supervisor_table_column_name"), 'designation');
    }

    protected function fillRow($a_set): void
    {
        $checkbox = "";
        if (!$this->disabled) {
            $checkbox = ilUtil::formCheckbox(false, 'designations[]', $a_set['designation_id']);
        }
        parent::fillRow([
            'CHECKBOX' => $checkbox,
            'DESIGNATION' => $a_set['designation'],
        ]);
    }
}
