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
 * @ilCtrl_isCalledBy ilExaminationProtocolSupervisorGUI: ilObjectTestGUI, ilObjTestGUI, ilUIPluginRouterGUI, ilRepositoryGUI, ilAdministrationGUI, ilObjPluginDispatchGUI
 * @ilCtrl_Calls      ilExaminationProtocolSupervisorGUI: ilPermissionGUI, ilInfoScreenGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI, ilObjTestSettingsGeneralGUI
 */
class ilExaminationProtocolSupervisorGUI extends ilExaminationProtocolTableBaseController
{
    private const TABLE_ID = 'texa_supervisor';
    private const TABLE_ROW_IDS = 'supervisor_ids';


    public function __construct()
    {
        parent::__construct();
        $this->tabs->activateSubTab(self::SUPERVISOR_TAB_ID);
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
            new ilExaminationProtocolSupervisorTableData(
                $this->dbConnector->getAllSupervisorsByProtocolID((int) $this->protocolID)
            ),
            $this->plugin->txt('supervisor_table_title'),
            [
                'designation' => $this->uiFactory->table()->column()->text(
                    $this->plugin->txt('supervisor_table_column_name')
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
        $textInput = new ilTextInputGUI($this->plugin->txt('supervisor_text_title'), 'designation');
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

        foreach ($this->getTableRowIds() as $supervisor_id) {
            $this->dbConnector->deleteSupervisor((string) $supervisor_id);
        }
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
        return true;
    }

    protected function deleteContent(): void
    {
        foreach ($_POST['supervisors'] ?? [] as $supervisor_id) {
            $this->dbConnector->deleteSupervisor((string) $supervisor_id);
        }
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    protected function saveContent(): void
    {
        $designation = $_POST['designation'] ?? '';
        $supervisors = $this->dbConnector->getAllSupervisorsByProtocolID((int) $this->protocolID);

        if ($designation !== '' && !in_array($designation, array_column($supervisors, 'designation'), true)) {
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
