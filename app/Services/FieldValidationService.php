<?php

namespace App\Services;

use Carbon\Carbon;

class FieldValidationService
{
    /**
     * Validate Sri Lankan NIC (old: 9 digits + V/X, new: 12 digits) and optionally cross-check DOB.
     */
    public static function validateSriLankanNic(string $nic, ?string $dob = null): array
    {
        $clean = strtoupper(trim($nic));

        $isOld = (bool) preg_match('/^(\d{2})(\d{3})\d{4}[VX]$/', $clean, $mOld);
        $isNew = (bool) preg_match('/^(\d{4})(\d{3})\d{5}$/', $clean, $mNew);

        if (!$isOld && !$isNew) {
            return ['valid' => false, 'message' => 'NIC must be 9 digits + V/X (old format) or 12 digits (new format).'];
        }

        $birthYear = $isOld ? (1900 + (int) $mOld[1]) : (int) $mNew[1];
        $dayOfYear = $isOld ? (int) $mOld[2] : (int) $mNew[2];
        $gender = $dayOfYear > 500 ? 'Female' : 'Male';
        if ($dayOfYear > 500) {
            $dayOfYear -= 500;
        }

        if ($dayOfYear < 1 || $dayOfYear > 366) {
            return ['valid' => false, 'message' => 'NIC day-of-year digits are invalid.'];
        }

        // Cross-check against DOB if provided (Sri Lankan NIC assumes leap-year Feb 29 offset)
        if ($dob) {
            try {
                $dobCarbon = Carbon::parse($dob);
                $dobYear = $dobCarbon->year;
                $expectedDay = $dobCarbon->dayOfYear;
                if (!$dobCarbon->isLeapYear() && $dobCarbon->month >= 3) {
                    $expectedDay += 1;
                }
                if ($dobYear !== $birthYear || abs($expectedDay - $dayOfYear) > 1) {
                    return [
                        'valid' => false,
                        'message' => "NIC does not match Date of Birth ({$dobCarbon->format('d/m/Y')}). Expected birth year {$birthYear}.",
                    ];
                }
            } catch (\Throwable $e) {
                // ignore invalid DOB parse
            }
        }

        return [
            'valid' => true,
            'format' => $isOld ? 'NIC_OLD' : 'NIC_NEW',
            'birth_year' => $birthYear,
            'gender' => $gender,
        ];
    }

    /**
     * Validate Australian Tax File Number (TFN) using the ATO 9-digit modulus 11 check digit.
     */
    public static function validateAustralianTfn(string $tfn): array
    {
        $digits = preg_replace('/\D/', '', $tfn);
        if (strlen($digits) !== 9) {
            return ['valid' => false, 'message' => 'Australian TFN must be 9 digits.'];
        }

        $weights = [1, 4, 3, 7, 5, 8, 6, 9, 10];
        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += ((int) $digits[$i]) * $weights[$i];
        }

        if ($sum % 11 !== 0) {
            return ['valid' => false, 'message' => 'TFN failed ATO check-digit validation.'];
        }

        return ['valid' => true, 'normalized' => $digits];
    }

    /**
     * Validate Australian BSB (exactly 6 digits).
     */
    public static function validateBsb(string $bsb): array
    {
        $digits = preg_replace('/\D/', '', $bsb);
        if (strlen($digits) !== 6) {
            return ['valid' => false, 'message' => 'BSB must be 6 digits (e.g. 062-000).'];
        }

        return ['valid' => true, 'normalized' => substr($digits, 0, 3) . '-' . substr($digits, 3, 3)];
    }

    /**
     * Validate phone number with international country code.
     */
    public static function validateInternationalPhone(string $phone): bool
    {
        return (bool) preg_match('/^\+[1-9]\d{6,14}$/', preg_replace('/[\s\-()]/', '', $phone));
    }

    /**
     * Format date strictly as dd/mm/yyyy.
     */
    public static function formatDate($date): ?string
    {
        if (!$date) {
            return null;
        }
        try {
            return Carbon::parse($date)->format('d/m/Y');
        } catch (\Throwable $e) {
            return (string) $date;
        }
    }
}
