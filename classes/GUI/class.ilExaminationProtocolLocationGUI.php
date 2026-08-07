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

use ILIAS\Data\Order;
use ILIAS\Plugin\ExaminationProtocol\GUI\ilExaminationProtocolTableBaseController;

/**
 * @author            Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 * @ilCtrl_isCalledBy ilExaminationProtocolLocationGUI: ilObjectTestGUI, ilObjTestGUI, ilUIPluginRouterGUI, ilRepositoryGUI, ilAdministrationGUI, ilObjPluginDispatchGUI
 * @ilCtrl_Calls      ilExaminationProtocolLocationGUI: ilPermissionGUI, ilInfoScreenGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI, ilObjTestSettingsGeneralGUI
 */
class ilExaminationProtocolLocationGUI extends ilExaminationProtocolTableBaseController
{
    private const TABLE_ID = 'texa_location';
    private const TABLE_ROW_IDS = 'location_ids';


    public function __construct()
    {
        parent::__construct();
        $this->tabs->activateSubTab(self::LOCATION_TAB_ID);
        $this->initTableActionParameters(self::TABLE_ID, self::TABLE_ROW_IDS);
    }

    public function executeCommand(): void
    {
        if ($this->handleTableAction()) {
            return;
        }
        parent::executeCommand();
    }

    protected function buildGUI(): void
    {
        $this->buildToolbar();
        $this->tpl->setContent($this->buildTable());
        $this->tpl->printToStdout();
    }

    protected function buildTable(): string
    {
        $table = $this->uiFactory->table()->data(
            new ilExaminationProtocolLocationTableData(
                $this->dbConnector->getAllLocationsByProtocolID($this->protocolID)
            ),
            $this->plugin->txt('location_table_title'),
            [
                'designation' => $this->uiFactory->table()->column()->text(
                    $this->plugin->txt('location_table_column_location')
                ),
            ]
        )
            ->withId(self::TABLE_ID)
            ->withOrder(new Order('designation', Order::ASC))
            ->withRequest($this->request);

        if (!$this->protocolHasEntries) {
            $table = $table->withActions([
                self::CMD_DELETE => $this->getMultiTableAction(
                    $this->lng->txt('delete'),
                    self::CMD_DELETE
                ),
            ]);
        }

        return $this->renderer->render($table);
    }

    protected function buildToolbar(): void
    {
        $this->toolbar->setFormAction($this->ctrl->getFormAction($this, self::CMD_SAVE));
        $textInput = new ilTextInputGUI($this->plugin->txt('location_text_title'), 'location');
        $this->toolbar->addInputItem($textInput, true);
        $btn = $this->uiFactory->button()->standard($this->plugin->txt('add'), '');
        $this->toolbar->addComponent($btn);
        if ($this->protocolHasEntries) {
            $this->tpl->setOnScreenMessage('info', $this->plugin->txt('lock'));
        }
    }

    private function handleTableAction(): bool
    {
        $action = $this->getTableAction();
        if ($action === null) {
            return false;
        }
        if ($action !== self::CMD_DELETE || $this->protocolHasEntries) {
            return false;
        }

        foreach ($this->getTableRowIds() as $location_id) {
            $this->dbConnector->deleteLocation((string) $location_id);
        }
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
        return true;
    }

    protected function deleteContent(): void
    {
        foreach ($_POST['locations'] ?? [] as $location_id) {
            $this->dbConnector->deleteLocation((string) $location_id);
        }
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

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
