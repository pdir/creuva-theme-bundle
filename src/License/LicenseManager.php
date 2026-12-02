<?php

declare(strict_types=1);

/*
 * Creuva theme bundle for Contao Open Source CMS
 *
 * Copyright (C) pdir GmbH <develop@pdir.dev>
 */

namespace Pdir\CreuvaThemeBundle\License;

use Contao\CoreBundle\Cache\CacheTagManager;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DbalException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * License of a website root (tl_page.creuvaLicenseToken): with a valid license
 * the "powered by contao-themes.net" link is not shown (LICENSE, section 2).
 *
 * The front end only verifies the stored token (LicenseVerifier), it never calls
 * pdir.de. The license check is only called when an administrator activates a
 * license in the back end (Layout › Creuva › License); only the domain and the
 * theme code are sent.
 */
class LicenseManager
{
    public const API_URL = 'https://pdir.de/api/themes';

    public const RESULT_ACTIVATED = 'license_activated';

    public const RESULT_NOT_FOUND = 'license_not_found';

    public const RESULT_UNREACHABLE = 'license_unreachable';

    public const RESULT_INVALID_DOMAIN = 'license_invalid_domain';

    public const RESULT_INVALID_ROOT = 'license_invalid_root';

    /**
     * @var array<int, string|null>
     */
    private array $tokens = [];

    public function __construct(
        private readonly LicenseVerifier $verifier,
        private readonly Connection $connection,
        private readonly RequestStack $requestStack,
        private readonly HttpClientInterface $httpClient,
        #[Autowire('@?contao.cache.tag_manager')]
        private readonly CacheTagManager|null $cacheTagManager = null,
        private readonly string $apiUrl = self::API_URL,
    ) {
    }

    /**
     * Whether the website of the page is licensed for the current host.
     *
     * @param array<string, mixed> $page page with details (rootId)
     */
    public function isLicensed(array $page): bool
    {
        $rootId = (int) ($page['rootId'] ?? 0);

        if ($rootId < 1) {
            return false;
        }

        // Cached pages are updated when the license of the root changes
        $this->cacheTagManager?->tagWith('contao.db.tl_page.'.$rootId);

        $host = $this->requestStack->getMainRequest()?->getHost() ?: (string) ($page['domain'] ?? '');

        return null !== $this->verifier->verify($this->getToken($rootId), $host);
    }

    /**
     * Website roots with their licensed domain (null without valid license).
     *
     * @return list<array{id: int, title: string, dns: string, licensed: string|null}>
     */
    public function getRootPages(): array
    {
        try {
            $rows = $this->connection->fetchAllAssociative(
                "SELECT id, title, dns, creuvaLicenseToken FROM tl_page WHERE type IN ('root', 'rootfallback') ORDER BY sorting",
            );
        } catch (DbalException) {
            return [];
        }

        return array_map(fn (array $row): array => [
            'id' => (int) $row['id'],
            'title' => (string) $row['title'],
            'dns' => (string) $row['dns'],
            'licensed' => $this->verifier->getDomain((string) $row['creuvaLicenseToken']),
        ], $rows);
    }

    /**
     * Asks the pdir license check for a token of the domain (empty: the domain of
     * the website root) and stores it in the website root. The token is verified before it is stored, so a manipulated
     * response cannot unlock anything.
     *
     * @return self::RESULT_* result
     */
    public function activate(int $rootId, string $domain): string
    {
        try {
            $dns = $this->connection->fetchOne("SELECT dns FROM tl_page WHERE id = ? AND type IN ('root', 'rootfallback')", [$rootId]);
        } catch (DbalException) {
            $dns = false;
        }

        if (false === $dns) {
            return self::RESULT_INVALID_ROOT;
        }

        // Without a domain of its own, the domain of the website root
        $domain = LicenseVerifier::normalizeHost('' !== trim($domain) ? $domain : (string) $dns);

        if ('' === $domain || !str_contains($domain, '.')) {
            return self::RESULT_INVALID_DOMAIN;
        }

        try {
            $data = $this->httpClient->request('GET', $this->apiUrl, [
                'query' => ['domain' => $domain, 'product' => LicenseVerifier::PRODUCT],
                'headers' => ['Accept' => 'application/json'],
                'timeout' => 10,
                'max_redirects' => 0,
            ])->toArray();
        } catch (HttpClientException) {
            return self::RESULT_UNREACHABLE;
        }

        $token = \is_string($data['token'] ?? null) ? trim($data['token']) : '';

        if (null === $this->verifier->verify($token, $domain)) {
            return self::RESULT_NOT_FOUND;
        }

        $this->connection->update('tl_page', ['creuvaLicenseToken' => $token, 'tstamp' => time()], ['id' => $rootId]);
        $this->tokens[$rootId] = $token;
        $this->cacheTagManager?->invalidateTags(['contao.db.tl_page.'.$rootId]);

        return self::RESULT_ACTIVATED;
    }

    private function getToken(int $rootId): string|null
    {
        if (!\array_key_exists($rootId, $this->tokens)) {
            try {
                $token = $this->connection->fetchOne('SELECT creuvaLicenseToken FROM tl_page WHERE id = ?', [$rootId]);
                $this->tokens[$rootId] = \is_string($token) ? $token : null;
            } catch (DbalException) {
                // The database has not been migrated yet
                $this->tokens[$rootId] = null;
            }
        }

        return $this->tokens[$rootId];
    }
}
