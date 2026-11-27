<?php

namespace FAU_Person\UnivIS;

defined('ABSPATH') || exit;

/**
 * Einmalige Übernahme von UnivIS-Daten in die lokalen Felder eines Kontakts.
 *
 * UnivIS läuft nur noch im Nur-Lesen-Modus. Diese Klasse holt die Daten eines
 * Kontakts genau einmal, schreibt sie in die lokale Post-Meta und meldet das
 * Ergebnis an die Upgrade-Routine zurück.
 */
class Import {
    const API_URL = 'https://univis.uni-erlangen.de/prg';

    const STATUS_IMPORTED = 'imported';
    const STATUS_UNCHANGED = 'unchanged';
    const STATUS_NOTFOUND = 'notfound';
    const STATUS_ERROR = 'error';

    /**
     * Zuordnung lokaler Feldname => UnivIS-Element direkt unter <Person>.
     */
    private static $personFields = [
        'department' => 'orgname',
        'honorificPrefix' => 'title',
        'honorificSuffix' => 'atitle',
        'givenName' => 'firstname',
        'familyName' => 'lastname',
        'jobTitle' => 'work',
    ];

    /**
     * Zuordnung lokaler Feldname => UnivIS-Element unter <locations><location>.
     */
    private static $locationFields = [
        'telephone' => 'tel',
        'mobilePhone' => 'mobile',
        'pgp' => 'pgp',
        'faxNumber' => 'fax',
        'email' => 'email',
        'url' => 'url',
        'streetAddress' => 'street',
        'addressLocality' => 'ort',
        'workLocation' => 'office',
    ];

    /**
     * Holt die UnivIS-Daten eines Kontakts und übernimmt sie lokal.
     *
     * Ein Feld wird nur geschrieben, wenn der lokale Wert leer ist. Vorhandene
     * lokale Daten werden nie überschrieben.
     *
     * @param int    $postId   ID des Kontakts.
     * @param string $univisId UnivIS-ID des Kontakts.
     * @return string Einer der STATUS_*-Werte.
     */
    public static function importPerson($postId, $univisId) {
        $result = self::fetchPerson($univisId);
        if (!is_array($result)) {
            return $result;
        }

        $values = self::mapValues($result);
        $changed = 0;

        foreach ($values as $key => $value) {
            if ($value === '' || $value === []) {
                continue;
            }
            $metaKey = 'fau_person_' . $key;
            $local = get_post_meta($postId, $metaKey, true);
            if (!empty($local)) {
                continue;
            }
            if ($key === 'addressLocality') {
                $value = self::stripLocalPostalCode($postId, $value);
            }
            update_post_meta($postId, $metaKey, $value);
            $changed++;
        }

        return $changed > 0 ? self::STATUS_IMPORTED : self::STATUS_UNCHANGED;
    }

    /**
     * UnivIS liefert die PLZ im Ort mit („90403 Nürnberg“). Ist lokal bereits
     * eine PLZ gepflegt, wird sie vorne abgeschnitten, damit sie in der Anzeige
     * nicht doppelt erscheint.
     *
     * @param int    $postId ID des Kontakts.
     * @param string $value  Ort aus UnivIS.
     * @return string
     */
    private static function stripLocalPostalCode($postId, $value) {
        $postalCode = trim((string) get_post_meta($postId, 'fau_person_postalCode', true));
        if ($postalCode !== '' && strpos($value, $postalCode . ' ') === 0) {
            return trim(substr($value, strlen($postalCode)));
        }
        return $value;
    }

    /**
     * Ruft eine Person per UnivIS-ID ab.
     *
     * @param string $univisId UnivIS-ID.
     * @return array|string Rohdaten der Person oder STATUS_NOTFOUND / STATUS_ERROR.
     */
    private static function fetchPerson($univisId) {
        $univisId = trim((string) $univisId);
        if (!ctype_digit($univisId)) {
            return self::STATUS_NOTFOUND;
        }

        $url = add_query_arg(
            [
                'search' => 'persons',
                'id' => $univisId,
                'show' => 'xml',
            ],
            self::API_URL
        );

        // Nur wenn keine Verbindung zustande kommt (oder der Server vorübergehend
        // gestört ist), wird später erneut versucht. Antwortet der Server, liefert
        // aber keine passende Person, gilt sie als nicht mehr vorhanden.
        $response = wp_safe_remote_get($url, ['timeout' => 10]);
        if (is_wp_error($response)) {
            do_action('rrze.log.error', 'Plugin: fau-person: UnivIS-Import: {error}', ['error' => $response->get_error_message(), 'univis_id' => $univisId]);
            return self::STATUS_ERROR;
        }
        $code = (int) wp_remote_retrieve_response_code($response);
        if ($code >= 500) {
            do_action('rrze.log.error', 'Plugin: fau-person: UnivIS-Import: HTTP {code}', ['code' => $code, 'univis_id' => $univisId]);
            return self::STATUS_ERROR;
        }
        if ($code !== 200) {
            return self::STATUS_NOTFOUND;
        }

        $body = wp_remote_retrieve_body($response);
        // Bei unbekannter ID liefert UnivIS eine HTML-Seite statt XML.
        if (strpos(ltrim($body), '<?xml') !== 0) {
            return self::STATUS_NOTFOUND;
        }

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($xml === false) {
            return self::STATUS_NOTFOUND;
        }

        foreach ($xml->Person as $person) {
            if ((string) $person->id === $univisId) {
                return self::xmlToArray($person);
            }
        }

        return self::STATUS_NOTFOUND;
    }

    /**
     * Wandelt das XML einer Person in ein schlichtes Array um.
     *
     * @param \SimpleXMLElement $person
     * @return array
     */
    private static function xmlToArray($person) {
        $data = [
            'person' => [],
            'location' => [],
            'officehours' => [],
            'orgunits' => [],
        ];

        foreach (self::$personFields as $univisKey) {
            $data['person'][$univisKey] = isset($person->{$univisKey}) ? (string) $person->{$univisKey} : '';
        }

        if (isset($person->locations->location[0])) {
            $location = $person->locations->location[0];
            foreach (self::$locationFields as $univisKey) {
                $data['location'][$univisKey] = isset($location->{$univisKey}) ? (string) $location->{$univisKey} : '';
            }
        }

        if (isset($person->officehours->officehour)) {
            foreach ($person->officehours->officehour as $officehour) {
                $data['officehours'][] = [
                    'repeat' => (string) $officehour->repeat,
                    'starttime' => (string) $officehour->starttime,
                    'endtime' => (string) $officehour->endtime,
                    'office' => (string) $officehour->office,
                    'comment' => (string) $officehour->comment,
                ];
            }
        }

        if (isset($person->orgunits->orgunit)) {
            foreach ($person->orgunits->orgunit as $orgunit) {
                $data['orgunits'][] = (string) $orgunit;
            }
        }

        return $data;
    }

    /**
     * Bildet die UnivIS-Daten auf die lokalen Meta-Felder ab und säubert sie.
     *
     * @param array $data Ergebnis von xmlToArray().
     * @return array Lokaler Feldname (ohne Präfix) => Wert.
     */
    private static function mapValues($data) {
        $values = [];

        foreach (self::$personFields as $localKey => $univisKey) {
            $values[$localKey] = sanitize_text_field($data['person'][$univisKey] ?? '');
        }

        foreach (self::$locationFields as $localKey => $univisKey) {
            $raw = $data['location'][$univisKey] ?? '';
            switch ($localKey) {
                case 'email':
                    $values[$localKey] = sanitize_email($raw);
                    break;
                case 'url':
                    $values[$localKey] = esc_url_raw($raw);
                    break;
                default:
                    $values[$localKey] = sanitize_text_field($raw);
                    break;
            }
        }

        // Wie bisher in der Anzeige: bei mehreren Einheiten die vorletzte.
        $count = count($data['orgunits']);
        if ($count > 1) {
            $values['worksFor'] = sanitize_text_field($data['orgunits'][$count - 2]);
        } elseif ($count === 1) {
            $values['worksFor'] = sanitize_text_field($data['orgunits'][0]);
        }

        $officehours = [];
        foreach ($data['officehours'] as $officehour) {
            $officehours[] = self::mapOfficehour($officehour);
        }
        $values['hoursAvailable_group'] = $officehours;

        return $values;
    }

    /**
     * Wandelt eine UnivIS-Sprechzeit in das Format der lokalen Feldgruppe um.
     *
     * UnivIS kodiert die Wiederholung als „w1 1,2“ (Modus und Wochentage),
     * lokal liegen Modus und Wochentage in getrennten Feldern.
     *
     * @param array $officehour
     * @return array
     */
    private static function mapOfficehour($officehour) {
        $repeat = trim($officehour['repeat']);
        $mode = $repeat;
        $days = [];

        if (strpos($repeat, ' ') !== false) {
            $mode = strtok($repeat, ' ');
            $dayList = (string) strtok(' ');
            foreach (explode(',', $dayList) as $day) {
                $day = trim($day);
                if ($day !== '' && ctype_digit($day)) {
                    $days[] = $day;
                }
            }
        }

        return [
            'repeat' => $mode !== '' ? sanitize_text_field($mode) : '-',
            'repeat_submode' => $days,
            'starttime' => sanitize_text_field($officehour['starttime']),
            'endtime' => sanitize_text_field($officehour['endtime']),
            'office' => sanitize_text_field($officehour['office']),
            'comment' => sanitize_text_field($officehour['comment']),
        ];
    }
}
