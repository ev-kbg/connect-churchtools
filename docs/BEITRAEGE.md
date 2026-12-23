# Beiträge anzeigen

Zurück zur [Übersicht](../README.md).

Beiträge aus ChurchTools als Neuigkeiten auf der Website: Titel, Datum, Gruppe, ein kurzer Auszug und das erste Bild als Kachel, in derselben Optik wie die Gruppen. Ein Klick auf die Kachel öffnet den ganzen Beitrag mit allen Bildern im Popup.

<img src="screenshots/beitraege.png" width="600" alt="Drei Beitragskacheln mit Bild, Titel, Auszug, Datum und Gruppe">

## Was übernommen wird

Übernommen werden Beiträge, die der API-User in ChurchTools sehen darf und deren **einzelne Beitragssichtbarkeit** auf „für alle sichtbar, die die Gruppe sehen“ (`group_visible`) steht. Das gilt auch für interne Gruppen: Der Beitrag wird dadurch auf der WordPress-Website öffentlich. Beiträge mit der Sichtbarkeit „nur für Gruppenmitglieder“ (`group_intern`) bleiben ausgeschlossen. Abgelaufene, gesperrte und aus einer anderen ChurchTools-Instanz eingebundene Beiträge werden ebenfalls nicht übernommen.

Der API-User bestimmt, welche Gruppen der Abgleich erreichen kann. Verwende deshalb einen eigenen ChurchTools-User und gib ihm nur Zugriff auf Gruppen, deren `group_visible`-Beiträge öffentlich auf der Website erscheinen dürfen. Die Einbettung kann anschließend mit `groups` auf einzelne Gruppen beschränkt werden; ohne Gruppenfilter erscheinen alle gespeicherten Beiträge.

Übernommen werden Titel, Text, Veröffentlichungsdatum, Ablaufdatum, Gruppe und bis zu vier Bilder je Beitrag. **Keine Verfasser, Kommentare oder Reaktionen**: Sie nennen Personen.

Vorgehalten werden standardmäßig die neuesten 30 Beiträge. Unter *Beiträge → Synchronisation* lässt sich die Grenze von 1 bis 100 einstellen. Eine Änderung stößt bei eingeschaltetem Abgleich einen neuen Lauf an.

## Einschalten

Beiträge sind ausgeschaltet, bis jemand sie einschaltet. Solange fragt das Plugin ChurchTools nicht nach Beiträgen.

1. *ChurchTools → Beiträge → Synchronisation*: **Gruppensichtbare Beiträge aus ChurchTools übernehmen** anhaken, gewünschte Importgrenze und Intervall wählen (standardmäßig 30 Beiträge und stündlich) und speichern. Der erste Abgleich startet danach von selbst.
2. Unter *Beiträge → Beitragsliste* steht, was übernommen ist, mit der ID der Gruppe für den Shortcode.

Abgefragt wird mit dem API-Key aus *Einstellungen → Verbindung*. Die Rechte des API-Users begrenzen, welche Gruppenbeiträge abgefragt werden können. `group_visible`-Beiträge aus diesen Gruppen werden öffentlich auf der Website angezeigt, auch wenn die Gruppe in ChurchTools intern ist. `group_intern`-Beiträge werden nicht übernommen. Wer wieder ausschaltet, entfernt mit dem nächsten Lauf die übernommenen Beiträge samt Bildern; auf der Website verschwinden sie schon sofort.

## Einbinden

**Block oder WPBakery:** „ChurchTools Beiträge“ einfügen. Ohne Haken bei den Gruppen erscheinen die gespeicherten Beiträge aller Gruppen, auf die der API-User Zugriff hat. Dazu kommen die Ansicht „Raster“ oder „Hervorgehoben“, die Spaltenzahl und die Anzahl der Beiträge.

**Shortcode:**

```
[ctp_posts]
[ctp_posts layout="featured" limit="1"]
[ctp_posts groups="31,44" columns="2" limit="4"]
[ctp_posts finder="1" paging="1" limit="6" click="page"]
```

| Attribut | Bedeutung | Standard |
| --- | --- | --- |
| `groups` | Nur Beiträge dieser Gruppen, nach ID, kommagetrennt. Leer = alle gespeicherten Gruppen. | – |
| `limit` | Wie viele Beiträge erscheinen, die neuesten zuerst. `0` = alle gespeicherten. | `6` |
| `layout` | `grid` (Kachelraster mit Auszug) oder `featured` (je Beitrag eine große Kachel, Bild daneben) | `grid` |
| `columns` | Höchstens so viele Spalten (2–6), wie in den Inhaltsbereich passen. Nur bei `grid`. | `3` |
| `finder` | `1` zeigt Filterknöpfe für Gruppen der Einbindung. | `0` |
| `paging` | `1` zeigt bei Bedarf „Weitere Beiträge laden“. `limit` bestimmt die Anzahl pro Schritt; `limit="0"` zeigt alle. | `0` |
| `click` | `popup` öffnet den Beitrag im Popup, `none` deaktiviert den Klick, `page` öffnet eine öffentliche WordPress-Einzelseite. | `popup` |

Fertige Beispiele mit den Gruppen der eigenen Instanz stehen unter *Beiträge → Einbinden*.

Unter *Beiträge → Beitragsliste* können für jede importierte Gruppe ein Alias und eine eigene Farbe eingestellt werden. Der Alias ersetzt den Gruppennamen bei den Beiträgen und im Finder; die Farbe wirkt wie die Kalenderfarbe bei Terminen. Die Einstellungen bleiben erhalten, wenn vorübergehend kein Beitrag der Gruppe importiert ist.

## Gut zu wissen

- **Aussehen wie Gruppen und Termine:** Vorlage, Farben, Ecken, Bildformat und Reihenfolge aus *Einstellungen → Design* gelten auch hier. Das Datum steht mit Kalendersymbol, die Gruppe darunter. Wer unter *Kachel* das Datum ausblendet, blendet das Veröffentlichungsdatum aus. Wer den Kalendernamen ausblendet, blendet die Gruppe aus.
- **Kein Button nach ChurchTools:** Ein Beitrag hat in ChurchTools keine öffentliche Einzelseite. Ohne JavaScript führt die Kachel zur Gruppenseite in ChurchTools; bei internen Gruppen ist sie nur nach Anmeldung zugänglich.
- **Eigene Beitragsseiten:** `click="page"` verlinkt auf eine öffentliche WordPress-Seite mit dem vollständigen Beitrag. Unter dem Titel stehen Datum und Gruppe, danach das erste Bild, der Text und gegebenenfalls weitere Bilder. Die Seite ist nur erreichbar, solange der Beitrag importiert und sichtbar ist.
- **Finder und Nachladen** benötigen JavaScript und berücksichtigen nur bereits importierte Beiträge, nicht den gesamten ChurchTools-Verlauf. Ohne JavaScript werden alle Beiträge der Einbindung angezeigt, wenn Finder oder Nachladen aktiviert sind.
- **Öffentliche Ausgabe:** Eine interne ChurchTools-Gruppe bleibt intern. Ihre übernommenen `group_visible`-Beiträge werden jedoch öffentlich auf WordPress angezeigt; prüfe daher die Gruppenrechte des API-Users und die Beitragstexte.
- **Neue Beiträge** erscheinen spätestens nach dem eingestellten Intervall. *Jetzt synchronisieren* holt sie sofort.
- **Die Bilder sind Kopien** in der Mediathek, wie bei Terminen und Gruppen. Besucher laden nichts von ChurchTools.
- **Eine kurze Störung nimmt der Website nicht die Beiträge:** Liefert ChurchTools plötzlich gar keine Beiträge mehr, bleiben die zuletzt geladenen drei Läufe lang stehen.
