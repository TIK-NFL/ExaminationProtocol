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
use ILIAS\UI\Component\Input\Container\Filter\Standard as FilterComponent;
use ILIAS\UI\Component\Table\Data as DataTable;

/**
 * @author            Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 * @ilCtrl_isCalledBy ilExaminationProtocolParticipantsGUI: ilObjectTestGUI, ilObjTestGUI, ilUIPluginRouterGUI, ilRepositoryGUI, ilRepositorySearchGUI, ilAdministrationGUI, ilObjPluginDispatchGUI
 * @ilCtrl_Calls      ilExaminationProtocolParticipantsGUI: ilPermissionGUI, ilInfoScreenGUI, ilRepositoryGUI, ilRepositorySearchGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI, ilObjTestSettingsGeneralGUI
 */
class ilExaminationProtocolParticipantsGUI extends ilExaminationProtocolTableBaseController
{
    private const TABLE_ID = 'texa_participant';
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
            case 'addUser':
            case 'showSearchSelected':
            case 'handleMultiCommand':
                $this->addUser();
                break;
        }
    }

    protected function buildGUI(): void
    {
        $this->buildToolbar();
        [$filter, $table] = $this->buildTableComponents();
        $this->tpl->setContent($this->renderer->render([$filter, $table]));
        $this->tpl->printToStdout();
    }

    protected function buildToolbar(): void
    {
        $toolbar_functions = [
            'auto_complete_name' => $this->lng->txt('user'),
            'submit_name' => $this->lng->txt('add'),
        ];
        if ($this->testObject->getRefId() !== 0) {
            $toolbar_functions['add_from_container'] = $this->testObject->getRefId();
        }
        ilRepositorySearchGUI::fillAutoCompleteToolbar(
            $this,
            $this->toolbar,
            $toolbar_functions,
            true
        );

        $this->toolbar->addComponent($this->uiFactory->button()->standard(
            $this->plugin->txt('participant_btn_add_participants_title'),
            $this->ctrl->getLinkTargetByClass('ilRepositorySearchGUI')
        ));
    }

    /** @return array{0: FilterComponent, 1: DataTable} */
    private function buildTableComponents(): array
    {
        $filter = $this->buildParticipantFilter(self::TABLE_ID . '_filter');
        $table = $this->uiFactory->table()->data(
            new ilExaminationProtocolParticipantsTableData($this->getParticipantRecords()),
            $this->plugin->txt('participant_table_title'),
            [
                'name' => $this->uiFactory->table()->column()->text(
                    $this->plugin->txt('participant_table_column_name')
                ),
                'login' => $this->uiFactory->table()->column()->text(
                    $this->plugin->txt('participant_table_column_login')
                ),
                'matriculation' => $this->uiFactory->table()->column()->text(
                    $this->plugin->txt('participant_table_column_mrt')
                ),
                'email' => $this->uiFactory->table()->column()->eMail(
                    $this->plugin->txt('participant_table_column_email')
                ),
                'location' => $this->uiFactory->table()->column()->text(
                    $this->plugin->txt('location_table_column_location')
                ),
                'status' => $this->uiFactory->table()->column()->text(
                    $this->plugin->txt('participant_table_column_status')
                ),
            ]
        )
            ->withId(self::TABLE_ID)
            ->withActions($this->getParticipantActions())
            ->withFilter($this->uiService->filter()->getData($filter))
            ->withOrder(new Order('matriculation', Order::ASC))
            ->withRequest($this->request);

        return [$filter, $table];
    }

    /** @return array<string, ILIAS\UI\Component\Table\Action\Action> */
    private function getParticipantActions(): array
    {
        $actions = [];
        if (!$this->protocolHasEntries) {
            $actions[self::CMD_DELETE] = $this->getMultiTableAction($this->lng->txt('delete'), self::CMD_DELETE);
        }
        foreach (ilExaminationProtocolParticipantStatusEnumeration::getAllOptionsInLanguage() as $id => $label) {
            $action = self::ACTION_STATUS_PREFIX . $id;
            $actions[$action] = $this->getMultiTableAction(
                $this->plugin->txt('participant_execute_status') . ': ' . $label,
                $action
            );
        }
        foreach ($this->location_mapping as $id => $label) {
            $action = self::ACTION_LOCATION_PREFIX . $id;
            $actions[$action] = $this->getMultiTableAction(
                $this->plugin->txt('participant_execute_location') . ': ' . $label,
                $action
            );
        }
        return $actions;
    }

    /** @return array<int, array<string, mixed>> */
    private function getParticipantRecords(): array
    {
        $records = $this->dbConnector->getAllParticipantsByUserIDandFilter(
            $this->protocolID,
            '',
            '',
            '',
            null,
            null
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

    private function handleTableAction(): bool
    {
        $action = $this->getTableAction();
        if ($action === null) {
            return false;
        }
        $ids = array_map('intval', $this->getTableRowIds());

        if ($action === self::CMD_DELETE && !$this->protocolHasEntries) {
            foreach ($ids as $participant_id) {
                $this->dbConnector->deleteParticipant((string) $participant_id);
            }
        } elseif (str_starts_with($action, self::ACTION_STATUS_PREFIX)) {
            $status = (int) substr($action, strlen(self::ACTION_STATUS_PREFIX));
            foreach ($ids as $participant_id) {
                $this->dbConnector->updateParticipantStatus($status, $participant_id);
            }
        } elseif (str_starts_with($action, self::ACTION_LOCATION_PREFIX)) {
            $location_id = (int) substr($action, strlen(self::ACTION_LOCATION_PREFIX));
            foreach ($ids as $participant_id) {
                $this->dbConnector->updateParticipantLocation($location_id, $participant_id);
            }
        } else {
            return false;
        }

        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
        return true;
    }

    protected function handleUserSearchCommands(): void
    {
        $rep_search = new ilRepositorySearchGUI();
        $ref_id = (int) ($this->request->getQueryParams()['ref_id'] ?? 0);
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

    protected function deleteContent(): void
    {
        foreach ($_POST['participants'] ?? [] as $participant_id) {
            $this->dbConnector->deleteParticipant((string) $participant_id);
        }
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    protected function saveContent(): void
    {
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    protected function saveUser(int $user_id, int $location_id): void
    {
        if (!$this->dbConnector->isUserInProtocol($this->protocolID, $user_id)) {
            $this->dbConnector->insertParticipant([
                ['integer', $this->protocolID],
                ['integer', $user_id],
                ['integer', 0],
                ['integer', $location_id],
            ]);
        }
    }

    public function addUser(array $user_ids = []): void
    {
        $parsed_body = $this->request->getParsedBody();
        if ($user_ids === []) {
            $query_params = $this->request->getQueryParams();
            if (!empty($query_params['selected_id'])) {
                $user_ids[] = $query_params['selected_id'];
            } elseif (!empty($query_params['user'])) {
                $user_ids = $query_params['user'];
            } elseif (!empty($parsed_body['selected_id'])) {
                $user_ids[] = $parsed_body['selected_id'];
            } elseif (!empty($parsed_body['user'])) {
                $user_ids = $parsed_body['user'];
            }
        }

        $location_id = 0;
        if (isset($parsed_body['selectedCommand_2'])) {
            $location_id = (int) max($parsed_body['selectedCommand_2'], $parsed_body['selectedCommand']);
        }
        foreach ($user_ids as $user_id) {
            $this->saveUser((int) $user_id, $location_id);
        }
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    protected function applyFilter(): void
    {
        $this->buildGUI();
    }

    protected function resetFilter(): void
    {
        $this->buildGUI();
    }
}
