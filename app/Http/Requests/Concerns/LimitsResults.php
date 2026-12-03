<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

/**
 * ?limit= on a list endpoint (e.g. a dashboard card's first few rows). It
 * only ever shortens the list the caller may see; it never widens it.
 */
trait LimitsResults
{
    /** Most rows one request may ask for with ?limit=. */
    private const int MAX_LIMIT = 50;

    /**
     * At most MAX_LIMIT; null (no limit) when missing or not a positive number.
     */
    public function limit(): ?int
    {
        $limit = $this->integer('limit');

        return $limit > 0 ? min($limit, self::MAX_LIMIT) : null;
    }
}
