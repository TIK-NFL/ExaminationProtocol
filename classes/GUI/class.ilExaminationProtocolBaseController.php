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

namespace ILIAS\Plugin\ExaminationProtocol\GUI;

use DateTime;
use DateTimeZone;
use ilCtrl;
use ilCtrlException;
use ilExaminationProtocolPlugin;
use ilGlobalTemplateInterface;
use ILIAS\DI\Container;
use ILIAS\Plugin\ExaminationProtocol\ilExaminationProtocolDBConnector;
use ILIAS\ResourceStorage\Services;
use ILIAS\UI\Component\Input\Field\Factory;
use ILIAS\UI\Renderer;
use ilLanguage;
use ilLocatorGUI;
use ilObject2GUI;
use ilObjectException;
use ilObjectFactory;
use ilObjectListGUIFactory;
use ilObjTest;
use ilTabsGUI;
use ilToolbarGUI;
use ilUIPluginRouterGUI;
use ilUIService;
use Psr\Http\Message\ServerRequestInterface;

/**
 * @author Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 */
abstract class ilExaminationProtocolBaseController extends ilObject2GUI
{
    protected const CMD_SHOW = 'show';
    protected const CMD_SAVE = 'save';
    protected const CMD_DELETE = 'delete';
    protected const CMD_EDIT = 'edit';
    protected const CMD_CREATE_EXPORT = 'create_export';
    protected const CMD_CONFIRMATION = 'confirmation';
    protected const CMD_ADD_PARTICIPANTS = 'add_participants';
    protected const CMD_END = 'end';

    protected const PROTOCOL_INPUT_TAB_ID = 'examination_protocol_input';
    protected const GENERAL_SETTINGS_TAB_ID = 'examination_protocol_setting';

    private ilLocatorGUI $ilLocator;
    /**
     * @var mixed
     */
    protected $ilUser;
    protected Container $dic;
    protected ilLanguage $lng;
    protected ilCtrl $ctrl;
    protected \ILIAS\HTTP\GlobalHttpState $http;
    protected ServerRequestInterface $request;
    protected ilGlobalTemplateInterface $tpl;
    protected ilTabsGUI $tabs;
    protected ilToolbarGUI $toolbar;
    protected \ILIAS\UI\Factory $uiFactory;
    protected Factory $fieldFactory;
    protected Renderer $renderer;
    protected ilUIService $uiService;
    protected ?ilObjTest $testObject = null;
    protected Services $irss;

    protected ilExaminationProtocolPlugin $plugin;
    protected ilExaminationProtocolDBConnector $dbConnector;
    protected ?int $protocolID;
    protected bool $protocolHasEntries;
    protected array $protocolSettings;
    protected array $locations;
    protected array $location_mapping;

    public function __construct()
    {
        global $DIC;
        $this->dic = $DIC;
        $this->ctrl = $DIC['ilCtrl'];
        $this->ilUser = $DIC['ilUser'];

        $this->plugin = ilExaminationProtocolPlugin::getInstance();
        if (!$this->plugin->hasAccess()) {
            $path = $this->ctrl->getCurrentClassPath();
            $this->ctrl->redirectByClass($path[count($path) - 2]);
        }
        $this->ilLocator = $DIC['ilLocator'];
        // TODO DEPRECATION
        $this->request = $DIC->http()->request();
        $this->http = $DIC->http();
        $this->irss = $DIC->resourceStorage();
        $this->tpl = $DIC['tpl'];
        $this->lng = $DIC['lng'];
        $this->uiFactory = $DIC->ui()->factory();
        $this->fieldFactory = $this->uiFactory->input()->field();
        $this->renderer = $DIC->ui()->renderer();
        $this->uiService = $DIC->uiService();
        $this->tabs = $DIC->tabs();
        $this->toolbar = $DIC['ilToolbar'];

        $this->setDefaultsFromDatabase();
        $this->setTemplateDefaults();

    }

    private function setDefaultsFromDatabase(): void
    {
        // TODO catch exceptions
        $this->dbConnector = new ilExaminationProtocolDBConnector();
        $this->testObject = ilObjectFactory::getInstanceByRefId((int) $_GET['ref_id']);
        $this->protocolID = intval($this->dbConnector->getProtocolIDByTestID($this->testObject->test_id));

        if ($this->protocolID == 0) {
            $this->dbConnector->createEmptySetting([['integer', $this->testObject->test_id]]);
            $this->protocolID = intval($this->dbConnector->getProtocolIDByTestID($this->testObject->test_id));

        }

        $this->protocolSettings = $this->dbConnector->getSettingsByTestID($this->testObject->test_id);
        $this->protocolHasEntries = !empty($this->dbConnector->getAllProtocolEntriesByProtocolID($this->protocolID));
        $locations = $this->dbConnector->getAllLocationsByProtocolID($this->protocolID);
        $this->locations[0] = ['location_id' => 0, 'designation' => $this->plugin->txt('participant_no_location')];
        $this->locations = array_merge($this->locations, $locations);
        $this->location_mapping = $this->buildLocationMapping($this->locations);
    }


    private function setTemplateDefaults(): void
    {
        // TODO catch Exceptions
        $this->tpl->loadStandardTemplate();
        $this->tpl->setLocator();
        $this->tpl->setTitleIcon('./assets/images/standard/icon_tst.svg');
        $this->tpl->setTitle($this->testObject->getTitle());

        $lgui = ilObjectListGUIFactory::_getListGUIByType($this->testObject->getType());
        $lgui->initItem($this->testObject->getRefId(), $this->testObject->getId(), $this->testObject->getType());
        $this->tpl->setAlertProperties($lgui->getAlertProperties());

        $this->tpl->setDescription($this->testObject->getDescription());
        $this->ilLocator->addRepositoryItems($this->testObject->getRefId());
        $this->ilLocator->addItem($this->testObject->getTitle(), $this->ctrl->getLinkTargetByClass('ilobjtestgui'));
        $this->ctrl->saveParameterByClass(ilUIPluginRouterGUI::class, 'ref_id');
    }

    public function getType(): string
    {
        return 'texa';
    }

    public function getProtocolId(): ?string
    {
        return $this->protocolID;
    }

    public function executeCommand(): void
    {
        switch ($this->ctrl->getCmd()) {
            case self::CMD_DELETE:
                $this->deleteContent();
                break;
            case self::CMD_SAVE:
                $this->saveContent();
                break;
            case 'None':
            case 'cancel':
            case self::CMD_SHOW:
                $this->buildGUI();
                break;
        }
    }

    abstract protected function deleteContent();

    abstract protected function saveContent();

    abstract protected function buildGUI();

    public function getDBTimestamp(string $date): string
    {
        global $DIC;
        $dt = new DateTime($date, new DateTimeZone($DIC['ilUser']->getTimeZone()));
        $dt->setTimezone(new DateTimeZone('UTC'));
        return $dt->format('Y-m-d H:i:s');
    }

    protected function getEntryId(): ?int {
        if (isset($this->request->getQueryParams()['entry_id'])){
            return (int)$this->request->getQueryParams()['entry_id'];
        }
        return null;
    }

    private function buildLocationMapping(array $locations): array
    {
        $locationMap = [];
        foreach ($locations as $location) {
            $locationMap[$location['location_id']] = $location['designation'];
        }
        return $locationMap;
    }

}
