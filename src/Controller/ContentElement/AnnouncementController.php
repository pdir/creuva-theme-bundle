<?php

declare(strict_types=1);

/*
 * Creuva theme bundle for Contao Open Source CMS
 *
 * Copyright (C) pdir GmbH <develop@pdir.dev>
 */

namespace Pdir\CreuvaThemeBundle\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Announcement bar ("Hinweisleiste"), e.g. promotions, new products or a demo
 * notice: a container whose nested elements (usually text elements) are the
 * announcements. Several announcements change automatically (creuva.js). Meant
 * as a content element of the theme in the layout slot "top", so it appears on
 * every page; editors only need the theme permission "Content elements".
 */
#[AsContentElement(type: 'creuva_announcement', category: 'creuva', template: 'content_element/creuva_announcement', nestedFragments: true)]
class AnnouncementController extends AbstractContentElementController
{
    public const STYLES = ['primary', 'accent', 'muted'];

    public const DEFAULT_INTERVAL = 6;

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $style = (string) $model->creuvaAnnouncementStyle;
        $interval = (string) $model->creuvaAnnouncementInterval;

        $template->set('style', \in_array($style, self::STYLES, true) ? $style : 'primary');
        $template->set('interval', '' === $interval ? self::DEFAULT_INTERVAL : max(0, (int) $interval));
        $template->set('dismissible', (bool) $model->creuvaAnnouncementDismissible);

        return $template->getResponse();
    }
}
