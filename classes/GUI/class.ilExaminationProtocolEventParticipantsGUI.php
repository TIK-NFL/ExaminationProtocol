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
use ILIAS\Plugin\ExaminationProtocol\ilExaminationProtocolEventEnumeration;
use ILIAS\Plugin\ExaminationProtocol\ilExaminationProtocolParticipantStatusEnumeration;
use ILIAS\UI\Component\Input\Container\Filter\Standard as FilterComponent;
use ILIAS\UI\Component\Panel\Listing\Standard as ListingPanel;
use ILIAS\UI\Component\Table\Data as DataTable;

/**
 * @author            Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 * @ilCtrl_isCalledBy ilExaminationProtocolEventParticipantsGUI: ilObjectTestGUI, ilObjTestGUI, ilUIPluginRouterGUI, ilRepositoryGUI, ilAdministrationGUI, ilObjPluginDispatchGUI
 * @ilCtrl_Calls      ilExaminationProtocolEventParticipantsGUI: ilPermissionGUI, ilInfoScreenGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI, ilObjTestSettingsGeneralGUI
 */
class ilExaminationProtocolEventParticipantsGUI extends ilExaminationProtocolTableBaseController
{
    private const TABLE_ID = 'texa_protocol_participant';
    private const TABLE_ROW_IDS = 'participant_ids';
    private const ACTION_ASSIGN = 'assign';
    private const ACTION_UNASSIGN = 'unassign';

    public function __construct()
    {
        parent::__construct();
        $this->tabs->activateSubTab(self::PROTOCOL_PARTICIPANT_TAB_ID);
        if ($this->getEntryId() !== null) {
            $_SESSION['examination_protocol']['entry_id'] = $this->getEntryId();
        }
        $this->ctrl->setParameterByClass(self::class, 'entry_id', $this->getCurrentEntryId());
        $this->initAssignedParticipants();
        $this->initTableActionParameters(self::TABLE_ID, self::TABLE_ROW_IDS);
    }

    public function executeCommand(): void
    {
        if ($this->handleTableAction()) {
            return;
        }
        parent::executeCommand();
    }

    private function buildToolbar(): void
    {
        $this->toolbar->addComponent($this->uiFactory->button()->standard(
            $this->lng->txt('cancel'),
            $this->ctrl->getLinkTargetByClass(ilExaminationProtocolEventGUI::class, self::CMD_SHOW)
        ));
        $this->toolbar->addComponent($this->uiFactory->button()->standard(
            $this->plugin->txt('entry_button_protocol'),
            $this->ctrl->getLinkTargetByClass(self::class, self::CMD_SAVE)
        ));
    }

    protected function buildGUI(): void
    {
        $this->buildToolbar();
        $this->buildNotification();
        [$filter, $table] = $this->buildTableComponents();
        $this->tpl->setContent($this->renderer->render([$this->buildListing(), $filter, $table]));
        $this->tpl->printToStdout();
    }

    protected function buildNotification(): void
    {
        $notification = $this->request->getQueryParams()['texa_notification'] ?? null;
        if ($notification === 'assigned') {
            $this->tpl->setOnScreenMessage('info', $this->plugin->txt('not_saved'));
        } elseif ($notification === 'failure') {
            $this->tpl->setOnScreenMessage('failure', $this->plugin->txt('not_participants'));
        }
    }

    private function buildListing(): ListingPanel
    {
        $event = $this->dbConnector->getAllProtocolEntries($this->getCurrentEntryId());
        $last_edit = ilDatePresentation::formatDate(
            new ilDateTime($event['modified_time'], IL_CAL_DATETIME, 'utc')
        );
        $properties = [
            $this->plugin->txt('entry_type') => ilExaminationProtocolEventEnumeration::getLanguageStringForKey(
                (int) $event['event_category']
            ),
            $this->plugin->txt('description') => $event['description'],
            $this->plugin->txt('entry_last_update') => $last_edit,
        ];
        if ($this->protocolSettings['supervision_mode'] !== '2') {
            $properties[$this->plugin->txt('entry_supervisor')] =
                $this->dbConnector->getSupervisorBySupervisorID((int) $event['supervisor_id']) ?? '';
        }
        if ($this->protocolSettings['location_mode'] === '0') {
            $properties[$this->plugin->txt('entry_location')] =
                $this->dbConnector->getLocationDesignationByLocationID((int) $event['location_id']) ?? '';
        }

        $list_item = $this->uiFactory->item()->standard(
            ilExaminationProtocolEventEnumeration::getLanguageStringForKey((int) $event['event_category'])
        )->withDescription($event['description'])->withProperties($properties);

        return $this->uiFactory->panel()->listing()->standard(
            'Examination Event',
            [$this->uiFactory->item()->group('', [$list_item])]
        );
    }

    /** @return array{0: FilterComponent, 1: DataTable} */
    private function buildTableComponents(): array
    {
        $filter = $this->buildParticipantFilter(self::TABLE_ID . '_filter');
        $glyph = $this->uiFactory->symbol()->glyph();
        $column_factory = $this->uiFactory->table()->column();
        $table = $this->uiFactory->table()->data(
            new ilExaminationProtocolParticipantsTableData($this->getParticipantRecords()),
            $this->plugin->txt('participant_table_title'),
            [
                'name' => $column_factory->text($this->plugin->txt('participant_table_column_name')),
                'login' => $column_factory->text($this->plugin->txt('participant_table_column_login')),
                'matriculation' => $column_factory->text($this->plugin->txt('participant_table_column_mrt')),
                'email' => $column_factory->eMail($this->plugin->txt('participant_table_column_email')),
                'location' => $column_factory->text($this->plugin->txt('location_table_column_location')),
                'status' => $column_factory->text($this->plugin->txt('participant_table_column_status')),
                'assigned' => $column_factory->boolean(
                    $this->plugin->txt('participant_table_column_assigned'),
                    $glyph->apply(),
                    $glyph->close()
                )->withIsSortable(false),
            ]
        )
            ->withId(self::TABLE_ID)
            ->withActions([
                self::ACTION_ASSIGN => $this->getMultiTableAction(
                    $this->plugin->txt('participant_assign'),
                    self::ACTION_ASSIGN
                ),
                self::ACTION_UNASSIGN => $this->getMultiTableAction(
                    $this->plugin->txt('participant_unassign'),
                    self::ACTION_UNASSIGN
                ),
            ])
            ->withFilter($this->uiService->filter()->getData($filter))
            ->withOrder(new Order('matriculation', Order::ASC))
            ->withRequest($this->request);

        return [$filter, $table];
    }

    /** @return array<int, array<string, mixed>> */
    private function getParticipantRecords(): array
    {
        $assigned = $this->getSessionAssignedParticipantIds();
        $records = $this->dbConnector->getAllParticipantsByUserIDandFilter(
            $this->protocolID,
            '',
            '',
            '',
            null,
            null
        );
        foreach ($records as &$record) {
            $record['assigned'] = in_array((int) $record['participant_id'], $assigned, true);
            $record['status'] = ilExaminationProtocolParticipantStatusEnumeration::getLanguageStringForKey(
                (int) $record['participant_status']
            );
            $record['location'] = $record['designation'] ?? $this->plugin->txt('participant_no_location');
        }
        unset($record);
        return $records;
    }

    private function initAssignedParticipants(): void
    {
        $test_id = $this->testObject->test_id;
        if (!array_key_exists('assigned', $_SESSION['examination_protocol'][$test_id] ?? [])) {
            $_SESSION['examination_protocol'][$test_id]['assigned'] =
                $this->dbConnector->getAllProtocolParticipantIDs($this->getCurrentEntryId());
            $_SESSION['examination_protocol'][$test_id]['running_session'] = false;
        }
    }

    /** @return array<int, int> */
    private function getSessionAssignedParticipantIds(): array
    {
        return array_map(
            'intval',
            $_SESSION['examination_protocol'][$this->testObject->test_id]['assigned'] ?? []
        );
    }

    private function handleTableAction(): bool
    {
        $action = $this->getTableAction();
        if ($action === null) {
            return false;
        }
        $ids = array_map('intval', $this->getTableRowIds());
        if ($ids === []) {
            $this->redirectWithNotification('failure');
            return true;
        }

        $assigned = $this->getSessionAssignedParticipantIds();
        if ($action === self::ACTION_ASSIGN) {
            $assigned = array_values(array_unique(array_merge($assigned, $ids)));
        } elseif ($action === self::ACTION_UNASSIGN) {
            $assigned = array_values(array_diff($assigned, $ids));
        } else {
            return false;
        }

        $test_id = $this->testObject->test_id;
        $_SESSION['examination_protocol'][$test_id]['assigned'] = $assigned;
        $_SESSION['examination_protocol'][$test_id]['running_session'] = true;
        $this->redirectWithNotification('assigned');
        return true;
    }

    private function redirectWithNotification(string $notification): void
    {
        $this->ctrl->setParameterByClass(self::class, 'entry_id', $this->getCurrentEntryId());
        $this->ctrl->setParameterByClass(self::class, 'texa_notification', $notification);
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    protected function saveContent(): void
    {
        $entry_id = $this->getCurrentEntryId();
        $session_assigned = $this->getSessionAssignedParticipantIds();
        $assigned_participants = $this->dbConnector->getAllProtocolParticipants($entry_id);
        $persisted_ids = array_map(
            'intval',
            $this->dbConnector->getAllProtocolParticipantIDs($entry_id)
        );

        $add_ids = array_diff($session_assigned, $persisted_ids);
        $delete_ids = array_diff($persisted_ids, $session_assigned);
        foreach ($assigned_participants as $participant) {
            if (in_array((int) $participant['participant_id'], $delete_ids, true)) {
                $this->dbConnector->deleteProtocolParticipant((int) $participant['propar_id']);
            }
        }
        foreach ($add_ids as $participant_id) {
            $this->dbConnector->insertProtocolParticipant([
                ['integer', $this->protocolID],
                ['integer', $entry_id],
                ['integer', $participant_id],
            ]);
        }

        $this->dbConnector->updateProtocolEntryModified(
            gmdate('Y-m-d H:i:s'),
            $entry_id,
            $this->ilUser->getId()
        );
        unset($_SESSION['examination_protocol'][$this->testObject->test_id]);
        $this->ctrl->redirectByClass(ilExaminationProtocolEventGUI::class, self::CMD_SHOW);
    }

    private function getCurrentEntryId(): int
    {
        return (int) ($_SESSION['examination_protocol']['entry_id'] ?? 0);
    }

    protected function applyFilter(): void
    {
        $this->buildGUI();
    }

    protected function resetFilter(): void
    {
        $this->buildGUI();
    }

    protected function deleteContent(): void
    {
    }
}
