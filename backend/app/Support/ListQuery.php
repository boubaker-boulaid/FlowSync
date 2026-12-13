<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ListQuery
{
    /** @var array<string, string> */
    private readonly array $filters;

    /**
     * @param  list<string>  $allowedFilters
     * @param  array<string, string>  $sortable  public sort name => qualified column
     */
    public function __construct(
        private readonly Request $request,
        array $allowedFilters,
        private readonly array $sortable,
        private readonly int $defaultPerPage = 25,
        private readonly int $maxPerPage = 100,
    ) {
        $filter = $request->query('filter', []);

        if (! is_array($filter)) {
            throw ValidationException::withMessages([
                'filter' => ['Use filter[name]=value to filter the list.'],
            ]);
        }

        $filters = [];

        foreach ($filter as $name => $value) {
            // Unknown names are rejected so a typo cannot silently return everything.
            if (! is_string($name) || ! in_array($name, $allowedFilters, true)) {
                throw ValidationException::withMessages([
                    "filter.{$name}" => ['This filter is not supported.'],
                ]);
            }

            if (! is_string($value)) {
                throw ValidationException::withMessages([
                    "filter.{$name}" => ['This filter takes a single value.'],
                ]);
            }

            $filters[$name] = $value;
        }

        $this->filters = $filters;
    }

    public function filter(string $name): ?string
    {
        $value = trim($this->filters[$name] ?? '');

        return $value === '' ? null : $value;
    }

    public function perPage(): int
    {
        $validated = Validator::make(
            ['per_page' => $this->request->query('per_page', $this->defaultPerPage)],
            ['per_page' => ['integer', 'between:1,'.$this->maxPerPage]],
        )->validate();

        return (int) $validated['per_page'];
    }

    /**
     * @return array{column: string, direction: 'asc'|'desc'}
     */
    public function sort(string $default): array
    {
        $raw = $this->request->query('sort', $default);

        if (! is_string($raw)) {
            throw ValidationException::withMessages([
                'sort' => ['The sort parameter takes a single field.'],
            ]);
        }

        $field = ltrim(trim($raw), '-');

        if (! array_key_exists($field, $this->sortable)) {
            throw ValidationException::withMessages([
                'sort' => ['This sort field is not supported.'],
            ]);
        }

        return [
            'column' => $this->sortable[$field],
            'direction' => str_starts_with(trim($raw), '-') ? 'desc' : 'asc',
        ];
    }
}
