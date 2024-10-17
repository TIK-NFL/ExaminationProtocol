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
use ILIAS\Plugin\ExaminationProtocol\ilExaminationProtocolExporter;
use ILIAS\UI\Component\Legacy\Legacy;

/**
 * @author            Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 * @ilCtrl_isCalledBy ilExaminationProtocolExportGUI: ilObjectTestGUI, ilObjTestGUI, ilUIPluginRouterGUI, ilRepositoryGUI, ilAdministrationGUI, ilObjPluginDispatchGUI, ilExaminationProtocolEventInput
 * @ilCtrl_Calls      ilExaminationProtocolExportGUI:  ilPermissionGUI, ilInfoScreenGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI, ilObjTestSettingsGeneralGUI, ilExaminationProtocolEventInput
 */
class ilExaminationProtocolExportGUI extends ilExaminationProtocolTableBaseController
{
    private const TEXA_EXPORT_MODE = 'TEXA_EXPORT_MODE';
    protected string $html;
    private ilExaminationProtocolExporter $exporter;

    public function __construct()
    {
        parent::__construct();
        $this->tabs->activateSubTab(self::EXPORT_TAB_ID);
        $this->exporter = new ilExaminationProtocolExporter($this->testObject->test_id);
    }

    public function executeCommand(): void
    {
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
        $export_table = $this->buildTable();
        $page = [$export_table];
        $this->tpl->setContent($this->renderer->render($page));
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
    protected function buildTable(): Legacy
    {
        $export_table = new ilExaminationProtocolExportTableGUI($this, self::CMD_SHOW);
        $this->loadDataIntoTable($export_table);
        return $this->uiFactory->legacy($export_table->getHTML());
    }

    /**
     * @throws ilCtrlException
     * @throws Exception
     */
    private function loadDataIntoTable($export_table): void
    {
        if (!$this->exporter->hasRevision()) {
            return;
        }
        $data = [];
        $resource = $this->exporter->getResource();
        foreach ($resource->getAllRevisions() as $revision) {
            $row = $this->prepareTableRow($revision);
            $data[] = $row;
        }
        $export_table->setData($data);
    }

    /**
     * Prepares a table row for the export table
     *
     * @param $revision
     * @return array
     * @throws ilCtrlException
     */
    private function prepareTableRow($revision): array
    {
        $this->ctrl->setParameterByClass(self::class, 'revision', $revision->getVersionNumber());
        $download_url = $this->ctrl->getLinkTargetByClass(self::class, self::CMD_DOWNLOAD_EXPORT);
        $download_btn = $this->uiFactory->button()->shy($this->plugin->txt('download'), $download_url);
        $download_btn_render = $this->renderer->render($download_btn);

        $processed_date = strval($revision->getInformation()->getCreationDate()->getTimestamp());
        return [
            'version_number' => (string) $revision->getVersionNumber(),
            'file' => $revision->getTitle(),
            'size' => ($revision->getInformation()->getSize() / 1000) . " kB",
            'date' => $processed_date,
            'resource_id' => $revision->getIdentification(),
            'action' => $download_btn_render,
        ];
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
    public function downloadExport(): void
    {
        $query_parameters = $this->request->getQueryParams();
        $revision_number = intval($query_parameters['revision']);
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
