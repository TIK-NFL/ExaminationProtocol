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
 * @ilCtrl_isCalledBy ilExaminationProtocolLocationGUI: ilObjectTestGUI, ilObjTestGUI, ilUIPluginRouterGUI, ilRepositoryGUI, ilAdministrationGUI, ilObjPluginDispatchGUI
 * @ilCtrl_Calls      ilExaminationProtocolLocationGUI: ilPermissionGUI, ilInfoScreenGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI, ilObjTestSettingsGeneralGUI
 */
class ilExaminationProtocolLocationGUI extends ilExaminationProtocolTableBaseController
{
    /**
     * @throws ilCtrlException
     */
    public function __construct()
    {
        parent::__construct();
        $this->tabs->activateSubTab(self::LOCATION_TAB_ID);
        $this->table = new ilExaminationProtocolLocationTableGUI($this, self::CMD_SHOW, '', $this->protocolHasEntries);
    }

    /**
     * @throws ilCtrlException
     */
    protected function buildGUI(): void
    {
        $this->buildToolbar();
        $locations = $this->dbConnector->getAllLocationsByProtocolID($this->protocolID);
        $this->table->setData($locations);
        $this->tpl->setContent($this->table->getHTML());
        $this->tpl->printToStdout();
    }

    /**
     * @throws ilCtrlException
     */
    protected function buildToolbar(): void
    {
        if (!$this->protocolHasEntries) {
            require_once 'Services/Form/classes/class.ilTextInputGUI.php';
            $this->toolbar->setFormAction($this->ctrl->getFormAction($this, self::CMD_SAVE));

            $textInput = new ilTextInputGUI($this->plugin->txt('location_text_title'), 'location');
            $this->toolbar->addInputItem($textInput, true);

            $btn = $this->uiFactory->button()->standard($this->plugin->txt('add'), '');
            $this->toolbar->addComponent($btn);
        } else {
            $this->tpl->setOnScreenMessage('info', $this->plugin->txt('lock'));
        }
    }

    /**
     * @throws ilCtrlException
     */
    protected function deleteContent(): void
    {
        if (!is_null($_POST['locations'])) {
            foreach ($_POST['locations'] as $location) {
                $this->dbConnector->deleteLocation($location);
            }
        }
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    /**
     * @throws ilCtrlException
     */
    protected function saveContent(): void
    {
        $location = $_POST['location'] ?? '';
        $existingLocations = $this->dbConnector->getAllLocationsByProtocolID($this->protocolID);

        if ($location && !in_array($location, $existingLocations)) {
            $values = [
                ['integer', $this->protocolID],
                ['text', $location],
            ];
            $this->dbConnector->insertLocation($values);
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
