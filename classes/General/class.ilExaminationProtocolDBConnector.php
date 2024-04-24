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
    /** @var ilDBInterface */
    private $ilDB;

    public function __construct()
    {
        global $ilDB;
        $this->ilDB = $ilDB;
    }

    // Examination Protocol settings
    /**
     * Inserts a new row into the settings table using the provided key-value pairs.
     * @param array $values An array of values to be inserted into the settings table.
     * @return void
     */
    public function insertSetting(array $values): void
    {
        $primaryKey = ['protocol_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_general')]];
        $keyValue = array_combine(['test_id', 'exam_responsable_persons', 'exam_description', 'examination_mode',
                                   'tools_mode', 'tools_description', 'supervision_mode', 'resources_mode',
                                   'resources_description', 'location_mode', 'resource_storage_id'], $values);
        $this->ilDB->insert('tst_uihk_texa_general', $primaryKey + $keyValue);
    }

    /**
     * @param array $values
     * @return void
     */
    public function createEmptySetting(array $values): void
    {
        $primaryKey = ['protocol_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_general')]];
        $keyValue = array_combine(['test_id'], $values);
        $this->ilDB->insert('tst_uihk_texa_general', $primaryKey + $keyValue);
    }

    /**
     * Update specified columns in the settings table using the provided key-value pairs and a WHERE clause.
     * @param array $values An array of the new values.
     * @param array $where An associative array of column names and their values to use as a WHERE clause to identify the row to update.
     * @return void
     */
    public function updateSetting(array $values, array $where): void
    {
        $columns = array_combine(['test_id', 'exam_responsable_persons', 'exam_description', 'examination_mode',
                                  'tools_mode', 'tools_description', 'supervision_mode', 'resources_mode',
                                  'resources_description', 'location_mode', 'resource_storage_id'], $values);
        $this->ilDB->update('tst_uihk_texa_general', $columns, $where);
    }

    /**
     * Get the setting row for a Test ID.
     * @param $test_id
     * @return array
     */
    public function getSettingByTestID($test_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_general WHERE test_id = %s",
            array('integer'),
            array($test_id)
        );
        return (array) $this->ilDB->fetchObject($query);
    }

    /**
     * Tests if a setting exists
     * @param $test_id
     * @return bool
     */
    public function settingsExistByTestID($test_id): bool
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

    /**
     * Get the setting ID by Test ID.
     * @param $test_id
     * @return string|null
     */
    public function getProtocolIDByTestID($test_id): ?string
    {
        $query = $this->ilDB->queryF(
            "SELECT protocol_id FROM tst_uihk_texa_general WHERE test_id = %s",
            array('integer'),
            array($test_id)
        );
        $result = (array) $this->ilDB->fetchObject($query);
        if (isset($result)) {
            return $result['protocol_id'];
        }
        return null;
    }

    public function getResourceIDbyTestID($test_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT resource_storage_id FROM tst_uihk_texa_general WHERE test_id = %s",
            array('integer'),
            array($test_id)
        );

        return (array) $this->ilDB->fetchObject($query);
    }

    public function setResourceIDbyTestID($test_id, $resource_id) : void
    {
        $query = $this->ilDB->queryF(
            "UPDATE tst_uihk_texa_general SET resource_storage_id = %s WHERE test_id = %s;",
            array('integer', 'integer'),
            array($resource_id,$test_id )
        );
        $query->execute();
    }

    public function getTestTitleById($test_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT od.title FROM tst_tests AS tt, object_data AS od WHERE tt.test_id = %s AND tt.obj_fi = od.obj_id",
            array('integer'),
            array($test_id)
        );
        return (array) $this->ilDB->fetchObject($query);
    }

    // Examination Supervisors
    /**
     * Get the supervisors for by protocol ID.
     * @param $protocol_id
     * @return array of supervisors
     */
    public function getAllSupervisorsByProtocolID($protocol_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_supvis WHERE protocol_id = %s",
            array('integer'),
            array($protocol_id)
        );
        return (array) $this->ilDB->fetchAll($query);
    }

    /**
     * @param $supervisor_id
     * @return array
     */
    public function getSupervisorBySupervisorID($supervisor_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT designation FROM tst_uihk_texa_supvis WHERE supervisor_id = %s",
            array('integer'),
            array($supervisor_id)
        );
        return (array) $this->ilDB->fetchAll($query);
    }
    /**
     * Inserts a new row into the supervisor table using the provided key-value pairs.
     * @param array $values An array of values to be inserted into the settings table.
     * @return void
     */
    public function insertSupervisor(array $values): void
    {
        $primary_key = ['supervisor_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_supvis')]];
        $key_value = array_combine(['protocol_id', 'designation'], $values);
        $this->ilDB->insert('tst_uihk_texa_supvis', $primary_key + $key_value);
    }

    /**
     * Deletes one or more rows from the supervisor table database table, based on the given supervisor ID(s).
     * @param string $supervisor_id An array containing one or more supervisor ID(s) to be used in the SQL query's 'IN' clause.
     * @return void This function does not return anything.
     */
    public function deleteSupervisorRows(string $supervisor_id): void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_supvis WHERE supervisor_id IN %s;',
            array('string'),
            array($supervisor_id)
        );
        $query->execute();
    }

    // Location of the examinations
    /**
     * Get the Locations by protocol ID.
     * @param $protocol_id
     * @return array of Locations
     */
    public function getAllLocationsByProtocolID($protocol_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_location WHERE protocol_id = %s",
            array('integer'),
            array($protocol_id)
        );
        return (array) $this->ilDB->fetchAll($query);
    }

    /**
     * @param $location_id
     * @return array
     */
    public function getLocationsByLocationID($location_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT designation FROM tst_uihk_texa_location WHERE location_id = %s",
            array('integer'),
            array($location_id)
        );
        return (array) $this->ilDB->fetchAll($query);
    }

    /**
     * Inserts a new row into the location table using the provided key-value pairs.
     * @param array $values An array of values to be inserted into the settings table.
     * @return void
     */
    public function insertLocation(array $values): void
    {
        $primary_key = ['location_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_location')]];
        $key_value = array_combine(['protocol_id', 'designation'], $values);
        $this->ilDB->insert('tst_uihk_texa_location', $primary_key + $key_value);
    }

    /**
     *
     * @param string $location_ids
     * @return void
     */
    public function deleteLocationRows(string $location_ids): void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_location WHERE location_id IN %s',
            array('string'),
            array($location_ids)
        );
        $query->execute();
    }

    // participants
    /**
     * Get the Locations by protocol ID.
     * @param $protocol_id
     * @return array of Locations
     */
    public function getAllParticipantsByProtocolID($protocol_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_partic WHERE protocol_id = %s",
            array('integer'),
            array($protocol_id)
        );
        return (array) $this->ilDB->fetchAll($query);
    }

    /**
     * Inserts a new row into the participant table using the provided key-value pairs.
     * @param array $values An array of values to be inserted into the settings table.
     * @return void
     */
    public function insertParticipant(array $values): void
    {
        $primary_key = ['participant_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_partic')]];
        $key_value = array_combine(['protocol_id', 'usr_id', 'examinee_status'], $values);
        $this->ilDB->insert('tst_uihk_texa_partic', $primary_key + $key_value);
    }

    /**
     *
     * @param string $participant_ids
     * @return void
     */
    public function deleteParticipantRows(string $participant_ids): void
    {
        $query = $this->ilDB->queryf(
            'DELETE FROM tst_uihk_texa_partic WHERE participant_id IN %s',
            array('string'),
            array($participant_ids)
        );
        $query->execute();
    }

    public function getAllParticipantsByUserIDandFilter($participant_ids, $protocol_id, $login, $name, $mrt, $examinee_status): array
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
            array('string', 'string', 'string', 'string', 'string', 'string', 'string', 'int', 'int'),
            array($protocol_id, $login, $login, $mrt, $mrt, $name, $name, $examinee_status, $examinee_status)
        );

        return (array) $this->ilDB->fetchAll($query);
    }

    /**
     * @param $participant_id
     * @return array
     */
    public function getUserIDbyParticipantID($participant_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT usr_id FROM tst_uihk_texa_partic WHERE participant_id = %s",
            array('integer'),
            array($participant_id)
        );
        return (array) $this->ilDB->fetchAll($query);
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

    /**
     * @param $user_id
     * @return array
     */
    public function getMatriculationByUserID($user_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT matriculation FROM usr_data WHERE usr_id = %s",
            array('integer'),
            array($user_id)
        );
        return (array) $this->ilDB->fetchAll($query);
    }

    /**
     * @param $user_id
     * @return array
     */
    public function getLoginByUserID($user_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT login FROM usr_data WHERE usr_id = %s",
            array('integer'),
            array($user_id)
        );
        return (array) $this->ilDB->fetchAll($query);
    }

    /**
     * @param $user_id
     * @return array
     */
    public function getUsernameByUserID($user_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT firstname, lastname, login FROM usr_data WHERE usr_id = %s",
            array('integer'),
            array($user_id)
        );
        return (array) $this->ilDB->fetchAll($query);
    }

    // Examination protocol entries
    /**
     * Inserts a new row into the protocol table using the provided key-value pairs.
     * @param array $values An array of values to be inserted into the settings table.
     * @return string row index of current entry
     */
    public function insertProtocolEntry(array $values): string
    {
        $primary_key = ['entry_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_protocol')]];
        $key_value = array_combine(['protocol_id', 'supervisor_id', 'location_id', 'start_time', 'end_time',
                                    'created_time', 'event_category', 'description', 'modified_time', 'modified_by',
                                    'created_by'], $values);
        $this->ilDB->insert('tst_uihk_texa_protocol', $primary_key + $key_value);
        return $primary_key['entry_id'][1];
    }

    /**
     * @param $entry_id
     * @return array
     */
    public function getAllProtocolEntries($entry_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_protocol WHERE entry_id = %s",
            array('integer'),
            array($entry_id)
        );
        return (array) $this->ilDB->fetchAll($query);
    }

    /**
     * @param $protocol_id
     * @return array
     */
    public function getAllProtocolEntriesByProtocolID($protocol_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_protocol WHERE protocol_id = %s",
            array('integer'),
            array($protocol_id)
        );
        return (array) $this->ilDB->fetchAll($query);
    }

    /**
     * Update specified columns in the protocol table using the provided key-value pairs and a WHERE clause.
     * @param array $values An associative array of values for the columns.
     * @param array $where An associative array of column names and their values to use as a WHERE clause to identify the row to update.
     * @return void
     */
    public function updateProtocolEntry(array $values, array $where): void
    {
        $columns = array_combine(['protocol_id', 'supervisor_id', 'location_id', 'start_time', 'end_time',
                                  'created_time', 'event_category', 'description', 'modified_time', 'modified_by',
                                  'created_by'], $values);
        $this->ilDB->update('tst_uihk_texa_protocol', $columns, $where);
    }

    /**
     * @param string $entry_id
     * @return void
     */
    public function deleteProtocolEntry(string $entry_id): void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_protocol WHERE entry_id = %s',
            array('string'),
            array($entry_id)
        );
        $query->execute();
    }

    /**
     * @param string $protocol_id
     * @return void
     */
    public function deleteAllProtocolEntries(string $protocol_id): void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_protocol WHERE protocol_id = %s',
            array('int'),
            array($protocol_id)
        );
        $query->execute();
    }

    /**
     * Inserts a new row into the protocol participant table using the provided key-value pairs.
     * @param array $values An array of values to be inserted into the settings table.
     * @return void
     */
    public function insertProtocolParticipant(array $values): void
    {
        $primary_key = ['propar_id' => ['integer', $this->ilDB->nextId('tst_uihk_texa_propar')]];
        $key_value = array_combine(['protocol_id', 'entry_id', 'participant_id'], $values);
        $this->ilDB->insert('tst_uihk_texa_propar', $primary_key + $key_value);
    }

    /**
     *
     * @param string $propar_id
     * @return void
     */
    public function deleteProtocolParticipant(string $propar_id): void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_propar WHERE propar_id = %s',
            array('string'),
            array($propar_id)
        );
        $query->execute();
    }

    /**
     * @param string $entry_id
     * @return void
     */
    public function deleteAllProtocolParticipantByEntryId(string $entry_id): void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_propar WHERE entry_id = %s',
          array('string'),
          array($entry_id)
        );
        $query->execute();
    }

    /**
     * @param string $protocol_id
     * @return void
     */
    public function deleteAllProtocolParticipantByProtocolId(string $protocol_id): void
    {
        $query = $this->ilDB->queryF(
            'DELETE FROM tst_uihk_texa_propar WHERE protocol_id = %s',
            array('string'),
            array($protocol_id)
        );
        $query->execute();
    }

    /**
     * @param $entry_id
     * @return array
     */
    public function getAllProtocolParticipants($entry_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_propar WHERE entry_id = %s",
            array('integer'),
            array($entry_id)
        );
        return (array) $this->ilDB->fetchAll($query);
    }

    /**
     * @param $entry_id
     * @return array
     */
    public function getAllProtocolParticipantIDs($entry_id): array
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

    /**
     * @param $protocol_id
     * @return array
     */
    public function getAllProtocolParticipantsByProtocolID($protocol_id): array
    {
        $query = $this->ilDB->queryF(
            "SELECT * FROM tst_uihk_texa_propar WHERE protocol_id = %s",
            array('integer'),
            array($protocol_id)
        );
        return (array) $this->ilDB->fetchAll($query);
    }
}
