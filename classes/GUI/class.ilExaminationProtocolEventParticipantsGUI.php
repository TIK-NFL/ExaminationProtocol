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
use ILIAS\Plugin\ExaminationProtocol\ilExaminationProtocolParticipantStatusEnumeration;
use ILIAS\UI\Component\Panel\Listing\Standard;

/**
 * @author            Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 * @ilCtrl_isCalledBy ilExaminationProtocolEventParticipantsGUI: ilObjectTestGUI, ilObjTestGUI, ilUIPluginRouterGUI, ilRepositoryGUI, ilAdministrationGUI, ilObjPluginDispatchGUI
 * @ilCtrl_Calls      ilExaminationProtocolEventParticipantsGUI: ilPermissionGUI, ilInfoScreenGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI, ilObjTestSettingsGeneralGUI
 */
class ilExaminationProtocolEventParticipantsGUI extends ilExaminationProtocolTableBaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->tabs->activateSubTab(self::PROTOCOL_PARTICIPANT_TAB_ID);

        if (!is_null($this->getEntryId()) && empty($_SESSION['examination_protocol']['entry_id'])) {
            $_SESSION['examination_protocol']['entry_id'] = $this->getEntryId();
        }
    }

    public function executeCommand(): void
    {
        parent::executeCommand();

        switch ($this->ctrl->getCmd()) {
            case 'assign':
                $this->assign();
                break;
            case 'unassign':
                $this->unassign();
                break;
        }
    }

    /**
     * @throws ilCtrlException
     */
    private function buildToolbar(): void
    {
        $cancelBtn = $this->uiFactory->button()->standard(
            $this->lng->txt('cancel'),
            $this->ctrl->getLinkTargetByClass(ilExaminationProtocolEventGUI::class, self::CMD_SHOW)
        );

        $protocolBtn = $this->uiFactory->button()->standard(
            $this->plugin->txt('entry_button_protocol'),
            $this->ctrl->getLinkTargetByClass(self::class, self::CMD_SAVE)
        );

        $this->toolbar->addComponent($cancelBtn);
        $this->toolbar->addComponent($protocolBtn);
    }

    /**
     * @throws ilException
     * @throws ilCtrlException
     */
    protected function buildGUI(): void
    {
        $this->buildToolbar();
        $this->buildNotification();
        $listing = $this->buildListing();
        $this->buildTable();
        $this->loadDataIntoTable();

        $tableContent = $this->uiFactory->legacy($this->table->getHTML());
        $page = [$listing, $tableContent];
        $html = $this->renderer->render($page);

        $this->tpl->setContent($html);
        $this->tpl->printToStdout();
    }

    protected function buildNotification(): void
    {
        $queryParams = $this->request->getQueryParams();
        if (isset($queryParams['texa_notification'])){
            switch ($queryParams['texa_notification']) {
                case 'assigned':
                    $this->tpl->setOnScreenMessage('info', $this->plugin->txt('not_saved'));
                    break;
                case 'failure':
                    $this->tpl->setOnScreenMessage('failure', $this->plugin->txt('not_participants'));
                    break;
            }
        }
    }

    private function buildListing(): Standard
    {
        $event = $this->dbConnector->getAllProtocolEntries((int)$_SESSION['examination_protocol']['entry_id']);
        $lastEdit = ilDatePresentation::formatDate(new ilDateTime($event['modified_time'], IL_CAL_DATETIME, 'utc'));

        $properties = [
            $this->plugin->txt('entry_type') => ilExaminationProtocolEventEnumeration::getLanguageStringForKey((int)$event['event_category']),
            $this->plugin->txt('description') => $event['description'],
            $this->plugin->txt('entry_last_update') => $lastEdit,
        ];

        if ($this->protocolSettings['supervision_mode'] != '2') {
            $supervisor = $this->dbConnector->getSupervisorBySupervisorID((int)$event['supervisor_id']) ?? '';
            $properties[$this->plugin->txt('entry_supervisor')] = $supervisor;
        }

        if ($this->protocolSettings['location_mode'] == '0') {
            $locationDesignation = $this->dbConnector->getLocationDesignationByLocationID((int)$event['location_id']) ?? '';
            $properties[$this->plugin->txt('entry_location')] = $locationDesignation;
        }

        $listItem = $this->uiFactory->item()->standard(
            ilExaminationProtocolEventEnumeration::getLanguageStringForKey((int)$event['event_category'])
        )
                                    ->withDescription($event['description'])
                                    ->withProperties($properties);

        return $this->uiFactory->panel()->listing()->standard(
            'Examination Event',
            [$this->uiFactory->item()->group('', [$listItem])]
        );
    }

    /**
     * @throws ilException
     */
    private function buildTable(): void
    {
        $this->table = new ilExaminationProtocolEventParticipantsTableGUI($this, self::CMD_SHOW,'', $this->location_mapping);
        $this->table->setFilterCommand(self::CMD_APPLY_FILTER);
        $this->table->setResetCommand(self::CMD_RESET_FILTER);
    }

    /**
     * @throws ilCtrlException
     * @throws JsonException
     */
    protected function saveContent(): void
    {
        $entryId = (int)$_SESSION['examination_protocol']['entry_id'];
        $assignedParticipants = $this->dbConnector->getAllProtocolParticipants($entryId);
        $assignedParticipantIds = $this->dbConnector->getAllProtocolParticipantIDs($entryId);
        $sessionAssigned = $_SESSION['examination_protocol'][$this->testObject->test_id]['assigned'];

        $intersectIds = array_intersect($assignedParticipantIds, $sessionAssigned);
        $addIds = array_diff($sessionAssigned, $intersectIds);
        $delIds = array_diff($assignedParticipantIds, $intersectIds);

        foreach ($assignedParticipants as $participant) {
            if (in_array($participant['participant_id'], $delIds, true)) {
                $this->dbConnector->deleteProtocolParticipant(intval($participant['propar_id']));
            }
        }

        foreach ($addIds as $participantId) {
            $values = [
                ['integer', $this->protocolID],
                ['integer', $entryId],
                ['integer', $participantId],
            ];
            $this->dbConnector->insertProtocolParticipant($values);
        }

        $this->dbConnector->updateProtocolEntryModified(gmdate('Y-m-d H:i:s'), $entryId, $this->ilUser->getId());
        unset($_SESSION['examination_protocol'][$this->testObject->test_id]);

        $this->ctrl->redirectToURL(
            $this->ctrl->getLinkTargetByClass(ilExaminationProtocolEventGUI::class, self::CMD_SHOW)
        );
    }

    /**
     * @throws ilCtrlException
     */
    private function assign(): void
    {
        if (isset($_POST['participants'])) {
            $this->tpl->setOnScreenMessage('info', $this->plugin->txt('not_saved'));
            $testId = $this->testObject->test_id;

            foreach ($_POST['participants'] as $participantId) {
                if (!in_array($participantId, $_SESSION['examination_protocol'][$testId]['assigned'], true)) {
                    $_SESSION['examination_protocol'][$testId]['assigned'][] = $participantId;
                }
            }

            $this->ctrl->setParameterByClass(self::class, 'texa_notification', 'assigned');
        } else {
            $this->ctrl->setParameterByClass(self::class, 'texa_notification', 'failure');
        }

        $this->ctrl->setParameterByClass(self::class, 'entry_id', $this->getEntryId());
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    /**
     * @throws ilCtrlException
     */
    private function unassign(): void
    {
        if (isset($_POST['participants'])) {
            $testId = $this->testObject->test_id;

            foreach ($_POST['participants'] as $participantId) {
                if (in_array($participantId, $_SESSION['examination_protocol'][$testId]['assigned'], true)) {
                    $_SESSION['examination_protocol'][$testId]['assigned'] = array_diff(
                        $_SESSION['examination_protocol'][$testId]['assigned'],
                        [$participantId]
                    );
                    $_SESSION['examination_protocol'][$testId]['running_session'] = true;
                }
            }

            $this->ctrl->setParameterByClass(self::class, 'texa_notification', 'assigned');
        } else {
            $this->ctrl->setParameterByClass(self::class, 'texa_notification', 'failure');
        }

        $this->ctrl->setParameterByClass(self::class, 'entry_id', $this->getEntryId());
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    /**
     * @throws ilCtrlException
     * @throws ilException
     */
    protected function applyFilter(): void
    {
        $this->buildToolbar();
        $listing = $this->buildListing();
        $this->buildTable();

        $this->table->writeFilterToSession();
        $this->table->resetOffset();

        $this->loadDataIntoTable();

        $tableContent = $this->uiFactory->legacy($this->table->getHTML());
        $page = [$listing, $tableContent];
        $html = $this->renderer->render($page);

        $this->tpl->setContent($html);
        $this->tpl->printToStdout();
    }

    /**
     * @throws ilCtrlException
     * @throws ilException
     */
    protected function resetFilter(): void
    {
        $this->buildToolbar();
        $listing = $this->buildListing();
        $this->buildTable();

        $this->table->resetOffset();
        $this->table->resetFilter();

        $_SESSION['form_texa_protocol_participant_login'] = '';
        $_SESSION['form_texa_protocol_participant_name'] = '';
        $_SESSION['form_texa_protocol_participant_matriculation'] = '';
        $_SESSION['form_texa_protocol_participant_location'] = null;
        $_SESSION['form_texa_protocol_participant_status'] = null;

        $this->loadDataIntoTable();

        $tableContent = $this->uiFactory->legacy($this->table->getHTML());
        $page = [$listing, $tableContent];
        $html = $this->renderer->render($page);

        $this->tpl->setContent($html);
        $this->tpl->printToStdout();
    }

    private function loadDataIntoTable(): void
    {
        $testId = $this->testObject->test_id;

        if (
            empty($_SESSION['examination_protocol'][$testId]['assigned']) &&
            (empty($_SESSION['examination_protocol'][$testId]['running_session']) ||
                !$_SESSION['examination_protocol'][$testId]['running_session'])
        ) {
            $_SESSION['examination_protocol'][$testId]['assigned'] = $this->dbConnector->getAllProtocolParticipantIDs(
                (int)$_SESSION['examination_protocol']['entry_id']
            );
        }

        [$participantLogin, $participantName, $participantMatriculation, $participant_location, $participant_status] = $this->loadParticipantFilters();

        $data = $this->dbConnector->getAllParticipantsByUserIDandFilter(
            $this->protocolID,
            $participantLogin,
            $participantName,
            $participantMatriculation,
            $participant_status,
            $participant_location
        );

        foreach ($data as $index => $entry) {
            $glyph = $this->uiFactory->symbol()->glyph();

            if (in_array($data[$index]['participant_id'], $_SESSION['examination_protocol'][$testId]['assigned'], true)) {
                $data[$index]['glyph'] = $this->renderer->render($glyph->apply());
            } else {
                $data[$index]['glyph'] = $this->renderer->render($glyph->close());
            }

            $data[$index]['status'] = ilExaminationProtocolParticipantStatusEnumeration::getLanguageStringForKey(
                intval($entry['participant_status'])
            );

            if (is_null($entry['designation'])){
                $data[$index]['location'] = $this->plugin->txt('participant_no_location');
            } else {
                $data[$index]['location'] = $entry['designation'];
            }
        }

        $this->table->setData($data);
    }

    private function loadParticipantFilters(): array
    {
        if (isset($_SESSION['form_texa_protocol_participant_login'])) {
            $participantLogin = unserialize($_SESSION['form_texa_protocol_participant_login']);
            if (!$participantLogin){
                $participantLogin = '';
            }
        } else {
            $participantLogin = '';
        }

        if (isset($_SESSION['form_texa_protocol_participant_name'])) {
            $participantName = unserialize($_SESSION['form_texa_protocol_participant_name']);
            if (!$participantName){
                $participantName = '';
            }
        } else {
            $participantName = '';
        }

        if (isset($_SESSION['form_texa_protocol_participant_matriculation'])) {
            $participantMatriculation = unserialize($_SESSION['form_texa_protocol_participant_matriculation']);
            if (!$participantMatriculation){
                $participantMatriculation = '';
            }
        } else {
            $participantMatriculation = '';
        }

        if (isset($_SESSION['form_texa_protocol_participant_location'])) {
            $participantLocation = unserialize($_SESSION['form_texa_protocol_participant_location']);
            if ($participantLocation == '-1'){
                $participantLocation = null;
            } else {
                $participantLocation = intval($participantLocation);
            }
        } else {
            $participantLocation = null;
        }

        if (isset($_SESSION['form_texa_protocol_participant_status'])) {
            $participantStatus = unserialize($_SESSION['form_texa_protocol_participant_status']);
            if ($participantStatus == '-1'){
                $participantStatus = null;
            } else {
                $participantStatus = intval($participantStatus);
            }
        } else {
            $participantStatus = null;
        }

        return [$participantLogin, $participantName, $participantMatriculation, $participantLocation, $participantStatus];
    }

    protected function deleteContent(): void
    {

    }
}
