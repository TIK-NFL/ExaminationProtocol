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
use function PHPUnit\Framework\isEmpty;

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

    public function insertSetting(array $values) : void
    {
        $primaryKey = ['protocol_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_general')]];
        $keyValue = array_combine(['test_id', 'exam_responsable_persons', 'exam_description', 'examination_mode',
                                   'tools_mode', 'tools_description', 'supervision_mode', 'resources_mode',
                                   'resources_description', 'location_mode', 'resource_storage_id'], $values);
        $this->ilDB->insert('tst_uihk_texa_general', $primaryKey + $keyValue);
    }

    public function createEmptySetting(array $values) : void
    {
        $primaryKey = ['protocol_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_general')]];
        $keyValue = array_combine(['test_id'], $values);
        $this->ilDB->insert('tst_uihk_texa_general', $primaryKey + $keyValue);
    }

    public function updateSetting(array $values, array $where) : void
    {
        $columns = array_combine(['test_id', 'exam_responsable_persons', 'exam_description', 'examination_mode',
                                  'tools_mode', 'tools_description', 'supervision_mode', 'resources_mode',
                                  'resources_description', 'location_mode', 'resource_storage_id'], $values);
        $this->ilDB->update('tst_uihk_texa_general', $columns, $where);
    }

    public function getSettingByTestID(int $test_id) : array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_general WHERE test_id = %s",
            array('integer'),
            array($test_id)
        );
        return (array) $this->ilDB->fetchObject($query);
    }

    public function getResourceIDbyTestID(int $test_id) : array
    {
        $query = $this->ilDB->queryF(
            "SELECT resource_storage_id FROM tst_uihk_texa_general WHERE test_id = %s",
            array('integer'),
            array($test_id)
        );
        return (array) $this->ilDB->fetchObject($query);
    }

    public function setResourceIDbyTestID(int $test_id, string $resource_id) : void
    {
        $query = $this->ilDB->queryF(
            "UPDATE tst_uihk_texa_general SET resource_storage_id = %s WHERE test_id = %s",
            array('string', 'integer'),
            array($resource_id, $test_id)
        );
        $query->execute();
    }

    public function settingsExistByTestID(int $test_id) : bool
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_general WHERE test_id= %s",
            array('integer'),
            array($test_id)
        );
        $obj = $this->ilDB->fetchObject($query);
        if (empty($obj)) {
            return false;
        }
        return true;
    }

    public function getProtocolIDByTestID(int $test_id) : ?string
    {
        $query = $this->ilDB->queryF(
            "SELECT protocol_id FROM tst_uihk_texa_general WHERE test_id = %s",
            array('integer'),
            array($test_id)
        );
        $result = (array) $this->ilDB->fetchObject($query);
        if (isset($result['protocol_id'])) {
            return $result['protocol_id'];
        }
        return null;
    }

    public function getTestTitleById(int $test_id) : array
    {
        $query = $this->ilDB->queryF(
            "SELECT od.title FROM tst_tests AS tt, object_data AS od WHERE tt.test_id = %s AND tt.obj_fi = od.obj_id",
            array('integer'),
            array($test_id)
        );
        return (array) $this->ilDB->fetchObject($query);
    }

    public function getAllSupervisorsByProtocolID(int $protocol_id) : array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_supvis WHERE protocol_id = %s",
            array('integer'),
            array($protocol_id)
        );
        return $this->ilDB->fetchAll($query);
    }

    public function getSupervisorBySupervisorID(int $supervisor_id) : array
    {
        $query = $this->ilDB->queryF(
            "SELECT designation FROM tst_uihk_texa_supvis WHERE supervisor_id = %s",
            array('integer'),
            array($supervisor_id)
        );
        return $this->ilDB->fetchAll($query);
    }

    public function insertSupervisor(array $values) : void
    {
        $primary_key = ['supervisor_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_supvis')]];
        $key_value = array_combine(['protocol_id', 'designation'], $values);
        $this->ilDB->insert('tst_uihk_texa_supvis', $primary_key + $key_value);
    }


    public function deleteSupervisor(string $supervisor_id) : void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_supvis WHERE supervisor_id = %s',
            array('string'),
            array($supervisor_id)
        );
        $query->execute();
    }
    public function getAllLocationsByProtocolID(int $protocol_id) : array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_location WHERE protocol_id = %s",
            array('integer'),
            array($protocol_id)
        );
        return $this->ilDB->fetchAll($query);
    }

    public function getLocationsByLocationID(int $location_id) : array
    {
        $query = $this->ilDB->queryF(
            "SELECT designation FROM tst_uihk_texa_location WHERE location_id = %s",
            array('integer'),
            array($location_id)
        );
        return (array) $this->ilDB->fetchAll($query);
    }

    public function insertLocation(array $values) : void
    {
        $primary_key = ['location_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_location')]];
        $key_value = array_combine(['protocol_id', 'designation'], $values);
        $this->ilDB->insert('tst_uihk_texa_location', $primary_key + $key_value);
    }

    public function deleteLocation(string $location_id) : void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_location WHERE location_id = %s',
            array('string'),
            array($location_id)
        );
        $query->execute();
    }

    public function getAllParticipantsByProtocolID(int $protocol_id) : array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_partic WHERE protocol_id = %s",
            array('integer'),
            array($protocol_id)
        );
        return (array) $this->ilDB->fetchAll($query);
    }

    public function insertParticipant(array $values) : void
    {
        $primary_key = ['participant_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_partic')]];
        $key_value = array_combine(['protocol_id', 'usr_id', 'examinee_status'], $values);
        $this->ilDB->insert('tst_uihk_texa_partic', $primary_key + $key_value);
    }

    public function deleteParticipant(string $participant_id) : void
    {
        $query = $this->ilDB->queryf(
            'DELETE FROM tst_uihk_texa_partic WHERE participant_id = %s',
            array('string'),
            array($participant_id)
        );
        $query->execute();
    }

    public function getAllParticipantsByUserIDandFilter(?string $participant_ids, int $protocol_id, string $login, string $name, string $mrt, ?int $examinee_status) : array
    {
        $query = $this->ilDB->queryF(
            "
            SELECT CONCAT(u.lastname, ', ', u.firstname) AS name, u.login, u.matriculation, u.email, u.usr_id
            FROM tst_uihk_texa_partic AS t
            LEFT JOIN usr_data AS u ON t.usr_id = u.usr_id
            WHERE t.usr_id IN ( " . $participant_ids . " )
              AND  protocol_id = %s
              AND (COALESCE(%s, '') = '' OR u.login LIKE CONCAT('%%', %s, '%%'))
              AND (COALESCE(%s, '') = '' OR u.matriculation LIKE CONCAT('%%', %s, '%%'))
              AND (COALESCE(%s, '') = '' OR CONCAT(u.lastname, ', ', u.firstname) LIKE CONCAT('%%', %s, '%%'))
              AND (%s IS NULL OR t.examinee_status = %s)
            ",
            array('int', 'string', 'string', 'string', 'string', 'string', 'string', 'int', 'int'),
            array($protocol_id, $login, $login, $mrt, $mrt, $name, $name, $examinee_status, $examinee_status)
        );

        return $this->ilDB->fetchAll($query);
    }

    public function getUserIDbyParticipantID(int $participant_id) : array
    {
        $query = $this->ilDB->queryF(
            "SELECT usr_id FROM tst_uihk_texa_partic WHERE participant_id = %s",
            array('integer'),
            array($participant_id)
        );
        return $this->ilDB->fetchAll($query);
    }

    public function getMatriculationByUserID(int $user_id) : array
    {
        $query = $this->ilDB->queryF(
            "SELECT matriculation FROM usr_data WHERE usr_id = %s",
            array('integer'),
            array($user_id)
        );
        return $this->ilDB->fetchAll($query);
    }

    public function updateExamineeStatus($examinee_state,  $participant_id): void
    {
        $query = $this->ilDB->queryF(
            "UPDATE tst_uihk_texa_partic SET examinee_status = %s WHERE participant_id = %s",
            array('integer', 'integer'),
            array($examinee_state, $participant_id)
        );
        $query->execute();
    }

    public function getLoginByUserID(int $user_id) : array
    {
        $query = $this->ilDB->queryF(
            "SELECT login FROM usr_data WHERE usr_id = %s",
            array('integer'),
            array($user_id)
        );
        return $this->ilDB->fetchAll($query);
    }

    public function getUsernameByUserID(int $user_id) : array
    {
        $query = $this->ilDB->queryF(
            "SELECT firstname, lastname, login FROM usr_data WHERE usr_id = %s",
            array('integer'),
            array($user_id)
        );
        return $this->ilDB->fetchAll($query);
    }

    public function insertProtocolEntry(array $values) : int
    {
        $primary_key = ['entry_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_protocol')]];
        $key_value = array_combine(['protocol_id', 'supervisor_id', 'location_id', 'start_time', 'end_time',
                                    'created_time', 'event_category', 'description', 'modified_time', 'modified_by',
                                    'created_by'], $values);
        $this->ilDB->insert('tst_uihk_texa_protocol', $primary_key + $key_value);
        return $primary_key['entry_id'][1];
    }

    public function getAllProtocolEntries(int $entry_id) : array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_protocol WHERE entry_id = %s",
            array('integer'),
            array($entry_id)
        );
        return $this->ilDB->fetchAll($query);
    }

    public function getAllProtocolEntriesByProtocolID(int $protocol_id) : array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_protocol WHERE protocol_id = %s",
            array('integer'),
            array($protocol_id)
        );
        return (array) $this->ilDB->fetchAll($query);
    }

    public function updateProtocolEntry(array $values, string $entry_id) : void
    {
        $where = [
            'entry_id' => ['integer', $entry_id]
        ];
        $columns = array_combine(['protocol_id', 'supervisor_id', 'location_id', 'start_time', 'end_time',
                                  'created_time', 'event_category', 'description', 'modified_time', 'modified_by',
                                  'created_by'], $values);
        $this->ilDB->update('tst_uihk_texa_protocol', $columns, $where);
    }

    public function deleteProtocolEntry(string $entry_id) : void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_protocol WHERE entry_id = %s',
            array('string'),
            array($entry_id)
        );
        $query->execute();
    }

    public function deleteAllProtocolEntries(string $protocol_id) : void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_protocol WHERE protocol_id = %s',
            array('int'),
            array($protocol_id)
        );
        $query->execute();
    }

    public function insertProtocolParticipant(array $values) : void
    {
        $primary_key = ['propar_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_propar')]];
        $key_value = array_combine(['protocol_id', 'entry_id', 'participant_id'], $values);
        $this->ilDB->insert('tst_uihk_texa_propar', $primary_key + $key_value);
    }

    public function deleteProtocolParticipant(string $propar_id) : void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_propar WHERE propar_id = %s',
            array('string'),
            array($propar_id)
        );
        $query->execute();
    }

    public function deleteAllProtocolParticipantByEntryId(string $entry_id) : void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_propar WHERE entry_id = %s',
            array('string'),
            array($entry_id)
        );
        $query->execute();
    }

    public function deleteAllProtocolParticipantByProtocolId(string $protocol_id) : void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_propar WHERE protocol_id = %s',
            array('string'),
            array($protocol_id)
        );
        $query->execute();
    }

    public function getAllProtocolParticipants(int $entry_id) : array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_propar WHERE entry_id = %s",
            array('integer'),
            array($entry_id)
        );
        return $this->ilDB->fetchAll($query);
    }

    public function getAllProtocolParticipantIDs(int $entry_id) : array
    {
        $query = $this->ilDB->queryF(
            "SELECT participant_id FROM tst_uihk_texa_propar WHERE entry_id = %s",
            array('integer'),
            array($entry_id)
        );
        return array_reduce((array) $this->ilDB->fetchAll($query), function ($carry, $item) {
            $carry[] = $item['participant_id'];
            return $carry;
        }, []);
    }

    public function getAllProtocolParticipantsByProtocolID(int $protocol_id) : array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_propar WHERE protocol_id = %s",
            array('integer'),
            array($protocol_id)
        );
        return $this->ilDB->fetchAll($query);
    }
}
