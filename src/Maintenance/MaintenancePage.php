<?php

declare(strict_types=1);

/*
 * Creuva theme bundle for Contao Open Source CMS
 *
 * Copyright (C) pdir GmbH <develop@pdir.dev>
 */

namespace Pdir\CreuvaThemeBundle\Maintenance;

use Contao\Config;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\FilesModel;
use Contao\LayoutModel;
use Contao\PageModel;
use Contao\StringUtil;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Pdir\CreuvaThemeBundle\Design\DesignResolver;
use Pdir\CreuvaThemeBundle\Design\FaviconResolver;
use Symfony\Component\Asset\Packages;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Data of the Creuva maintenance page (contao/templates/error/service_unavailable.html.twig).
 *
 * Contao renders the template in two cases:
 *
 * - maintenance mode of a website root: per request, the page is known
 * - system maintenance mode (contao:maintenance-mode, Contao Manager): once on
 *   the command line into var/maintenance.html, which is then delivered as a
 *   static file – also while the vendor directory is being updated. Without a
 *   request the first published website root is used, and the CSS is inlined.
 *
 * Returns null if the website does not use the Creuva page layout, then the
 * template falls back to the maintenance page of Contao.
 */
class MaintenancePage
{
    public const LAYOUT_TEMPLATE = 'page/layout/creuva';

    private const FONTS = ['plus-jakarta-sans.woff2', 'fraunces.woff2'];

    /**
     * @var array<string, mixed>|false|null
     */
    private array|false|null $data = null;

    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly RequestStack $requestStack,
        private readonly Connection $connection,
        private readonly DesignResolver $designResolver,
        private readonly Packages $packages,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
        private readonly string $stylesheet = __DIR__.'/../../public/maintenance.css',
    ) {
    }

    /**
     * @return array{locale: string, title: string, design: array<string, mixed>, logo: array{path: string, text: string}|null, email: string|null, favicon: string|null, faviconSvg: string|null, css: string}|null
     */
    public function resolve(): array|null
    {
        if (null === $this->data) {
            try {
                $this->data = $this->build() ?? false;
            } catch (\Throwable) {
                // Never break the maintenance page, fall back to the one of Contao
                $this->data = false;
            }
        }

        return $this->data ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function build(): array|null
    {
        $this->framework->initialize();

        if (!$page = $this->findPage()) {
            return null;
        }

        $page->loadDetails();

        $layout = $this->framework->getAdapter(LayoutModel::class)->findById($page->layout);

        if (null === $layout || 'modern' !== $layout->type || self::LAYOUT_TEMPLATE !== $layout->template) {
            return null;
        }

        $css = $this->getCss();

        if (null === $css) {
            return null;
        }

        $rootPage = $this->framework->getAdapter(PageModel::class)->findById($page->rootId) ?? $page;
        $title = (string) ($rootPage->pageTitle ?: $rootPage->title);
        $email = (string) ($rootPage->adminEmail ?: $this->framework->getAdapter(Config::class)->get('adminEmail'));

        if ($email && str_contains($email, '<')) {
            [, $email] = StringUtil::splitFriendlyEmail($email);
        }

        [$favicon, $faviconSvg] = $this->getFavicons($rootPage);

        return [
            'locale' => (string) ($page->language ?: 'en'),
            'title' => $title,
            'design' => $this->designResolver->resolve($page->row(), $layout->row()),
            'logo' => $this->getLogo($layout),
            // Encoded like on the maintenance page of Contao (spam protection)
            'email' => $email ? StringUtil::encodeEmail($email) : null,
            'favicon' => $favicon,
            'faviconSvg' => $faviconSvg,
            'css' => $css,
        ];
    }

    /**
     * Page of the current request (maintenance mode of a website root) or, on the
     * command line, the first published website root (fallback language first).
     */
    private function findPage(): PageModel|null
    {
        $page = $this->requestStack->getMainRequest()?->attributes->get('pageModel');

        if ($page instanceof PageModel) {
            return $page;
        }

        $id = $this->connection->fetchOne(
            "SELECT id FROM tl_page WHERE type = 'root' AND published = '1' ORDER BY dns = '' DESC, fallback DESC, sorting",
        );

        return $id ? $this->framework->getAdapter(PageModel::class)->findById((int) $id) : null;
    }

    /**
     * Logo and logo text of the Creuva header module in the page layout (or of
     * the brand module, e.g. in the footer).
     *
     * @return array{path: string, text: string}|null
     */
    private function getLogo(LayoutModel $layout): array|null
    {
        $ids = [];

        foreach (StringUtil::deserialize($layout->modules, true) as $module) {
            if (($module['enable'] ?? false) && is_numeric($module['mod'] ?? null) && (int) $module['mod'] > 0) {
                $ids[] = (int) $module['mod'];
            }
        }

        if (!$ids) {
            return null;
        }

        $modules = $this->connection->fetchAllAssociative(
            "SELECT type, creuvaLogo, creuvaLogoText FROM tl_module WHERE id IN (?) AND type IN ('creuva_header', 'creuva_brand') ORDER BY type = 'creuva_header' DESC",
            [$ids],
            [ArrayParameterType::INTEGER],
        );

        foreach ($modules as $module) {
            if (!$module['creuvaLogo']) {
                continue;
            }

            $file = $this->framework->getAdapter(FilesModel::class)->findByUuid($module['creuvaLogo']);

            if (null !== $file && 'file' === $file->type && is_file($this->projectDir.'/'.$file->path)) {
                return [
                    'path' => $file->path.'?v='.filemtime($this->projectDir.'/'.$file->path),
                    'text' => (string) $module['creuvaLogoText'],
                ];
            }
        }

        return null;
    }

    /**
     * @return array{0: string|null, 1: string|null} favicon of the website root and its SVG version
     */
    private function getFavicons(PageModel $rootPage): array
    {
        if (!$rootPage->favicon) {
            return [null, null];
        }

        $file = $this->framework->getAdapter(FilesModel::class)->findByUuid($rootPage->favicon);

        if (null === $file || !is_file($this->projectDir.'/'.$file->path)) {
            return [null, null];
        }

        $svg = FaviconResolver::getSvgPath($file->path);

        return [$file->path, is_file($this->projectDir.'/'.$svg) ? $svg : null];
    }

    /**
     * public/maintenance.css (built from assets/scss/maintenance.scss) with
     * absolute URLs of the web fonts, so it can be inlined.
     */
    private function getCss(): string|null
    {
        if (!is_file($this->stylesheet) || false === ($css = file_get_contents($this->stylesheet))) {
            return null;
        }

        foreach (self::FONTS as $font) {
            $url = $this->packages->getUrl($font, 'creuva_theme');
            $css = preg_replace('#url\(\s*["\']?(?:\./)?'.preg_quote($font, '#').'["\']?\s*\)#', 'url("'.$url.'")', $css) ?? $css;
        }

        // Never end the <style> element early
        return str_ireplace('</style', '<\/style', $css);
    }
}
