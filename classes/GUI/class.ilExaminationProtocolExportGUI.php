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
use ILIAS\Plugin\ExaminationProtocol\ilExaminationProtocolExporter;

/**
 * @author            Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 * @ilCtrl_isCalledBy ilExaminationProtocolExportGUI: ilObjectTestGUI, ilObjTestGUI, ilUIPluginRouterGUI, ilRepositoryGUI, ilAdministrationGUI, ilObjPluginDispatchGUI, ilExaminationProtocolEventInput
 * @ilCtrl_Calls      ilExaminationProtocolExportGUI:  ilPermissionGUI, ilInfoScreenGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI, ilObjTestSettingsGeneralGUI, ilExaminationProtocolEventInput
 */
class ilExaminationProtocolExportGUI extends ilExaminationProtocolTableBaseController
{
    private const TEXA_EXPORT_MODE = 'TEXA_EXPORT_MODE';
    private const TABLE_ID = 'texa_export';
    private const TABLE_ROW_IDS = 'version_number';
    protected string $html;
    private ilExaminationProtocolExporter $exporter;

    public function __construct()
    {
        parent::__construct();
        $this->tabs->activateSubTab(self::EXPORT_TAB_ID);
        $this->exporter = new ilExaminationProtocolExporter($this->testObject->test_id);
        $this->initTableActionParameters(self::TABLE_ID, self::TABLE_ROW_IDS);
    }

    public function executeCommand(): void
    {
        if ($this->handleTableAction()) {
            return;
        }
        parent::executeCommand();
        switch ($this->ctrl->getCmd()) {
            case self::CMD_CREATE_EXPORT:
                $this->createExport();
                break;
            case self::CMD_DOWNLOAD_EXPORT:
                $this->downloadExport();
                break;
        }
    }

    /**
     * @throws ilCtrlException
     */
    protected function buildGUI(): void
    {
        $this->buildToolbar();
        $this->buildNotification();
        $this->tpl->setContent($this->buildTable());
        $this->tpl->printToStdout();
    }

    /**
     * @throws ilCtrlException
     */
    protected function buildToolbar(): void
    {
        $options = [
            '0' => $this->plugin->txt('export_toolbar_option_table_with_students'),
            '1' => $this->plugin->txt('export_toolbar_option_list_with_students'),
            '2' => $this->plugin->txt('export_toolbar_option_table_without_students'),
            '3' => $this->plugin->txt('export_toolbar_option_list_without_students'),
        ];
        $this->toolbar->setFormAction($this->ctrl->getFormAction($this));
        $select_input = new ilSelectInputGUI('', self::TEXA_EXPORT_MODE);
        $select_input->setOptions($options);

        $this->toolbar->addInputItem($select_input, true);
        $this->toolbar->addFormButton($this->plugin->txt("protocol_create_export"), self::CMD_CREATE_EXPORT);
    }

    protected function buildNotification(): void
    {
        $queryParams = $this->request->getQueryParams();
        if (isset($queryParams['texa_notification']) && $queryParams['texa_notification'] == 'succes') {
            $this->tpl->setOnScreenMessage('info', $this->plugin->txt('protocol_export_created'));
        }
    }

    /**
     * @throws ilCtrlException
     */
    protected function buildTable(): string
    {
        $columns = [
            'file' => $this->uiFactory->table()->column()->text($this->plugin->txt('file')),
            'size' => $this->uiFactory->table()->column()->text($this->plugin->txt('size')),
            'date' => $this->uiFactory->table()->column()->date($this->plugin->txt('date'), $this->ilUser->getDateTimeFormat()),
        ];
        $actions = [
            self::CMD_DOWNLOAD_EXPORT => $this->getSingleTableAction(
                $this->plugin->txt('download'),
                self::CMD_DOWNLOAD_EXPORT
            ),
            self::CMD_DELETE => $this->getMultiTableAction(
                $this->lng->txt('delete'),
                self::CMD_DELETE
            ),
        ];

        $table = $this->uiFactory->table()->data(
            new ilExaminationProtocolExportTableData($this->getTableRecords()),
            $this->plugin->txt('sub_tab_export'),
            $columns
        )
            ->withId(self::TABLE_ID)
            ->withActions($actions)
            ->withOrder(new Order('date', Order::DESC))
            ->withRequest($this->request);

        return $this->renderer->render($table);
    }


    /** @return array<int, array<string, mixed>> */
    private function getTableRecords(): array
    {
        if (!$this->exporter->hasRevision()) {
            return [];
        }
        $data = [];
        foreach ($this->exporter->getResource()->getAllRevisions() as $revision) {
            $data[] = $this->prepareTableRow($revision);
        }
        return $data;
    }

    private function prepareTableRow($revision): array
    {
        return [
            'version_number' => (string) $revision->getVersionNumber(),
            'file' => $revision->getTitle(),
            'size' => ($revision->getInformation()->getSize() / 1000) . " kB",
            'date' => $revision->getInformation()->getCreationDate(),
        ];
    }

    private function handleTableAction(): bool
    {
        $action = $this->getTableAction();
        if ($action === null) {
            return false;
        }
        $ids = $this->getTableRowIds();

        if ($action === self::CMD_DOWNLOAD_EXPORT && isset($ids[0])) {
            $this->downloadExport((int) $ids[0]);
            return true;
        }
        if ($action === self::CMD_DELETE) {
            $this->exporter->deleteProtocolRevisions(array_map('intval', $ids));
            $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
            return true;
        }
        return false;
    }

    /**
     * @throws Exception
     */
    protected function createExport(): void
    {
        $table_mode = null;
        if ($this->http->wrapper()->post()->has(self::TEXA_EXPORT_MODE)) {
            $table_mode = $this->request->getParsedBody()[self::TEXA_EXPORT_MODE];
        }
        if (!is_null($this->exporter->createResource($table_mode))) {
            $this->ctrl->setParameterByClass(self::class, 'texa_notification', 'succes');
        }
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    /**
     * @throws Exception
     */
    protected function deleteContent(): void
    {
        if (!is_null($_POST['version_number'])) {
            $this->exporter->deleteProtocolRevisions($_POST['version_number']);
        }
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    /**
     * @throws Exception
     */
    public function downloadExport(?int $revision_number = null): void
    {
        $revision_number ??= (int) ($this->request->getQueryParams()['revision'] ?? 0);
        $revision = $this->exporter->getResource()->getSpecificRevision($revision_number);

        $download_consumer = $this->irss->consume()->download($revision->getIdentification());
        $download_consumer->setRevisionNumber($revision_number);
        $download_consumer->overrideFileName($revision->getTitle());
        $download_consumer->run();

        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    protected function saveContent()
    {
    }

    protected function applyFilter()
    {
    }

    protected function resetFilter()
    {
    }
}
