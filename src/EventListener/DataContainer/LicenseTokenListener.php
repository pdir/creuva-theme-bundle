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
use Pdir\CreuvaThemeBundle\License\LicenseVerifier;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * License token of the website root: usually stored by the activation in the back
 * end (Layout › Creuva › License), but it can also be pasted, e.g. on a server
 * without access to pdir.de. Only tokens for Creuva with a valid signature and,
 * if the root has a domain, for this domain are accepted.
 */
class LicenseTokenListener
{
    public function __construct(
        private readonly LicenseVerifier $verifier,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[AsCallback(table: 'tl_page', target: 'fields.creuvaLicenseToken.save')]
    public function validate(mixed $value, DataContainer $dc): string
    {
        $value = trim((string) $value);

        if ('' === $value) {
            return '';
        }

        $domain = $this->verifier->getDomain($value);
        $dns = (string) ($dc->getCurrentRecord()['dns'] ?? '');

        if (null === $domain) {
            throw new \RuntimeException($this->translator->trans('tl_page.creuvaLicenseTokenInvalid', [], 'contao_tl_page'));
        }

        if ('' !== $dns && null === $this->verifier->verify($value, $dns)) {
            throw new \RuntimeException($this->translator->trans('tl_page.creuvaLicenseTokenDomain', [$domain, $dns], 'contao_tl_page'));
        }

        return $value;
    }
}
