.. _installation:

============
Installation
============

Nach Installation und Aktivierung schützt die Extension bestehende Aufrufe
über die registrierte :literal:`RequestFactory` von TYPO3 automatisch. Der
Standardmodus :literal:`enforce` sperrt private Adressen, Loopback,
Cloud-Metadatenziele und besondere Netze, auch bei URLs aus Benutzereingaben,
Importen oder externen Daten. Dafür sind weder Änderungen an der Anwendung
noch eine Endpoint-Konfiguration erforderlich.

.. _installation-composer:

Mit Composer
============

Die Extension von
`Packagist <https://packagist.org/packages/lufox/lf-http-guard>`_
installieren:

.. code-block:: bash
    :caption: Installation im TYPO3-Projekt

    composer require lufox/lf-http-guard:^0.3.1
    vendor/bin/typo3 cache:flush
    vendor/bin/typo3 http-guard:config-check
    vendor/bin/typo3 http-guard:doctor

Ist Guzzle oder :literal:`symfony/console` in der Lock-Datei zu alt, zum Beispiel
Guzzle 8.5.4, lehnt Composer den ersten Befehl ab. Dann beide mit aktualisieren:

.. code-block:: bash
    :caption: Mit einem älteren Guzzle in der Lock-Datei

    composer require --no-update lufox/lf-http-guard:^0.3.1
    composer update lufox/lf-http-guard "guzzlehttp/*" symfony/console

Die Option :literal:`--with-all-dependencies`, die Composer vorschlägt, nicht
verwenden. Sie gibt auch den TYPO3 Core frei, und Composer ab Version 2.9 bricht
dann ab, wenn für die installierte TYPO3-Version eine Sicherheitslücke bekannt ist.
Composer 2.9.0 und 2.9.1 können auch die beiden Wege oben ablehnen, wenn für ein
anderes installiertes Paket, zum Beispiel TYPO3, eine Sicherheitslücke bekannt
ist, deshalb zuerst Composer selbst aktualisieren.

Composer registriert die Extension automatisch. Nach dem Neuaufbau der
Caches gilt für gewöhnliche RequestFactory-Aufrufe der geschützte
Standardmodus. Version 0.3.1 ist eine Alpha-Version zur Evaluierung. Die
aufgelösten Dependencies sind vor dem Deployment mit
:ref:`installation-requirements` abzugleichen. Eine separate
HTTP-Guard-Bibliothek ist nicht nötig.

.. note::
    Die Releases der Reihen 0.1 und 0.2 heißen :literal:`nr_http_guard`, als
    Composer-Paket :literal:`netresearch/nr-http-guard`. Eine solche
    Installation erhält kein Update auf den neuen Namen; siehe
    :ref:`rename-lufox`.

.. _installation-classic:

Klassisch ohne Composer
======================

:literal:`lf_http_guard` aus dem
`TYPO3 Extension Repository
<https://extensions.typo3.org/extension/lf_http_guard>`_ installieren.
Anschließend die Extension im Extension Manager aktivieren
und die Caches neu aufbauen. Der Standardmodus schützt öffentliche Anfragen
ohne eigene Policy-Konfiguration.

Das TER-Paket enthält die Extension-Dateien direkt auf der Archivebene.
Die Quellarchive aus den
`GitHub-Releases <https://github.com/lufox-digital/t3x-lf-http-guard/releases>`_
enthalten einen Ordner :file:`lf-http-guard/`. Beide Archive enthalten kein
zusätzliches Vendor-Verzeichnis. Die offizielle TYPO3-Installation stellt
Guzzle, PSR-Komponenten und Symfony bereit.

1. Eine unterstützte klassische TYPO3-Version installieren oder bereitstellen.
   Die geprüften offiziellen Archive 13.4.42 und 14.3.14 enthalten Guzzle
   8.6.0, Promises 3.2.0 und PSR-7 3.6.0 innerhalb der erlaubten Bereiche. Die
   Archive 13.4.36 bis 13.4.40 und 14.3.8 bis 14.3.12 enthalten ein Guzzle vor
   8.5.5. Die Laufzeitprüfung nimmt diese Versionen an; der Composer-Bereich für
   Guzzle beginnt später, siehe :ref:`installation-requirements`.
2. Die Extension aus dem TER installieren oder das dort heruntergeladene
   ZIP im Extension Manager importieren. Für eine manuelle Installation
   aus einem GitHub-Release das Quellarchiv entpacken und den **Inhalt**
   seines Ordners :file:`lf-http-guard/` nach
   :file:`typo3conf/ext/lf_http_guard/` kopieren. Die
   :file:`composer.json` der Extension muss direkt in diesem Zielordner
   liegen. Anschließend die Extension im Extension Manager aktivieren.
3. System- und Dependency-Injection-Caches neu aufbauen. Das mitgelieferte
   :file:`composer.json` bleibt dabei erhalten: TYPO3 benötigt seine Metadaten
   auch ohne eine Composer-Projektinstallation und registriert beide
   enthaltenen PHP-Namespaces selbst.
4. Die Diagnose ausführen. Für öffentliche Anfragen ist keine eigene Policy
   erforderlich; interne Integrationen benötigen ausdrücklich gebundene
   Endpoint-Clients.
   Für klassische Projekte lautet der CLI-Einstieg im Regelfall
   :file:`typo3/sysext/core/bin/typo3`. Der Pfad hängt von der Core-Verknüpfung
   des Projekts ab.

.. code-block:: bash
    :caption: Diagnose einer klassischen Installation

    php typo3/sysext/core/bin/typo3 cache:flush
    php typo3/sysext/core/bin/typo3 http-guard:config-check
    php typo3/sysext/core/bin/typo3 http-guard:doctor

Die offiziellen Anleitungen erläutern die
`klassische TYPO3-Installation mit Archiven
<https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/Administration/Installation/ClassicMode/TarballZip.html>`_
und das auch klassisch benötigte
`composer.json einer Extension
<https://docs.typo3.org/permalink/t3coreapi:ext-composer-json-classic-compatible>`_.

.. _installation-requirements:

Voraussetzungen
===============

Composer unterstützt TYPO3 :literal:`^13.4.12 || ^14.3` und PHP
:literal:`^8.2`. Core 13.4.12 ist das erste 13.4-Release, dessen
:literal:`RequestFactory::request()` das von der geschützten Factory benötigte
Argument :literal:`$context` annimmt. PHP muss zusätzlich die Anforderungen des eingesetzten
Core erfüllen. Kompatible Updates innerhalb dieser Bereiche benötigen
keine neue HTTP-Guard-Version. Die Laufzeitprüfung kontrolliert die echte
Core-Elternklasse und die SDK-Fähigkeiten; inkompatible APIs werden vor
einem nativen Sendeversuch abgelehnt.

.. list-table:: Unterstützte Versionsbereiche des Transports
    :header-rows: 1

    * - Guzzle
      - Promises
      - PSR-7
    * - :literal:`^7.15.2`
      - :literal:`^2.5.1`
      - :literal:`^2.13.0`
    * - :literal:`^8.5.5`
      - :literal:`^3.0.2`
      - :literal:`^3.1`

Guzzle 8.0.0 bis 8.5.4 kann an einen anderen Host senden, als eine Anwendung
aus der URI einer anderen PSR-7-Bibliothek gelesen hat
(`GHSA-2g6w-c7gx-fxj8 <https://github.com/advisories/GHSA-2g6w-c7gx-fxj8>`_).
Composer installiert deshalb 8.5.5 oder später. Der Guard beurteilt den Server,
den Guzzle kontaktiert, wiederholt aber keine Prüfung der Anwendung. Ohne
Composer liefert TYPO3 Guzzle mit; die Laufzeitprüfung nimmt es ab 8.2.0 an.

Die übrigen Untergrenzen stellen die benötigten Transport-APIs bereit. Composer
muss einen kompatiblen vollständigen Dependency-Graph innerhalb der
unterstützten Hauptversionen auflösen. Jede Transfer-Lease darf höchstens
ein natives Handle erzeugen. Verdeckte SDK-Wiederholungen können die
Policyprüfung pro Versuch dadurch nicht umgehen.

Die festen Core-/SDK-Fixtures dokumentieren reproduzierbare Prüfungen mit
konkreten Versionen. Sie begrenzen nicht die installierbaren Dependencies.
Die aktuellen Kompatibilitätsprüfungen stehen unter :ref:`development-unit`.
Die historische Kernmatrix deckt PHP 8.2–8.5 ab; künftig kompatible
PHP-Versionen sind erlaubt, aber damit noch nicht als geprüft ausgewiesen.
Die klassischen Extension-Metadaten erlauben TYPO3 13.4.12–14.3.99 und PHP
8.2.0–8.99.99. Die klassische TYPO3-Obergrenze ist enger als die
Composer-Bereiche und bezieht sich derzeit auf die LTS-Zweige 13.4/14.3.
Die zusammenhängende TER-Spanne kann die getrennte Core-14-Untergrenze
nicht ausdrücken: Die Laufzeitprüfung lehnt Core 14.0–14.2 ab. Die Core-Anforderungen an PHP und dieselben
Laufzeitprüfungen gelten auch dort.

Der kontrollierte Transport benötigt :literal:`ext-curl`, die Funktion
:literal:`curl_multi_exec` und funktional mindestens libcurl 7.59.0. Die
libcurl-Untergrenze bestätigt keinen Sicherheitsstand. Betriebssystem- und
PHP-Sicherheitsupdates sind nach den Hinweisen des jeweiligen Herstellers
zu installieren. Der Prozess benötigt Zugriff auf seine kontrollierten
DNS-Server oder ausdrücklich konfigurierte statische Hosteinträge.

.. warning::
    Prozessvariablen für HTTP-, HTTPS-, ALL- oder NO_PROXY werden unabhängig
    von ihrer Groß-/Kleinschreibung konservativ abgelehnt. Dies gilt auch für
    :literal:`NO_PROXY=*`. Ein Unternehmensproxy benötigt einen gesondert
    qualifizierten Adapter; diese Version enthält keinen Proxybetrieb.

.. _installation-check:

Installation prüfen
===================

:literal:`config-check` prüft die Schemafelder und meldet die Policyrevision.
:literal:`doctor` prüft den Modus, die Registry, den Service-Container,
Core-/SDK-Versionen, cURL-Fähigkeiten und Proxyvariablen. Beide Befehle senden
kein Ziel-HTTP. Exitcode 0 von :literal:`doctor` bestätigt den unterstützten
geschützten Modus. Exitcode 2 kennzeichnet einen ausdrücklich ungeschützten
Modus; Exitcode 3 eine ungültige Konfiguration oder eine nicht unterstützte
Fähigkeit. Details stehen unter :ref:`operations-diagnostics`.

Nach Aktivierung ist zunächst ein kontrolliertes öffentliches Ziel zu prüfen,
dann ein verbotenes internes Ziel mit unveränderten TCP-/HTTP-Zählern am Ziel.
Die Projektprüfung muss den tatsächlich verwendeten RequestFactory- oder
gebundenen Client aufrufen. Ein erfolgreicher Diagnosebefehl beweist keinen
beliebigen SDK-Pfad.

Zwei statische Routen können diese Anfragen ohne eigenen PHP-Code senden. Beide in
der Site-Konfiguration unter :guilabel:`Statische Routen` mit dem Typ
:guilabel:`Seite, Datei oder URL` anlegen: eine mit einer öffentlichen URL und eine
mit :literal:`http://127.0.0.1:9/`. Beim Aufruf der Adresse einer solchen Route ruft
TYPO3 deren URL mit der RequestFactory ab. Die erste Adresse zeigt die Antwort des
öffentlichen Ziels. Im Modus :literal:`enforce` endet die zweite mit dem Status 500,
und das Entscheidungsprotokoll enthält danach ein Ereignis mit der
:literal:`decision` :literal:`deny` und dem Ursachencode
:literal:`address_forbidden`. Im Modus :literal:`observe` lautet die
:literal:`decision` :literal:`would_deny`, und die Anfrage wird gesendet. Ein Status 500
zeigt dann nur, dass unter dieser Adresse nichts antwortet. Im Modus
:literal:`disabled` gibt es normalerweise kein Ereignis. Beide Routen danach wieder
entfernen.

.. _installation-update:

Updates und Deinstallation
=========================

Die Releases der Reihen 0.1 und 0.2 haben den Paketnamen
:literal:`netresearch/nr-http-guard`. Weder Composer noch der Extension Manager
aktualisiert sie auf 0.3.0 oder eine spätere Version; den Umstieg beschreibt
:ref:`rename-lufox`.

Welche Versionen der Extension Composer installiert, entscheidet die
Versionsbedingung. Mit :literal:`^0.3.1` aus :ref:`installation-composer` bleibt
:literal:`composer update` bei 0.3.x und nennt keine spätere Version;
:literal:`composer outdated lufox/lf-http-guard` nennt sie. Benötigt eine spätere
Version 0.3.x ein neueres Guzzle, als die Lock-Datei enthält, bleibt
:literal:`composer update lufox/lf-http-guard` bei der installierten Version und
weist nicht darauf hin. Dann auch Guzzle nennen:
:literal:`composer update lufox/lf-http-guard "guzzlehttp/*"`. Für eine andere
Release-Reihe zuerst das :ref:`changelog` lesen und dann die Versionsbedingung mit
:literal:`composer require` ändern.

Die anderen Pakete im Dependency-Lock des Projekts werden innerhalb der
unterstützten Bereiche aktualisiert. Ein kompatibles Patch- oder Minor-Update
benötigt keine neue Extension-Version. Änderungen an Extension und Adressregeln
werden geprüft, wenn diese Komponenten aktualisiert werden.
Nach jeder Policy- oder Paketänderung sind Caches neu aufzubauen und
langlebige Worker neu zu starten. Bereits erzeugte Clients behalten ihren
unveränderlichen Konfigurationsstand bis zum Austausch.

Ändern sich die Dateien der Extension in einer laufenden Installation, ist diese
Reihenfolge einzuhalten:

1.  PHP-FPM neu laden. OPcache kann noch die bisherigen PHP-Dateien enthalten.
    TYPO3 würde daraus seinen neuen Service-Container bauen und ihn bis zum
    nächsten Leeren der Caches behalten.
2.  Alle Caches mit dem Befehl :literal:`cache:flush` leeren.
3.  Prüft OPcache die Dateien nicht (:literal:`opcache.validate_timestamps=0`),
    PHP-FPM noch einmal neu laden. Es kann noch den bisherigen Service-Container
    enthalten. Sonst bemerkt OPcache den neuen nach der Zeit in
    :literal:`opcache.revalidate_freq`, standardmäßig 2 Sekunden. Bis dahin kann
    eine Seite noch mit einem Fehler enden.
4.  Eine Seite öffnen und :literal:`http-guard:doctor` ausführen. Antwortet die
    Seite mit einem Fehler oder meldet der Befehl
    :literal:`configuration_invalid`, die Schritte wiederholen. Einen vergessenen
    Schritt 2 bemerkt der Befehl nicht.

Ohne Zugriff auf PHP-FPM oder ohne Kommandozeile lassen sich die Schritte
ersetzen:

*   Statt eines Neuladens im Cache-Menü oben im Backend
    :guilabel:`Alle Caches leeren` wählen. Das leert OPcache, den
    Service-Container aber nur im Development-Kontext.
*   Statt :literal:`cache:flush` im Wartungsmodul zweimal
    :guilabel:`Flush TYPO3 and PHP Cache` wählen (:guilabel:`System > Wartung`
    in TYPO3 14.3, :guilabel:`Verwaltungswerkzeuge > Wartung` in TYPO3 13.4).
    Die Schaltfläche leert OPcache zuletzt, beim ersten Mal kann TYPO3 den
    Service-Container deshalb noch aus den bisherigen Dateien bauen.
*   Antwortet das Backend mit einem Fehler, das Install Tool verwenden. Es
    öffnet sich auch in diesem Zustand. Die Datei
    :file:`typo3conf/ENABLE_INSTALL_TOOL` anlegen (im Composer-Projekt
    :file:`var/transient/ENABLE_INSTALL_TOOL`), in TYPO3 14.3
    :literal:`/?__typo3_install` und in TYPO3 13.4 :literal:`/typo3/install.php`
    öffnen, mit dem Passwort des Install Tools anmelden und zweimal
    :guilabel:`Maintenance > Flush cache` wählen.
*   Endet auch das mit einem Fehler, enthält OPcache noch bisherige
    PHP-Dateien, und TYPO3 kann seinen Container daraus nicht bauen. Dann so
    lange warten, wie :literal:`opcache.revalidate_freq` angibt, ohne eigene
    Einstellung 2 Sekunden, und es erneut versuchen. Mit
    :literal:`opcache.validate_timestamps=0` hilft dann nur ein Neuladen von
    PHP.

Wird der Ordner :file:`typo3conf/ext/lf_http_guard` von Hand ersetzt, zuerst den
Cronjob des TYPO3-Schedulers anhalten. Sind die Caches gerade erst geleert
worden, eine Seite aufrufen, bevor der alte Ordner entfernt wird. Bis der neue
Ordner vollständig ist, keinen Befehl ausführen und das Install Tool nicht
verwenden. Sonst kann TYPO3 die Extension dauerhaft aus
:file:`typo3conf/PackageStates.php` entfernen, und die Website läuft dann ohne
den Guard. Schritt 4 zeigt das, weil es den Befehl :literal:`http-guard:doctor`
dann nicht gibt. Der Extension Manager führt die Extension in diesem Zustand als
inaktiv.

Ohne Composer behält TYPO3 den bisherigen Service-Container, bis die Caches
geleert sind, auch nach einem Update im Extension Manager. Passt er nicht zu den
neuen Dateien, enden Seiten mit einem Fehler, oder der Guard prüft den
HTTP-Client im Container nur wie die frühere Version.

Der Extension Manager kann HTTP Guard zusammen mit einer anderen Extension
aktualisieren, die die neue Version benötigt. Sendet diese Extension während
ihrer eigenen Einrichtung einen Request mit dem HTTP-Client im Container, kann
das Update mit dem Fehler :literal:`Call to undefined method` enden. Der Request wird nicht gesendet und die Website läuft
weiter, aber die Einrichtung der anderen Extension ist unvollständig. Dann alle
Caches leeren und danach die andere Extension im Extension Manager deaktivieren
und wieder aktivieren, gemeinsam mit den Extensions, die von ihr abhängen. Der
Befehl :literal:`extension:setup` wiederholt nicht alle Schritte einer
Aktivierung. Der Fehler lässt sich vermeiden: HTTP Guard zuerst allein
aktualisieren, die Caches leeren und erst dann die andere Extension
installieren.

Der Weg zurück zu einer früheren Version braucht dieselben Schritte. Bis zum
Leeren der Caches können Website und Backend mit HTTP 500 antworten, denn eine
frühere Version passt nicht zum Service-Container einer späteren. Der Befehl
:literal:`cache:flush` funktioniert auch in diesem Zustand. Für den Rückweg zu
:literal:`nr_http_guard` stattdessen :ref:`rename-lufox-back` folgen.

Enthält die Policy :ref:`Verbindungsprofile <connections>`, ist vor der Rückkehr
zu einer Version vor 0.2.0 der Schlüssel :literal:`connections` zu entfernen,
mit und ohne Composer. Eine solche Version weist den Schlüssel zurück: Jede
Seite und fast jeder Befehl endet dann mit :literal:`configuration_invalid`,
auch :literal:`cache:flush`. Vor dem Entfernen des Schlüssels ist jeder Service zu
ändern oder abzuschalten, der :php:`ConnectionClientFactoryInterface` verwendet,
wie das Beispiel unter :ref:`connections-usage`. Ohne sein Profil erhält ein
Service keinen Client, und eine Version vor 0.2.0 kennt dieses Interface nicht.
Diese Versionen tragen den früheren Namen: :literal:`netresearch/nr-http-guard`
anfordern und :ref:`rename-lufox-back` folgen.

Vor einer Deinstallation müssen gebundene Clients und Service-Aliases im
Projekt angepasst werden. Nach Deaktivierung entfällt die zusätzliche
Kontrolle des TYPO3-HTTP-Pfads. Deployment- und Rollback-Schritte stehen unter
:ref:`operations-rollout` und :ref:`operations-rollback`.

.. toctree::
    :maxdepth: 1

    Renaming
