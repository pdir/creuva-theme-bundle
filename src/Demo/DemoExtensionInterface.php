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
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Extends the demo import and export of Creuva, e.g. by a shop (Creuva
 * Isotope bundle): own demos, own data next to the pages (products, shop
 * configuration …), references to this data in the definition
 * ("<type>:<key>"), the export of this data and an own section on the
 * styleguide page. Extend AbstractDemoExtension and override what is needed.
 */
#[AutoconfigureTag(self::TAG)]
interface DemoExtensionInterface
{
    public const TAG = 'creuva.demo_extension';

    /**
     * Demos of the extension.
     *
     * @return array<string, string> demo name ([a-z0-9-]) => directory with demo.yaml and files/
     */
    public function getDemoDirectories(): array;

    /**
     * Whether the extension imports or exports parts of this definition.
     *
     * @param array<string, mixed> $definition
     */
    public function supports(array $definition): bool;

    /**
     * Reference types the extension adds with DemoImporter::addReference(),
     * e.g. "iso_config" for "iso_config:standard".
     *
     * @return list<string>
     */
    public function getReferenceTypes(): array;

    /**
     * Changes of the database schema before the import (outside the transaction,
     * DDL statements end it in MySQL), e.g. columns of product attributes.
     *
     * @param array<string, mixed> $definition
     *
     * @return list<string> warnings
     */
    public function prepareSchema(array $definition): array;

    /**
     * Imports the own data after the pages and before the modules, so modules and
     * content elements can refer to it; the page references ("page:<alias>") are
     * resolved already.
     *
     * @param array<string, mixed> $definition
     */
    public function importData(array $definition, DemoImporter $importer, int $rootId, int $themeId): void;

    /**
     * Last step of the import, after the page layout has been created.
     *
     * @param array<string, mixed> $definition
     */
    public function finishImport(array $definition, DemoImporter $importer, InstallResult $result, int $rootId): void;

    /**
     * Directory with a styleguide.yaml whose articles are added to the styleguide
     * page (same syntax as styleguide/styleguide.yaml), null for none.
     */
    public function getStyleguideDirectory(): string|null;

    /**
     * Registers the references the styleguide section needs (e.g. the existing
     * shop configuration of the website). Returns false to skip the section,
     * e.g. if the website has no shop.
     */
    public function prepareStyleguide(DemoImporter $importer, int $rootId): bool;

    /**
     * Fields with IDs of own records or pages, per reference type, e.g.
     * ['page' => ['iso_cart_jumpTo'], 'iso_config' => ['iso_config_id']].
     * Records of own types must be registered in prepareExport().
     *
     * @return array<string, list<string>>
     */
    public function getExportReferenceFields(): array;

    /**
     * Assigns the keys of the own records before the pages and modules are
     * exported (DemoExporter::setReferenceKeys()).
     */
    public function prepareExport(DemoExporter $exporter, int $rootId): void;

    /**
     * Additional sections of the definition, e.g. ['isotope' => […]].
     *
     * @return array<string, mixed>
     */
    public function export(DemoExporter $exporter, int $rootId): array;
}
