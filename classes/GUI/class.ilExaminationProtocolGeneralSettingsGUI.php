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
use ILIAS\UI\Component\Input\Field\Section;
use ILIAS\UI\Component\Input\Container\Form\Standard;

/**
 * @author            Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 * @ilCtrl_isCalledBy ilExaminationProtocolGeneralSettingsGUI: ilObjectTestGUI, ilObjTestGUI, ilUIPluginRouterGUI, ilRepositoryGUI, ilAdministrationGUI, ilObjPluginDispatchGUI
 * @ilCtrl_Calls      ilExaminationProtocolGeneralSettingsGUI: ilPermissionGUI, ilInfoScreenGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI, ilObjTestSettingsGeneralGUI
 */
class ilExaminationProtocolGeneralSettingsGUI extends ilExaminationProtocolBaseController
{
    private Standard $form;

    public function __construct()
    {
        parent::__construct();
        $this->tabs->activateSubTab(self::GENERAL_SETTINGS_TAB_ID);
        $this->buildForm();
    }

    protected function buildForm(): void
    {
        $sections = [
            $this->buildGeneralSettingsSection(),
            $this->buildExaminationTypeSection(),
            $this->buildSupervisionSection(),
            $this->buildMaterialSection(),
            $this->buildLocationSection(),
        ];

        $formAction = $this->protocolHasEntries
            ? $this->ctrl->getFormAction($this, self::CMD_SHOW)
            : $this->ctrl->getFormAction($this, self::CMD_SAVE);

        $this->form = $this->uiFactory->input()->container()->form()->standard($formAction, $sections);

        if ($this->request->getMethod() === 'POST') {
            $this->form = $this->form->withRequest($this->request);
        }
    }

    private function buildGeneralSettingsSection(): Section
    {
        $textTitle = $this->fieldFactory->text($this->plugin->txt('settings_general_text_responsible_persons'))
                                        ->withValue($this->protocolSettings['exam_responsible_persons'] ?? '')
                                        ->withMaxLength(400)
                                        ->withRequired(true)
                                        ->withDisabled($this->protocolHasEntries);

        $taDesc = $this->fieldFactory->textarea($this->plugin->txt('settings_general_text_examination_description'))
                                     ->withMaxLimit(400)
                                     ->withValue($this->protocolSettings['exam_description'] ?? '')
                                     ->withDisabled($this->protocolHasEntries);

        return $this->fieldFactory->section(
            [$textTitle, $taDesc],
            $this->plugin->txt('sub_tab_settings')
        );
    }

    private function buildExaminationTypeSection(): Section
    {
        $rbType = $this->fieldFactory->radio($this->plugin->txt('settings_examination_type_radiobutton_title'))
                                     ->withOption('0', $this->plugin->txt('settings_examination_type_radiobutton_option_online'))
                                     ->withOption('1', $this->plugin->txt('settings_examination_type_radiobutton_option_upload'))
                                     ->withValue($this->protocolSettings['examination_mode'] ?? '0')
                                     ->withDisabled($this->protocolHasEntries);

        $gSoftwareIlias = $this->fieldFactory->group(
            [],
            $this->plugin->txt('settings_examination_type_radiobutton_software_only_ilias_line')
        );

        $taSoftware = $this->fieldFactory->textarea($this->plugin->txt('settings_examination_type_textarea_additional_software_title'))
                                         ->withValue($this->protocolSettings['tools_description'] ?? '')
                                         ->withMaxLimit(400)
                                         ->withByline($this->plugin->txt('settings_examination_type_radiobutton_software_additional_software_byline'));

        $gSoftwareAdd = $this->fieldFactory->group(
            [0 => $taSoftware],
            $this->plugin->txt('settings_examination_type_radiobutton_software_additional_software_line')
        );

        $sgSoftware = $this->fieldFactory->switchableGroup(
            [$gSoftwareIlias, $gSoftwareAdd],
            $this->plugin->txt('settings_examination_type_radiobutton_software_title')
        )->withValue($this->protocolSettings['tools_mode'] ?? '0')
                                         ->withDisabled($this->protocolHasEntries);

        return $this->fieldFactory->section(
            [$rbType, $sgSoftware],
            $this->plugin->txt('settings_examination_type_section_type_title')
        );
    }

    private function buildSupervisionSection(): Section
    {
        $rbSupOnsite = $this->fieldFactory->radio($this->plugin->txt('settings_supervision_radiobutton_supervision_title'))
                                          ->withOption('0', $this->plugin->txt('settings_supervision_radiobutton_option_onsite'))
                                          ->withOption('1', $this->plugin->txt('settings_supervision_radiobutton_option_remote'))
                                          ->withOption('2', $this->plugin->txt('settings_supervision_radiobutton_option_none'))
                                          ->withValue($this->protocolSettings['supervision_mode'] ?? '0')
                                          ->withDisabled($this->protocolHasEntries);

        return $this->fieldFactory->section(
            [$rbSupOnsite],
            $this->plugin->txt('settings_supervision_section_title')
        );
    }

    private function buildMaterialSection(): Section
    {
        $material_value = $this->protocolSettings['resources_mode'] ?? '0';
        if ($material_value == '2') {
            $material_value = '1';
        }
        $rbMaterialBook = $this->fieldFactory->radio($this->plugin->txt('settings_material_radiobutton_title'))
                                             ->withOption('0', $this->plugin->txt('settings_material_radiobutton_option_closed_book'), $this->plugin->txt('settings_material_radiobutton_option_closed_book_byline'))
                                             ->withOption('1', $this->plugin->txt('settings_material_radiobutton_option_open_book'), $this->plugin->txt('settings_material_radiobutton_option_open_book_byline'))
        //                                     ->withOption('2', $this->plugin->txt('settings_material_radiobutton_option_other'))
                                             ->withValue($material_value)
                                             ->withDisabled($this->protocolHasEntries);

        $taDescMaterial = $this->fieldFactory->textarea($this->plugin->txt('settings_material_textarea_additional_information_title'))
                                             ->withValue($this->protocolSettings['resources_description'] ?? '')
                                             ->withMaxLimit(400)
                                             ->withDisabled($this->protocolHasEntries);

        return $this->fieldFactory->section(
            [$rbMaterialBook, $taDescMaterial],
            $this->plugin->txt('settings_material_section_title')
        );
    }

    private function buildLocationSection(): Section
    {
        $rbLocation = $this->fieldFactory->radio($this->plugin->txt('settings_location_radiobutton_title'))
                                         ->withOption('0', $this->plugin->txt('settings_location_radiobutton_option_on_premise'))
                                         ->withOption('1', $this->plugin->txt('settings_location_radiobutton_option_remote'))
                                         ->withValue($this->protocolSettings['location_mode'] ?? '0')
                                         ->withDisabled($this->protocolHasEntries);

        return $this->fieldFactory->section(
            [$rbLocation],
            $this->plugin->txt('settings_location_section_title')
        );
    }

    /**
     * @throws ilCtrlException
     * @throws JsonException
     */
    protected function saveContent(): void
    {
        $data = $this->form->getData();

        if (empty($data[0][0]) || is_null($data)) {
            $this->ctrl->setParameterByClass(self::class, 'texa_notification', 'texa_incomplete');
            $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
        }

        if (strlen($data[0][0]) >= 400){
            $this->ctrl->setParameterByClass(self::class, 'texa_notification', 'texa_long_sup');
            $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
        }

        $values = [
            ['integer', $this->testObject->test_id],
            ['text', $data[0][0]],
            ['text', $data[0][1]],
            ['integer', $data[1][0]],
            ['integer', $data[1][1][0]],
            ['text', $data[1][1][1][0] ?? ''],
            ['integer', $data[2][0]],
            ['integer', $data[3][0]],
            ['text', $data[3][1]],
            ['integer', $data[4][0]],
            ['text', ''],
        ];

        if ($this->dbConnector->settingsExistByTestID($this->testObject->test_id)) {
            $where = ['test_id' => ['integer', $this->testObject->test_id]];
            $this->dbConnector->updateSetting($values, $where);
        } else {
            $this->dbConnector->insertSetting($values);
        }

        $this->ctrl->setParameterByClass(self::class, 'texa_notification', 'texa_success');
        $this->ctrl->redirectByClass(self::class, self::CMD_SHOW);
    }

    protected function deleteContent()
    {
        // Implementation of deleteContent method
    }

    public function buildGUI()
    {
        $this->buildNotification();
        $this->buildForm();
        $this->tpl->setContent($this->renderer->render($this->form));
        $this->tpl->printToStdout();
    }

    protected function buildNotification(): void
    {
        $queryParams = $this->request->getQueryParams();
        if ($this->protocolHasEntries) {
            $this->tpl->setOnScreenMessage('info', $this->plugin->txt('settings_lock'));
        } elseif (isset($queryParams['texa_notification'])) {
            switch ($queryParams['texa_notification']) {
                case 'texa_success':
                    $this->tpl->setOnScreenMessage('info', $this->plugin->txt('saved_successfully'));
                    break;
                case 'texa_incomplete':
                    $this->tpl->setOnScreenMessage('failure', $this->plugin->txt('settings_empty_sup'));
                    break;
                case 'texa_long_sup':
                    $this->tpl->setOnScreenMessage('failure', $this->plugin->txt('settings_long_sup'));
                    break;
            }
        }
    }
}
