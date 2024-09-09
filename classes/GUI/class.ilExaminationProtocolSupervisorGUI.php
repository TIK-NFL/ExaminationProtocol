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

use ILIAS\Plugin\ExaminationProtocol\GUI\ilExaminationProtocolTableBaseController;

/**
 * @author            Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 * @ilCtrl_isCalledBy ilExaminationProtocolSupervisorGUI: ilObjectTestGUI, ilObjTestGUI, ilUIPluginRouterGUI, ilRepositoryGUI, ilAdministrationGUI, ilObjPluginDispatchGUI
 * @ilCtrl_Calls      ilExaminationProtocolSupervisorGUI: ilPermissionGUI, ilInfoScreenGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI, ilObjTestSettingsGeneralGUI
 */
class ilExaminationProtocolSupervisorGUI extends ilExaminationProtocolTableBaseController
{
    /**
     * @throws ilDatabaseException
     * @throws ilObjectNotFoundException
     * @throws ilCtrlException
     * @throws ilException
     */
    public function __construct()
    {
        parent::__construct();
        $this->tabs->activateSubTab(self::SUPERVISOR_TAB_ID);
        $this->table = new ilExaminationProtocolSupervisorTableGUI($this, self::CMD_SHOW, '', $this->protocolHasEntries);
    }

    /**
     * @throws ilCtrlException
     */
    protected function buildGUI(): void
    {
        $this->buildToolbar();
        $supervisors = $this->dbConnector->getAllSupervisorsByProtocolID((int)$this->protocolID);
        $this->table->setData($supervisors);
        $this->tpl->setContent($this->table->getHTML());
        $this->tpl->printToStdout();
    }

    /**
     * @throws ilCtrlException
     */
    protected function buildToolbar(): void
    {
        require_once 'Services/Form/classes/class.ilTextInputGUI.php';

        $this->toolbar->setFormAction($this->ctrl->getFormAction($this, self::CMD_SAVE));
        $textInput = new ilTextInputGUI($this->plugin->txt('supervisor_text_title'), 'designation');
        $this->toolbar->addInputItem($textInput, true);

        $btn = $this->uiFactory->button()->standard($this->plugin->txt('add'), '');
        $this->toolbar->addComponent($btn);

        if ($this->protocolHasEntries) {
            $this->tpl->setOnScreenMessage('info', $this->plugin->txt('lock'));
        }
    }

    /**
     * @throws ilCtrlException
     */
    protected function deleteContent(): void
    {
        if (!empty($_POST['supervisors'])) {
            foreach ($_POST['supervisors'] as $supervisor) {
                $this->dbConnector->deleteSupervisor($supervisor);
            }
        }
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    /**
     * @throws ilCtrlException
     */
    protected function saveContent(): void
    {
        $designation = $_POST['designation'];
        $supervisors = $this->dbConnector->getAllSupervisorsByProtocolID((int)$this->protocolID);

        if (!in_array($designation, $supervisors, true)) {
            $values = [
                ['integer', $this->protocolID],
                ['text', $designation],
            ];
            $this->dbConnector->insertSupervisor($values);
        }

        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    protected function applyFilter(): void
    {

    }

    protected function resetFilter(): void
    {

    }
}
