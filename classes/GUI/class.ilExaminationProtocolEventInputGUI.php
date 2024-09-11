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

use ILIAS\Plugin\ExaminationProtocol\GUI\ilExaminationProtocolBaseController;
use ILIAS\Plugin\ExaminationProtocol\ilExaminationProtocolEventEnumeration;
use ILIAS\UI\Component\Input\Container\Form\Standard;
use ILIAS\UI\Component\Input\Field\Select;

/**
 * @author            Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 * @ilCtrl_isCalledBy ilExaminationProtocolEventInputGUI: ilObjectTestGUI, ilObjTestGUI, ilUIPluginRouterGUI, ilRepositoryGUI, ilAdministrationGUI, ilObjPluginDispatchGUI, ilExaminationProtocolEventTableGUI
 * @ilCtrl_Calls      ilExaminationProtocolEventInputGUI: ilPermissionGUI, ilInfoScreenGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI, ilObjTestSettingsGeneralGUI, ilExaminationProtocolEventTableGUI
 */
class ilExaminationProtocolEventInputGUI extends ilExaminationProtocolBaseController
{
    private ?array $entry;
    private Standard $form;

    public function __construct()
    {
        parent::__construct();
        $this->tabs->activateSubTab(self::PROTOCOL_INPUT_TAB_ID);
        if (!is_null($this->getEntryId())) {
            $this->entry = $this->dbConnector->getAllProtocolEntries($this->getEntryId());
        }
    }

    /**
     * @throws ilCtrlException
     */
    protected function buildGUI(): void
    {
        $this->buildNotifications();
        $this->buildToolbar();
        $this->buildFormContent();
        $this->tpl->printToStdout();
    }

    private function buildNotifications(): void
    {
        $queryParams = $this->request->getQueryParams();
        if (isset($queryParams['texa_notification'])) {
            $messageMap = [
                'texa_empty_date' => 'entry_datetime_empty',
                'texa_wrong_date' => 'entry_datetime_wrong',
                'texa_wrong_input' => 'entry_input_wrong'
            ];
            $message = $messageMap[$queryParams['texa_notification']] ?? 'entry_input_wrong';
            $this->tpl->setOnScreenMessage('failure', $this->plugin->txt($message));
        }
    }


    /**
     * @throws ilCtrlException
     */
    private function buildToolbar(): void
    {
        $btn = $this->uiFactory->button()->standard(
            $this->lng->txt('cancel'),
            $this->ctrl->getLinkTargetByClass(ilExaminationProtocolEventGUI::class, self::CMD_SHOW)
        );
        $this->toolbar->addComponent($btn);
    }

    /**
     * @throws ilCtrlException
     * @throws Exception
     */
    protected function buildFormContent(): void
    {
        $eventInputs = $this->buildEventInput();

        if ($this->protocolSettings['supervision_mode'] !== '2') {
            $eventInputs[] = $this->buildSupervision();
        }

        if ($this->protocolSettings['location_mode'] === '0') {
            $eventInputs[] = $this->buildLocation();
        }

        $sectionInput = $this->fieldFactory->section(
            $eventInputs,
            $this->plugin->txt('entry_event_section')
        );

        $formAction = $this->ctrl->getFormAction($this, self::CMD_SAVE);
        $this->form = $this->uiFactory->input()->container()->form()->standard(
            $formAction,
            [$sectionInput]
        );

        if ($this->request->getMethod() === 'POST') {
            $this->form = $this->form->withRequest($this->request);
        }

        $html = $this->renderer->render($this->form);

        if (empty($this->entryId)) {
            $html = str_replace(
                '<div class="il-standard-form-cmd"><button class="btn btn-default"   data-action="">Save</button>',
                '<div class="il-standard-form-cmd"><button class="btn btn-default"   data-action="">' . $this->plugin->txt("next") . '</button>',
                $html
            );
        }

        $this->tpl->setContent($html);
    }

    /**
     * @throws ilCtrlException
     */
    private function buildEventInput(): array
    {
        $dataFactory = new ILIAS\Data\Factory();
        $dateNow = new DateTime('now', new DateTimeZone($this->ilUser->getTimezone()));
        $dateNowFormatted = $dateNow->format('d.m.Y H:i');
        $start = $end = $dateNowFormatted;

        if (!is_null($this->getEntryId())) {
            $start = $this->convertToUserTimezone($this->entry['start_time']);
            $end = $this->convertToUserTimezone($this->entry['end_time']);
            $this->ctrl->setParameterByClass(self::class, 'entry_id', $this->getEntryId());
        }

        $dtStart = $this->fieldFactory->dateTime($this->plugin->txt('entry_datetime_start_title'))
                                      ->withUseTime(true)
                                      ->withFormat($dataFactory->dateFormat()->germanShort())
                                      ->withValue($start)
                                      ->withRequired(true);

        $dtEnd = $this->fieldFactory->dateTime($this->plugin->txt('entry_datetime_end_title'))
                                    ->withUseTime(true)
                                    ->withFormat($dataFactory->dateFormat()->germanShort())
                                    ->withValue($end)
                                    ->withRequired(true);

        $seEventType = $this->fieldFactory->select(
            $this->plugin->txt('entry_dropdown_event_title'),
            ilExaminationProtocolEventEnumeration::getAllOptionsInLanguage(),
            $this->plugin->txt('entry_dropdown_event_byline')
        )->withValue($this->entry['event_category'] ?? 0)
                                          ->withRequired(true);

        $taDescription = $this->fieldFactory->textarea($this->plugin->txt('description'))
                                            ->withValue($this->entry['description'] ?? '')
                                            ->withMaxLimit(250);

        return [
            $dtStart,
            $dtEnd,
            $seEventType,
            $taDescription,
        ];
    }

    private function buildSupervision(): Select
    {
        $supervisors = $this->dbConnector->getAllSupervisorsByProtocolID($this->protocolID);
        $supervisorOptions = array_column($supervisors, 'designation', 'supervisor_id');
        $supervisorOptions[0] = $this->plugin->txt('entry_dropdown_supervisor_no_supervisor');

        return $this->fieldFactory->select(
            $this->plugin->txt('entry_dropdown_supervisor_title'),
            $supervisorOptions,
            $this->plugin->txt('entry_dropdown_supervisor_byline')
        )->withValue($this->entry['supervisor_id'] ?? 0)
                                  ->withRequired(true);
    }

    private function buildLocation(): Select
    {
        $locations = $this->dbConnector->getAllLocationsByProtocolID($this->protocolID);
        $locationOptions = array_column($locations, 'designation', 'location_id');
        $locationOptions[0] = $this->plugin->txt('entry_dropdown_location_no_location');

        return $this->fieldFactory->select(
            $this->plugin->txt('entry_dropdown_location_title'),
            $locationOptions,
            $this->plugin->txt('entry_dropdown_location_byline')
        )->withValue($this->entry['location_id'] ?? 0)
                                  ->withRequired(true);
    }

    private function handleInputLimitations($formData): void
    {
        if (is_null($formData)) {
            $this->redirectWithError('texa_wrong_input');
        }

        if (empty($formData[0][0]) || empty($formData[0][1])) {
            $this->redirectWithError('texa_empty_date');
        }

        if ($formData[0][1] < $formData[0][0]) {
            $this->redirectWithError('texa_wrong_date');
        }
    }

    private function redirectWithError(string $errorType): void
    {
        // TODO Handle exceptions
        $this->ctrl->setParameterByClass(self::class, 'texa_entry_id', $this->getEntryId());
        $this->ctrl->setParameterByClass(self::class, 'texa_notification', $errorType);
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    /**
     * @throws ilCtrlException
     */
    public function saveContent(): void
    {
        $this->buildFormContent();
        $formData = $this->form->getData();
        $this->handleInputLimitations($formData);

        $supervisor = '';
        $location = '';

        if ($this->protocolSettings['supervision_mode'] !== '2') {
            $supervisor = $formData[0][4];
        }

        if ($this->protocolSettings['location_mode'] === '0') {
            $location = $this->protocolSettings['supervision_mode'] !== '2' ? $formData[0][5] : $formData[0][4];
        }

        $start = $this->getDBTimestamp($formData[0][0]->format(DateTimeInterface::ATOM));
        $end = $this->getDBTimestamp($formData[0][1]->format(DateTimeInterface::ATOM));
        $user = $this->ilUser->getId();
        $createdBy = $this->entry['created_by'] ?? $user;
        $dtNow = gmdate('Y-m-d H:i:s');

        $values = [
            ['integer', $this->protocolID],
            ['integer', $supervisor],
            ['integer', $location],
            ['date', $start],
            ['date', $end],
            ['date', $this->entry['created_time'] ?? $dtNow],
            ['integer', $formData[0][2]],
            ['text', $formData[0][3]],
            ['date', $dtNow],
            ['integer', $user],
            ['integer', $createdBy],
        ];

        if (!is_null($this->getEntryId())) {
            $this->dbConnector->updateProtocolEntry($values, $this->getEntryId());
            $this->ctrl->redirectByClass(ilExaminationProtocolEventGUI::class, self::CMD_SHOW);
        } else {
            $entryId = $this->dbConnector->insertProtocolEntry($values);
            $this->ctrl->setParameterByClass(ilExaminationProtocolEventParticipantsGUI::class, 'entry_id', $entryId);
            $this->ctrl->redirectByClass(ilExaminationProtocolEventParticipantsGUI::class, self::CMD_SHOW);
        }
    }

    /**
     * @param string $time
     * @return string
     * @throws Exception
     */
    public function convertToUserTimezone(string $time): string {
        // TODO handle exception
        $utcDateTime = new DateTime($time, new DateTimeZone('utc'));
        $userDateTime = $utcDateTime->setTimezone(new DateTimeZone($this->ilUser->getTimezone()));
        return $userDateTime->format('d.m.Y H:i');
    }

    protected function deleteContent(): void
    {

    }
}
