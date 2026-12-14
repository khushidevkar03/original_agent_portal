<?php

class HotelInputSanitizer
{
    public static function intOrDefault(array $request, $key, $default = 0, $min = null, $allowNull = false)
    {
        if (!isset($request[$key])) {
            return $allowNull ? null : $default;
        }

        $rawValue = trim((string) $request[$key]);
        if ($rawValue === '' || strtolower($rawValue) === 'null') {
            return $allowNull ? null : $default;
        }
        if (!preg_match('/^-?\d+$/', $rawValue)) {
            return $default;
        }

        $value = (int) $rawValue;
        if ($min !== null && $value < $min) {
            return $default;
        }

        return $value;
    }
    
    public static function createdType($userType)
    {
        $userType = trim((string) $userType);
        if ($userType === '') {
            return 'spoc';
        }

        $lower = strtolower($userType);
        if (strpos($lower, 'employee') !== false) {
            return 'employee';
        }
        
        if ($userType === 'Admin') {
            return 'Admin';
        }
        
        if ($userType === 'Taxivaxi') {
            return 'Cotrav';
        }
        
        
        if ($userType === 'Admin (online)') {
            return 'Admin (online)';
        }

        // Column supports only enum('spoc','employee').
        return 'spoc';
    }

    // public static function createdType($userType)
    // {
    //     $userType = trim((string) $userType);
    //     if ($userType === '') {
    //         return 'spoc';
    //     }

    //     $lower = strtolower($userType);
    //     if (strpos($lower, 'employee') !== false) {
    //         return 'employee';
    //     }

    //     // Column supports only enum('spoc','employee').
    //     return 'spoc';
    // }
}
