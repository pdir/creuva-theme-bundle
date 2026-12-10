<?php

declare(strict_types=1);

/*
 * Creuva theme bundle for Contao Open Source CMS
 *
 * Copyright (C) pdir GmbH <develop@pdir.dev>
 */

$GLOBALS['TL_LANG']['tl_layout']['creuva_legend'] = 'Creuva design';
$GLOBALS['TL_LANG']['tl_layout']['creuvaScheme'] = ['Color scheme', 'Primary and accent color of the theme.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaVariant'] = ['Color mode', 'Light or dark basic tone of the theme.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaVariant_options'] = ['light' => 'Light / Minimal', 'dark' => 'Dark / Creative', 'auto' => 'Light or dark by system setting'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaTypography'] = ['Typography', 'Font of the headings, independent of the color mode. "Editorial" uses a serif font.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaTypography_options'] = ['modern' => 'Modern (Plus Jakarta Sans)', 'editorial' => 'Editorial (Fraunces)'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaRadius'] = ['Corner radius', 'Rounding of cards, buttons and images.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaRadius_options'] = ['none' => 'Square', 'small' => 'Small', 'medium' => 'Medium', 'large' => 'Large'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaPrimaryColor'] = ['Primary color', 'Overrides the primary color of the color scheme (hex value without #).'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaAccentColor'] = ['Accent color', 'Overrides the accent color of the color scheme (hex value without #). It is used unchanged wherever it is readable (WCAG AA, 4.5:1). Otherwise links and small text are darkened, text on accent surfaces becomes dark and the color is lightened in dark mode.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaLogoHeight'] = ['Logo height', 'Height of the logo in the header as a CSS value, e.g. "4rem" (default: 2.25rem). The header grows if needed.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaStylesheets'] = ['Own stylesheets', 'CSS files from the file manager for individual adjustments, e.g. "files/design/custom.css". They are loaded after the Creuva CSS and, without cascade layers, always take precedence.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaHeaderStyle'] = ['Header background', 'Background of the bar with logo and navigation. "Like the page" is the previous default; "Surface" sets the header apart with a line, "Tinted" with a slightly colored surface.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaHeaderStyle_blank'] = 'Like the page (default)';
$GLOBALS['TL_LANG']['tl_layout']['creuvaHeaderStyle_options'] = ['surface' => 'Surface with a line', 'muted' => 'Tinted'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaAnimations'] =['Animations', 'Elements fade in on scroll and numbers count up. With "CSS class only", only elements with a class from "Animation" (CSS styles) are animated. Visitors who prefer reduced motion do not see any animations.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaAnimations_options'] = ['auto' => 'All sections', 'classes' => 'CSS class only', 'none' => 'None'];
