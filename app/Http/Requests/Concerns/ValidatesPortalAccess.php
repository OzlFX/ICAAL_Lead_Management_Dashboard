<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Auth\PortalAccess;
use App\Enums\PortalType;
use App\Enums\RoleType;

/**
 * The "access" input shared by the add-user and change-access forms:
 *
 *   "access": [{"portal": "management", "role": "super-admin"}, …]
 *
 * At least one portal, each portal at most once.
 *
 * @mixin \Illuminate\Foundation\Http\FormRequest
 */
trait ValidatesPortalAccess
{
    /**
     * @return array<string, list<mixed>>
     */
    protected function accessRules(): array
    {
        return [
            'access' => ['required', 'array', 'min:1'],
            'access.*' => ['required', 'array:portal,role'],
            'access.*.portal' => ['required', 'string', 'distinct', 'in:' . implode(',', PortalType::slugs())],
            'access.*.role' => ['required', 'string', 'in:' . implode(',', RoleType::slugs())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'access.required' => 'Give the user access to at least one portal.',
            'access.min' => 'Give the user access to at least one portal.',
            'access.*.portal.distinct' => 'Each portal can only be listed once.',
        ];
    }

    /**
     * The validated access as value objects.
     *
     * @return non-empty-list<PortalAccess>
     */
    public function portalAccess(): array
    {
        /** @var non-empty-list<array{portal: string, role: string}> $rows */
        $rows = $this->validated('access');

        return array_map(
            static fn (array $row): PortalAccess => new PortalAccess(
                PortalType::fromSlug($row['portal']) ?? throw new \LogicException('Validated portal.'),
                RoleType::fromSlug($row['role']) ?? throw new \LogicException('Validated role.'),
            ),
            $rows,
        );
    }
}
