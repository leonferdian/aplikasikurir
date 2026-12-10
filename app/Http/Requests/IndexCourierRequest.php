<?php

namespace App\Http\Requests;

use App\Models\Courier;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class IndexCourierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->has('sort') && ! $this->has('sort_by')) {
            $merged['sort_by'] = $this->input('sort');
        }

        if ($this->has('sort_dir') && is_string($this->input('sort_dir'))) {
            $merged['sort_dir'] = strtolower(trim($this->input('sort_dir')));
        }

        if ($this->has('level')) {
            $rawLevel = $this->input('level');

            if (is_string($rawLevel)) {
                $trimmed = trim($rawLevel);

                if ($trimmed !== '') {
                    $merged['levels'] = array_map('trim', explode(',', $trimmed));
                }
            } elseif (is_array($rawLevel) && $rawLevel !== []) {
                $merged['levels'] = array_map(
                    fn (mixed $item): mixed => is_string($item) ? trim($item) : $item,
                    $rawLevel
                );
            }
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:150'],
            'levels' => ['sometimes', 'array'],
            'levels.*' => ['integer', 'between:'.Courier::MIN_LEVEL.','.Courier::MAX_LEVEL],
            'sort_by' => ['nullable', 'string', 'in:name,created_at,registered_at'],
            'sort_dir' => ['nullable', 'string', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.Courier::MAX_PER_PAGE],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function searchTerm(): ?string
    {
        $search = $this->validated('search');

        return is_string($search) && trim($search) !== '' ? trim($search) : null;
    }

    /**
     * @return list<int>
     */
    public function levelFilters(): array
    {
        $levels = $this->validated('levels', []);

        if (! is_array($levels)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', $levels)));
    }

    public function sortBy(): string
    {
        return (string) ($this->validated('sort_by') ?? 'name');
    }

    public function sortDir(): ?string
    {
        $sortDir = $this->validated('sort_dir');

        return is_string($sortDir) ? $sortDir : null;
    }

    public function perPage(): int
    {
        $perPage = $this->validated('per_page');

        return $perPage !== null ? (int) $perPage : Courier::DEFAULT_PER_PAGE;
    }
}
