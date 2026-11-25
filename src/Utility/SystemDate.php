<?php
declare(strict_types=1);

namespace App\Utility;

use Cake\Core\Configure;
use Cake\ORM\TableRegistry;

/**
 * SystemDate - single parser for date strings posted by the UI. POCOR-9947
 *
 * Datepickers render dates in the System Configuration "date_format"
 * ('F d, Y', 'd-m-Y', 'd/m/Y', 'm/d/Y', ...). Such values must never be handed
 * to strtotime()/new DateTime(): PHP always reads "a/b/Y" as US m/d/Y, so on a
 * 'd/m/Y' site '09/10/2020' (9 Oct) silently became 2020-09-10 (10 Sep).
 *
 * Accepted, in order:
 *  1. the configured date_format (with and without a literal ' H:i:s' suffix,
 *     which AuditsTable::checkForDateFields() appends - see AppTable::parseReportDate());
 *  2. ISO 'Y-m-d' / 'Y-m-d H:i:s' (also unpadded 'Y-n-j', which createFromFormat accepts);
 *  3. ISO 8601 timestamps ('2020-10-09T16:00:00.000Z'), converted to the
 *     organisation display timezone before the date part is taken.
 *
 * Deliberately NO strtotime() fallback and no 'd/m/Y' / 'm/d/Y' guess: those are
 * ambiguous, so anything the formats above reject returns null and the caller
 * reports it, rather than storing a date with day and month swapped.
 */
class SystemDate
{
    /**
     * Format used when the date_format ConfigItem is not set. Shared with the display formatter
     * (AppTable::formatDateTime) so a value the UI rendered is always parseable.
     */
    public const DEFAULT_FORMAT = 'Y-m-d';

    /**
     * createFromFormat()'s 'Y' accepts 1-3 digit years without any warning ('09-10-20' => 0020-10-09),
     * so anything earlier than this is treated as a typo and rejected.
     */
    public const MIN_YEAR = 1900;

    /**
     * @param mixed $value Raw date value from the request.
     * @return string|null 'Y-m-d', or null when empty or unparseable.
     */
    public static function toYmd($value): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        // bootstrap-datepicker cannot emit ordinals; strip any legacy "31st" input.
        $normalized = trim(preg_replace('/(\d+)(st|nd|rd|th)\b/i', '$1', $value));

        $ConfigItems = TableRegistry::getTableLocator()->get('Configuration.ConfigItems');
        $systemDateFormat = $ConfigItems->value('date_format') ?: self::DEFAULT_FORMAT;
        $editableFormat = preg_replace('/\s+/', ' ', trim(str_replace('S', '', $systemDateFormat))) ?: self::DEFAULT_FORMAT;

        $formats = [
            // ' H:i:s' is a hard-coded literal suffix produced by AuditsTable, not time_format.
            $editableFormat . ' H:i:s',
            $editableFormat,
            'Y-m-d H:i:s',
            'Y-m-d',
        ];
        foreach ($formats as $format) {
            $date = self::strict($format, $normalized);
            if ($date !== null) {
                return $date->format('Y-m-d');
            }
        }

        // ISO 8601 timestamps. One with an offset ('Z', '+08:00') is an instant, so take the
        // calendar date in the organisation timezone - not the UTC date, which can be a day off.
        $isoFormats = ['Y-m-d\TH:i:s.uP', 'Y-m-d\TH:i:sP', 'Y-m-d\TH:i:s.u', 'Y-m-d\TH:i:s'];
        foreach ($isoFormats as $format) {
            $date = self::strict($format, $normalized);
            if ($date === null) {
                continue;
            }
            if (substr($format, -1) === 'P') {
                $timezone = Configure::read('App.displayTimezone') ?: date_default_timezone_get();
                try {
                    $date = $date->setTimezone(new \DateTimeZone($timezone));
                } catch (\Exception $e) {
                    // Unknown timezone identifier - keep the date as posted.
                }
            }
            return $date->format('Y-m-d');
        }

        return null;
    }

    /**
     * createFromFormat() that rejects overflow ('31/02/2020', '2020-13-45') instead of rolling it over,
     * and short years ('09-10-20') instead of storing year 0020.
     */
    private static function strict(string $format, string $value): ?\DateTimeImmutable
    {
        // '!' resets unspecified fields to the epoch instead of "now".
        $date = \DateTimeImmutable::createFromFormat('!' . $format, $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($date === false
            || ($errors && (!empty($errors['error_count']) || !empty($errors['warning_count'])))
            || (int)$date->format('Y') < self::MIN_YEAR
        ) {
            return null;
        }
        return $date;
    }
}
