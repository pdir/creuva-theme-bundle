<?php

declare(strict_types=1);

/*
 * Creuva theme bundle for Contao Open Source CMS
 *
 * Copyright (C) pdir GmbH <develop@pdir.dev>
 */

namespace Pdir\CreuvaThemeBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Offers the modules and content elements of the same theme for the right side
 * of the header (without layout modules like the header, footer columns or
 * navigations).
 */
#[AsCallback(table: 'tl_module', target: 'fields.creuvaHeaderModules.options')]
class HeaderModulesOptionsListener
{
    private const EXCLUDED_TYPES = ['creuva_header', 'creuva_brand', 'creuva_style_switcher', 'creuva_logos', 'navigation', 'customnav', 'sitemap', 'html'];

    public function __construct(
        private readonly Connection $connection,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function __invoke(DataContainer|null $dc = null): array
    {
        $record = $dc?->getCurrentRecord() ?? [];

        $themeId = (int) ($record['pid'] ?? 0);

        $modules = $this->connection->fetchAllKeyValue(
            'SELECT id, name FROM tl_module WHERE pid = ? AND id != ? AND type NOT IN (?) ORDER BY name',
            [$themeId, (int) ($record['id'] ?? 0), self::EXCLUDED_TYPES],
            [ParameterType::INTEGER, ParameterType::INTEGER, ArrayParameterType::STRING],
        );

        $options = array_map('strval', $modules);

        // Content elements of the theme (e.g. the Isotope cart with the template
        // "content_element/iso_cart/creuva_header"), stored as "content-<id>"
        foreach ($this->connection->fetchAllAssociative("SELECT id, type, jsonData FROM tl_content WHERE ptable = 'tl_theme' AND pid = ? ORDER BY sorting", [$themeId]) as $element) {
            $json = json_decode((string) $element['jsonData'], true);
            $name = \is_array($json) && !empty($json['name']) ? (string) $json['name'] : (string) $element['type'];

            $options['content-'.$element['id']] = \sprintf('%s (%s %d)', $name, $this->translator->trans('MSC.creuvaThemeElement', [], 'contao_default'), $element['id']);
        }

        return $options;
    }
}
