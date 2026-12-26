.. _adr-0022:

===================================================
ADR-0022: Lufox-Namen für Paket, Schlüssel und Code
===================================================

:Status: Angenommen
:Datum: 2026-12-24
:Bezug: Ersetzt die Namen in ADR-0002 und ADR-0015. Deren Entscheidungen
    bleiben bestehen.

.. _adr-0022-context:

Kontext
=======

Die Lufox Digital GmbH ist die frühere Netresearch DTT GmbH. Release 0.1.5 nennt
Lufox als Autor, aber Paket, Extension-Schlüssel und PHP-Namespaces tragen noch
den früheren Namen.

Composer, Packagist und das TYPO3 Extension Repository (TER) erkennen eine
Extension an ihrem Namen. Eine umbenannte Extension ist für sie eine andere, und
jede Installation muss Konfiguration und Code einmal ändern. Der Aufwand wächst
mit der Zahl der Installationen. HTTP Guard ist ein Alpha-Release. Packagist
zählte am 24. Dezember 2026 sieben Downloads und kein Paket, das die Extension
benötigt, das TER am Tag darauf 107 Downloads.

.. _adr-0022-decision:

Entscheidung
============

Die Extension trägt den Namen von Lufox überall dort, wo sie den Namen selbst
wählt:

.. list-table:: Namen
    :header-rows: 1
    :widths: 34 33 33

    * - Name
      - Vorher
      - Jetzt
    * - Composer-Paket
      - :literal:`netresearch/nr-http-guard`
      - :literal:`lufox/lf-http-guard`
    * - Extension-Schlüssel
      - :literal:`nr_http_guard`
      - :literal:`lf_http_guard`
    * - Namespace des TYPO3-Adapters
      - :php:`Netresearch\NrHttpGuard`
      - :php:`Lufox\LfHttpGuard`
    * - Namespace des Sicherheitskerns
      - :php:`Netresearch\HttpGuard`
      - :php:`Lufox\HttpGuard`
    * - Komponente im Entscheidungsprotokoll
      - :literal:`Netresearch.HttpGuard`
      - :literal:`Lufox.HttpGuard`
    * - Schlüssel in :literal:`HTTP.handler`
      - :literal:`nr/http-guard-…`
      - :literal:`lf/http-guard-…`

*   Das erste Release mit diesen Namen ist Version 0.3.0. Die Releases der Reihen
    0.1 und 0.2 behalten die früheren Namen, damit eine Versionsnummer immer für
    einen Namen steht.
*   Befehle, Optionen der Policy, Ursachencodes und die Felder eines
    Entscheidungsereignisses bleiben gleich. Sie enthalten keinen Firmennamen.
*   Der Guard lehnt mit :literal:`configuration_invalid` ab, solange der frühere
    Schlüssel eine Option enthält, die in der Policy fehlt oder dort einen
    anderen Wert hat, und wenn der neue Schlüssel keinen Wert hat. Er verwendet
    stattdessen weder den Rest der Policy noch seine Standardpolicy, denn dann
    gingen Regeln des Projekts verloren, und niemand würde es bemerken.
    :ref:`rename-lufox-refusal` nennt vier seltene Fälle, die er nicht erkennt.
*   :file:`composer.json` und :file:`ext_emconf.php` erklären einen Konflikt mit
    dem früheren Paket, weil sich zwei Guards in einer Installation für
    dieselben Anfragen registrieren und TYPO3 dann nicht mehr startet.
    Composer beachtet den Eintrag. TYPO3 ohne Composer beachtet ihn nicht,
    deshalb nennt das Handbuch die Reihenfolge für den Austausch.
*   Das Paket enthält keine Klassen-Aliase und erklärt nicht, das frühere Paket
    zu ersetzen.
*   Aufzeichnungen behalten die Namen ihrer Zeit: ADR-0001 bis ADR-0018, die
    datierten Nachweise in diesem Handbuch, unter :file:`Build/Reports/` und im
    Ordner :file:`evidence` des Sicherheitskorpus sowie das Changelog der
    veröffentlichten Releases.

:ref:`rename-lufox` beschreibt den Umstieg einer bestehenden Installation.

.. _adr-0022-alternatives:

Geprüfte Alternativen
=====================

*   **Die früheren Namen behalten:** kein Aufwand für bestehende Installationen,
    aber Paket und Extension-Schlüssel enthielten den Namen einer Firma, die
    nicht mehr so heißt, und ein späterer Umstieg beträfe mehr Installationen.
*   **Nur das Composer-Paket umbenennen:** Konfiguration, Namespaces und TER
    behielten einen zweiten Namen für dasselbe Produkt.
*   **Klassen-Aliase für die früheren Namespaces ausliefern:** Alter Code
    funktionierte weiter, aber jeder Typ des Sicherheitskerns hätte zwei Namen,
    die mit und ohne Composer zu testen wären. Kein bekanntes Paket hängt von
    der Extension ab, deshalb ist der Nutzen zu klein.
*   **Das frühere Paket mit** :literal:`replace` **ersetzen:** Composer nähme
    das neue Paket auch dort an, wo Code das frühere benötigt, und dieser Code
    scheiterte zur Laufzeit an fehlenden Klassen.
*   **Auch den früheren Schlüssel lesen:** Die Policy wirkte weiter, aber nichts
    zeigte, dass sie noch den alten Namen trägt. Mit dem Ende der Unterstützung
    ginge die Policy verloren.

.. _adr-0022-consequences:

Folgen
======

Das erste Release mit den neuen Namen ist eine inkompatible Änderung. Das TER
kündigt es einer Installation von :literal:`nr_http_guard` nie an. Composer nennt
das neue Paket, sobald das frühere als aufgegeben gekennzeichnet ist, unten in
Schritt 5. Einstellungen, die nichts prüft, etwa ein Log-Writer für die frühere
Komponente, verlieren ihre Wirkung ohne Meldung. Die Seite über den Umstieg
nennt sie.

Die Namen bestimmen auch eine Reihenfolge. TYPO3 sortiert Extensions ohne
Abhängigkeit nach ihrem Schlüssel und Event-Listener nach ihrem Identifier,
deshalb steht HTTP Guard jetzt vor Namen wie :literal:`mask` oder
:literal:`news`. Die Seite über den Umstieg nennt den Code, den das betrifft.

Packagist führt jeden Tag und jeden Branch eines Repositorys unter jedem Paket,
das auf das Repository zeigt, gleich welcher Name in :file:`composer.json`
steht. Deshalb dürfen nicht beide Pakete auf dieses Repository zeigen: Sonst
böte :literal:`netresearch/nr-http-guard` den neuen Code unter dem früheren
Namen an. Das neue Paket führt auch die Releases der Reihen 0.1 und 0.2 mit dem
früheren Code, deshalb nennt das Handbuch die Versionsbedingung :literal:`^0.3`.

Das erste Release benötigt deshalb diese Schritte, die kein Workflow ausführt:

1.  Das letzte Release mit den früheren Namen veröffentlichen, Version 0.2.1. Es
    nennt das neue Paket schon: Die Beschreibung im TER gehört zu einer
    hochgeladenen Version, und docs.typo3.org rendert ein Handbuch unter dem Paketnamen in
    :file:`composer.json`. Beides lässt sich später nur mit einem weiteren
    Release ändern.
2.  Danach, und bevor die neuen Namen den Branch :literal:`main` erreichen,
    :literal:`netresearch/nr-http-guard` auf Packagist auf
    `typo3_http_guard-0.2 <https://github.com/lufox-digital/typo3_http_guard-0.2>`_
    zeigen lassen, ein eigenes Repository, das mit diesem Release endet. Dort vor
    dem ersten Push GitHub Actions abschalten, sonst starten die mitkopierten
    Workflows. Bevor die Adresse bei Packagist geändert wird, braucht das neue
    Repository alle Tags bis zu diesem Release, denn Packagist blendet jede Version
    aus, deren Tag dort fehlt. Seine :file:`composer.json` darf den Eintrag
    :literal:`abandoned` noch nicht enthalten; ihn setzt erst Schritt 5. Ein
    späteres Release mit den früheren Namen bietet Packagist unter dem früheren
    Paketnamen nur an, wenn das neue Repository dessen Tag enthält.

    Hat das bisherige Repository ein Security Advisory für das frühere Paket
    veröffentlicht, prüfen, ob es in der GitHub Advisory Database steht, und es
    sonst auch im neuen Repository veröffentlichen. Laut seinem Quellcode entfernt
    Packagist in Schritt 4 ein Advisory, das nur aus dem bisherigen Repository
    stammt, weil dann kein Paket des betroffenen Herstellers mehr darauf zeigt. Ein
    späteres Advisory für das frühere Paket auch im neuen Repository veröffentlichen
    und auf der Packagist-Seite dieses Pakets „Fetch advisories“ wählen.
3.  Den Schlüssel :literal:`lf_http_guard` im TER registrieren; am 26. Dezember
    2026 erledigt. Das geht ohne Upload, muss aber vor Schritt 4 geschehen: Das TER importiert
    TYPO3-Pakete selbst von Packagist, und den Schlüssel eines solchen Pakets
    kann danach niemand mehr registrieren.
4.  Die neuen Namen erst kurz vor dem Tag mergen. Vom Merge bis zum Release
    nennen README und Handbuch ein Paket, von dem es noch keine brauchbare Version
    gibt. Die Änderung vorbereiten, die in :file:`composer.json` die Version 0.3.0
    und den Konflikt mit :literal:`netresearch/nr-http-guard` setzt, und sie
    direkt danach mergen. Ihren Branch nicht pushen, bevor Schritt 2 erledigt ist:
    Packagist gibt jedem Branch den Paketnamen von :literal:`main`, bis dahin
    steht das Paket dort also mit sich selbst in Konflikt. Zwischen Merge und Tag
    :literal:`lufox/lf-http-guard` bei Packagist einreichen, das den Namen von
    :literal:`main` übernimmt. Fehlt beim Tag der Schlüssel oder das Paket,
    scheitert der Job für diese Registry, nachdem das Release auf GitHub
    öffentlich ist.
5.  Sobald Packagist die Version 0.3.0 anbietet, das frühere Paket als aufgegeben
    kennzeichnen, mit :literal:`lufox/lf-http-guard` als Ersatz, und zwar in der
    :file:`composer.json` auf dem Default-Branch seines Repositorys. Vorher nennte
    Composer ein Paket, das sich nicht installieren lässt, und
    :literal:`composer audit` meldete einen Fehler, den kein Projekt beheben kann.
    Danach auf der Packagist-Seite des früheren Pakets „Update“ und „Fetch
    advisories“ wählen und prüfen, ob sie den Ersatz nennt und jedes
    veröffentlichte Advisory noch aufführt. Nach einer Änderung der Adresse
    richtet Packagist keinen Webhook ein und liest den Eintrag sonst womöglich erst
    Wochen später. Ein aufgegebenes Paket liest es nie von selbst, „Update“ deshalb
    auch nach jedem späteren Release dort wählen.
6.  Nach dem Upload ins TER die Freigabe des Handbuchs auf docs.typo3.org
    anfordern. Bis dahin führen die Links darauf in :file:`README.md` und
    :file:`SECURITY.md` ins Leere.
7.  Danach die Links auf Paket und Handbuch in :file:`.bestpractices.json` ändern,
    die zu einem Release mit den früheren Namen führen.
