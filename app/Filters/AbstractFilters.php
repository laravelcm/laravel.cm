<?php

declare(strict_types=1);

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

abstract class AbstractFilters
{
    protected Builder $builder;

    /**
     * @var array<string, class-string<AbstractFilter>>
     */
    protected array $filters = [];

    public function __construct(public Request $request) {}

    public function filter(Builder $builder): Builder
    {
        foreach ($this->getFilters() as $filter => $value) {
            $this->resolverFilter($filter)->filter($builder, $value);
        }

        return $builder;
    }

    public function add(array $filters): self
    {
        $this->filters = array_merge($this->filters, $filters);

        return $this;
    }

    public function resolverFilter(string $filter): AbstractFilter
    {
        return new $this->filters[$filter];
    }

    /**
     * @return array<string, string>
     */
    public function getFilters(): array
    {
        return array_filter(
            $this->request->only(array_keys($this->filters)),
            fn (mixed $value): bool => is_string($value) && filled($value),
        );
    }
}
