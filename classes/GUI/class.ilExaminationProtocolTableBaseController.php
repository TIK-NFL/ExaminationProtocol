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

use ILIAS\Data\Factory as DataFactory;
use ILIAS\Plugin\ExaminationProtocol\ilExaminationProtocolParticipantStatusEnumeration;
use ILIAS\UI\Component\Input\Container\Filter\Standard as FilterComponent;
use ILIAS\UI\Component\Table\Action\Multi;
use ILIAS\UI\Component\Table\Action\Single;
use ILIAS\UI\URLBuilder;
use ILIAS\UI\URLBuilderToken;
use ilTable2GUI;

/**
 * @author Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 */
abstract class ilExaminationProtocolTableBaseController extends ilExaminationProtocolBaseController
{
    protected const CMD_APPLY_FILTER = 'apply_filter';
    protected const CMD_RESET_FILTER = 'reset_filter';
    protected const CMD_DOWNLOAD_EXPORT = 'download_export';

    protected const PROTOCOL_TAB_ID = 'examination_protocol_protocol';
    protected const SUPERVISOR_TAB_ID = 'examination_protocol_supervisor';
    protected const LOCATION_TAB_ID = 'examination_protocol_location';
    protected const PARTICIPANT_TAB_ID = 'examination_protocol_participant';
    protected const EXPORT_TAB_ID = 'examination_protocol_export';
    protected const PROTOCOL_PARTICIPANT_TAB_ID = 'examination_protocol_participant';

    private const TABLE_ACTION_PARAMETER = 'table_action';

    protected ilTable2GUI $table;
    private URLBuilder $table_url_builder;
    private URLBuilderToken $table_action_token;
    private URLBuilderToken $table_row_id_token;

    public function executeCommand(): void
    {
        parent::executeCommand();
        switch ($this->ctrl->getCmd()) {
            case self::CMD_APPLY_FILTER:
                $this->applyFilter();
                break;
            case self::CMD_RESET_FILTER:
                $this->resetFilter();
                break;
        }
    }

    protected function initTableActionParameters(string $table_id, string $row_id_parameter): void
    {
        $data_factory = new DataFactory();
        $this->table_url_builder = new URLBuilder($data_factory->uri((string) $this->request->getUri()));
        [$this->table_url_builder, $this->table_action_token, $this->table_row_id_token] =
            $this->table_url_builder->acquireParameters(
                ['examination_protocol', $table_id],
                self::TABLE_ACTION_PARAMETER,
                $row_id_parameter
            );
    }

    protected function getSingleTableAction(string $label, string $action): Single
    {
        return $this->uiFactory->table()->action()->single(
            $label,
            $this->table_url_builder->withParameter($this->table_action_token, $action),
            $this->table_row_id_token
        );
    }

    protected function getMultiTableAction(string $label, string $action): Multi
    {
        return $this->uiFactory->table()->action()->multi(
            $label,
            $this->table_url_builder->withParameter($this->table_action_token, $action),
            $this->table_row_id_token
        );
    }

    protected function getTableAction(): ?string
    {
        $query = $this->http->wrapper()->query();
        if (!$query->has($this->table_action_token->getName())) {
            return null;
        }

        return $query->retrieve(
            $this->table_action_token->getName(),
            $this->dic->refinery()->to()->string()
        );
    }

    /** @return array<int, mixed> */
    protected function getTableRowIds(): array
    {
        $ids = $this->http->wrapper()->query()->retrieve(
            $this->table_row_id_token->getName(),
            $this->dic->refinery()->custom()->transformation(static fn(mixed $value): mixed => $value)
        );
        return is_array($ids) ? array_values($ids) : [$ids];
    }

    protected function buildParticipantFilter(string $filter_id): FilterComponent
    {
        $inputs = [
            'name' => $this->fieldFactory->text($this->lng->txt('name')),
            'login' => $this->fieldFactory->text($this->lng->txt('login')),
            'matriculation' => $this->fieldFactory->text($this->lng->txt('matriculation')),
            'location' => $this->fieldFactory->select(
                $this->plugin->txt('location_table_column_location'),
                ['' => $this->plugin->txt('all')] + $this->location_mapping
            ),
            'status' => $this->fieldFactory->select(
                $this->plugin->txt('status'),
                ['' => $this->plugin->txt('all')]
                    + ilExaminationProtocolParticipantStatusEnumeration::getAllOptionsInLanguage()
            ),
        ];

        return $this->uiService->filter()->standard(
            $filter_id,
            $this->ctrl->getLinkTargetByClass(static::class, self::CMD_SHOW),
            $inputs,
            array_fill_keys(array_keys($inputs), true),
            true,
            true
        );
    }

    abstract protected function applyFilter();

    abstract protected function resetFilter();
}
