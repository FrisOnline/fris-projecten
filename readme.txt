=== Fris Projecten ===
Version: 1.5.0

Projecten (portfolio) voor de ZZP-sites van Fris Online.

* Post type "project" op /projecten/<naam>/ (geen archief: het overzicht is een gewone pagina /projecten/).
* Taxonomieën "dienst" en "locatie": niet openbaar, alleen om te filteren.
* Velden (ACF-invoerscherm, ook via REST 'meta'): fp_intro, fp_opdrachtgever, fp_jaar, fp_prijs_van, fp_prijs_tot, fp_resultaat, fp_quote, fp_quote_naam, fp_oude_url.
* Term-veld fp_pagina: koppelt een dienst/locatie aan een pagina (leeg = pagina met dezelfde slug).
* GenerateBlocks-query met data-fp="alle" of "auto" (zie includes/class-query.php); sectie met data-fp="sectie" verdwijnt als er geen projecten zijn.
* Prijs(range) per project (optioneel): "vanaf", "tot", "x tot y" of één bedrag. Staat op de projectpagina en automatisch onder de titel op elke projectkaart, ook op bestaande pagina's (includes/class-prijs.php). Label en toevoeging (bv. "incl. btw") onder Projecten > Instellingen.
* 301 van fp_oude_url naar het project.
* Teksten op de projectpagina (titels, labels, CTA) aan te passen onder Projecten > Instellingen; fototitel ook per project (fp_fotos_titel).
* Header van de projectpagina: compact (foto ernaast) of visueel (foto over de hele breedte), per site en per project; visueel valt terug op compact bij een foto < 1400px.
* Galerijen in een project worden een carrousel met lightbox (eigen sectie onder de tekst).
* "Meer projecten" onder een project in dezelfde layout als de site: kaart, lijst, tegels of tegels-hover (Projecten > Instellingen; de bouwset zet dit bij de import).

Updates: release met fris-bouwset/tools/plugin-release.py ../fris-projecten --github=FrisOnline/fris-projecten
