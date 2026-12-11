<?php

declare(strict_types=1);

/*
 * Creuva theme bundle for Contao Open Source CMS
 *
 * Copyright (C) pdir GmbH <develop@pdir.dev>
 */

$GLOBALS['TL_LANG']['CTE']['creuva'] = 'Creuva';
$GLOBALS['TL_LANG']['CTE']['creuva_hero'] = ['Hero', 'Großer Einstiegsbereich mit Überschrift, Text, Buttons und Bild.'];
$GLOBALS['TL_LANG']['CTE']['creuva_page_header'] = ['Headerbild', 'Bild oben auf der Seite über die volle Breite oder die Inhaltsbreite, optional mit Dachzeile und Überschrift (h1) auf dem Bild.'];
$GLOBALS['TL_LANG']['CTE']['creuva_match'] = ['Spielpaarung', 'Nächstes Spiel oder Ergebnis: Wettbewerb, Mannschaften mit Wappen, Anstoß, Spielort und Button.'];
$GLOBALS['TL_LANG']['CTE']['creuva_announcement'] = ['Hinweisleiste', 'Leiste über dem Header für Aktionen, Neuheiten oder Hinweise. Die Hinweise sind die Elemente darin (Textelemente), mehrere wechseln automatisch. Am besten unter Themes › Inhaltselemente anlegen und im Seitenlayout in den Bereich „top“ setzen.'];
$GLOBALS['TL_LANG']['CTE']['creuva_logos'] =['Logoleiste', 'Logos von Kunden oder Partnern, verlinkt über die Metadaten der Dateien. Den Hintergrund bestimmt der Abschnitt (Artikel).'];

$GLOBALS['TL_LANG']['FMD']['creuva'] = 'Creuva';
$GLOBALS['TL_LANG']['FMD']['creuva_header'] = ['Creuva Header', 'Kopfbereich mit Logo, Navigation, CTA-Button und mobilem Menü.'];
$GLOBALS['TL_LANG']['FMD']['creuva_style_switcher'] = ['Creuva Style-Switcher', 'Vorschau der Farbschemen, Designvarianten und Eckenradien im Frontend (z. B. für eine Demo-Website). Am besten im Slot „top“ platzieren.'];
$GLOBALS['TL_LANG']['FMD']['creuva_brand'] = ['Creuva Marke', 'Logo, Claim und Social-Media-Links, z. B. für den Footer.'];
$GLOBALS['TL_LANG']['FMD']['creuva_account_link'] = ['Creuva Konto-Link', 'Personen-Symbol für den Header: führt Besucher zur Anmeldung und angemeldete Mitglieder zu ihrem Konto. Im Header-Modul unter „Header-Aktionen“ auswählen.'];

$GLOBALS['TL_LANG']['MSC']['creuvaAccount'] = 'Mein Konto';
$GLOBALS['TL_LANG']['MSC']['creuvaLogin'] = 'Anmelden';
$GLOBALS['TL_LANG']['MSC']['creuvaThemeElement'] = 'Element';
$GLOBALS['TL_LANG']['MSC']['creuvaMenu'] = 'Menü';
$GLOBALS['TL_LANG']['MSC']['creuvaSubmenu'] = 'Untermenü %s';
$GLOBALS['TL_LANG']['MSC']['creuvaHome'] = 'Zur Startseite';
$GLOBALS['TL_LANG']['MSC']['creuvaReadingTime'] = '%s Min. Lesezeit';

$GLOBALS['TL_LANG']['MSC']['creuvaStyleSwitcher'] = 'Design-Vorschau';$GLOBALS['TL_LANG']['MSC']['creuvaStyleScheme'] = 'Farbschema';
$GLOBALS['TL_LANG']['MSC']['creuvaStyleTheme'] = 'Modus';
$GLOBALS['TL_LANG']['MSC']['creuvaStyleTheme_light'] = 'Light';
$GLOBALS['TL_LANG']['MSC']['creuvaStyleTheme_dark'] = 'Dark';
$GLOBALS['TL_LANG']['MSC']['creuvaStyleTheme_auto'] = 'System';
$GLOBALS['TL_LANG']['MSC']['creuvaStyleTypography'] = 'Schrift';
$GLOBALS['TL_LANG']['MSC']['creuvaStyleTypography_modern'] = 'Modern';
$GLOBALS['TL_LANG']['MSC']['creuvaStyleTypography_editorial'] = 'Editorial';
$GLOBALS['TL_LANG']['MSC']['creuvaStyleRadius'] = 'Ecken';
$GLOBALS['TL_LANG']['MSC']['creuvaStyleRadius_none'] = 'Eckig';
$GLOBALS['TL_LANG']['MSC']['creuvaStyleRadius_small'] = 'Klein';
$GLOBALS['TL_LANG']['MSC']['creuvaStyleRadius_medium'] = 'Mittel';
$GLOBALS['TL_LANG']['MSC']['creuvaStyleRadius_large'] = 'Groß';
$GLOBALS['TL_LANG']['MSC']['creuvaStyleReset'] = 'Zurücksetzen';
$GLOBALS['TL_LANG']['MSC']['creuvaStyleSave'] = 'Für die Website speichern';
$GLOBALS['TL_LANG']['MSC']['creuvaStyleSaveHint'] = 'Speichert die Auswahl im Startpunkt der Website, sie gilt dann für alle Besucher.';
$GLOBALS['TL_LANG']['MSC']['creuvaStyleSaved'] = 'Gespeichert. Die Auswahl gilt jetzt für alle Besucher.';
$GLOBALS['TL_LANG']['MSC']['creuvaStyleSaveError'] = 'Speichern fehlgeschlagen. Bitte die Seite neu laden und erneut versuchen.';

// Formats menu of the text editor (be_tinyCreuva.html.twig)
$GLOBALS['TL_LANG']['MSC']['creuvaFormatText'] = 'Text';
$GLOBALS['TL_LANG']['MSC']['creuvaFormatAccent'] = 'Akzentfarbe (grün)';
$GLOBALS['TL_LANG']['MSC']['creuvaFormatMark'] = 'Markierung';
$GLOBALS['TL_LANG']['MSC']['creuvaFormatMuted'] = 'Gedämpft';
$GLOBALS['TL_LANG']['MSC']['creuvaFormatParagraph'] = 'Absatz';
$GLOBALS['TL_LANG']['MSC']['creuvaFormatLead'] = 'Einleitung (größer)';
$GLOBALS['TL_LANG']['MSC']['creuvaFormatKicker'] = 'Dachzeile';
$GLOBALS['TL_LANG']['MSC']['creuvaFormatLinks'] = 'Links';
$GLOBALS['TL_LANG']['MSC']['creuvaFormatButton'] = 'Button';
$GLOBALS['TL_LANG']['MSC']['creuvaFormatButtonSecondary'] = 'Button (sekundär)';
$GLOBALS['TL_LANG']['FMD']['creuva_logos'] = ['Creuva Logoleiste', 'Logos von Partnern oder Sponsoren, verlinkt über die Metadaten der Dateien. Über die volle Breite, am besten im Slot „prefooter“; im Inhalt das Element „Logoleiste“ verwenden.'];
$GLOBALS['TL_LANG']['MSC']['creuvaSliderPrev'] = 'Vorheriges Element';
$GLOBALS['TL_LANG']['MSC']['creuvaAnnouncement'] = 'Hinweise';
$GLOBALS['TL_LANG']['MSC']['creuvaAnnouncementItem'] = 'Hinweis';
$GLOBALS['TL_LANG']['MSC']['creuvaAnnouncementPrev'] = 'Vorheriger Hinweis';
$GLOBALS['TL_LANG']['MSC']['creuvaAnnouncementNext'] = 'Nächster Hinweis';
$GLOBALS['TL_LANG']['MSC']['creuvaAnnouncementClose'] = 'Hinweise ausblenden';
$GLOBALS['TL_LANG']['MSC']['creuvaSliderNext'] = 'Nächstes Element';
$GLOBALS['TL_LANG']['MSC']['creuvaSliderGoTo'] = 'Zu Element %s';

// Search (header search and the templates mod_search and search_default)
$GLOBALS['TL_LANG']['MSC']['creuvaSearch'] = 'Suche';
$GLOBALS['TL_LANG']['MSC']['creuvaSearchOpen'] = 'Suche öffnen';
$GLOBALS['TL_LANG']['MSC']['creuvaSearchClose'] = 'Suche schließen';
$GLOBALS['TL_LANG']['MSC']['creuvaSearchPlaceholder'] = 'Wonach suchen Sie?';
$GLOBALS['TL_LANG']['MSC']['creuvaSearchSubmit'] = 'Suchen';
$GLOBALS['TL_LANG']['MSC']['creuvaSearchHint'] = '%s zum Suchen, %s zum Schließen';
$GLOBALS['TL_LANG']['MSC']['creuvaSearchResult'] = '%s Treffer für';
$GLOBALS['TL_LANG']['MSC']['creuvaSearchResults'] = '%s Treffer für';
$GLOBALS['TL_LANG']['MSC']['creuvaSearchEmpty'] = 'Keine Treffer für';
$GLOBALS['TL_LANG']['MSC']['creuvaSearchEmptyText'] = 'Vielleicht hilft einer dieser Tipps:';
$GLOBALS['TL_LANG']['MSC']['creuvaSearchTip1'] = 'Prüfen Sie die Schreibweise.';
$GLOBALS['TL_LANG']['MSC']['creuvaSearchTip2'] = 'Verwenden Sie weniger oder allgemeinere Suchbegriffe.';
$GLOBALS['TL_LANG']['MSC']['creuvaSearchTip3'] = 'Probieren Sie ein Wort mit ähnlicher Bedeutung.';

// Match element (content_element/creuva_match)
$GLOBALS['TL_LANG']['MSC']['creuvaMatchKickoff'] = 'Anstoß';
$GLOBALS['TL_LANG']['MSC']['creuvaMatchVersus'] = 'gegen';
$GLOBALS['TL_LANG']['MSC']['creuvaMatchTo'] = 'zu';

// Maintenance page (error/service_unavailable); "%s" in the title is the highlighted part
$GLOBALS['TL_LANG']['MSC']['creuvaMaintenanceBadge'] = 'Wartungsarbeiten';
$GLOBALS['TL_LANG']['MSC']['creuvaMaintenanceTitle'] = 'Wir schrauben gerade an %s.';
$GLOBALS['TL_LANG']['MSC']['creuvaMaintenanceHighlight'] = 'der Website';
$GLOBALS['TL_LANG']['MSC']['creuvaMaintenanceText'] = 'Gerade laufen Wartungsarbeiten. In Kürze ist alles wieder erreichbar. Vielen Dank für Ihre Geduld!';
$GLOBALS['TL_LANG']['MSC']['creuvaMaintenanceReload'] = 'Erneut versuchen';
$GLOBALS['TL_LANG']['MSC']['creuvaMaintenanceContact'] = 'Fragen? Schreiben Sie uns: %s';
