<?php

namespace App\Services;

/**
 * Removes sensitive values from data before it is persisted or logged.
 *
 * Today it walks nested arrays and returns them unchanged; secret and header
 * masking will replace matching values once the HTTP Request executor exists.
 */
class Redactor
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = self::redact($value);
            }
        }

        return $data;
    }
}
