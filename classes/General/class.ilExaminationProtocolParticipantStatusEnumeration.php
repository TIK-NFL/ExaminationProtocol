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

use ilExaminationProtocolPlugin;

/**
 * I still dont like the solution since there are only indexes stored in the database and the mapping might break by a
 * change of order in the array.
 *
 * @author Ulf Bischoff ulf.bischoff@tik.uni-stuttgart.de
 */
class ilExaminationProtocolParticipantStatusEnumeration
{
    private const OPTIONS = [
        0 => 'participant_dropdown_status_registered',
        1 => 'participant_dropdown_status_attending',
    ];

    /**
     * @return array of strings containing the event options in the correct interface langauge.
     */
    public static function getAllOptionsInLanguage(): array
    {
        $plugin = ilExaminationProtocolPlugin::getInstance();
        return [
            0 => $plugin->txt(self::OPTIONS[0]),
            1 => $plugin->txt(self::OPTIONS[1]),
        ];
    }

    /**
     * @param int $key Usually stored in the Database per Protocol entry
     * @return string The correct localized languagestring for the key
     */
    public static function getLanguageStringForKey(int $key): string
    {
        $plugin = ilExaminationProtocolPlugin::getInstance();
        return $plugin->txt(self::OPTIONS[$key]);
    }

    public static function getKeyForLanguageString(?string $text): ?int
    {
        $plugin = ilExaminationProtocolPlugin::getInstance();
        switch ($text) {
            case $plugin->txt(self::OPTIONS[0]):
                return 0;
            case $plugin->txt(self::OPTIONS[1]):
                return 1;
            default:
                return null;
        }
    }
}
