<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Mappers\HomeImprovementsMapperInterface;
use App\Entities\HomeImprovement;
use App\Exceptions\InvalidChoiceException;

/**
 * The home improvements list: offered in the enquiry form's dropdown and as
 * a business's type.
 */
final readonly class HomeImprovementService
{
    public function __construct(private HomeImprovementsMapperInterface $homeImprovements)
    {
    }

    /**
     * @return list<HomeImprovement>
     */
    public function all(): array
    {
        return $this->homeImprovements->findAll();
    }

    /**
     * The home improvement picked in a form, or a field error on $field.
     *
     * @throws InvalidChoiceException
     */
    public function choose(int $id, string $field): HomeImprovement
    {
        return $this->homeImprovements->find($id)
            ?? throw InvalidChoiceException::for($field, 'Choose an option from the list.');
    }
}
