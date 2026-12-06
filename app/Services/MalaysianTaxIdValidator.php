<?php

namespace App\Services;

class MalaysianTaxIdValidator
{
    public const GENERAL_PUBLIC_TIN = 'EI00000000010';

    private const TIN_PREFIXES = ['C', 'CS', 'D', 'E', 'F', 'IG', 'OG', 'TA', 'TC', 'TN', 'TP', 'TR'];

    private const ID_TYPES = ['BRN', 'NRIC', 'PASSPORT', 'ARMY'];

    /**
     * Normalize a Malaysian TIN to trimmed uppercase.
     */
    public function normalizeTin(?string $tin): ?string
    {
        if ($tin === null) {
            return null;
        }

        $normalized = strtoupper(trim($tin));

        return $normalized === '' ? null : $normalized;
    }

    /**
     * Validate Malaysian LHDN TIN format (General Public EI00000000010 or standard prefix + 10-11 digits).
     */
    public function isValidTin(string $tin): bool
    {
        $normalized = $this->normalizeTin($tin);
        if ($normalized === null) {
            return false;
        }

        if ($normalized === self::GENERAL_PUBLIC_TIN) {
            return true;
        }

        $prefixes = implode('|', self::TIN_PREFIXES);

        return preg_match('/^(?:'.$prefixes.')\d{10,11}$/', $normalized) === 1;
    }

    /**
     * Normalize buyer ID value by stripping NRIC/BRN dashes and uppercasing passport/army IDs.
     */
    public function normalizeIdValue(?string $idType, ?string $idValue): ?string
    {
        if ($idValue === null) {
            return null;
        }

        $trimmed = trim($idValue);
        if ($trimmed === '') {
            return null;
        }

        $type = strtoupper(trim((string) $idType));
        if ($type === 'NRIC' || $type === 'BRN') {
            return str_replace(['-', ' '], '', $trimmed);
        }

        return strtoupper($trimmed);
    }

    /**
     * Validate buyer ID value against the declared ID type.
     */
    public function isValidIdValue(string $idType, string $idValue): bool
    {
        $type = strtoupper(trim($idType));
        if (! in_array($type, self::ID_TYPES, true)) {
            return false;
        }

        $normalized = $this->normalizeIdValue($type, $idValue);
        if ($normalized === null) {
            return false;
        }

        return match ($type) {
            'BRN', 'NRIC' => preg_match('/^\d{12}$/', $normalized) === 1,
            'PASSPORT' => preg_match('/^[A-Z0-9]{6,20}$/', $normalized) === 1,
            'ARMY' => preg_match('/^[A-Z0-9]{5,20}$/', $normalized) === 1,
        };
    }

    public function isValidPostcode(string $postcode): bool
    {
        return preg_match('/^\d{5}$/', trim($postcode)) === 1;
    }

    public function isValidStateCode(string $stateCode): bool
    {
        return array_key_exists(trim($stateCode), self::stateOptions());
    }

    /**
     * @return array<string, string>
     */
    public static function idTypeOptions(): array
    {
        return [
            'BRN' => 'BRN (SSM Business Reg. No — 12 digits)',
            'NRIC' => 'NRIC (MyKad — 12 digits)',
            'PASSPORT' => 'Passport No.',
            'ARMY' => 'Army / Police ID',
        ];
    }

    /**
     * Standard Malaysian LHDN state codes (01-17).
     *
     * @return array<string, string>
     */
    public static function stateOptions(): array
    {
        return [
            '01' => '01 - Johor',
            '02' => '02 - Kedah',
            '03' => '03 - Kelantan',
            '04' => '04 - Melaka',
            '05' => '05 - Negeri Sembilan',
            '06' => '06 - Pahang',
            '07' => '07 - Pulau Pinang',
            '08' => '08 - Perak',
            '09' => '09 - Perlis',
            '10' => '10 - Selangor',
            '11' => '11 - Terengganu',
            '12' => '12 - Sabah',
            '13' => '13 - Sarawak',
            '14' => '14 - W.P. Kuala Lumpur',
            '15' => '15 - W.P. Labuan',
            '16' => '16 - W.P. Putrajaya',
            '17' => '17 - Outside Malaysia',
        ];
    }
}
