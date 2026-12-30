<?php

namespace AutomatioResearch;

use Omeka\Permissions\Acl;
use Omeka\Settings\Settings;

/**
 * The key of the module and the roles that may spend its credits.
 */
class Access
{
    const KEY = 'automatioresearch_api_key';
    const ROLES = 'automatioresearch_roles';
    const DEFAULT_ROLES = [Acl::ROLE_EDITOR, Acl::ROLE_REVIEWER];

    /** @var Settings */
    private $settings;

    /** @var string */
    private $configKey;

    public function __construct(Settings $settings, string $configKey)
    {
        $this->settings = $settings;
        $this->configKey = trim($configKey);
    }

    public function key(): string
    {
        return $this->keyIsInConfigFile() ? $this->configKey : trim((string) $this->settings->get(self::KEY, ''));
    }

    public function keyIsInConfigFile(): bool
    {
        return $this->configKey !== '';
    }

    /** @return string[] Roles besides the two kinds of administrators, who may do everything in Omeka. */
    public function roles(): array
    {
        return (array) $this->settings->get(self::ROLES, self::DEFAULT_ROLES);
    }
}
