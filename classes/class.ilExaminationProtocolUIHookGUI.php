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
 * If this is not the case or you just want to try IL IAS, you'll find
 * us at:
 * https://www.ilias.de
 * https://github.com/ILIAS-eLearning
 *
 ********************************************************************
 */

use ILIAS\DI\Container;
use ILIAS\Plugin\ExaminationProtocol\ilExaminationProtocolSettings;

/**
 * User interface hook class
 *
 * @author  Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 * @ingroup ServicesUIComponent
 */
class ilExaminationProtocolUIHookGUI extends ilUIHookPluginGUI
{
    /** @var string[] */
    private const SUBTABS = [
        'ilexaminationprotocoleventgui',
        'ilexaminationprotocolgeneralsettingsgui',
        'ilexaminationprotocolsupervisorgui',
        'ilexaminationprotocollocationgui',
        'ilexaminationprotocolparticipantsgui',
        'ilexaminationprotocolexportgui',
        'ilexaminationprotocoleventinputgui',
        'ilexaminationprotocoleventparticipantsgui',
    ];

    /** @var string[] */
    private const INPUTTABS = [
        'ilexaminationprotocoleventinputgui',
        'ilexaminationprotocoleventparticipantsgui',
    ];

    /** @var string[] */
    private const VISIBLE_BASE_CLASSES = [
        'ilobjtestgui',
        'ilrepositorygui',
        'ilrepositorysearchgui',
        '',
    ];

    /** @var string[] */
    private const VISIBLE_CMD_CLASSES = [
        'ilobjtestgui',
        'iltestparticipantsgui',
        'ilobjtestsettingsgeneralgui',
        'ilparticipantstestresultsgui',
        'ilmarkschemagui',
        'ilobjtestsettingsscoringresultsgui',
        'iltestscoringbyquestionsgui',
        'iltestscoringgui',
        'iltestresultstoolbargui',
        'iltestcorrectionsgui',
        'iltestevaluationgui',
        'iltestparticipantstablegui',
        'ilmdeditorgui',
        'iltestexportgui',
        'ilpermissiongui',
        'ilobjectpermissionstatusgui',
        'ilinfoscreengui',
        'ilpropertyformgui',
        'iltestscreengui',
        'ilobjtestsettingsmaingui',
        'iltestpagegui',
        'ILIAS\Test\Presentation\TestScreenGUI',
        'ilrepositorygui'

    ];

    /** @var string[] */
    private const INVISIBLE_CMDS = [
        'showquestion',
        'showsolution',
        'showanswerstatistic',
        'assessment',
        'outuserpassdetails',
        'outcorrectsolution',
        'outparticipantsresultsoverview',
        'post',
        'createquestion'
    ];

    private Container $dic;
    protected ilCtrl $ctrl;
    protected ?ilTabsGUI $ilTabs;

    public function __construct()
    {
        global $DIC, $ilTabs;
        $this->dic = $DIC;
        $this->ctrl = $DIC['ilCtrl'];
        $this->ilTabs = $ilTabs;
    }

    public function modifyGUI(string $a_comp, string $a_part, $a_par = []): void
    {
        if (!$this->plugin_object->hasAccess()) {
            return;
        }

        if ($a_part === 'tabs') {
            $this->modifyTabs();
            $this->activateTabs();
        }

        if ($a_part === 'sub_tabs') {
            $this->modifySubTabs();
            $this->activateSubTabs();
        }
    }

    private function modifyTabs(): void
    {
        $baseClass = strtolower($_REQUEST['baseClass'] ?? '');
        $cmdClass = strtolower($this->ctrl->getCmdClass());
        $cmd = strtolower($this->ctrl->getCmd());

        if ($this->shouldModifyTabs($baseClass, $cmdClass, $cmd)) {
            $pluginSettings = $this->dic['plugin.examinationprotocol.settings'];
            if ($pluginSettings->getOperationMode() !== ilExaminationProtocolSettings::OPERATION_MODES['2']) {
                return;
            }

            $this->ctrl->saveParameterByClass(ilUIPluginRouterGUI::class, 'ref_id');
            $this->addExaminationProtocolTab();
            $this->rearrangeTabs();
        }
    }

    private function modifySubTabs(): void
    {
        $cmdClass = strtolower($this->ctrl->getCmdClass());

        if (in_array($cmdClass, self::SUBTABS, true)) {
            $this->addSubTabs();
            $_SESSION['examination_protocol']['tab_sub_target'] = $this->ilTabs->sub_target;
        }
    }

    private function activateTabs(): void
    {
        if ($this->shouldActivateTab()) {
            $this->activateExaminationProtocolTab();
        }
    }

    private function activateSubTabs(): void
    {
        $cmdClass = strtolower($this->ctrl->getCmdClass());

        if ($this->shouldActivateSubTab($cmdClass)) {
            $this->activateExaminationProtocolSubTab($cmdClass);
        }
    }

    private function shouldModifyTabs(string $baseClass, string $cmdClass, string $cmd): bool
    {
        return $this->ctrl->getContextObjType() === 'tst'
            && in_array($baseClass, self::VISIBLE_BASE_CLASSES, true)
            && in_array($cmdClass, self::VISIBLE_CMD_CLASSES, true)
            && !in_array($cmd, self::INVISIBLE_CMDS, true);
    }

    private function shouldActivateTab(): bool
    {
        $callHistory = $this->ctrl->getCallHistory();
        $cmdClass = $this->ctrl->getCmdClass();
        $lastCall = end($callHistory);
        $secondLastCall = prev($callHistory);

        return $cmdClass === 'ilRepositorySearchGUI'
            && isset($_SESSION['examination_protocol']['tab_target'])
            && isset($lastCall, $secondLastCall)
            && $lastCall['cmdClass'] === 'ilRepositorySearchGUI'
            && $secondLastCall['cmdClass'] === 'ilExaminationProtocolParticipantsGUI'
            && !in_array(strtolower($_REQUEST['cmdClass']), self::INVISIBLE_CMDS, true);
    }

    private function shouldActivateSubTab(string $cmdClass): bool
    {
        $callHistory = $this->ctrl->getCallHistory();
        $lastCall = end($callHistory);

        return (in_array($cmdClass, self::SUBTABS, true)
                || (isset($lastCall) && $lastCall['cmdClass'] === 'ilExaminationProtocolParticipantsGUI'))
            && !in_array(strtolower($_REQUEST['cmdClass']), self::INVISIBLE_CMDS, true);
    }

    private function addExaminationProtocolTab(): void
    {
        $this->ilTabs->addTab(
            'examination_protocol',
            $this->plugin_object->txt('protocol_tab_name'),
            $this->ctrl->getLinkTargetByClass([ilUIPluginRouterGUI::class, self::SUBTABS[0]], 'show')
        );
    }

    private function rearrangeTabs(): void
    {
        $examinationEntry = [end($this->ilTabs->target)];
        array_pop($this->ilTabs->target);
        array_splice($this->ilTabs->target, 3, 0, $examinationEntry);
        $_SESSION['examination_protocol']['tab_target'] = $this->ilTabs->target;
    }

    private function activateExaminationProtocolTab(): void
    {
        $this->ilTabs->target = $_SESSION['examination_protocol']['tab_target'];
        $this->ilTabs->activateTab('examination_protocol');
    }

    private function addSubTabs(): void
    {
        $subTabDetails = [
            ['examination_protocol_protocol', 'sub_tab_protocol', self::SUBTABS[0]],
            ['examination_protocol_setting', 'sub_tab_settings', self::SUBTABS[1]],
            ['examination_protocol_supervisor', 'sub_tab_supervisors', self::SUBTABS[2]],
            ['examination_protocol_location', 'sub_tab_locations', self::SUBTABS[3]],
            ['examination_protocol_participant', 'sub_tab_participants', self::SUBTABS[4]],
            ['examination_protocol_export', 'sub_tab_export', self::SUBTABS[5]],
        ];

        foreach ($subTabDetails as [$id, $txt, $subTab]) {
            $this->ilTabs->addSubTab(
                $id,
                $this->plugin_object->txt($txt),
                $this->ctrl->getLinkTargetByClass([ilUIPluginRouterGUI::class, $subTab], 'show')
            );
        }
    }

    private function activateExaminationProtocolSubTab(string $cmdClass): void
    {
        if (isset($_SESSION['examination_protocol']['tab_target'])) {
            $this->ilTabs->target = $_SESSION['examination_protocol']['tab_target'];
        }

        if (isset($_SESSION['examination_protocol']['tab_sub_target'])
            && !in_array($cmdClass, self::INPUTTABS, true)) {
            $this->ilTabs->sub_target = $_SESSION['examination_protocol']['tab_sub_target'];
        } elseif (in_array($cmdClass, self::INPUTTABS, true)) {
            $this->ilTabs->sub_target = [];
        }

        $this->ilTabs->activateTab('examination_protocol');

        $subTabMap = [
            'ilexaminationprotocoleventgui' => 'examination_protocol_protocol',
            'ilexaminationprotocolgeneralsettingsgui' => 'examination_protocol_setting',
            'ilexaminationprotocollocationgui' => 'examination_protocol_location',
            'ilexaminationprotocolparticipantsgui' => 'examination_protocol_participant',
            'ilexaminationprotocolsupervisorgui' => 'examination_protocol_supervisor',
            'ilexaminationprotocolexportgui' => 'examination_protocol_export',
        ];

        if (isset($subTabMap[$cmdClass])) {
            $this->ilTabs->activateSubTab($subTabMap[$cmdClass]);
        }
    }
}
