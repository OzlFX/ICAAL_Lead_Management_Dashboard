<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Thrown when a write would break a uniqueness rule.
 *
 * Rendered in the same JSON shape as Laravel validation errors, so the
 * frontend handles both the same way.
 */
final class DuplicateEntityException extends RuntimeException
{
    private function __construct(private readonly string $field, string $message)
    {
        parent::__construct($message);
    }

    public static function forField(string $field, string $message): self
    {
        return new self($field, $message);
    }

    public function render(): JsonResponse
    {
        return new JsonResponse(
            ['message' => $this->getMessage(), 'errors' => [$this->field => [$this->getMessage()]]],
            JsonResponse::HTTP_UNPROCESSABLE_ENTITY,
        );
    }
}
