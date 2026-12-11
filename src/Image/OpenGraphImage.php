<?php

declare(strict_types=1);

/*
 * Creuva theme bundle for Contao Open Source CMS
 *
 * Copyright (C) pdir GmbH <develop@pdir.dev>
 */

namespace Pdir\CreuvaThemeBundle\Image;

use Contao\CoreBundle\Image\Studio\Studio;
use Contao\Image\PictureConfiguration;
use Contao\Image\PictureConfigurationItem;
use Contao\Image\ResizeConfiguration;
use Contao\StringUtil;
use Contao\Validator;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DbalException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Path;
use Symfony\Contracts\Service\ResetInterface;
use Pdir\CreuvaThemeBundle\OpenGraph\OpenGraphArticle;

/**
 * Image for the link preview of a page (Open Graph), in this order:
 *
 *  0. an image set by the content of the page, e.g. the product image of a
 *     product reader (Twig function creuva_og_image(), see prefer())
 *  1. the image of the news shown by a news reader
 *  2. the first hero, page header, image or element with an image in the main column,
 *     also inside element groups and other nested elements
 *  3. the preview image of the website root (creuvaOgImage)
 *
 * SVG files are skipped, social networks do not show them. WebP, AVIF and GIF
 * files are converted to PNG, not every network shows them.
 */
class OpenGraphImage implements ResetInterface
{
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    private const RASTER_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'avif', 'gif'];

    /**
     * @var array{image: string, alt: string|null}|null
     */
    private array|null $preferred = null;

    public function __construct(
        private readonly Connection $connection,
        private readonly Studio $studio,
        private readonly OpenGraphArticle $article,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    /**
     * Image for the link preview of the current page, set by its content before
     * the page layout is rendered (e.g. by the product reader of a shop): a
     * path relative to the project directory ("isotope/k/kerze.jpg") or the
     * UUID of a file. Raster images only, others are ignored.
     */
    public function prefer(string|null $image, string|null $alt = null): void
    {
        if (null !== $image && '' !== $image) {
            $this->preferred = ['image' => $image, 'alt' => $alt];
        }
    }

    public function reset(): void
    {
        $this->preferred = null;
    }

    /**
     * @param array<string, mixed> $page page data of the page layout
     *
     * @return array{src: string, width: int, height: int, alt: string}|null
     */
    public function resolve(array $page): array|null
    {
        $alt = null;
        $path = null;

        if (null !== ($preferred = $this->resolvePreferred())) {
            [$extension, $uuid, $path, $alt] = $preferred;
        } elseif (null !== ($extension = $this->rasterExtension($uuid = $this->article->getImageUuid()))) {
            $alt = $this->article->getImageAlt();
        } elseif (null === ($extension = $this->rasterExtension($uuid = $this->findInContent((int) ($page['id'] ?? 0))))) {
            if (null === ($extension = $this->rasterExtension($uuid = $this->rootImage((int) ($page['rootId'] ?? 0))))) {
                return null;
            }
        }

        // 1200 × 630 px, JPEG stays JPEG, everything else becomes PNG
        $size = (new PictureConfiguration())
            ->setSize((new PictureConfigurationItem())->setResizeConfig(
                (new ResizeConfiguration())->setWidth(self::WIDTH)->setHeight(self::HEIGHT)->setMode(ResizeConfiguration::MODE_CROP),
            ))
            ->setFormats([$extension => [\in_array($extension, ['jpg', 'jpeg'], true) ? $extension : 'png']])
        ;

        $builder = $this->studio->createFigureBuilder();
        $builder = null !== $path ? $builder->fromPath($path) : $builder->fromUuid((string) $uuid);

        $figure = $builder
            ->setSize($size)
            ->buildIfResourceExists()
        ;

        if (null === $figure) {
            return null;
        }

        $img = $figure->getImage()->getImg();

        return [
            'src' => $figure->getImage()->getImageSrc(),
            'width' => (int) ($img['width'] ?? self::WIDTH),
            'height' => (int) ($img['height'] ?? self::HEIGHT),
            'alt' => $alt ?? ($figure->hasMetadata() ? (string) $figure->getMetadata()->getAlt() : ''),
        ];
    }

    /**
     * Image set with prefer(): [extension, UUID, absolute path, alt text], either
     * the UUID or the path is null.
     *
     * @return array{0: string, 1: string|null, 2: string|null, 3: string|null}|null
     */
    private function resolvePreferred(): array|null
    {
        if (null === $this->preferred) {
            return null;
        }

        ['image' => $image, 'alt' => $alt] = $this->preferred;

        if (Validator::isUuid($image)) {
            $uuid = Validator::isBinaryUuid($image) ? StringUtil::binToUuid($image) : $image;

            return null !== ($extension = $this->rasterExtension($uuid)) ? [$extension, $uuid, null, $alt] : null;
        }

        $path = Path::join($this->projectDir, rawurldecode(ltrim($image, '/')));
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        // Only raster images inside the project directory
        if (!\in_array($extension, self::RASTER_EXTENSIONS, true) || !Path::isBasePath($this->projectDir, $path) || !is_file($path)) {
            return null;
        }

        return [$extension, null, $path, $alt];
    }

    /**
     * First visible element with a raster image in the main column, in the
     * order of the articles and elements (nested elements at the position of
     * their parent element).
     */
    private function findInContent(int $pageId): string|null
    {
        $now = time();
        $extensions = implode(', ', array_map(fn (string $extension) => $this->connection->quote($extension), self::RASTER_EXTENSIONS));

        try {
            $uuid = $this->connection->fetchOne(
                <<<SQL
                    WITH RECURSIVE elements AS (
                        SELECT c.id, c.type, c.singleSRC, c.addImage,
                            CAST(CONCAT(LPAD(a.sorting, 10, '0'), '.', LPAD(c.sorting, 10, '0')) AS CHAR(1000)) AS position
                        FROM tl_content c
                        INNER JOIN tl_article a ON a.id = c.pid AND c.ptable = 'tl_article'
                        WHERE a.pid = :page
                            AND a.inColumn = 'main'
                            AND a.published = '1'
                            AND (a.start = '' OR a.start <= :now)
                            AND (a.stop = '' OR a.stop > :now)
                            AND c.invisible != '1'
                            AND (c.start = '' OR c.start <= :now)
                            AND (c.stop = '' OR c.stop > :now)
                        UNION ALL
                        SELECT c.id, c.type, c.singleSRC, c.addImage,
                            CONCAT(e.position, '.', LPAD(c.sorting, 10, '0'))
                        FROM tl_content c
                        INNER JOIN elements e ON e.id = c.pid AND c.ptable = 'tl_content'
                        WHERE c.invisible != '1'
                            AND (c.start = '' OR c.start <= :now)
                            AND (c.stop = '' OR c.stop > :now)
                    )
                    SELECT e.singleSRC
                    FROM elements e
                    INNER JOIN tl_files f ON f.uuid = e.singleSRC
                    WHERE (e.type IN ('creuva_hero', 'creuva_page_header', 'image') OR e.addImage = '1')
                        AND f.type = 'file'
                        AND LOWER(f.extension) IN ($extensions)
                    ORDER BY e.position
                    LIMIT 1
                    SQL,
                ['page' => $pageId, 'now' => $now],
            );
        } catch (DbalException) {
            // The database has not been migrated yet
            return null;
        }

        return \is_string($uuid) && '' !== $uuid ? StringUtil::binToUuid($uuid) : null;
    }

    private function rootImage(int $rootId): string|null
    {
        try {
            $uuid = $this->connection->fetchOne('SELECT creuvaOgImage FROM tl_page WHERE id = ?', [$rootId]);
        } catch (DbalException) {
            return null;
        }

        return \is_string($uuid) && 16 === \strlen($uuid) ? StringUtil::binToUuid($uuid) : null;
    }

    /**
     * Returns the file extension if the UUID belongs to a raster image in the
     * file manager.
     */
    private function rasterExtension(string|null $uuid): string|null
    {
        if (null === $uuid) {
            return null;
        }

        $extension = $this->connection->fetchOne("SELECT LOWER(extension) FROM tl_files WHERE uuid = ? AND type = 'file'", [StringUtil::uuidToBin($uuid)]);

        return \in_array($extension, self::RASTER_EXTENSIONS, true) ? $extension : null;
    }
}
