<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Thrown by a mapper's findOrFail(). Rendered as a JSON 404.
 */
final class EntityNotFoundException extends RuntimeException
{
    public static function for(string $entityClass, int|string $id): self
    {
        return new self(sprintf('%s #%s was not found.', class_basename($entityClass), $id));
    }

    public function render(): JsonResponse
    {
        return new JsonResponse(['message' => $this->getMessage()], JsonResponse::HTTP_NOT_FOUND);
    }
}
