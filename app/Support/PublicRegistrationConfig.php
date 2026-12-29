<?php

namespace App\Support;

use App\Enums\UserRole;

readonly class PublicRegistrationConfig
{
    /**
     * @param  list<string>  $allowedRoleAliases
     */
    public function __construct(
        public string $view,
        public array $allowedRoleAliases,
        public UserRole $role,
        public string $redirectRoute,
        public string $nameRequiredMessage,
        public string $invalidRoleMessage,
        public string $successMessage,
        public string $unavailableMessage,
        public bool $requireMissingRole = false,
    ) {}
}
