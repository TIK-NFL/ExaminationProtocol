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
use ILIAS\Plugin\ExaminationProtocol\ilExaminationProtocolParticipantStatusEnumeration;

/**
 * @author            Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 * @ilCtrl_isCalledBy ilExaminationProtocolParticipantsEditGUI: ilObjectTestGUI, ilObjTestGUI, ilUIPluginRouterGUI, ilRepositoryGUI, ilRepositorySearchGUI, ilAdministrationGUI, ilObjPluginDispatchGUI
 * @ilCtrl_Calls      ilExaminationProtocolParticipantsEditGUI: ilPermissionGUI, ilInfoScreenGUI, ilRepositoryGUI, ilRepositorySearchGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI, ilObjTestSettingsGeneralGUI
 */
class ilExaminationProtocolParticipantsEditGUI extends ilExaminationProtocolTableBaseController
{
    private const TABLE_ID = 'texa_participant_edit';
    private const TABLE_ROW_IDS = 'participant_ids';
    private const ACTION_STATUS_PREFIX = 'status_';
    private const ACTION_LOCATION_PREFIX = 'location_';

    public function __construct()
    {
        parent::__construct();
        $this->tabs->activateSubTab(self::PARTICIPANT_TAB_ID);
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
        $this->buildNotification();
        $this->buildToolbar();
        $this->tpl->setContent($this->renderer->render($this->buildTable()));
        $this->tpl->printToStdout();
    }

    protected function buildNotification(): void
    {
        if (($this->request->getQueryParams()['texa_notification'] ?? null) === 'saved') {
            $this->tpl->setOnScreenMessage('info', $this->plugin->txt('saved'));
        }
    }

    protected function buildToolbar(): void
    {
        $this->toolbar->addComponent($this->uiFactory->button()->standard(
            $this->lng->txt('back'),
            $this->ctrl->getLinkTargetByClass(ilExaminationProtocolParticipantsGUI::class, self::CMD_SHOW)
        ));
    }

    private function buildTable(): ILIAS\UI\Component\Table\Data
    {
        $column_factory = $this->uiFactory->table()->column();
        return $this->uiFactory->table()->data(
            new ilExaminationProtocolParticipantsTableData($this->getParticipantRecords()),
            $this->plugin->txt('participant_table_title'),
            [
                'name' => $column_factory->text($this->plugin->txt('participant_table_column_name')),
                'login' => $column_factory->text($this->plugin->txt('participant_table_column_login')),
                'matriculation' => $column_factory->text($this->plugin->txt('participant_table_column_mrt')),
                'email' => $column_factory->eMail($this->plugin->txt('participant_table_column_email')),
                'location' => $column_factory->text($this->plugin->txt('location_table_column_location')),
                'status' => $column_factory->text($this->plugin->txt('participant_table_column_status')),
            ]
        )
            ->withId(self::TABLE_ID)
            ->withActions($this->getParticipantEditActions())
            ->withOrder(new Order('matriculation', Order::ASC))
            ->withRequest($this->request);
    }

    /** @return array<string, ILIAS\UI\Component\Table\Action\Action> */
    private function getParticipantEditActions(): array
    {
        $actions = [];
        foreach (ilExaminationProtocolParticipantStatusEnumeration::getAllOptionsInLanguage() as $id => $label) {
            $action = self::ACTION_STATUS_PREFIX . $id;
            $actions[$action] = $this->getSingleTableAction(
                $this->plugin->txt('participant_execute_status') . ': ' . $label,
                $action
            );
        }
        foreach ($this->location_mapping as $id => $label) {
            $action = self::ACTION_LOCATION_PREFIX . $id;
            $actions[$action] = $this->getSingleTableAction(
                $this->plugin->txt('participant_execute_location') . ': ' . $label,
                $action
            );
        }
        return $actions;
    }

    /** @return array<int, array<string, mixed>> */
    private function getParticipantRecords(): array
    {
        $records = $this->dbConnector->getParticipantDataByParticipantIds(
            $this->protocolID,
            $this->getParticipantIds()
        );
        foreach ($records as &$record) {
            $record['status'] = ilExaminationProtocolParticipantStatusEnumeration::getLanguageStringForKey(
                (int) $record['participant_status']
            );
            $record['location'] = $record['designation'] ?? $this->plugin->txt('participant_no_location');
        }
        unset($record);
        return $records;
    }

    /** @return array<int, int> */
    private function getParticipantIds(): array
    {
        $value = $_SESSION['examination_protocol']['edit_participant_ids'] ?? '[]';
        $ids = is_array($value) ? $value : json_decode((string) $value, true);
        if (!is_array($ids)) {
            return [];
        }
        return array_values(array_unique(array_map('intval', $ids)));
    }

    private function handleTableAction(): bool
    {
        $action = $this->getTableAction();
        if ($action === null) {
            return false;
        }
        $participant_id = (int) ($this->getTableRowIds()[0] ?? 0);
        if ($participant_id <= 0) {
            return false;
        }

        if (str_starts_with($action, self::ACTION_STATUS_PREFIX)) {
            $status = (int) substr($action, strlen(self::ACTION_STATUS_PREFIX));
            $this->dbConnector->updateParticipantStatus($status, $participant_id);
        } elseif (str_starts_with($action, self::ACTION_LOCATION_PREFIX)) {
            $location_id = (int) substr($action, strlen(self::ACTION_LOCATION_PREFIX));
            $this->dbConnector->updateParticipantLocation($location_id, $participant_id);
        } else {
            return false;
        }

        $this->ctrl->setParameterByClass(self::class, 'texa_notification', 'saved');
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
        return true;
    }

    protected function saveContent(): void
    {
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    protected function deleteContent(): void
    {
    }

    protected function applyFilter(): void
    {
    }

    protected function resetFilter(): void
    {
    }
}
