# Gruppen anzeigen

Zurück zur [Übersicht](../README.md).

Als Ersatz für den iframe einer Gruppen-Homepage: dieselben Gruppen, aber in der Optik des Plugins – mit Treffzeit, Ort, Zielgruppe, Auszug und, wo die Gruppe eine Höchstzahl hat, den freien Plätzen. Der Button „In ChurchTools ansehen“ führt zur Gruppe in ChurchTools, wo man sich anmeldet. Unter *Gruppen → Einbinden → Darstellung der Gruppen* lässt sich dieser Button global für Raster, hervorgehobene Ansicht und Popup ausblenden.

Auf Wunsch mit **Gruppenfinder**: Knöpfe für Veranstalter, Kategorie und Zielgruppe plus Suche. Die Veranstalter-Auswahl erscheint, wenn der Shortcode alle aktiven Homepages zusammen anzeigt.

Voraussetzung ist eine aktive Homepage unter *ChurchTools → Gruppen → Homepages*, siehe [Einrichtung, Schritt 7](EINRICHTUNG.md#7-gruppen-zeigen-optional).

## Zwei Ansichten

**Raster:** alle Gruppen einer Homepage als Kacheln, mit den ersten 24 Wörtern des Textes samt Absätzen und Zeilenumbrüchen aus ChurchTools.

<img src="screenshots/gruppen.png" width="600" alt="Drei Gruppenkacheln mit dem Button In ChurchTools ansehen, eine davon mit der Zahl der freien Plätze">

**Hervorgehoben:** ausgewählte Gruppen je als große Kachel im Aufbau von „Nächster Termin“: Bild neben einem kurzen Auszug, den ganzen Text zeigt ein Klick auf die Kachel.

<img src="screenshots/gruppen-hervorgehoben.png" width="600" alt="Zwei hervorgehobene Gruppen, Bild links, rechts Name, Text, Treffzeit und Button">

## Gruppenfinder

Über dem Raster stehen auf Wunsch Knöpfe zum Eingrenzen und ein Suchfeld. Eingeschaltet wird er im Block und im WPBakery-Element mit „Gruppenfinder anzeigen“, im Shortcode mit `finder="1"`; das Suchfeld kommt mit „Suchleiste anzeigen“ bzw. `search="1"` dazu. Beides heißt und wirkt wie beim Eventfinder der Termine, und die Suchleiste gibt es auch ohne Finder.

- **Kategorie** oben, als Themen – etwa Hauskreise, Musik oder Kinder & Jugend.
- **Für wen:** die Zielgruppe. „Jeder“ ist kein eigener Knopf, sondern passt zu jeder Auswahl – wer Frauen wählt, sieht auch die offenen Gruppen.
- **Suche** (eigener Schalter) über Name, Kategorie, Wochentag, Zielgruppe und Beschreibung. Der Wochentag bleibt auf den Kacheln sichtbar und durchsuchbar, ist aber kein eigener Filter.

<img src="screenshots/gruppenfinder.png" width="600" alt="Gruppenfinder mit Knöpfen für Veranstalter, Kategorie und Zielgruppe, darunter ein Suchfeld und Gruppenkacheln">

Mehrere Knöpfe greifen zusammen: Die Auswahl eines Veranstalters und einer Kategorie schränkt die Liste auf passende Gruppen ein. Gefiltert wird im Browser, ohne Neuladen.

Die Veranstalter-Knöpfe lassen sich einfärben, wie die Kalenderknöpfe im Eventfinder: unter *Gruppen → Homepages* in der Spalte **Farbe** den Haken setzen und eine Farbe wählen. Ohne Haken bleibt der Knopf neutral.

**Die Knöpfe kommen aus ChurchTools.** Es erscheinen nur Filter, die die Gruppen-Homepage in ChurchTools eingeschaltet hat, und nur Knöpfe, die etwas eingrenzen: Haben alle Gruppen dieselbe oder gar keine Kategorie, fällt die Reihe weg. Damit der Finder nützt, pflegen die Gruppenverantwortlichen in ChurchTools je Gruppe:

| Feld in ChurchTools | Wofür |
| --- | --- |
| Kategorie | die Themenknöpfe – die Kategorien selbst legt ein Administrator in den Stammdaten an |
| Wochentag und Treffzeit | Zeile auf der Kachel; Wochentag wird auch von der Suche erfasst |
| Treffpunkt | Ortszeile auf der Kachel und im Popup |
| Zielgruppe | Knopf „Für wen“ – „Jeder“ nur, wenn die Gruppe wirklich allen offen steht |
| Bild und Beschreibung | Kachel, Popup und Suche |
| Höchstzahl (freiwillig) | freie Plätze auf der Kachel |

Neue Angaben erscheinen nach dem nächsten Gruppen-Abgleich.

## Einbinden

**Block oder WPBakery:** „ChurchTools Gruppen“ einfügen. Zuerst wird gewählt, ob alle Gruppen einer Homepage oder einzelne Gruppen erscheinen; danach steht nur das passende Feld da, dazu die Ansicht „Raster“ oder „Hervorgehoben“ und im Raster die Schalter „Gruppenfinder anzeigen“ und „Suchleiste anzeigen“.

**Shortcode:**

```
[ctp_groups homepage="Kleingruppen" columns="3"]
[ctp_groups finder="1" search="1"]
[ctp_groups groups="514,269" layout="featured"]
[ctp_groups homepage="Kleingruppen" finder="1" search="1"]
```

Unter *Gruppen → Homepages* steht neben jeder Homepage der passende Shortcode zum Kopieren, unter *Gruppen → Einbinden* stehen fertige Beispiele samt allen Optionen.

Ohne `homepage` oder `groups` erscheinen alle Gruppen der aktiven Homepages; Gruppen, die auf mehreren Homepages stehen, werden nur einmal ausgegeben. Ist dabei `finder="1"` gesetzt, zeigt der Finder zusätzlich Knöpfe für die Gruppen-Homepages. Ein ausgewählter Homepage-Knopf grenzt die Liste auf deren Gruppen ein.

**Einzelne Gruppen** stehen mit `groups="…"` in der angegebenen Reihenfolge da; die IDs stehen unter *Gruppen → Gruppenliste*. Wählbar sind nur Gruppen der aktiven Homepages. Fällt eine gewählte Gruppe dort heraus, verschwindet sie von der Seite; der Block zeigt sie als „nicht mehr verfügbar“.

## Gut zu wissen

- **ChurchTools entscheidet, was erscheint.** Es erscheinen die Gruppen, die die Homepage in ChurchTools öffentlich zeigt, Bilder nur, wo sie Gruppenbilder zeigt. Übernommen werden Name, Beschreibung, Kategorie, Treffzeit, Treffpunkt, Zielgruppe, Plätze und Bild – keine Leiter und nichts über Personen, auch wenn ChurchTools dem API-Key mehr mitschickt.
- **Ortszeile im Popup:** Ist beim Treffpunkt in ChurchTools eine Anschrift hinterlegt, lässt sich der Ortsname im Gruppen-Popup anklicken und öffnet die Adresse in Google Maps in einem neuen Tab. Ohne verwertbare Anschrift bleibt der Ort normaler Text. Neue Adressdaten kommen mit dem nächsten Gruppen-Abgleich.
- **Die freien Plätze sind so alt wie der letzte Abgleich.** Die Anmeldung in ChurchTools zeigt immer den echten Stand. Wer es genauer braucht, stellt das *Sync-Intervall* kürzer.
- **Aussehen wie die Termine:** Vorlage, Farben, Ecken, Bildformat und Reihenfolge aus *Einstellungen → Design* gelten auch hier. Hat eine Gruppe kein Bild, steht dort eine Farbfläche. Treffpunkt und Zielgruppe stehen mit ihren Symbolen unter der Treffzeit; die Ortszeile lässt sich dort mit „Ort“ ausblenden, die Zielgruppe mit dem Kalendernamen.
- **Gruppenkachel:** Ein Klick öffnet das Popup; dafür wird JavaScript benötigt. Ist eine eigene Gruppenseite aktiviert, führt der Link beim Öffnen in einem neuen Tab oder ohne JavaScript zu dieser Seite. Der separate Button kann weiterhin nach ChurchTools führen.
- **Eigene Gruppenseiten:** Unter *Gruppen → Homepages* lassen sich eigene Seiten je aktiver Homepage einschalten. Die Adresse lautet beispielsweise `/churchtools-gruppe/hauskreis/`. Bei gleichen Gruppennamen ergänzt das Plugin die Gruppen-ID; eine Namensänderung oder ein neuer Namenskonflikt kann die Adresse ändern. Eine Gruppe auf mehreren Homepages erhält eine Seite, sobald mindestens eine davon die Option aktiviert hat. Nach dem Deaktivieren ist sie nicht mehr erreichbar, sofern keine andere aktive Homepage sie freigibt. Die Anmeldung bleibt in ChurchTools.
- **Gruppen-Sitemap:** `/churchtools-gruppen-sitemap.xml` enthält die freigegebenen Gruppenseiten und wird in der dynamischen robots.txt angekündigt. Sie kann auch in der Google Search Console eingereicht werden.
