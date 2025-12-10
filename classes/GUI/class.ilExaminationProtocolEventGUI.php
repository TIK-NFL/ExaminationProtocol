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
use ILIAS\Plugin\ExaminationProtocol\ilExaminationProtocolEventEnumeration;

/**
 * @author            Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 * @ilCtrl_isCalledBy ilExaminationProtocolEventGUI: ilObjectTestGUI, ilRepositoryGUI, ilObjTestGUI, ilUIPluginRouterGUI, ilObjPluginDispatchGUI, ilExaminationProtocolEventInput
 * @ilCtrl_Calls      ilExaminationProtocolEventGUI:  ilPermissionGUI, ilInfoScreenGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI, ilObjTestSettingsGeneralGUI, ilExaminationProtocolEventInput
 */
class ilExaminationProtocolEventGUI extends ilExaminationProtocolTableBaseController
{
    private bool $configured;

    public function __construct()
    {
        parent::__construct();
        $this->configured = true;
        $this->unsetSessionVariables();
    }

    /**
     * @throws ilCtrlException
     * @throws ilException
     */
    public function executeCommand(): void
    {
        parent::executeCommand();
        switch ($this->ctrl->getCmd()){
            case self::CMD_CONFIRMATION:
                $this->getConfirmationDialog();
                break;
            case self::CMD_END:
                $this->setEndTime();
                break;
        }
    }

    /**
     * @return void
     * @throws ilCtrlException
     */
    protected function getConfirmationDialog(): void
    {
        $confirmationGui = new ilConfirmationGUI();
        $confirmationGui->setHeaderText($this->plugin->txt('event_table_action_confirmation_question'));
        $confirmationGui->setFormAction($this->ctrl->getFormAction($this, self::CMD_SHOW));
        $confirmationGui->setCancel($this->lng->txt('cancel'), self::CMD_SHOW);
        $confirmationGui->setConfirm($this->lng->txt('confirm'), self::CMD_DELETE);
        $this->addHiddenConfirmationItems($confirmationGui);
        $this->tpl->setContent($confirmationGui->getHTML());
        $this->tpl->printToStdout();
    }

    private function addHiddenConfirmationItems(ilConfirmationGUI $confirmationGui): void
    {
        if (!empty($this->getEntryId())) {
            $confirmationGui->addHiddenItem('entry_id', (string) $this->getEntryId());
        } else {
            $confirmationGui->addHiddenItem('protocol_id', strval($this->protocolID));
        }
    }

    private function setEndTime(): void
    {
        $entry_id = intval($this->request->getQueryParams()['entry_id']);
        $this->dbConnector->updateProtocolEntryEnd($entry_id, gmdate('Y-m-d H:i:s'));
        $this->buildGUI();
    }

    private function unsetSessionVariables(): void
    {
        $testId = $this->testObject->test_id;
        unset(
            $_SESSION['examination_protocol'][$testId]['assigned'],
            $_SESSION['examination_protocol'][$testId]['running_session'],
            $_SESSION['examination_protocol'][$testId],
            $_SESSION['examination_protocol']['entry_id']
        );
    }

    /**
     * @throws ilCtrlException
     * @throws ilException
     */
    protected function buildGUI(): void
    {
        $this->buildNotification();
        $this->buildToolbar();
        $this->initializeTable();
        $this->tpl->setContent($this->table->getHTML());
        $this->tpl->printToStdout();
    }

    private function buildNotification(): void
    {
        $infoMessage = $this->generateNotificationMessage();
        if (!empty($infoMessage)) {
            $this->configured = false;
            $this->tpl->setOnScreenMessage('info', $infoMessage);
        }
    }

    private function generateNotificationMessage(): string
    {
        $infoMessage = '';
        $supervisors = $this->dbConnector->getAllSupervisorsByProtocolID($this->protocolID);

        if ($this->protocolSettings['supervision_mode'] != '2' && empty($supervisors)) {
            $infoMessage .= $this->plugin->txt('event_table_info_supervisors');
        }

        $location = $this->dbConnector->getAllLocationsByProtocolID($this->protocolID);

        if ($this->protocolSettings['location_mode'] != '1' && empty($location)) {
            $infoMessage .= $this->plugin->txt('event_table_info_locations');
        }

        $participants = $this->dbConnector->getAllParticipantsByProtocolID($this->protocolID);

        if (empty($participants)) {
            $infoMessage .= $this->plugin->txt('event_table_info_participants');
        }

        if (is_null($this->protocolSettings['exam_responsible_persons'])) {
            $infoMessage .= $this->plugin->txt('event_table_info_responsible');
        }
        return $infoMessage;
    }

    /**
     * @throws ilCtrlException
     */
    protected function buildToolbar(): void
    {
        if ($this->configured) {
            $this->addToolbarButton('event_table_btn_add_event', ilExaminationProtocolEventInputGUI::class, self::CMD_SHOW);
        }

        if ($this->protocolHasEntries) {
            $this->addToolbarButton('event_table_btn_delete_all_events', self::class, self::CMD_CONFIRMATION);
        }
    }

    /**
     * @throws ilCtrlException
     */
    private function addToolbarButton(string $textKey, string $class, string $command): void
    {
        $btn = $this->uiFactory->button()->standard(
            $this->plugin->txt($textKey),
            $this->ctrl->getLinkTargetByClass($class, $command)
        );

        $this->toolbar->addComponent($btn);
    }

    /**
     * @throws ilException
     * @throws ilCtrlException
     */
    private function initializeTable(): void
    {
        $this->table = new ilExaminationProtocolEventTableGUI($this, self::CMD_SHOW);
        $this->loadDataIntoTable();
    }

    private function loadDataIntoTable(): void
    {
        $eventEntries = $this->dbConnector->getAllProtocolEntriesByProtocolID($this->protocolID);
        $data = array_map([$this, 'processEventEntry'], $eventEntries);
        $this->table->setData($data);
    }

    /**
     * @throws ilCtrlException
     */
    private function processEventEntry(array $entry): array
    {
        $entry['student_id'] = $this->getStudentIDs((int)$entry['entry_id']);
        $entry['location'] = $this->getLocation((int)$entry['location_id']);
        $entry['supervisor'] = $this->getSupervisor((int)$entry['supervisor_id']);
        $entry['end'] = $this->getEndButton((int)$entry['entry_id']);
        $entry['action'] = $this->getActionDropdown((int)$entry['entry_id']);
        $entry = $this->formatEntryDates($entry);
        $entry['event_type'] = ilExaminationProtocolEventEnumeration::getLanguageStringForKey((int)$entry['event_category']);
        $entry['modified_by'] = $this->dbConnector->getLoginByUserID((int)$entry['modified_by']);
        $entry['created_by'] = $this->dbConnector->getLoginByUserID((int)$entry['created_by']);

        return $entry;
    }

    private function getStudentIDs(int $entryId): string
    {
        $participants = $this->dbConnector->getAllProtocolParticipants($entryId);
        $studentIds = array_map(function ($participant) {
            $userId = $this->dbConnector->getUserIDbyParticipantID((int)$participant['participant_id']);

            if ($userId) {
                $nameParts = $this->dbConnector->getUsernameByUserID($userId);
                $matriculation = $this->dbConnector->getMatriculationByUserID($userId);
                return "{$nameParts['lastname']}, {$nameParts['firstname']} ($matriculation, [{$nameParts['login']})";
            }

            return '';
        }, $participants);

        return implode("</br>", $studentIds);
    }

    private function getLocation(int $locationId): string
    {
        if ($this->protocolSettings['location_mode'] == '0') {
            return $this->dbConnector->getLocationDesignationByLocationID($locationId) ?? '';
        }

        return $this->plugin->txt('entry_dropdown_location_no_location');
    }

    private function getSupervisor(int $supervisorId): string
    {
        if ($this->protocolSettings['supervision_mode'] != '2') {
            return $this->dbConnector->getSupervisorBySupervisorID($supervisorId) ?? '';
        }

        return $this->plugin->txt('entry_dropdown_supervisor_no_supervisor');
    }

    private function getEndButton(int $entryId): string
    {
        $this->ctrl->setParameterByClass(self::class, 'entry_id', $entryId);
        $updateEventEnd = $this->ctrl->getLinkTargetByClass(self::class, self::CMD_END);
        $btn = $this->uiFactory->button()->standard($this->plugin->txt('event_table_column_btn_set_end'), $updateEventEnd);
        return $this->renderer->render($btn);
    }

    /**
     * @throws ilCtrlException
     */
    private function getActionDropdown(int $entryId): string
    {
        $this->ctrl->setParameterByClass(ilExaminationProtocolEventInputGUI::class, 'entry_id', $entryId);
        $editEventUrl = $this->ctrl->getLinkTargetByClass(ilExaminationProtocolEventInputGUI::class, self::CMD_SHOW);

        $this->ctrl->setParameterByClass(ilExaminationProtocolEventParticipantsGUI::class, 'entry_id', $entryId);
        $editParticipantsUrl = $this->ctrl->getLinkTargetByClass(ilExaminationProtocolEventParticipantsGUI::class, self::CMD_SHOW);

        $this->ctrl->setParameterByClass(self::class, 'entry_id', $entryId);
        $deleteEventUrl = $this->ctrl->getLinkTargetByClass(self::class, self::CMD_CONFIRMATION);

        $dropDownItems = [
            $this->uiFactory->button()->shy($this->plugin->txt('event_table_action_edit_event'), $editEventUrl),
            $this->uiFactory->button()->shy($this->plugin->txt('event_table_action_edit_participant'), $editParticipantsUrl),
            $this->uiFactory->button()->shy($this->plugin->txt('delete'), $deleteEventUrl)
        ];

        $dropDown = $this->uiFactory->dropdown()->standard($dropDownItems)->withLabel($this->plugin->txt('event_table_action'));

        return $this->renderer->render($dropDown);
    }

    private function formatEntryDates(array $entry): array
    {
        $entry['start_time'] = $this->formatDate($entry['start_time']);
        $entry['end_time'] = $this->formatDate($entry['end_time']);
        $entry['created_time'] = $this->formatDate($entry['created_time']);
        $entry['modified_time'] = $this->formatDate($entry['modified_time']);

        return $entry;
    }

    private function formatDate(string $dateTime): string
    {
        // TODO Deal with exception
        return ilDatePresentation::formatDate(new ilDateTime($dateTime, IL_CAL_DATETIME, 'utc'));
    }

    /**
     * @throws ilCtrlException
     * @throws JsonException
     */
    protected function deleteContent(): void
    {
        if (!empty($_POST['entry_id'])) {
            $this->deleteEntryById((int)$_POST['entry_id']);
        } elseif (!empty($_POST['protocol_id'])) {
            $this->deleteAllEntriesByProtocolId((int)$_POST['protocol_id']);
        }

        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    private function deleteEntryById(int $entryId): void
    {
        $this->dbConnector->deleteProtocolEntry($entryId);
        $this->dbConnector->deleteAllProtocolParticipantByEntryId($entryId);
    }

    private function deleteAllEntriesByProtocolId(int $protocolId): void
    {
        $this->dbConnector->deleteAllProtocolEntries($protocolId);
        $this->dbConnector->deleteAllProtocolParticipantByProtocolId($protocolId);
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
