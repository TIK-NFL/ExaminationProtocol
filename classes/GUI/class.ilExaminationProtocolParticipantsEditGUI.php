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
 * @ilCtrl_isCalledBy ilExaminationProtocolParticipantsEditGUI: ilObjectTestGUI, ilObjTestGUI, ilUIPluginRouterGUI, ilRepositoryGUI, ilRepositorySearchGUI, ilAdministrationGUI, ilObjPluginDispatchGUI
 * @ilCtrl_Calls      ilExaminationProtocolParticipantsEditGUI: ilPermissionGUI, ilInfoScreenGUI, ilRepositoryGUI, ilRepositorySearchGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI, ilObjTestSettingsGeneralGUI
 */
class ilExaminationProtocolParticipantsEditGUI extends ilExaminationProtocolTableBaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->tabs->activateSubTab(self::PARTICIPANT_TAB_ID);

    }

    /**
     * @throws ilCtrlException
     * @throws ilException
     */
    protected function buildGUI(): void
    {
        $this->buildNotification();
        $this->buildToolbar();
        $this->buildTable();
        $this->loadData();
        $this->tpl->setContent($this->table->getHTML());
        $this->tpl->printToStdout();
    }

    protected function buildNotification(): void
    {
        $queryParams = $this->request->getQueryParams();
        if (isset($queryParams['texa_notification'])){
            switch ($queryParams['texa_notification']) {
                case 'saved':
                    $this->tpl->setOnScreenMessage('info', $this->plugin->txt('saved'));
                    break;
            }
        } else {
            $this->tpl->setOnScreenMessage('info', $this->plugin->txt('not_saved'));
        }
    }

    protected function buildToolbar()
    {
        $btn = $this->uiFactory->button()->standard(
            $this->lng->txt('back'),
            $this->ctrl->getLinkTargetByClass(ilExaminationProtocolParticipantsGUI::class, self::CMD_SHOW)
        );
        $this->toolbar->addComponent($btn);
    }

    protected function buildTable(): void
    {
        $this->table = new ilExaminationProtocolParticipantsEditTableGUI($this, self::CMD_EDIT, '', $this->locations);
    }

    protected function loadData(): void
    {
        $participant_ids = json_decode($_SESSION['examination_protocol']['edit_participant_ids']);
        $participant_ids = implode(', ', $participant_ids);
        $data = $this->dbConnector->getParticipantDataByParticipantIds($this->protocolID, $participant_ids);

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

    /**
     * @throws ilCtrlException
     */
    protected function saveContent(): void
    {
        foreach ($_POST['participant_ids'] as $index => $participant_id) {
            $this->dbConnector->updateParticipantStatusLocation(intval($_POST['statuses'][$index][0]), intval($_POST['locations'][$index][0]), intval($participant_id));
        }
        $this->ctrl->setParameterByClass(self::class, 'texa_notification', 'saved');
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    protected function deleteContent() {}

    protected function applyFilter() {}

    protected function resetFilter() {}
}
