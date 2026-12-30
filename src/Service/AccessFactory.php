<?php

namespace AutomatioResearch\Service;

use AutomatioResearch\Access;
use Interop\Container\ContainerInterface;
use Laminas\ServiceManager\Factory\FactoryInterface;

class AccessFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $services, $requestedName, ?array $options = null)
    {
        return new Access($services->get('Omeka\Settings'), (string) ($services->get('Config')['automatio']['api_key'] ?? ''));
    }
}
