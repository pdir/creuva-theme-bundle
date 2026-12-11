<?php

declare(strict_types=1);

/*
 * Creuva theme bundle for Contao Open Source CMS
 *
 * Copyright (C) pdir GmbH <develop@pdir.dev>
 */

namespace Pdir\CreuvaThemeBundle\Controller\FrontendModule;

use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FrontendUser;
use Contao\ModuleModel;
use Contao\PageModel;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Person icon for the header (see "Header actions" of the header module):
 * links to the login page or, for logged in members, to the account page.
 */
#[AsFrontendModule(type: 'creuva_account_link', category: 'creuva', template: 'frontend_module/creuva_account_link')]
class AccountLinkController extends AbstractFrontendModuleController
{
    public function __construct(
        private readonly Security $security,
        private readonly ContentUrlGenerator $urlGenerator,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $user = $this->security->getUser();
        $member = $user instanceof FrontendUser ? $user : null;

        $page = $this->getContaoAdapter(PageModel::class)->findPublishedById((int) ($member && $model->creuvaAccountPage ? $model->creuvaAccountPage : $model->creuvaLoginPage));

        if (null === $page) {
            return new Response();
        }

        try {
            $href = $this->urlGenerator->generate($page);
        } catch (\Throwable) {
            return new Response();
        }

        $template->set('href', $href);
        $template->set('logged_in', null !== $member);
        $template->set('name', $member ? trim((string) $member->firstname) : '');
        $template->set('show_name', (bool) $model->creuvaShowName);

        // The page may contain personal data, do not cache it for members
        $response = $template->getResponse();

        if ($member) {
            $response->setPrivate();
        }

        return $response;
    }
}
