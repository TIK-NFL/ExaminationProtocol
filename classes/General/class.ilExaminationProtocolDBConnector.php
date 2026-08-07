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

namespace ILIAS\Plugin\ExaminationProtocol;

use ilDBInterface;

/**
 * @author Ulf Bischoff <ulf.bischoff@tik.uni-stuttgart.de>
 */
class ilExaminationProtocolDBConnector
{
    private ilDBInterface $ilDB;

    public function __construct()
    {
        global $ilDB;
        $this->ilDB = $ilDB;
    }

    public function insertSetting(array $values): void
    {

        $primaryKey = ['protocol_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_general')]];
        $keyValue = array_combine(['test_id',
                                   'exam_responsible_persons',
                                   'exam_description',
                                   'examination_mode',
                                   'tools_mode',
                                   'tools_description',
                                   'supervision_mode',
                                   'resources_mode',
                                   'resources_description',
                                   'location_mode',
                                   'resource_storage_id',
        ], $values);
        $this->ilDB->insert('tst_uihk_texa_general', $primaryKey + $keyValue);
    }

    public function createEmptySetting(array $values): void
    {
        $primaryKey = ['protocol_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_general')]];
        $keyValue = array_combine(['test_id'], $values);
        $this->ilDB->insert('tst_uihk_texa_general', $primaryKey + $keyValue);
    }

    public function updateSetting(array $values, array $where): void
    {
        $columns = array_combine(['test_id',
                                  'exam_responsible_persons',
                                  'exam_description',
                                  'examination_mode',
                                  'tools_mode',
                                  'tools_description',
                                  'supervision_mode',
                                  'resources_mode',
                                  'resources_description',
                                  'location_mode',
                                  'resource_storage_id',
        ], $values);
        $this->ilDB->update('tst_uihk_texa_general', $columns, $where);
    }

    public function getSettingsByTestID(int $test_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_general WHERE test_id = %s",
            ['integer'],
            [$test_id]
        );
        return (array) $this->ilDB->fetchObject($query);
    }

    public function getResourceIDbyTestID(int $test_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT resource_storage_id FROM tst_uihk_texa_general WHERE test_id = %s",
            ['integer'],
            [$test_id]
        );
        return (array) $this->ilDB->fetchObject($query);
    }

    public function setResourceIDbyTestID(int $test_id, string $resource_id): void
    {
        $query = $this->ilDB->queryF(
            "UPDATE tst_uihk_texa_general SET resource_storage_id = %s WHERE test_id = %s",
            ['string', 'integer'],
            [$resource_id, $test_id]
        );
        $query->execute();
    }

    public function settingsExistByTestID(int $test_id): bool
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_general WHERE test_id= %s",
            ['integer'],
            [$test_id]
        );
        $obj = $this->ilDB->fetchObject($query);
        if (empty($obj)) {
            return false;
        }
        return true;
    }

    public function getProtocolIDByTestID(int $test_id): ?int
    {
        $query = $this->ilDB->queryF(
            "SELECT protocol_id FROM tst_uihk_texa_general WHERE test_id = %s",
            ['integer'],
            [$test_id]
        );
        $result = (array) $this->ilDB->fetchObject($query);
        if (isset($result['protocol_id'])) {
            return $result['protocol_id'];
        }
        return null;
    }

    public function getTestTitleById(int $test_id): string
    {
        $query = $this->ilDB->queryF(
            "SELECT od.title FROM tst_tests AS tt, object_data AS od WHERE tt.test_id = %s AND tt.obj_fi = od.obj_id",
            ['integer'],
            [$test_id]
        );
        return ((array) $this->ilDB->fetchObject($query))['title'];
    }

    public function getAllSupervisorsByProtocolID(int $protocol_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_supvis WHERE protocol_id = %s",
            ['integer'],
            [$protocol_id]
        );
        return $this->ilDB->fetchAll($query);
    }

    public function getSupervisorBySupervisorID(int $supervisor_id): ?string
    {
        $query = $this->ilDB->queryF(
            "SELECT designation FROM tst_uihk_texa_supvis WHERE supervisor_id = %s",
            ['integer'],
            [$supervisor_id]
        );
        $result = $this->ilDB->fetchAll($query);
        if (isset($result[0]['designation'])) {
            return $result[0]['designation'];
        }
        return null;
    }

    public function insertSupervisor(array $values): void
    {
        $primary_key = ['supervisor_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_supvis')]];
        $key_value = array_combine(['protocol_id', 'designation'], $values);
        $this->ilDB->insert('tst_uihk_texa_supvis', $primary_key + $key_value);
    }

    public function deleteSupervisor(string $supervisor_id): void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_supvis WHERE supervisor_id = %s',
            ['string'],
            [$supervisor_id]
        );
        $query->execute();
    }

    public function getAllLocationsByProtocolID(int $protocol_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_location WHERE protocol_id = %s",
            ['integer'],
            [$protocol_id]
        );
        return $this->ilDB->fetchAll($query);
    }

    public function getLocationDesignationByLocationID(int $location_id): ?string
    {
        $query = $this->ilDB->queryF(
            "SELECT designation FROM tst_uihk_texa_location WHERE location_id = %s",
            ['integer'],
            [$location_id]
        );
        $result = $this->ilDB->fetchAll($query);
        if (isset($result[0]['designation'])) {
            return $result[0]['designation'];
        }
        return null;
    }

    public function getLocationID(string $location_designation, int $protocol_id): ?int
    {
        $query = $this->ilDB->queryF(
            "SELECT location_id FROM tst_uihk_texa_location WHERE protocol_id = %s AND designation = %s" ,
            ['integer', 'string'],
            [$protocol_id, $location_designation]
        );
        $result = $this->ilDB->fetchAll($query);
        if (isset($result[0]['location_id'])) {
            return $result[0]['location_id'];
        }
        return null;
    }

    public function insertLocation(array $values): void
    {
        $primary_key = ['location_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_location')]];
        $key_value = array_combine(['protocol_id', 'designation'], $values);
        $this->ilDB->insert('tst_uihk_texa_location', $primary_key + $key_value);
    }

    public function deleteLocation(string $location_id): void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_location WHERE location_id = %s',
            ['string'],
            [$location_id]
        );
        $query->execute();
    }

    public function getAllParticipantsByProtocolID(int $protocol_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_partic WHERE protocol_id = %s",
            ['integer'],
            [$protocol_id]
        );
        return $this->ilDB->fetchAll($query);
    }

    public function isUserInProtocol(int $protocol_id, int $user_id): bool
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_partic WHERE protocol_id = %s and usr_id = %s",
            ['integer', 'integer'],
            [$protocol_id, $user_id]
        );
        $result = $this->ilDB->fetchAll($query);
        if (!empty($result)){
            return true;
        }
        return false;
    }

    public function insertParticipant(array $values): void
    {
        $primary_key = ['participant_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_partic')]];
        $key_value = array_combine(['protocol_id', 'usr_id', 'participant_status', 'location_id'], $values);
        $this->ilDB->insert('tst_uihk_texa_partic', $primary_key + $key_value);
    }

    public function deleteParticipant(string $participant_id): void
    {
        $query = $this->ilDB->queryf(
            'DELETE FROM tst_uihk_texa_partic WHERE participant_id = %s',
            ['string'],
            [$participant_id]
        );
        $query->execute();
    }

    public function getAllParticipantsByUserIDandFilter(
        int $protocol_id,
        string $login,
        string $name,
        string $mrt,
        ?int $participant_status,
        ?int $location_id
    ) : array {
        $query = $this->ilDB->queryF(
            "
            SELECT CONCAT(u.lastname, ', ', u.firstname) AS name, u.login, u.matriculation, u.email, u.usr_id, l.designation, t.location_id, t.participant_id, t.participant_status
            FROM tst_uihk_texa_partic AS t
            LEFT JOIN usr_data AS u ON t.usr_id = u.usr_id
            LEFT JOIN tst_uihk_texa_location AS  l ON t.location_id = l.location_id AND l.protocol_id = %s
            WHERE t.protocol_id = %s
              AND (COALESCE(%s, '') = '' OR u.login LIKE CONCAT('%%', %s, '%%'))
              AND (COALESCE(%s, '') = '' OR u.matriculation LIKE CONCAT('%%', %s, '%%'))
              AND (COALESCE(%s, '') = '' OR CONCAT(u.lastname, ', ', u.firstname) LIKE CONCAT('%%', %s, '%%'))
              AND (%s IS NULL OR t.participant_status = %s)
              AND (%s IS NULL OR t.location_id = %s)
            ",
            ['int', 'int', 'string', 'string', 'string', 'string', 'string', 'string', 'int', 'int', 'int', 'int'],
            [$protocol_id, $protocol_id, $login, $login, $mrt, $mrt, $name, $name, $participant_status, $participant_status, $location_id, $location_id]
        );

        return $this->ilDB->fetchAll($query);
    }

    /**  array<int, int> $participant_ids */
    public function getParticipantDataByParticipantIds(int $protocol_id, array $participant_ids): array
    {
        $participant_ids = array_values(array_unique(array_map('intval', $participant_ids)));
        if ($participant_ids === []) {
            return [];
        }

        $id_placeholders = implode(', ', array_fill(0, count($participant_ids), '%s'));
        $types = array_merge(['integer', 'integer'], array_fill(0, count($participant_ids), 'integer'));
        $values = array_merge([$protocol_id, $protocol_id], $participant_ids);
        $query = $this->ilDB->queryF(
            "
            SELECT CONCAT(u.lastname, ', ', u.firstname) AS name,
                   u.login, u.matriculation, u.email, u.usr_id,
                   l.designation, t.location_id, t.participant_id, t.participant_status
            FROM tst_uihk_texa_partic AS t
            LEFT JOIN usr_data AS u ON t.usr_id = u.usr_id
            LEFT JOIN tst_uihk_texa_location AS l
                ON t.location_id = l.location_id AND l.protocol_id = %s
            WHERE t.protocol_id = %s
              AND t.participant_id IN ($id_placeholders)
            ",
            $types,
            $values
        );
        return $this->ilDB->fetchAll($query);
    }

    public function getUserIDbyParticipantID(int $participant_id): ?int
    {
        $query = $this->ilDB->queryF(
            "SELECT usr_id FROM tst_uihk_texa_partic WHERE participant_id = %s",
            ['integer'],
            [$participant_id]
        );
        $result = $this->ilDB->fetchAll($query);
        if (isset($result[0]['usr_id'])) {
            return intval($result[0]['usr_id']);
        }
        return null;
    }

    public function getMatriculationByUserID(int $user_id): string
    {
        $query = $this->ilDB->queryF(
            "SELECT matriculation FROM usr_data WHERE usr_id = %s",
            ['integer'],
            [$user_id]
        );
        $result = $this->ilDB->fetchAll($query);
        if (isset($result[0]['matriculation'])) {
            return $result[0]['matriculation'];
        }
        return '---';
    }

    public function updateParticipantStatusLocation(int $participant_status, int $location_id, int $participant_id): void
    {
        $query = $this->ilDB->queryF(
            "UPDATE tst_uihk_texa_partic SET participant_status = %s,  location_id = %s WHERE participant_id = %s",
            ['integer', 'integer', 'integer'],
            [$participant_status, $location_id, $participant_id]
        );
        $query->execute();
    }
    public function updateParticipantStatus(int $participant_status, int $participant_id): void
    {
        $query = $this->ilDB->queryF(
            "UPDATE tst_uihk_texa_partic SET participant_status = %s WHERE participant_id = %s",
            ['integer',  'integer'],
            [$participant_status, $participant_id]
        );
        $query->execute();
    }
    public function updateParticipantLocation(int $location_id, int $participant_id): void
    {
        $query = $this->ilDB->queryF(
            "UPDATE tst_uihk_texa_partic SET location_id = %s WHERE participant_id = %s",
            ['integer', 'integer'],
            [$location_id, $participant_id]
        );
        $query->execute();
    }

    public function getLoginByUserID(int $user_id): string
    {
        $query = $this->ilDB->queryF(
            "SELECT login FROM usr_data WHERE usr_id = %s",
            ['integer'],
            [$user_id]
        );
        $result = $this->ilDB->fetchAll($query);
        if (isset($result[0]['login'])) {
            return $result[0]['login'];
        }
        return '';
    }

    public function getUsernameByUserID(int $user_id): ?array
    {
        $query = $this->ilDB->queryF(
            "SELECT firstname, lastname, login FROM usr_data WHERE usr_id = %s",
            ['integer'],
            [$user_id]
        );
        $result = $this->ilDB->fetchAll($query);
        if (isset($result[0])) {
            return $result[0];
        }
        return null;
    }

    public function insertProtocolEntry(array $values): int
    {
        $primary_key = ['entry_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_protocol')]];
        $key_value = array_combine(['protocol_id',
                                    'supervisor_id',
                                    'location_id',
                                    'start_time',
                                    'end_time',
                                    'created_time',
                                    'event_category',
                                    'description',
                                    'modified_time',
                                    'modified_by',
                                    'created_by',
        ], $values);
        $this->ilDB->insert('tst_uihk_texa_protocol', $primary_key + $key_value);
        return $primary_key['entry_id'][1];
    }

    public function getAllProtocolEntries(int $entry_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_protocol WHERE entry_id = %s",
            ['integer'],
            [$entry_id]
        );
        return $this->ilDB->fetchAll($query)[0];
    }

    public function getAllProtocolEntriesByProtocolID(int $protocol_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_protocol WHERE protocol_id = %s",
            ['integer'],
            [$protocol_id]
        );
        return $this->ilDB->fetchAll($query);
    }

    public function updateProtocolEntryModified(string $time, int $entry_id, int $user_id): void
    {
        $where = [
            'entry_id' => ['integer', $entry_id],
        ];
        $columns = array_combine(['modified_time', 'modified_by'], [['date', $time], ['int', $user_id]]);
        $this->ilDB->update('tst_uihk_texa_protocol', $columns, $where);
    }

    public function updateProtocolEntry(array $values, int $entry_id): void
    {
        $where = [
            'entry_id' => ['integer', $entry_id],
        ];
        $columns = array_combine(['protocol_id',
                                  'supervisor_id',
                                  'location_id',
                                  'start_time',
                                  'end_time',
                                  'created_time',
                                  'event_category',
                                  'description',
                                  'modified_time',
                                  'modified_by',
                                  'created_by',
        ], $values);
        $this->ilDB->update('tst_uihk_texa_protocol', $columns, $where);
    }

    public function updateProtocolEntryEnd(int $entry_id, string $time): void
    {
        $where = [
            'entry_id' => ['integer', $entry_id],
        ];
        $columns = array_combine(['end_time'], [['date',$time]]);
        $this->ilDB->update('tst_uihk_texa_protocol', $columns, $where);
    }

    public function deleteProtocolEntry(int $entry_id): void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_protocol WHERE entry_id = %s',
            ['integer'],
            [$entry_id]
        );
        $query->execute();
    }

    public function deleteAllProtocolEntries(int $protocol_id): void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_protocol WHERE protocol_id = %s',
            ['integer'],
            [$protocol_id]
        );
        $query->execute();
    }

    public function insertProtocolParticipant(array $values): void
    {
        $primary_key = ['propar_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_propar')]];
        $key_value = array_combine(['protocol_id', 'entry_id', 'participant_id'], $values);
        $this->ilDB->insert('tst_uihk_texa_propar', $primary_key + $key_value);
    }

    public function deleteProtocolParticipant(int $propar_id): void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_propar WHERE propar_id = %s',
            ['integer'],
            [$propar_id]
        );
        $query->execute();
    }

    public function deleteAllProtocolParticipantByEntryId(int $entry_id): void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_propar WHERE entry_id = %s',
            ['integer'],
            [$entry_id]
        );
        $query->execute();
    }

    public function deleteAllProtocolParticipantByProtocolId(int $protocol_id): void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_propar WHERE protocol_id = %s',
            ['integer'],
            [$protocol_id]
        );
        $query->execute();
    }

    public function getAllProtocolParticipants(int $entry_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_propar WHERE entry_id = %s",
            ['integer'],
            [$entry_id]
        );
        return $this->ilDB->fetchAll($query);
    }

    public function getAllProtocolParticipantIDs(int $entry_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT participant_id FROM tst_uihk_texa_propar WHERE entry_id = %s",
            ['integer'],
            [$entry_id]
        );
        return array_reduce($this->ilDB->fetchAll($query), function ($carry, $item) {
            $carry[] = $item['participant_id'];
            return $carry;
        }, []);
    }

    public function getAllProtocolParticipantsByProtocolID(int $protocol_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_propar WHERE protocol_id = %s",
            ['integer'],
            [$protocol_id]
        );
        return $this->ilDB->fetchAll($query);
    }
}
