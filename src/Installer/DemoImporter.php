<?php

declare(strict_types=1);

/*
 * Creuva theme bundle for Contao Open Source CMS
 *
 * Copyright (C) pdir GmbH <develop@pdir.dev>
 */

namespace Pdir\CreuvaThemeBundle\Installer;

use Contao\CoreBundle\Filesystem\VirtualFilesystemInterface;
use Pdir\CreuvaThemeBundle\Demo\DemoExtensions;
use Doctrine\DBAL\Connection;
use Imagine\Image\ImagineInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Yaml;

/**
 * Imports a demo site (pages, articles, content elements, news, forms, files)
 * from a YAML definition in demo/<name>/demo.yaml or in a folder of the file
 * manager (files/<folder>/demo.yaml, with the demo files in files/<folder>/files).
 *
 * Values in the definition are resolved as follows:
 *
 *   file:<path>          binary UUID of a demo file (multiSRC: list of file:…)
 *   page:<alias>         ID of a demo page
 *   module:<key>         ID of a demo front end module
 *   form:<key>           ID of a demo form
 *   news_archive:<key>   ID of a demo news archive
 *   calendar:<key>       ID of a demo event calendar
 *   image_size:<key>     ID of a demo image size ("size: image_size:card" is
 *                        short for ['', '', 'image_size:card'])
 *   content:<key>        ID of a content element of the theme ("themeElements")
 *   member_group:<key>   ID of a member group ("memberGroups", an existing group
 *                        with the same name is reused, e.g. for protected pages)
 *   <type>:<key>         records of demo extensions (DemoExtensionInterface),
 *                        e.g. iso_config:standard of the Creuva shop
 *   {csv: [ref, …]}      comma separated IDs (e.g. "1,4" of Isotope fields)
 *   fields without a column are stored in "jsonData" (virtual fields)
 *   date:<relative>      timestamp relative to the day of the import, e.g.
 *                        "date:+5 days 15:00" (events and news: "date: +5 days")
 *   headline: "Text"     headline as h2 (or {value: …, unit: h1})
 *   cssID: "classes"     CSS classes (or [id, classes])
 *   any other array      serialized
 *
 * Insert tags like {{link_url::kontakt}} can reference page aliases directly.
 */
class DemoImporter
{
    public const FILES_FOLDER = 'creuva-demo';

    /**
     * Folders created by Flysystem are private (0700) by default, which the web
     * server cannot read on many hosts; public means 0755.
     */
    private const WRITE_OPTIONS = ['directory_visibility' => 'public'];

    /**
     * Modern formats of the demo image sizes (if supported by the image
     * library); AVIF is left out, encoding it with GD is very slow.
     */
    private const IMAGE_FORMATS = ['webp'];

    /**
     * @var array<string, array<string, int|string>> type => key => ID/UUID
     */
    private array $refs = [];

    /**
     * @var list<string>
     */
    private array $warnings = [];

    private string $demoDir = '';

    /**
     * @var array<string, array<string, bool>> table => column => exists
     */
    private array $columns = [];

    private int|null $author = null;

    public function __construct(
        private readonly Connection $connection,
        #[Autowire(service: 'contao.filesystem.virtual.files')]
        private readonly VirtualFilesystemInterface $filesStorage,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
        #[Autowire(param: 'contao.upload_path')]
        private readonly string $uploadPath,
        private readonly CssStyleValues $cssStyleValues,
        #[Autowire(service: 'contao.image.imagine')]
        private readonly ImagineInterface $imagine,
        private readonly DemoExtensions $extensions = new DemoExtensions(),
    ) {
    }

    /**
     * Applies the root page settings of the demo (e.g. date formats). Call it after
     * importPages(), references to pages ("page:<alias>") are resolved then.
     *
     * @param array<string, mixed> $definition
     */
    public function configureRootPage(array $definition, int $rootId): void
    {
        if ($data = $this->resolveRow($definition['root'] ?? [])) {
            $this->connection->update('tl_page', $data, ['id' => $rootId]);
        }
    }

    /**
     * @return array<string, string> demo name => title
     */
    public function getAvailableDemos(): array
    {
        $demos = [];

        foreach (glob($this->getDemoRoot().'/*/demo.yaml') ?: [] as $file) {
            $definition = Yaml::parseFile($file);
            $demos[basename(\dirname($file))] = (string) ($definition['title'] ?? basename(\dirname($file)));
        }

        // Demos of extensions, e.g. the shop of the Creuva Isotope bundle
        foreach ($this->extensions->getDemoDirectories() as $name => $dir) {
            if (!isset($demos[$name]) && is_file($dir.'/demo.yaml')) {
                $definition = Yaml::parseFile($dir.'/demo.yaml');
                $demos[$name] = (string) ($definition['title'] ?? $name);
            }
        }

        ksort($demos);

        return $demos;
    }

    /**
     * Returns whether the demo is a folder in the file manager ("files/<folder>")
     * instead of a demo of the bundle.
     */
    public function isLocalDemo(string $demo): bool
    {
        return str_contains($demo, '/');
    }

    /**
     * @return array<string, mixed>
     */
    public function load(string $demo): array
    {
        return Yaml::parseFile($this->getDemoDir($demo).'/demo.yaml');
    }

    /**
     * Returns the directory of a demo of the bundle ("standard") or of a folder
     * in the file manager ("files/my-demo").
     *
     * @throws \InvalidArgumentException
     */
    public function getDemoDir(string $demo): string
    {
        if (!$this->isLocalDemo($demo)) {
            $dir = $this->getDemoRoot().'/'.$demo;

            if (!is_dir($dir) && isset($this->extensions->getDemoDirectories()[$demo])) {
                $dir = $this->extensions->getDemoDirectories()[$demo];
            }

            if (!preg_match('/^[a-z0-9-]+$/', $demo) || !is_file($dir.'/demo.yaml')) {
                throw new \InvalidArgumentException(\sprintf('Unknown demo "%s" (available: %s, or a folder like "%s/my-demo").', $demo, implode(', ', array_keys($this->getAvailableDemos())), $this->uploadPath));
            }

            return $dir;
        }

        $uploadDir = realpath($this->projectDir.'/'.$this->uploadPath);
        $path = str_replace('\\', '/', $demo);

        // Relative to the project directory (e.g. "files/my-demo")
        if (!str_starts_with($path, '/') && !preg_match('#^[A-Za-z]:/#', $path)) {
            $path = $this->projectDir.'/'.$path;
        }

        $dir = realpath($path);

        if (false === $uploadDir || false === $dir || !str_starts_with($dir.'/', $uploadDir.'/') || $dir === $uploadDir) {
            throw new \InvalidArgumentException(\sprintf('The demo folder "%s" does not exist or is not inside the "%s" directory.', $demo, $this->uploadPath));
        }

        if (str_starts_with($dir.'/', $uploadDir.'/'.self::FILES_FOLDER.'/')) {
            throw new \InvalidArgumentException(\sprintf('The demo folder must not be inside "%s/%s" (it is deleted by creuva:reset).', $this->uploadPath, self::FILES_FOLDER));
        }

        if (!is_file($dir.'/demo.yaml')) {
            throw new \InvalidArgumentException(\sprintf('The folder "%s" does not contain a demo.yaml file.', $demo));
        }

        return $dir;
    }

    /**
     * Name of the demo, used for the folder files/creuva-demo/<name>.
     */
    public function getDemoName(string $demo): string
    {
        if (!$this->isLocalDemo($demo)) {
            return $demo;
        }

        $name = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', basename($this->getDemoDir($demo))), '-'));

        return 'local-'.($name ?: 'demo');
    }

    /**
     * Copies the demo files to the file manager.
     *
     * @param array<string, mixed> $definition
     */
    public function prepare(string $demo, array $definition, string $language = 'de'): void
    {
        $this->prepareDirectory($this->getDemoDir($demo), $this->getFilesFolder($demo, $definition), $definition, $language);
    }

    /**
     * Same as prepare() for a definition outside the demo folder (e.g. the
     * styleguide), with its files in <dir>/files.
     *
     * @param string               $filesFolder target in the file manager (relative to the upload path)
     * @param array<string, mixed> $definition
     */
    public function prepareDirectory(string $dir, string $filesFolder, array $definition, string $language = 'de', bool $reset = true): void
    {
        if ($reset) {
            $this->refs = [];
            $this->warnings = [];
        }

        $this->demoDir = $dir;

        $this->importFiles($filesFolder);

        // File metadata (alt texts, titles for downloads)
        foreach ($definition['files'] ?? [] as $path => $meta) {
            if (!isset($this->refs['file'][$path])) {
                continue;
            }

            $this->connection->update(
                'tl_files',
                ['meta' => serialize([$language => $meta + ['title' => '', 'alt' => '', 'link' => '', 'caption' => '']])],
                ['uuid' => $this->refs['file'][$path]],
            );
        }
    }

    /**
     * Creates the image sizes of the demo (tl_image_size with the media queries
     * of tl_image_size_item in "items") in the theme.
     *
     * @param array<string, mixed> $definition
     *
     * @return array<string, int> key => image size ID
     */
    public function importImageSizes(array $definition, int $themeId, bool $reuseExisting = false): array
    {
        foreach ($definition['imageSizes'] ?? [] as $key => $size) {
            $existing = $reuseExisting ? $this->connection->fetchOne('SELECT id FROM tl_image_size WHERE pid = ? AND name = ?', [$themeId, (string) ($size['name'] ?? '')]) : false;

            $this->refs['image_size'][(string) $key] = false !== $existing ? (int) $existing : $this->importImageSize($size, $themeId);
        }

        return $this->refs['image_size'] ?? [];
    }

    /**
     * Creates an image size (e.g. the default logo size of the installer).
     *
     * @param array<string, mixed> $size
     */
    public function importImageSize(array $size, int $themeId): int
    {
        $items = $size['items'] ?? [];
        unset($size['items']);

        // Modern image formats for JPEG and PNG images ("formats: [webp]" by
        // default, "formats: []" for none), only if the image library supports them
        $size['formats'] = $this->getFormats((array) ($size['formats'] ?? self::IMAGE_FORMATS));

        $id = $this->insert('tl_image_size', ($this->resolveRow($size) ?? []) + ['pid' => $themeId]);

        foreach (array_values($items) as $i => $item) {
            $this->insert('tl_image_size_item', ($this->resolveRow($item) ?? []) + ['pid' => $id, 'sorting' => ($i + 1) * 128]);
        }

        return $id;
    }

    /**
     * Returns the value of tl_image_size.formats for the given target formats
     * (e.g. "webp"), in the format of the options in the back end.
     *
     * @param array<string> $targets
     */
    private function getFormats(array $targets): string
    {
        $formats = [];

        foreach ($targets as $target) {
            if (!$this->imagine->getDriverInfo()->isFormatSupported((string) $target)) {
                continue;
            }

            $formats[] = "jpg:jpg,$target;jpeg:jpeg,$target";
            $formats[] = "png:png,$target";
        }

        return $formats ? serialize($formats) : '';
    }

    /**
     * Creates the page tree below the given root page.
     *
     * @param array<string, mixed> $definition
     *
     * @return array<string, int> alias => page ID
     */
    public function importPages(array $definition, int $rootId, int $sortingOffset = 0): array
    {
        // Before the pages, protected pages refer to them
        $this->importMemberGroups($definition);
        $this->importPageTree($definition['pages'] ?? [], $rootId, $sortingOffset);

        return $this->refs['page'] ?? [];
    }

    /**
     * Creates forms, news archives and front end modules (they refer to pages).
     *
     * @param array<string, mixed> $definition
     *
     * @return array<int, string> module ID => name
     */
    public function importModules(array $definition, int $themeId): array
    {
        foreach ($definition['forms'] ?? [] as $key => $form) {
            $this->importForm((string) $key, $form);
        }

        $hasNews = $this->tableExists('tl_news');

        foreach ($definition['news'] ?? [] as $key => $archive) {
            if (!$hasNews) {
                $this->warnings[] = 'The news bundle is not installed, the demo news have been skipped.';
                break;
            }

            $this->importNewsArchive((string) $key, $archive);
        }

        $hasEvents = $this->tableExists('tl_calendar_events');

        foreach ($definition['events'] ?? [] as $key => $calendar) {
            if (!$hasEvents) {
                $this->warnings[] = 'The calendar bundle is not installed, the demo events have been skipped.';
                break;
            }

            $this->importEventCalendar((string) $key, $calendar);
        }

        $modules = [];

        foreach ($definition['modules'] ?? [] as $key => $module) {
            $data = $this->resolveRow($module);

            if (null === $data) {
                continue;
            }

            $id = $this->insert('tl_module', $data + ['pid' => $themeId]);
            $this->refs['module'][$key] = $id;
            $modules[$id] = (string) $data['name'];
        }

        return $modules;
    }

    /**
     * Creates the content elements of the theme ("themeElements", e.g. a cart in
     * the header), referenced as "content:<key>" in the header and layout slots.
     *
     * @param array<string, mixed> $definition
     */
    public function importThemeElements(array $definition, int $themeId): void
    {
        $i = 0;

        foreach ($definition['themeElements'] ?? [] as $key => $element) {
            // Nested elements, e.g. the announcements of an announcement bar
            $children = $element['children'] ?? [];
            unset($element['children']);

            if (null === ($data = $this->resolveRow($element))) {
                continue;
            }

            $this->refs['content'][(string) $key] = $this->insert('tl_content', $data + ['pid' => $themeId, 'ptable' => 'tl_theme', 'sorting' => ++$i * 128]);

            if ($children) {
                $this->importElements($children, $this->refs['content'][(string) $key], 'tl_content');
            }
        }
    }

    /**
     * Creates the articles and content elements of all pages and news.
     *
     * @param array<string, mixed> $definition
     */
    public function importContent(array $definition): void
    {
        $this->importArticles($definition['pages'] ?? []);

        foreach ($definition['news'] ?? [] as $archive) {
            foreach ($archive['items'] ?? [] as $item) {
                if (!isset($item['alias'], $this->refs['news'][$item['alias']])) {
                    continue;
                }

                $this->importElements($item['elements'] ?? [], $this->refs['news'][$item['alias']], 'tl_news');
            }
        }

        foreach ($definition['events'] ?? [] as $calendar) {
            foreach ($calendar['items'] ?? [] as $item) {
                if (!isset($item['alias'], $this->refs['event'][$item['alias']])) {
                    continue;
                }

                $this->importElements($item['elements'] ?? [], $this->refs['event'][$item['alias']], 'tl_calendar_events');
            }
        }
    }

    /**
     * @return list<string>
     */
    public function getWarnings(): array
    {
        return array_values(array_unique($this->warnings));
    }

    public function resolvePage(string $alias): int|null
    {
        return $this->refs['page'][$alias] ?? null;
    }

    /**
     * Registers a record of a demo extension, so the definition can refer to it
     * with "<type>:<key>" (the type has to be returned by getReferenceTypes()).
     */
    public function addReference(string $type, string $key, int|string $value): void
    {
        $this->refs[$type][$key] = $value;
    }

    public function getReference(string $type, string $key): int|string|null
    {
        return $this->refs[$type][$key] ?? null;
    }

    /**
     * @return array<string, int|string> key => ID/UUID
     */
    public function getReferences(string $type): array
    {
        return $this->refs[$type] ?? [];
    }

    public function addWarning(string $warning): void
    {
        $this->warnings[] = $warning;
    }

    /**
     * Directory of the definition that is being imported (e.g. for own files of
     * a demo extension next to the "files" folder).
     */
    public function getCurrentDirectory(): string
    {
        return $this->demoDir;
    }

    /**
     * Resolves the values of a record like the importer does for pages and
     * content elements (references, headlines, booleans, arrays); null if a
     * reference cannot be resolved (with a warning).
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>|null
     */
    public function resolveRecord(array $row): array|null
    {
        return $this->resolveRow($row);
    }

    /**
     * Inserts a record (values as returned by resolveRecord()), with tstamp.
     *
     * @param array<string, mixed> $data
     */
    public function insertRecord(string $table, array $data): int
    {
        return $this->insert($table, $data);
    }

    /**
     * Adds the articles of a definition to an existing page, e.g. the section of
     * an extension on the styleguide page (call importModules() before).
     *
     * @param list<array<string, mixed>> $articles
     */
    public function importArticlesInto(int $pageId, array $articles, string $alias): void
    {
        $sorting = (int) $this->connection->fetchOne('SELECT MAX(sorting) FROM tl_article WHERE pid = ?', [$pageId]);

        foreach ($articles as $i => $article) {
            $elements = $article['elements'] ?? [];
            unset($article['elements']);

            $data = $this->resolveRow($article) ?? [];
            $data += [
                'pid' => $pageId,
                'sorting' => $sorting + ($i + 1) * 128,
                'inColumn' => 'main',
                'author' => $this->getAuthor(),
                'published' => 1,
                // Folder aliases of pages ("shop/zubehoer") are not valid article aliases
                'alias' => $this->uniqueAlias('tl_article', $this->slug($alias).'-'.($this->slug((string) ($article['title'] ?? '')) ?: $i + 1)),
            ];

            $this->importElements($elements, $this->insert('tl_article', $data), 'tl_article');
        }
    }

    /**
     * Resolves a value of the definition (e.g. "file:design/logo.png"), arrays are
     * serialized. Returns null and adds a warning if a reference cannot be resolved.
     */
    public function resolveReference(mixed $value): mixed
    {
        try {
            return $this->resolveValue($value);
        } catch (\OutOfBoundsException $e) {
            $this->warnings[] = $e->getMessage();

            return null;
        }
    }

    /**
     * Own stylesheet of a demo ("design: stylesheets: […]"): a reference to a demo
     * file ("file:design/custom.css") or a path in the file manager, e.g.
     * "files/design/custom.css". Such a file is created if it does not exist yet
     * and is never overwritten, so individual adjustments survive a new import.
     *
     * @return string|null the binary UUID
     */
    public function provideStylesheet(string $path): string|null
    {
        if (str_starts_with($path, 'file:')) {
            return $this->resolveReference($path);
        }

        $path = (string) preg_replace('#^'.preg_quote($this->uploadPath, '#').'/#', '', trim(str_replace('\\', '/', $path), '/'));

        if (!preg_match('#^[A-Za-z0-9._-]+(/[A-Za-z0-9._-]+)*\.css$#', $path) || \in_array('..', explode('/', $path), true)) {
            $this->warnings[] = \sprintf('The stylesheet "%s" is invalid (expected a CSS file inside "%s", e.g. "%s/design/custom.css").', $path, $this->uploadPath, $this->uploadPath);

            return null;
        }

        // The folder has to be public, so the browser can load the file
        $folder = explode('/', $path)[0];

        if (str_contains($path, '/') && !$this->filesStorage->fileExists($folder.'/.public')) {
            $this->writeFile($folder.'/.public', '');
        }

        // Never overwrite an existing file, e.g. a versioned custom.css that is not in
        // the file manager yet (new database): writing its content back registers it
        if (!$this->filesStorage->fileExists($path)) {
            $exists = $this->filesStorage->fileExists($path, VirtualFilesystemInterface::BYPASS_DBAFS);
            $this->writeFile($path, $exists ? $this->filesStorage->read($path) : "/* Individuelle Anpassungen – wird nach dem Creuva-CSS geladen */\n");
        }

        return $this->filesStorage->get($path)?->getUuid()?->toBinary();
    }

    private function getDemoRoot(): string
    {
        return \dirname(__DIR__, 2).'/demo';
    }

    /**
     * Folder in the file manager (relative to the upload path) the demo files are
     * copied to: "creuva-demo/<demo name>" or the "filesFolder" of the definition.
     *
     * @param array<string, mixed> $definition
     *
     * @throws \InvalidArgumentException
     */
    public function getFilesFolder(string $demo, array $definition): string
    {
        if (!isset($definition['filesFolder'])) {
            return self::FILES_FOLDER.'/'.$this->getDemoName($demo);
        }

        $folder = trim(str_replace('\\', '/', (string) $definition['filesFolder']), '/');
        $folder = (string) preg_replace('#^'.preg_quote($this->uploadPath, '#').'/#', '', $folder);

        if ('' === $folder || !preg_match('#^[A-Za-z0-9._-]+(/[A-Za-z0-9._-]+)*$#', $folder) || \in_array('..', explode('/', $folder), true)) {
            throw new \InvalidArgumentException(\sprintf('The files folder "%s" is invalid (expected a folder inside "%s", e.g. "inhalte").', $definition['filesFolder'], $this->uploadPath));
        }

        // The demo source must not overlap with the target (e.g. files/my-demo)
        if ($this->isLocalDemo($demo)) {
            $source = substr($this->getDemoDir($demo), \strlen((string) realpath($this->projectDir.'/'.$this->uploadPath)) + 1);

            if (str_starts_with($folder.'/', $source.'/') || str_starts_with($source.'/', $folder.'/')) {
                throw new \InvalidArgumentException(\sprintf('The files folder "%s/%s" must not overlap with the demo folder "%s/%s".', $this->uploadPath, $folder, $this->uploadPath, $source));
            }
        }

        return $folder;
    }

    private function writeFile(string $path, string $contents): void
    {
        $this->filesStorage->write($path, $contents, self::WRITE_OPTIONS);
    }

    /**
     * Makes existing folders readable for the web server again (e.g. created
     * with 0700 by an earlier import): the folder, its parents up to the upload
     * directory and all subfolders.
     */
    private function fixFolderPermissions(string $folder): void
    {
        $uploadDir = $this->projectDir.'/'.$this->uploadPath;
        $dir = $uploadDir.'/'.$folder;

        if (!is_dir($dir)) {
            return; // e.g. not a local file system
        }

        $dirs = [];

        for ($path = $folder; '.' !== $path && '' !== $path; $path = \dirname($path)) {
            $dirs[] = $uploadDir.'/'.$path;
        }

        foreach ((new Finder())->directories()->in($dir)->ignoreDotFiles(false) as $subfolder) {
            $dirs[] = $subfolder->getPathname();
        }

        foreach ($dirs as $path) {
            $mode = fileperms($path) & 0777;

            if (($mode & 0055) !== 0055 && !@chmod($path, $mode | 0755)) {
                $this->warnings[] = \sprintf('The permissions of the folder "%s" could not be changed to 0755.', substr($path, \strlen($this->projectDir) + 1));
            }
        }
    }

    private function importFiles(string $target): void
    {
        $source = $this->demoDir.'/files';

        if (!is_dir($source)) {
            return;
        }

        // Make the folder public so downloads and SVG files can be served directly
        $publicFolder = str_starts_with($target, self::FILES_FOLDER.'/') ? self::FILES_FOLDER : $target;

        if (!$this->filesStorage->fileExists($publicFolder.'/.public')) {
            $this->writeFile($publicFolder.'/.public', '');
        }

        foreach ((new Finder())->files()->in($source)->sortByName() as $file) {
            $path = $target.'/'.str_replace('\\', '/', $file->getRelativePathname());
            $this->writeFile($path, $file->getContents());

            $uuid = $this->filesStorage->get($path)?->getUuid();

            if (null !== $uuid) {
                $this->refs['file'][str_replace('\\', '/', $file->getRelativePathname())] = $uuid->toBinary();
            }
        }

        $this->fixFolderPermissions($publicFolder);
    }

    /**
     * Member groups are kept by creuva:reset, an existing group with the same
     * name is therefore reused instead of creating a duplicate.
     *
     * @param array<string, mixed> $definition
     */
    private function importMemberGroups(array $definition): void
    {
        foreach ($definition['memberGroups'] ?? [] as $key => $group) {
            $group = \is_array($group) ? $group : ['name' => (string) $group];
            $id = $this->connection->fetchOne('SELECT id FROM tl_member_group WHERE name = ?', [$group['name']]);

            $this->refs['member_group'][(string) $key] = false !== $id
                ? (int) $id
                : $this->insert('tl_member_group', $this->resolveRow($group) ?? []);
        }
    }

    /**
     * @param array<string, mixed> $form
     */
    private function importForm(string $key, array $form): void
    {
        $fields = $form['fields'] ?? [];
        unset($form['fields']);

        $id = $this->insert('tl_form', $this->resolveRow($form + ['alias' => $key]) ?? []);
        $this->refs['form'][$key] = $id;

        foreach ($fields as $i => $field) {
            $this->insert('tl_form_field', ($this->resolveRow($field) ?? []) + ['pid' => $id, 'sorting' => ($i + 1) * 128]);
        }
    }

    /**
     * @param array<string, mixed> $archive
     */
    private function importNewsArchive(string $key, array $archive): void
    {
        $items = $archive['items'] ?? [];
        unset($archive['items']);

        $id = $this->insert('tl_news_archive', $this->resolveRow($archive) ?? []);
        $this->refs['news_archive'][$key] = $id;

        $time = strtotime('today 10:00');

        foreach ($items as $i => $item) {
            unset($item['elements']);

            // Dates relative to the import date ("-12 days")
            $date = isset($item['date']) ? strtotime((string) $item['date'], $time) : $time - $i * 86400 * 7;
            unset($item['date']);

            $data = $this->resolveRow($item) ?? [];
            $data['headline'] = (string) $item['headline']; // plain text in tl_news
            $data += ['pid' => $id, 'date' => $date, 'time' => $date, 'published' => 1, 'source' => 'default', 'author' => $this->getAuthor()];

            if (!empty($data['singleSRC'])) {
                $data += ['addImage' => 1];
            }

            $this->refs['news'][$item['alias']] = $this->insert('tl_news', $data);
        }
    }

    /**
     * Creates an event calendar. The date of an event is a strtotime() string
     * ("2026-12-05", "5 December" = current year, "+3 days"), the optional
     * "startTime" and "endTime" are given as "HH:MM".
     *
     * @param array<string, mixed> $calendar
     */
    private function importEventCalendar(string $key, array $calendar): void
    {
        $items = $calendar['items'] ?? [];
        unset($calendar['items']);

        $id = $this->insert('tl_calendar', $this->resolveRow($calendar) ?? []);
        $this->refs['calendar'][$key] = $id;

        foreach ($items as $item) {
            $date = strtotime((string) ($item['date'] ?? 'today'), strtotime('today'));

            if (false === $date) {
                $this->warnings[] = \sprintf('The date "%s" of the demo event "%s" is invalid, the event has been skipped.', $item['date'], $item['title'] ?? '');
                continue;
            }

            $startDate = strtotime(date('Y-m-d', $date));
            $endDate = isset($item['endDate']) ? strtotime(date('Y-m-d', strtotime((string) $item['endDate'], $startDate))) : null;
            $startTime = $item['startTime'] ?? null;
            $endTime = $item['endTime'] ?? $startTime;

            unset($item['elements'], $item['date'], $item['endDate'], $item['startTime'], $item['endTime']);

            // Same values as tl_calendar_events::adjustTime() stores
            if (null !== $startTime) {
                $times = [
                    'addTime' => 1,
                    'startTime' => strtotime(date('Y-m-d', $startDate).' '.$startTime),
                    'endTime' => strtotime(date('Y-m-d', $endDate ?? $startDate).' '.$endTime),
                ];
            } else {
                $times = [
                    'startTime' => $startDate,
                    'endTime' => strtotime('+1 day', $endDate ?? $startDate) - 1,
                ];
            }

            $data = $this->resolveRow($item) ?? [];
            $data['title'] = (string) $item['title']; // plain text in tl_calendar_events
            $data += $times + ['pid' => $id, 'startDate' => $startDate, 'endDate' => $endDate, 'published' => 1, 'source' => 'default'];

            if (!empty($data['singleSRC'])) {
                $data += ['addImage' => 1];
            }

            $this->refs['event'][$item['alias']] = $this->insert('tl_calendar_events', $data);
        }
    }

    /**
     * @param list<array<string, mixed>> $pages
     */
    private function importPageTree(array $pages, int $pid, int $sortingOffset = 0): void
    {
        foreach ($pages as $i => $page) {
            $children = $page['children'] ?? [];
            unset($page['children'], $page['articles']);

            $data = $this->resolveRow($page) ?? [];
            $data += ['pid' => $pid, 'sorting' => $sortingOffset + ($i + 1) * 128, 'type' => 'regular', 'published' => 1];

            $this->refs['page'][$data['alias']] = $this->insert('tl_page', $data);

            $this->importPageTree($children, $this->refs['page'][$data['alias']]);
        }
    }

    /**
     * @param list<array<string, mixed>> $pages
     */
    private function importArticles(array $pages): void
    {
        foreach ($pages as $page) {
            $pageId = $this->refs['page'][$page['alias']];

            foreach ($page['articles'] ?? [] as $i => $article) {
                $elements = $article['elements'] ?? [];
                unset($article['elements']);

                $data = $this->resolveRow($article) ?? [];
                $data += [
                    'pid' => $pageId,
                    'sorting' => ($i + 1) * 128,
                    'inColumn' => 'main',
                    'author' => $this->getAuthor(),
                    'published' => 1,
                    // Folder aliases of pages ("shop/zubehoer") are not valid article aliases
                    'alias' => $this->uniqueAlias('tl_article', $this->slug((string) $page['alias']).'-'.($this->slug((string) ($article['title'] ?? '')) ?: $i + 1)),
                ];

                $this->importElements($elements, $this->insert('tl_article', $data), 'tl_article');
            }

            $this->importArticles($page['children'] ?? []);
        }
    }

    /**
     * @param list<array<string, mixed>> $elements
     */
    private function importElements(array $elements, int $pid, string $ptable): void
    {
        foreach ($elements as $i => $element) {
            $children = $element['children'] ?? [];
            unset($element['children']);

            $data = $this->resolveRow($element);

            // Skip elements whose references could not be resolved (e.g. news module without news bundle)
            if (null === $data) {
                continue;
            }

            $id = $this->insert('tl_content', $data + ['pid' => $pid, 'ptable' => $ptable, 'sorting' => ($i + 1) * 128]);

            if ($children) {
                $this->importElements($children, $id, 'tl_content');
            }
        }
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>|null null if a reference cannot be resolved
     */
    private function resolveRow(array $row): array|null
    {
        $data = [];

        foreach ($row as $field => $value) {
            try {
                $data[$field] = match ($field) {
                    'headline', 'sectionHeadline' => serialize(\is_array($value) ? $value : ['unit' => 'h2', 'value' => (string) $value]),
                    'cssID' => serialize(\is_array($value) ? $value : ['', (string) $value]),
                    'size', 'imgSize' => $this->resolveSize($value) ?? '',
                    default => $this->resolveValue($value),
                };
            } catch (\OutOfBoundsException $e) {
                $this->warnings[] = $e->getMessage();

                return null;
            }
        }

        return $data;
    }

    /**
     * Resolves an image size ("image_size:card", [800, 600, crop] or
     * ['', '', 'image_size:card']). A missing image size is removed with a
     * warning instead of skipping the record.
     */
    public function resolveSize(mixed $value): string|null
    {
        if (\is_string($value) && str_starts_with($value, 'image_size:')) {
            $value = ['', '', $value];
        }

        try {
            return \is_array($value) ? $this->resolveValue($value) : (null === $value ? null : (string) $value);
        } catch (\OutOfBoundsException) {
            $this->warnings[] = \sprintf('The demo image size "%s" does not exist, the default size has been used.', implode(', ', array_map(strval(...), $value)));

            return null;
        }
    }

    /**
     * Replaces page aliases of the demo in insert tags ({{link_url::kontakt}})
     * with the page IDs: aliases are resolved at runtime and would point to the
     * page of another website with the same alias (e.g. a second demo).
     */
    public function replacePageAliases(string $value): string
    {
        if (empty($this->refs['page']) || !str_contains($value, '{{')) {
            return $value;
        }

        return (string) preg_replace_callback(
            '/\{\{(link|link_open|link_url|link_title|link_name)::([^}|:]+)([}|])/',
            fn (array $m) => isset($this->refs['page'][$m[2]]) ? '{{'.$m[1].'::'.$this->refs['page'][$m[2]].$m[3] : $m[0],
            $value,
        );
    }

    private function resolveValue(mixed $value): mixed
    {
        if (\is_bool($value)) {
            return $value ? 1 : 0;
        }

        // Comma separated IDs, e.g. "{csv: ['iso_payment:vorkasse', 'iso_payment:rechnung']}"
        if (\is_array($value) && ['csv'] === array_keys($value)) {
            return implode(',', array_map(fn ($v) => (string) $this->resolveValue($v), (array) $value['csv']));
        }

        if (\is_array($value)) {
            // Nested arrays (e.g. options of a form field or rows of a wizard): references
            // and page aliases are resolved, other values are kept
            return serialize(array_map(function ($v) {
                if (!\is_array($v)) {
                    return $this->resolveValue($v);
                }

                array_walk_recursive($v, function (&$item): void {
                    $item = \is_string($item) ? $this->resolveValue($item) : $item;
                });

                return $v;
            }, $value));
        }

        if (!\is_string($value)) {
            return $value;
        }

        // Date relative to the day of the import, e.g. "date:+5 days 15:00"
        if (preg_match('/^date:(.+)$/', $value, $matches)) {
            if (false === ($timestamp = strtotime($matches[1], strtotime('today')))) {
                throw new \OutOfBoundsException(\sprintf('Demo date "%s" is invalid, the record has been skipped.', $value));
            }

            return $timestamp;
        }

        if (!preg_match('/^('.$this->getReferencePattern().'):(.+)$/', $value, $matches)) {
            return $this->replacePageAliases($value);
        }

        [, $type, $key] = $matches;

        // Existing file in the file manager ("file:files/design/logo.svg"): referenced, not copied
        if ('file' === $type && !isset($this->refs['file'][$key]) && null !== ($uuid = $this->findExistingFile($key))) {
            return $uuid;
        }

        if (!isset($this->refs[$type][$key])) {
            throw new \OutOfBoundsException(\sprintf('Demo reference "%s" could not be resolved, the record has been skipped.', $value));
        }

        $resolved = $this->refs[$type][$key];

        // IDs in serialized arrays are stored as strings
        return \is_int($resolved) ? (string) $resolved : $resolved;
    }

    /**
     * Reference types of the importer and the demo extensions as regex.
     */
    private function getReferencePattern(): string
    {
        $types = ['file', 'page', 'module', 'content', 'member_group', 'form', 'news_archive', 'calendar', 'image_size', ...$this->extensions->getReferenceTypes()];

        return implode('|', array_map(static fn (string $type): string => preg_quote($type, '/'), $types));
    }

    /**
     * UUID of an existing file or folder in the file manager, referenced with its
     * path including the upload path ("file:files/design/logo.svg"), e.g. the logo
     * of a project or images of an existing website. The file is registered in the
     * DBAFS if needed (e.g. versioned with the project, new database) and is never
     * copied or changed. Paths without the upload path refer to the demo files.
     *
     * @return string|null the binary UUID
     */
    private function findExistingFile(string $key): string|null
    {
        $prefix = trim(str_replace('\\', '/', $this->uploadPath), '/').'/';

        if (!str_starts_with($key, $prefix)) {
            return null;
        }

        $path = substr($key, \strlen($prefix));

        if (!preg_match('#^[A-Za-z0-9._ -]+(/[A-Za-z0-9._ -]+)*$#', $path) || \in_array('..', explode('/', $path), true)) {
            return null;
        }

        return $this->filesStorage->get($path, VirtualFilesystemInterface::FORCE_SYNC)?->getUuid()?->toBinary();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function insert(string $table, array $data): int
    {
        $data += $this->getCssStyleData($table, $data);
        $data = $this->moveVirtualFields($table, $data);

        $data += ['tstamp' => time()];

        // Quoted column names, some are reserved words (e.g. "groups" in MySQL 8)
        $this->connection->insert($table, array_combine(array_map($this->connection->quoteIdentifier(...), array_keys($data)), $data));

        return (int) $this->connection->lastInsertId();
    }

    /**
     * Virtual fields (Contao 5.7) have no column of their own, they are stored in
     * the JSON column "jsonData" (e.g. the settings of the Isotope elements). The
     * definition lists them like other fields.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function moveVirtualFields(string $table, array $data): array
    {
        if (!$this->columnExists($table, 'jsonData')) {
            return $data;
        }

        $json = [];

        foreach ($data as $field => $value) {
            if ('jsonData' !== $field && !$this->columnExists($table, $field)) {
                $json[$field] = $value;
                unset($data[$field]);
            }
        }

        if (!$json) {
            return $data;
        }

        $existing = isset($data['jsonData']) ? json_decode((string) $data['jsonData'], true) : [];
        $data['jsonData'] = json_encode($json + (\is_array($existing) ? $existing : []), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $data;
    }

    /**
     * Preselects the classes of the CSS class field in the CSS style selector,
     * otherwise they would only appear as free text.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, string>
     */
    private function getCssStyleData(string $table, array $data): array
    {
        if (!isset($data['cssID']) || isset($data[CssStyleValues::FIELD]) || !$this->columnExists($table, CssStyleValues::FIELD)) {
            return [];
        }

        $cssID = @unserialize((string) $data['cssID'], ['allowed_classes' => false]);
        $value = $this->cssStyleValues->resolve($table, isset($data['type']) ? (string) $data['type'] : null, (string) (\is_array($cssID) ? ($cssID[1] ?? '') : ''));

        return null === $value ? [] : [CssStyleValues::FIELD => $value];
    }

    /**
     * Author of the demo articles and news (mandatory in the back end): the
     * first administrator, otherwise the first back end user, 0 if there is none.
     */
    public function getAuthor(): int
    {
        return $this->author ??= (int) ($this->connection->fetchOne('SELECT id FROM tl_user ORDER BY admin DESC, id LIMIT 1') ?: 0);
    }

    private function columnExists(string $table, string $column): bool
    {
        return $this->columns[$table][$column] ??= \in_array(strtolower($column), array_map(strtolower(...), array_keys($this->connection->createSchemaManager()->listTableColumns($table))), true);
    }

    private function tableExists(string $table): bool
    {
        return $this->connection->createSchemaManager()->tablesExist([$table]);
    }

    private function uniqueAlias(string $table, string $alias): string
    {
        $candidate = $alias;

        for ($i = 2; false !== $this->connection->fetchOne("SELECT id FROM $table WHERE alias = ?", [$candidate]); ++$i) {
            $candidate = $alias.'-'.$i;
        }

        return $candidate;
    }

    private function slug(string $text): string
    {
        $text = strtr($text, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'Ä' => 'ae', 'Ö' => 'oe', 'Ü' => 'ue']);

        return strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $text), '-'));
    }
}
