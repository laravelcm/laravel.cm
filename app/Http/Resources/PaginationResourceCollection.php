<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;

abstract class PaginationResourceCollection extends ResourceCollection
{
    /** @var array<string, int|string|null> */
    public array $pagination;

    /**
     * @template TModel of Model
     *
     * @param  LengthAwarePaginator<int, TModel>  $resource
     * @param  array<string, mixed>  $filters
     */
    public function __construct(LengthAwarePaginator $resource, public array $filters = [])
    {
        $this->pagination = [
            'total' => $resource->total(),
            'perPage' => $resource->perPage(),
            'currentPage' => $resource->currentPage(),
            'nextPage' => $resource->nextPageUrl(),
            'prevPage' => $resource->previousPageUrl(),
            'firstPage' => $resource->url(1),
            'lastPage' => $resource->url($resource->lastPage()),
            'from' => $resource->firstItem(),
            'to' => $resource->lastItem(),
            'totalPages' => $resource->lastPage(),
        ];

        parent::__construct($resource->getCollection());
    }
}
