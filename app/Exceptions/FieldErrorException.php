<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * A domain error tied to one input field.
 *
 * Rendered in the same JSON shape as Laravel validation errors (422), so the
 * frontend handles both the same way.
 */
abstract class FieldErrorException extends RuntimeException
{
    final protected function __construct(private readonly string $field, string $message)
    {
        parent::__construct($message);
    }

    public function field(): string
    {
        return $this->field;
    }

    public function render(): JsonResponse
    {
        return new JsonResponse(
            ['message' => $this->getMessage(), 'errors' => [$this->field => [$this->getMessage()]]],
            JsonResponse::HTTP_UNPROCESSABLE_ENTITY,
        );
    }
}
