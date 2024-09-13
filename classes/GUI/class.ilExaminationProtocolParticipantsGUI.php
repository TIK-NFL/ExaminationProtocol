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
use ILIAS\Plugin\ExaminationProtocol\ilExaminationProtocolParticipantStatusEnumeration;

/**
 * @author            Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 * @ilCtrl_isCalledBy ilExaminationProtocolParticipantsGUI: ilObjectTestGUI, ilObjTestGUI, ilUIPluginRouterGUI, ilRepositoryGUI, ilRepositorySearchGUI, ilAdministrationGUI, ilObjPluginDispatchGUI
 * @ilCtrl_Calls      ilExaminationProtocolParticipantsGUI: ilPermissionGUI, ilInfoScreenGUI, ilRepositoryGUI, ilRepositorySearchGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI, ilObjTestSettingsGeneralGUI
 */
class ilExaminationProtocolParticipantsGUI extends ilExaminationProtocolTableBaseController
{

    public function __construct()
    {
        parent::__construct();
        $this->tabs->activateSubTab(self::PARTICIPANT_TAB_ID);

    }

    public function executeCommand(): void
    {
        $cmd = $this->ctrl->getCmd();
        parent::executeCommand();
        switch ($this->ctrl->getCmd()) {
            case '':
            case 'doUserAutoComplete':
            case 'addUserFromAutoComplete':
            case 'performSearch':
            case 'listUsers':
            case 'showSearch':
            case 'showSearchResults':
            case 'storedUserList':
            case self::CMD_ADD_PARTICIPANTS:
                $this->handleUserSearchCommands();
                break;
            case 'post':
                break;
            case 'addUser':
            case 'showSearchSelected':
            case 'handleMultiCommand':
                $this->addUser();
                break;
            case 'save_status':
                $this->saveContent();
                break;
            case 'save_location':
                $this->saveLocation();
                break;
            case self::CMD_EDIT:
                $this->redirectEdit();
                break;
        }
    }

    /**
     * @throws ilCtrlException
     * @throws ilException
     */
    protected function buildGUI(): void
    {
        $this->buildToolbar();
        $this->buildTable();
        $this->loadData();
        $this->tpl->setContent($this->table->getHTML());
        $this->tpl->printToStdout();
    }

    /**
     * @throws ilCtrlException
     */
    protected function buildToolbar(): void
    {
        ilRepositorySearchGUI::fillAutoCompleteToolbar(
            $this,
            $this->toolbar,
            [
                'auto_complete_name' => $this->lng->txt('user'),
                'submit_name' => $this->lng->txt('add'),
                'add_from_container' => $this->testObject->test_id,
            ],
            true
        );

        $btn = $this->uiFactory->button()->standard(
            $this->plugin->txt('participant_btn_add_participants_title'),
            $this->ctrl->getLinkTargetByClass('ilRepositorySearchGUI')
        );
        $this->toolbar->addComponent($btn);
    }

    protected function buildTable(): void
    {
        $disabled = $this->protocolHasEntries;

        $this->table = new ilExaminationProtocolParticipantsTableGUI($this, self::CMD_SHOW, '', $disabled, $this->location_mapping);
        $this->table->setFilterCommand(self::CMD_APPLY_FILTER);
        $this->table->setResetCommand(self::CMD_RESET_FILTER);
    }

    protected function loadData(): void
    {
        [$participantLogin, $participantName, $participantMatriculation, $participantStatus, $participantLocation]
            = $this->loadParticipantFilters();

        $data = $this->dbConnector->getAllParticipantsByUserIDandFilter(
            $this->protocolID,
            $participantLogin,
            $participantName,
            $participantMatriculation,
            $participantStatus,
            $participantLocation
        );

        foreach ($data as $index => $entry) {
            $data[$index]['participant_status'] = ilExaminationProtocolParticipantStatusEnumeration::getLanguageStringForKey(
                intval($entry['participant_status'])
            );
            if (is_null($entry['designation'])){
                $data[$index]['location_designation'] = $this->plugin->txt('participant_no_location');
            } else {
                $data[$index]['location_designation'] = $entry['designation'];
            }
        }

        $this->table->setData($data);
    }

    private function loadParticipantFilters(): array
    {
        if (isset($_SESSION['form_texa_participant_login'])) {
            $participantLogin = unserialize($_SESSION['form_texa_participant_login']);
            if (!$participantLogin){
                $participantLogin = '';
            }
        } else {
            $participantLogin = '';
        }

        if (isset($_SESSION['form_texa_participant_name'])) {
            $participantName = unserialize($_SESSION['form_texa_participant_name']);
            if (!$participantName){
                $participantName = '';
            }
        } else {
            $participantName = '';
        }

        if (isset($_SESSION['form_texa_participant_matriculation'])) {
            $participantMatriculation = unserialize($_SESSION['form_texa_participant_matriculation']);
            if (!$participantMatriculation){
                $participantMatriculation = '';
            }
        } else {
            $participantMatriculation = '';
        }

        if (isset($_SESSION['form_texa_participant_participant_location'])) {
            $participantLocation = unserialize($_SESSION['form_texa_participant_participant_location']);
            if (!$participantLocation){
                $participantLocation = '';
            }
        } else {
            $participantLocation = '';
        }

        if (isset($_SESSION['form_texa_participant_participant_status'])) {
            $participantStatus = unserialize($_SESSION['form_texa_participant_participant_status']);
            if (!is_bool($participantStatus)){
                $participantStatus = ilExaminationProtocolParticipantStatusEnumeration::getKeyForLanguageString($participantStatus);
            } else {
                $participantStatus = null;
            }
        } else {
            $participantStatus = null;
        }

        return [$participantLogin, $participantName, $participantMatriculation, $participantStatus, $participantLocation];
    }

    /**
     * @throws ilCtrlException
     */
    protected function handleUserSearchCommands(): void
    {
        $rep_search = new ilRepositorySearchGUI();

        $ref_id = intval($this->request->getQueryParams()['ref_id']);
        $rep_search->addUserAccessFilterCallable(function ($user_id) use ($ref_id) {
            return $GLOBALS['DIC']->access()->filterUserIdsByRbacOrPositionOfCurrentUser(
                'render',
                'render',
                $ref_id,
                $user_id
            );
        });
        $rep_search->setCallback($this, 'addUser', $this->location_mapping);
        $rep_search->setTitle($this->plugin->txt('participant_selector_title'));
        $this->ctrl->setReturn($this, 'addUser');
        $this->ctrl->forwardCommand($rep_search);
        $this->tpl->printToStdout();
    }

    /**
     * @throws ilCtrlException
     * @throws JsonException
     */
    protected function deleteContent(): void
    {
        if (!is_null($_POST['participants'])) {
            foreach ($_POST['participants'] as $participant_id) {
                $this->dbConnector->deleteParticipant($participant_id);
            }
        }
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    protected function redirectEdit()
    {
        if (isset($this->request->getParsedBody()['participants'])){
            $_SESSION['examination_protocol']['edit_participant_ids'] = json_encode($this->request->getParsedBody()['participants']);
            $this->ctrl->redirectByClass(ilExaminationProtocolParticipantsEditGUI::class, self::CMD_SHOW);
        }
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    protected function saveUser(int $user_id, int $location_id): void
    {

        if (!$this->dbConnector->isUserInProtocol($this->protocolID, $user_id)) {
            $values = [
                ['integer', $this->protocolID],
                ['integer', $user_id],
                ['integer', 0],
                ['integer', $location_id],
            ];
            $this->dbConnector->insertParticipant($values);
        }
    }

    /**
     * @throws ilCtrlException
     */
    protected function saveContent(): void
    {
        if (!is_null($_POST['participants'])) {
            foreach ($_POST['participants'] as $participant_id) {
                if (intval($_POST['participant_status_2']) >= intval($_POST['participant_status'])) {
                    $this->dbConnector->updateParticipantStatus(intval($_POST['participant_status_2']), intval($participant_id));
                } else {
                    $this->dbConnector->updateParticipantStatus(intval($_POST['participant_status']), intval($participant_id));
                }
            }
        }
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    protected function saveLocation(): void
    {
        if (!is_null($_POST['participants'])) {
            foreach ($_POST['participants'] as $participant_id) {
                if (intval($_POST['participant_location_2']) >= intval($_POST['participant_location'])) {
                    $this->dbConnector->updateParticipantLocation(intval($_POST['participant_location_2']), intval($participant_id));
                } else {
                    $this->dbConnector->updateParticipantLocation(intval($_POST['participant_location']), intval($participant_id));
                }
            }
        }
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    /**
     * @throws ilCtrlException
     * @throws JsonException
     */
    public function addUser(array $user_ids = []): void
    {
        //TODO Fix this "if" mess
        $parsed_Body = $this->request->getParsedBody();
        if (empty($user_ids)) {
            $query_Params = $this->request->getQueryParams();

            if (!empty($query_Params['selected_id'])) {
                $user_ids[] = $query_Params['selected_id'];
            } elseif (!empty($query_Params['user'])) {
                $user_ids = $query_Params['user'];
            } else {
                if (!empty($parsed_Body['selected_id'])) {
                    $user_ids[] = $parsed_Body['selected_id'];

                } elseif (!empty($parsed_Body['user'])) {
                    $user_ids = $parsed_Body['user'];
                }

            }
        }
        $location_id = 0;
        if (isset($parsed_Body['selectedCommand_2'])){
            if ($parsed_Body['selectedCommand_2'] >= $parsed_Body['selectedCommand']) {
                $location_id = intval($parsed_Body['selectedCommand_2']);
            } else {
                $location_id = intval($parsed_Body['selectedCommand']);
            }
        }

        foreach ($user_ids as $user_id) {
            $this->saveUser(intval($user_id), $location_id);
        }

        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    /**
     * @throws ilException
     * @throws ilCtrlException
     */
    protected function applyFilter(): void
    {
        $this->buildToolbar();
        $this->buildTable();
        $this->table->writeFilterToSession();
        $this->table->resetOffset();
        $this->loadData();
        $this->tpl->setContent($this->table->getHTML());
        $this->tpl->printToStdout();
    }

    /**
     * @throws ilException
     * @throws ilCtrlException
     */
    protected function resetFilter(): void
    {
        $this->buildToolbar();
        $this->buildTable();
        $this->table->resetOffset();
        $this->table->resetFilter();

        $_SESSION['form_texa_participant_login'] = '';
        $_SESSION['form_texa_participant_name'] = '';
        $_SESSION['form_texa_participant_matriculation'] = '';
        $_SESSION['form_texa_participant_status'] = '';
        $_SESSION['form_texa_participant_participant_location'] = '';

        $this->loadData();
        $this->tpl->setContent($this->table->getHTML());
        $this->tpl->printToStdout();
    }
}
