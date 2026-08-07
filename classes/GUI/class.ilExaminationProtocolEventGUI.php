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

/**
 * @author            Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 * @ilCtrl_isCalledBy ilExaminationProtocolEventGUI: ilObjectTestGUI, ilRepositoryGUI, ilObjTestGUI, ilUIPluginRouterGUI, ilObjPluginDispatchGUI, ilExaminationProtocolEventInput
 * @ilCtrl_Calls      ilExaminationProtocolEventGUI: ilPermissionGUI, ilInfoScreenGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI, ilObjTestSettingsGeneralGUI, ilExaminationProtocolEventInput
 */
class ilExaminationProtocolEventGUI extends ilExaminationProtocolTableBaseController
{
    private const TABLE_ID = 'texa_event_protocol';
    private const TABLE_ROW_IDS = 'entry_ids';
    private const ACTION_EDIT_EVENT = 'edit_event';
    private const ACTION_EDIT_PARTICIPANTS = 'edit_participants';

    private bool $configured;

    public function __construct()
    {
        parent::__construct();
        $this->configured = true;
        $this->unsetSessionVariables();
        $this->initTableActionParameters(self::TABLE_ID, self::TABLE_ROW_IDS);
    }

    public function executeCommand(): void
    {
        if ($this->handleTableAction()) {
            return;
        }

        parent::executeCommand();
        switch ($this->ctrl->getCmd()) {
            case self::CMD_CONFIRMATION:
                $this->getConfirmationDialog();
                break;
            case self::CMD_END:
                $this->setEndTime();
                break;
        }
    }

    protected function getConfirmationDialog(): void
    {
        $confirmation_gui = new ilConfirmationGUI();
        $confirmation_gui->setHeaderText($this->plugin->txt('event_table_action_confirmation_question'));
        $confirmation_gui->setFormAction($this->ctrl->getFormAction($this, self::CMD_SHOW));
        $confirmation_gui->setCancel($this->lng->txt('cancel'), self::CMD_SHOW);
        $confirmation_gui->setConfirm($this->lng->txt('confirm'), self::CMD_DELETE);
        $this->addHiddenConfirmationItems($confirmation_gui);
        $this->tpl->setContent($confirmation_gui->getHTML());
        $this->tpl->printToStdout();
    }

    private function addHiddenConfirmationItems(ilConfirmationGUI $confirmation_gui): void
    {
        if ($this->getEntryId() !== null) {
            $confirmation_gui->addHiddenItem('entry_id', (string) $this->getEntryId());
        } else {
            $confirmation_gui->addHiddenItem('protocol_id', (string) $this->protocolID);
        }
    }

    private function setEndTime(): void
    {
        $entry_id = (int) ($this->request->getQueryParams()['entry_id'] ?? 0);
        if ($entry_id > 0) {
            $this->dbConnector->updateProtocolEntryEnd($entry_id, gmdate('Y-m-d H:i:s'));
        }
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    private function unsetSessionVariables(): void
    {
        $test_id = $this->testObject->test_id;
        unset(
            $_SESSION['examination_protocol'][$test_id]['assigned'],
            $_SESSION['examination_protocol'][$test_id]['running_session'],
            $_SESSION['examination_protocol'][$test_id],
            $_SESSION['examination_protocol']['entry_id']
        );
    }

    protected function buildGUI(): void
    {
        $this->buildNotification();
        $this->buildToolbar();
        $this->tpl->setContent($this->renderer->render($this->buildTable()));
        $this->tpl->printToStdout();
    }

    private function buildNotification(): void
    {
        $info_message = $this->generateNotificationMessage();
        if ($info_message !== '') {
            $this->configured = false;
            $this->tpl->setOnScreenMessage('info', $info_message);
        }
    }

    private function generateNotificationMessage(): string
    {
        $info_message = '';
        $supervisors = $this->dbConnector->getAllSupervisorsByProtocolID($this->protocolID);
        if ($this->protocolSettings['supervision_mode'] !== '2' && $supervisors === []) {
            $info_message .= $this->plugin->txt('event_table_info_supervisors');
        }

        $locations = $this->dbConnector->getAllLocationsByProtocolID($this->protocolID);
        if ($this->protocolSettings['location_mode'] !== '1' && $locations === []) {
            $info_message .= $this->plugin->txt('event_table_info_locations');
        }

        if ($this->dbConnector->getAllParticipantsByProtocolID($this->protocolID) === []) {
            $info_message .= $this->plugin->txt('event_table_info_participants');
        }
        if ($this->protocolSettings['exam_responsible_persons'] === null) {
            $info_message .= $this->plugin->txt('event_table_info_responsible');
        }
        return $info_message;
    }

    protected function buildToolbar(): void
    {
        if ($this->configured) {
            $this->addToolbarButton(
                'event_table_btn_add_event',
                ilExaminationProtocolEventInputGUI::class,
                self::CMD_SHOW
            );
        }
        if ($this->protocolHasEntries) {
            $this->addToolbarButton('event_table_btn_delete_all_events', self::class, self::CMD_CONFIRMATION);
        }
    }

    private function addToolbarButton(string $text_key, string $class, string $command): void
    {
        $this->toolbar->addComponent($this->uiFactory->button()->standard(
            $this->plugin->txt($text_key),
            $this->ctrl->getLinkTargetByClass($class, $command)
        ));
    }

    private function buildTable(): ILIAS\UI\Component\Table\Data
    {
        $date_format = $this->ilUser->getDateTimeFormat();
        $column_factory = $this->uiFactory->table()->column();
        $columns = [
            'start_time' => $column_factory->date(
                $this->plugin->txt('event_table_column_start'),
                $date_format
            ),
            'end_time' => $column_factory->date(
                $this->plugin->txt('event_table_column_end'),
                $date_format
            ),
            'event_type' => $column_factory->text($this->plugin->txt('event_table_column_typ')),
            'description' => $column_factory->text($this->plugin->txt('description')),
            'location' => $column_factory->text($this->plugin->txt('event_table_column_location')),
            'student_id' => $column_factory->text(
                $this->plugin->txt('event_table_column_student_id')
            )->withIsSortable(false),
            'supervisor' => $column_factory->text($this->plugin->txt('event_table_column_supervisor_id')),
            'modified_time' => $column_factory->date(
                $this->plugin->txt('event_table_column_timestamp_edit'),
                $date_format
            )->withIsOptional(true, false),
            'modified_by' => $column_factory->text(
                $this->plugin->txt('event_table_column_supervisor_id_edit')
            )->withIsOptional(true, false),
            'created_time' => $column_factory->date(
                $this->plugin->txt('event_table_column_timestamp'),
                $date_format
            )->withIsOptional(true, false),
            'created_by' => $column_factory->text(
                $this->plugin->txt('event_table_column_creator_id')
            )->withIsOptional(true, false),
        ];

        return $this->uiFactory->table()->data(
            new ilExaminationProtocolEventTableData($this->getEventRecords()),
            $this->plugin->txt('protocol_tab_name'),
            $columns
        )
            ->withId(self::TABLE_ID)
            ->withActions([
                self::ACTION_EDIT_EVENT => $this->getSingleTableAction(
                    $this->plugin->txt('event_table_action_edit_event'),
                    self::ACTION_EDIT_EVENT
                ),
                self::ACTION_EDIT_PARTICIPANTS => $this->getSingleTableAction(
                    $this->plugin->txt('event_table_action_edit_participant'),
                    self::ACTION_EDIT_PARTICIPANTS
                ),
                self::CMD_END => $this->getSingleTableAction(
                    $this->plugin->txt('event_table_column_btn_set_end'),
                    self::CMD_END
                ),
                self::CMD_DELETE => $this->getSingleTableAction(
                    $this->plugin->txt('delete'),
                    self::CMD_DELETE
                ),
            ])
            ->withOrder(new Order('start_time', Order::ASC))
            ->withRequest($this->request);
    }

    /** @return array<int, array<string, mixed>> */
    private function getEventRecords(): array
    {
        return array_map(
            fn(array $entry): array => $this->processEventEntry($entry),
            $this->dbConnector->getAllProtocolEntriesByProtocolID($this->protocolID)
        );
    }

    private function processEventEntry(array $entry): array
    {
        $entry['student_id'] = $this->getStudentIDs((int) $entry['entry_id']);
        $entry['location'] = $this->getLocation((int) $entry['location_id']);
        $entry['supervisor'] = $this->getSupervisor((int) $entry['supervisor_id']);
        $entry['event_type'] = ilExaminationProtocolEventEnumeration::getLanguageStringForKey(
            (int) $entry['event_category']
        );
        if ((int) $entry['event_category'] === 3 && $entry['start_time'] === $entry['end_time']) {
            $entry['event_type'] = '⚠ ' . $entry['event_type'];
        }
        $entry['modified_by'] = $this->dbConnector->getLoginByUserID((int) $entry['modified_by']);
        $entry['created_by'] = $this->dbConnector->getLoginByUserID((int) $entry['created_by']);
        foreach (['start_time', 'end_time', 'created_time', 'modified_time'] as $field) {
            $entry[$field] = $this->toUserDateTime((string) $entry[$field]);
        }
        return $entry;
    }

    private function toUserDateTime(string $date_time): DateTimeImmutable
    {
        return (new DateTimeImmutable($date_time, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone($this->ilUser->getTimeZone()));
    }

    private function getStudentIDs(int $entry_id): string
    {
        $student_ids = [];
        foreach ($this->dbConnector->getAllProtocolParticipants($entry_id) as $participant) {
            $user_id = $this->dbConnector->getUserIDbyParticipantID((int) $participant['participant_id']);
            if ($user_id === null) {
                continue;
            }
            $name = $this->dbConnector->getUsernameByUserID($user_id);
            $matriculation = $this->dbConnector->getMatriculationByUserID($user_id);
            $student_ids[] = "{$name['lastname']}, {$name['firstname']} ($matriculation, [{$name['login']}])";
        }
        return implode('; ', $student_ids);
    }

    private function getLocation(int $location_id): string
    {
        if ($this->protocolSettings['location_mode'] === '0') {
            return $this->dbConnector->getLocationDesignationByLocationID($location_id) ?? '';
        }
        return $this->plugin->txt('entry_dropdown_location_no_location');
    }

    private function getSupervisor(int $supervisor_id): string
    {
        if ($this->protocolSettings['supervision_mode'] !== '2') {
            return $this->dbConnector->getSupervisorBySupervisorID($supervisor_id) ?? '';
        }
        return $this->plugin->txt('entry_dropdown_supervisor_no_supervisor');
    }

    private function handleTableAction(): bool
    {
        $action = $this->getTableAction();
        if ($action === null) {
            return false;
        }
        $entry_id = (int) ($this->getTableRowIds()[0] ?? 0);
        if ($entry_id <= 0) {
            return false;
        }

        switch ($action) {
            case self::ACTION_EDIT_EVENT:
                $this->ctrl->setParameterByClass(ilExaminationProtocolEventInputGUI::class, 'entry_id', $entry_id);
                $this->ctrl->redirectByClass(ilExaminationProtocolEventInputGUI::class, self::CMD_SHOW);
                return true;
            case self::ACTION_EDIT_PARTICIPANTS:
                $this->ctrl->setParameterByClass(
                    ilExaminationProtocolEventParticipantsGUI::class,
                    'entry_id',
                    $entry_id
                );
                $this->ctrl->redirectByClass(ilExaminationProtocolEventParticipantsGUI::class, self::CMD_SHOW);
                return true;
            case self::CMD_END:
                $this->dbConnector->updateProtocolEntryEnd($entry_id, gmdate('Y-m-d H:i:s'));
                $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
                return true;
            case self::CMD_DELETE:
                $this->ctrl->setParameterByClass(self::class, 'entry_id', $entry_id);
                $this->ctrl->redirectByClass(self::class, self::CMD_CONFIRMATION);
                return true;
        }
        return false;
    }

    protected function deleteContent(): void
    {
        if (!empty($_POST['entry_id'])) {
            $this->deleteEntryById((int) $_POST['entry_id']);
        } elseif (!empty($_POST['protocol_id'])) {
            $this->deleteAllEntriesByProtocolId((int) $_POST['protocol_id']);
        }
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    private function deleteEntryById(int $entry_id): void
    {
        $this->dbConnector->deleteProtocolEntry($entry_id);
        $this->dbConnector->deleteAllProtocolParticipantByEntryId($entry_id);
    }

    private function deleteAllEntriesByProtocolId(int $protocol_id): void
    {
        $this->dbConnector->deleteAllProtocolEntries($protocol_id);
        $this->dbConnector->deleteAllProtocolParticipantByProtocolId($protocol_id);
    }

    protected function saveContent(): void
    {
    }

    protected function applyFilter(): void
    {
    }

    protected function resetFilter(): void
    {
    }
}
