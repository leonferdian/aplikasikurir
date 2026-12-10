<?php

namespace App\Http\Requests\Concerns;

trait NormalizesCourierInput
{
    /**
     * Normalize courier string fields before validation.
     */
    protected function normalizeCourierFields(): void
    {
        $merged = [];

        foreach (['code', 'name', 'email', 'phone', 'vehicle_type', 'vehicle_plate', 'address', 'city'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $merged[$field] = trim($this->input($field));
            }
        }

        if (isset($merged['code']) && $merged['code'] !== '') {
            $merged['code'] = strtoupper($merged['code']);
        }

        if (isset($merged['email'])) {
            $merged['email'] = strtolower($merged['email']);
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }
}
