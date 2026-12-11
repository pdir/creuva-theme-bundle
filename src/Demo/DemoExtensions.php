<?php

declare(strict_types=1);

/*
 * Creuva theme bundle for Contao Open Source CMS
 *
 * Copyright (C) pdir GmbH <develop@pdir.dev>
 */

namespace Pdir\CreuvaThemeBundle\Demo;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * The registered demo extensions (services tagged "creuva.demo_extension").
 */
class DemoExtensions
{
    /**
     * @var list<DemoExtensionInterface>
     */
    private readonly array $extensions;

    /**
     * @param iterable<DemoExtensionInterface> $extensions
     */
    public function __construct(#[AutowireIterator(DemoExtensionInterface::TAG)] iterable $extensions = [])
    {
        $this->extensions = [...$extensions];
    }

    /**
     * @return list<DemoExtensionInterface>
     */
    public function all(): array
    {
        return $this->extensions;
    }

    /**
     * Extensions that import or export parts of the definition.
     *
     * @param array<string, mixed> $definition
     *
     * @return list<DemoExtensionInterface>
     */
    public function supporting(array $definition): array
    {
        return array_values(array_filter($this->extensions, static fn (DemoExtensionInterface $e): bool => $e->supports($definition)));
    }

    /**
     * @return array<string, string> demo name => directory
     */
    public function getDemoDirectories(): array
    {
        $dirs = [];

        foreach ($this->extensions as $extension) {
            $dirs += $extension->getDemoDirectories();
        }

        return $dirs;
    }

    /**
     * @return list<string>
     */
    public function getReferenceTypes(): array
    {
        return array_values(array_unique(array_merge([], ...array_map(static fn (DemoExtensionInterface $e): array => $e->getReferenceTypes(), $this->extensions))));
    }
}
