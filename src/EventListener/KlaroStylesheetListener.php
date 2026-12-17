<?php

declare(strict_types=1);

/*
 * Creuva theme bundle for Contao Open Source CMS
 *
 * Copyright (C) pdir GmbH <develop@pdir.dev>
 */

namespace Pdir\CreuvaThemeBundle\EventListener;

use Contao\CoreBundle\Event\LayoutEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Loads creuva-klaro.css (Klaro consent manager in the Creuva design) only on
 * pages that include Klaro.
 *
 * The Klaro bundle (pdir/klaro-consent-manager) adds its script to
 * $GLOBALS['TL_BODY']['klaro'] in its own LayoutEvent listener, but only if
 * Klaro is enabled in the website root, a configuration exists and the page is
 * not excluded. This listener runs afterwards and only checks for that entry,
 * so it does not depend on any class of the Klaro bundle and does nothing if
 * the bundle is not installed.
 */
// After the listener of the Klaro bundle (priority 0)
#[AsEventListener(priority: -16)]
class KlaroStylesheetListener
{
    public function __invoke(LayoutEvent $event): void
    {
        if (empty($GLOBALS['TL_BODY']['klaro'])) {
            return;
        }

        $event->getTemplate()->set('creuva_klaro', true);
    }
}
