<?php

namespace App\Core\Shared\Traits;

trait NormalizesBooleanRequestInput
{
    /**
     * @param array<int, string> $keys
     */
    protected function normalizeBooleanInputs(array $keys): void
    {
        $normalized = [];

        foreach ($keys as $key) {
            if (! $this->exists($key)) {
                continue;
            }

            $value = filter_var(
                $this->input($key),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($value !== null) {
                $normalized[$key] = $value;
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }
}
