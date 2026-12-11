<?php

declare(strict_types=1);

/*
 * Creuva theme bundle for Contao Open Source CMS
 *
 * Copyright (C) pdir GmbH <develop@pdir.dev>
 */

namespace Pdir\CreuvaThemeBundle\Demo;

use Pdir\CreuvaThemeBundle\Exporter\DemoExporter;
use Pdir\CreuvaThemeBundle\Installer\DemoImporter;
use Pdir\CreuvaThemeBundle\Installer\InstallResult;

/**
 * Demo extension that does nothing, override the methods that are needed.
 */
abstract class AbstractDemoExtension implements DemoExtensionInterface
{
    public function getDemoDirectories(): array
    {
        return [];
    }

    public function supports(array $definition): bool
    {
        return false;
    }

    public function getReferenceTypes(): array
    {
        return [];
    }

    public function prepareSchema(array $definition): array
    {
        return [];
    }

    public function importData(array $definition, DemoImporter $importer, int $rootId, int $themeId): void
    {
    }

    public function finishImport(array $definition, DemoImporter $importer, InstallResult $result, int $rootId): void
    {
    }

    public function getStyleguideDirectory(): string|null
    {
        return null;
    }

    public function prepareStyleguide(DemoImporter $importer, int $rootId): bool
    {
        return false;
    }

    public function getExportReferenceFields(): array
    {
        return [];
    }

    public function prepareExport(DemoExporter $exporter, int $rootId): void
    {
    }

    public function export(DemoExporter $exporter, int $rootId): array
    {
        return [];
    }
}
