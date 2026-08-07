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
use ILIAS\Data\Range;
use ILIAS\UI\Component\Table\DataRetrieval;
use ILIAS\UI\Component\Table\DataRowBuilder;

/**
 * Data source for the examination protocol participants table.
 */
class ilExaminationProtocolParticipantsTableData implements DataRetrieval
{
    /** @param array<int, array<string, mixed>> $records */
    public function __construct(private readonly array $records)
    {
    }

    public function getRows(
        DataRowBuilder $row_builder,
        array $visible_column_ids,
        Range $range,
        Order $order,
        mixed $additional_viewcontrol_data,
        mixed $filter_data,
        mixed $additional_parameters
    ): Generator {
        $records = $this->getFilteredRecords((array) $filter_data);
        [$order_field, $order_direction] = $order->join(
            [],
            static fn(array $carry, string $field, string $direction): array => [$field, $direction]
        );
        usort(
            $records,
            static fn(array $left, array $right): int => $left[$order_field] <=> $right[$order_field]
        );
        if ($order_direction === Order::DESC) {
            $records = array_reverse($records);
        }

        foreach (array_slice($records, $range->getStart(), $range->getLength()) as $record) {
            yield $row_builder->buildDataRow((string) $record['participant_id'], $record);
        }
    }

    public function getTotalRowCount(
        mixed $additional_viewcontrol_data,
        mixed $filter_data,
        mixed $additional_parameters
    ): ?int {
        return count($this->getFilteredRecords((array) $filter_data));
    }

    /**
     * @param array<string, mixed> $filter_data
     * @return array<int, array<string, mixed>>
     */
    private function getFilteredRecords(array $filter_data): array
    {
        return array_values(array_filter(
            $this->records,
            static function (array $record) use ($filter_data): bool {
                foreach (['name', 'login', 'matriculation'] as $field) {
                    $needle = trim((string) ($filter_data[$field] ?? ''));
                    if ($needle !== '' && stripos((string) ($record[$field] ?? ''), $needle) === false) {
                        return false;
                    }
                }

                $location = $filter_data['location'] ?? '';
                if ($location !== '' && (int) $record['location_id'] !== (int) $location) {
                    return false;
                }
                $status = $filter_data['status'] ?? '';
                if ($status !== '' && (int) $record['participant_status'] !== (int) $status) {
                    return false;
                }
                return true;
            }
        ));
    }
}
