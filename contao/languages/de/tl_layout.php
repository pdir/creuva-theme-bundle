<?php

declare(strict_types=1);

/*
 * Creuva theme bundle for Contao Open Source CMS
 *
 * Copyright (C) pdir GmbH <develop@pdir.dev>
 */

$GLOBALS['TL_LANG']['tl_layout']['creuva_legend'] = 'Creuva-Design';
$GLOBALS['TL_LANG']['tl_layout']['creuvaScheme'] = ['Farbschema', 'Primär- und Akzentfarbe des Themes.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaVariant'] = ['Farbmodus', 'Heller oder dunkler Grundton des Themes.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaVariant_options'] = ['light' => 'Light / Minimal', 'dark' => 'Dark / Creative', 'auto' => 'Light oder Dark nach Systemeinstellung'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaTypography'] = ['Typografie', 'Schrift der Überschriften, unabhängig vom Farbmodus. „Editorial“ nutzt eine Serifenschrift.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaTypography_options'] = ['modern' => 'Modern (Plus Jakarta Sans)', 'editorial' => 'Editorial (Fraunces)'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaRadius'] = ['Eckenradius', 'Rundung von Karten, Buttons und Bildern.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaRadius_options'] = ['none' => 'Eckig', 'small' => 'Klein', 'medium' => 'Mittel', 'large' => 'Groß'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaPrimaryColor'] = ['Primärfarbe', 'Überschreibt die Primärfarbe des Farbschemas (Hex-Wert ohne #).'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaAccentColor'] = ['Akzentfarbe', 'Überschreibt die Akzentfarbe des Farbschemas (Hex-Wert ohne #). Sie wird unverändert genutzt, wo sie lesbar ist (WCAG AA, 4,5:1). Sonst werden Links und kleine Texte abgedunkelt, die Schrift auf Akzentflächen dunkel und die Farbe im Dark Mode aufgehellt.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaLogoHeight'] = ['Logohöhe', 'Höhe des Logos im Header als CSS-Wert, z. B. „4rem“ (Standard: 2.25rem). Der Header wächst bei Bedarf mit.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaStylesheets'] = ['Eigene Stylesheets', 'CSS-Dateien aus der Dateiverwaltung für individuelle Anpassungen, z. B. „files/design/custom.css“. Sie werden nach dem Creuva-CSS geladen und haben ohne Cascade-Layer immer Vorrang.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaHeaderStyle'] = ['Header-Hintergrund', 'Hintergrund der Leiste mit Logo und Navigation. „Wie die Seite“ ist der bisherige Standard; „Fläche“ hebt den Header mit einer Linie von der Seite ab, „Getönt“ mit einer leicht eingefärbten Fläche.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaHeaderStyle_blank'] = 'Wie die Seite (Standard)';
$GLOBALS['TL_LANG']['tl_layout']['creuvaHeaderStyle_options'] = ['surface' => 'Fläche mit Linie', 'muted' => 'Getönt'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaAnimations'] =['Animationen', 'Elemente blenden beim Scrollen sanft ein, Zahlen zählen hoch. Mit „Nur per CSS-Klasse“ werden nur Elemente mit einer Klasse aus „Animation“ (CSS-Stile) animiert. Besucher mit der Systemeinstellung „Bewegung reduzieren“ sehen keine Animationen.'];
$GLOBALS['TL_LANG']['tl_layout']['creuvaAnimations_options'] = ['auto' => 'Alle Abschnitte', 'classes' => 'Nur per CSS-Klasse', 'none' => 'Keine'];
