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
use ILIAS\Plugin\ExaminationProtocol\ilExaminationProtocolExamineeStatusEnumeration;
use function PHPUnit\Framework\isEmpty;

/**
 * @author Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 * @ilCtrl_isCalledBy ilExaminationProtocolParticipantsGUI: ilObjectTestGUI, ilObjTestGUI, ilUIPluginRouterGUI, ilRepositoryGUI, ilRepositorySearchGUI, ilAdministrationGUI, ilObjPluginDispatchGUI
 * @ilCtrl_Calls ilExaminationProtocolParticipantsGUI: ilPermissionGUI, ilInfoScreenGUI, ilRepositoryGUI, ilRepositorySearchGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI, ilObjTestSettingsGeneralGUI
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
        parent::executeCommand();
        switch ($this->ctrl->getCmd()) {
            case '':
            case 'doUserAutoComplete':
            case 'addUserFromAutoComplete':
            case 'performSearch':
            case 'listUsers':
            case 'showSearch':
            case 'showSearchResults':
            case self::CMD_ADD_PARTICIPANTS:
                $rep_search = new ilRepositorySearchGUI();
                $ref_id = intval($_REQUEST['ref_id']);
                $rep_search->addUserAccessFilterCallable(function ($user_id) use ($ref_id) {
                    return $GLOBALS['DIC']->access()->filterUserIdsByRbacOrPositionOfCurrentUser(
                        'render',
                        'render',
                        $ref_id,
                        $user_id
                    );
                });
                $rep_search->setCallback($this, 'addUser');
                $rep_search->setTitle($this->plugin->txt('participant_selector_title'));
                $this->ctrl->setReturn($this, 'addUser');
                $this->ctrl->forwardCommand($rep_search);
                $this->tpl->printToStdout();
                break;
            case 'post':
                $tmp = 0;
                break;
            case 'addUser':
            case 'showSearchSelected':
                $this->addUser();
                break;
            case '0':
            case '1':
            case '2':
            case '3':
            case '4':
            case '5':
                $this->saveContent();
                break;
        }
    }

    public function addUser(array $user_ids = array()): void
    {
        if (empty($user_ids) && !empty($_REQUEST['selected_id'])) {
            $user_ids[] = $_REQUEST['selected_id'];
        } elseif (empty($user_ids) && !empty($_REQUEST['user'])) {
            $user_ids = $_REQUEST['user'];
        }
        foreach ($user_ids as $user_id) {
            $this->saveUser($user_id);
        }
        $this->ctrl->redirectToURL($this->ctrl->getLinkTargetByClass(self::class, self::CMD_SHOW));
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
            array(
                'auto_complete_name' => $this->lng->txt('user'),
                'submit_name' => $this->lng->txt('add'),
                'add_from_container' => $this->test_object->test_id
            ),
            true
        );
        $btn = $this->ui_factory->button()->standard($this->plugin->txt('participant_btn_add_participants_title'),
            $this->ctrl->getLinkTargetByClass('ilRepositorySearchGUI'));
        $this->toolbar->addComponent($btn);
    }

    protected function buildTable(): void
    {
        $this->table = new ilExaminationProtocolParticipantsTableGUI($this, self::CMD_SHOW, '');
        $this->table->setFilterCommand(self::CMD_APPLY_FILTER);
        $this->table->setResetCommand(self::CMD_RESET_FILTER);
    }

    protected function loadData(): void
    {
        $participants = $this->db_connector->getAllParticipantsByProtocolID($this->protocol_id);
        $participant_mapping = array_reduce($participants, function ($result, $item) {
            $result[$item['usr_id']] = $item['participant_id'];
            return $result;
        }, array());
        $participant_ids = implode("," , array_keys($participant_mapping));
        if(!$participant_ids == '') {
            return;
        }
        if (isset($_SESSION['form_texa_participant_login']) && $_SESSION['form_texa_participant_login'] != '') {
            $participant_login = unserialize($_SESSION['form_texa_participant_login']);
        } else {
            $participant_login = '';
        }
        if (isset($_SESSION['form_texa_participant_name']) && $_SESSION['form_texa_participant_name'] != '') {
            $participant_name = unserialize($_SESSION['form_texa_participant_name']);
        } else {
            $participant_name = '';
        }
        if (isset($_SESSION['form_texa_participant_matriculation']) && $_SESSION['form_texa_participant_matriculation'] != '') {
            $participant_mrt = unserialize($_SESSION['form_texa_participant_matriculation']);
        } else {
            $participant_mrt = '';
        }
        $participant_examine_status = null;
        if (isset($_SESSION['form_texa_participant_examinee_status']) && $_SESSION['form_texa_participant_examinee_status'] != '') {
            $participant_examine_status = unserialize($_SESSION['form_texa_participant_examinee_status'] ?? '');
        }

        $participant_examine_status = ilExaminationProtocolExamineeStatusEnumeration::getKeyforLanguageString($participant_examine_status);

        if (isEmpty($participant_ids)) {
            $participant_ids = null;
        }
        $data = $this->db_connector->getAllParticipantsByUserIDandFilter(
            $participant_ids,
            $this->protocol_id,
            $participant_login,
            $participant_name,
            $participant_mrt,
            $participant_examine_status
        );
        foreach ($data as $index => $entry) {
            $data[$index]['participant_id'] = $participant_mapping[$entry['usr_id']];
        }
        $this->table->setData($data);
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
        $_SESSION['form_texa_participant_examinee_status'] = '';
        $this->loadData();
        $this->tpl->setContent($this->table->getHTML());
        $this->tpl->printToStdout();
    }

    protected function deleteContent(): void
    {
        if (!is_null($_POST['participants'])) {
            foreach ($_POST['participants'] as $participants) {
                $this->db_connector->deleteParticipant($participants);
            }
        }
        $this->ctrl->redirectToURL($this->ctrl->getLinkTargetByClass(self::class, self::CMD_SHOW));
    }

    protected function saveUser($user_id): void
    {
        $values = [
            ['integer', $this->protocol_id],
            ['integer', $user_id],
            ['integer', 0]
        ];
        $user = $this->db_connector->getAllParticipantsByProtocolID($this->protocol_id);
        if (!is_int(array_search($user_id, array_column($user, 'usr_id')))) {
            $this->db_connector->insertParticipant($values);
        }
    }

    protected function saveContent()
    {
        if (!is_null($_POST['participants'])) {
            $examine_state = $this->ctrl->getCmd();
            foreach ($_POST['participants'] as $participant_id){
                $this->db_connector->updateExamineeStatus($examine_state, $participant_id);
            }
        }
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

}
