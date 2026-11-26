<?php

declare(strict_types=1);

/*
 * Creuva theme bundle for Contao Open Source CMS
 *
 * Copyright (C) pdir GmbH <develop@pdir.dev>
 */

namespace Pdir\CreuvaThemeBundle\License;

use Contao\Idna;

/**
 * Verifies a license token of the pdir license check (pdir.de/api/themes) offline.
 *
 * Token: base64url(JSON payload) "." base64url(Ed25519 signature), the payload is
 * {"v":1,"d":"example.com","p":"creuva","iat":…}. Only pdir.de holds the secret
 * key, so a token cannot be forged or changed. It is bound to the licensed domain
 * ("d", subdomains included) and to this theme ("p"), so it does not help on any
 * other website and may be public. A license does not expire.
 */
class LicenseVerifier
{
    public const PRODUCT = 'creuva';

    /**
     * Public key of pdir.de (ThemeLicenseSigner, app:theme-license:generate-key).
     */
    public const PUBLIC_KEY = 'Qf3ad+xHc6MwynmLt5pbAGEiSWWSmWnaD/TY1OuOntw=';

    private const MAX_LENGTH = 1024;

    public function __construct(private readonly string $publicKey = self::PUBLIC_KEY)
    {
    }

    /**
     * The licensed domain if the token is valid for this theme and the host, null
     * otherwise.
     */
    public function verify(string|null $token, string $host): string|null
    {
        $domain = $this->getDomain($token);

        if (null === $domain) {
            return null;
        }

        $host = self::normalizeHost($host);

        return '' !== $host && ($host === $domain || str_ends_with($host, '.'.$domain)) ? $domain : null;
    }

    /**
     * The licensed domain if the token has a valid signature and belongs to this
     * theme (no matter on which host), null otherwise.
     */
    public function getDomain(string|null $token): string|null
    {
        $token = trim((string) $token);

        if ('' === $token || \strlen($token) > self::MAX_LENGTH || 1 !== substr_count($token, '.')) {
            return null;
        }

        [$payload, $signature] = array_map(self::base64UrlDecode(...), explode('.', $token));
        $publicKey = base64_decode($this->publicKey, true);

        if (
            null === $payload
            || null === $signature
            || false === $publicKey
            || SODIUM_CRYPTO_SIGN_BYTES !== \strlen($signature)
            || SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES !== \strlen($publicKey)
            || !sodium_crypto_sign_verify_detached($signature, $payload, $publicKey)
        ) {
            return null;
        }

        $data = json_decode($payload, true);

        if (!\is_array($data) || self::PRODUCT !== ($data['p'] ?? null) || !\is_string($data['d'] ?? null)) {
            return null;
        }

        $domain = self::normalizeHost($data['d']);

        // Never a top-level domain alone
        return str_contains($domain, '.') ? $domain : null;
    }

    /**
     * "WWW.Müller.de." → "xn--mller-kva.de"
     */
    public static function normalizeHost(string $host): string
    {
        $host = strtolower(rtrim(trim($host), '.'));

        if (preg_match('/[^\x20-\x7e]/', $host)) {
            try {
                $host = strtolower(Idna::encode($host));
            } catch (\Throwable) {
                return '';
            }
        }

        if (!preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)*$/', $host)) {
            return '';
        }

        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    private static function base64UrlDecode(string $data): string|null
    {
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);

        return false === $decoded || '' === $decoded ? null : $decoded;
    }
}
