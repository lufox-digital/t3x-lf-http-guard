.. _rename-lufox:

===========================================
Umstieg von nr_http_guard auf lf_http_guard
===========================================

HTTP Guard hat einen neuen Namen. Die Releases der Reihen 0.1 und 0.2 heißen
:literal:`netresearch/nr-http-guard` und haben den Extension-Schlüssel
:literal:`nr_http_guard`; das letzte davon ist Version 0.2.1. Ab Version 0.3.0
heißt das Paket :literal:`lufox/lf-http-guard` und hat den Extension-Schlüssel
:literal:`lf_http_guard`.

Für Composer und das TYPO3 Extension Repository (TER) ist der neue Name eine
andere Extension. Eine Installation von :literal:`nr_http_guard` erhält deshalb
keine Version ab 0.3.0, auch keine Sicherheitskorrekturen daraus, bis das
Projekt umsteigt. Diese Seite beschreibt den Umstieg. Eine neue Installation
beginnt mit :ref:`installation`.

Packagist führt das frühere Paket als aufgegeben und nennt das neue als Ersatz.
Diesem Hinweis nicht mit :literal:`composer require lufox/lf-http-guard` allein
folgen: Neben dem früheren Paket installiert Composer dann Version 0.2.1 des neuen,
die noch die alten Namen hat, und endet mit einem Fehler.
:literal:`composer remove lufox/lf-http-guard` nimmt das zurück. Zu Version 0.3
führen die Schritte unten.

Wegen derselben Markierung endet :literal:`composer audit` nach einem Update auf
0.2.1 mit einem Fehler, obwohl es zu dieser Version keine Sicherheitsmeldung gibt.
Der Umstieg beseitigt diese Ursache. Mit TYPO3 13.4 kann der Fehler bleiben, denn
:literal:`doctrine/annotations` ist ebenso markiert.
:literal:`composer config audit.abandoned report` macht aus dem Fehler einen
Hinweis, und zwar für jedes aufgegebene Paket des Projekts.
:literal:`composer config --unset audit.abandoned` nimmt das zurück.

.. _rename-lufox-names:

Alte und neue Namen
===================

.. list-table:: Namen vor und nach dem Umstieg
    :header-rows: 1
    :widths: 28 36 36

    * - Name
      - Reihen 0.1 und 0.2
      - Ab 0.3.0
    * - Composer-Paket
      - :literal:`netresearch/nr-http-guard`
      - :literal:`lufox/lf-http-guard`
    * - Extension-Schlüssel
      - :literal:`nr_http_guard`
      - :literal:`lf_http_guard`
    * - Repository auf GitHub, unterhalb von :literal:`lufox-digital`
      - :literal:`typo3_http_guard`
      - :literal:`t3x-lf-http-guard`
    * - Policy unter :php:`$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']`
      - :php:`['nr_http_guard']`
      - :php:`['lf_http_guard']`
    * - Log-Einstellungen unter :php:`$GLOBALS['TYPO3_CONF_VARS']['LOG']`
      - :php:`['Netresearch']['HttpGuard']`
      - :php:`['Lufox']['HttpGuard']`
    * - Hostliste für die Clients von HTTP Guard unter
        :php:`$GLOBALS['TYPO3_CONF_VARS']['HTTP']['allowed_hosts']`
      - :php:`['nr_http_guard']`
      - :php:`['lf_http_guard']`
    * - Komponente im Entscheidungsprotokoll
      - :literal:`Netresearch.HttpGuard`
      - :literal:`Lufox.HttpGuard`
    * - Namespace der öffentlichen PHP-Interfaces
      - :php:`Netresearch\HttpGuard`
      - :php:`Lufox\HttpGuard`
    * - Namespace des TYPO3-Adapters
      - :php:`Netresearch\NrHttpGuard`
      - :php:`Lufox\LfHttpGuard`
    * - Schlüssel in :literal:`HTTP.handler`
      - :literal:`nr/http-guard-boundary`, :literal:`nr/http-guard-terminal`
      - :literal:`lf/http-guard-boundary`, :literal:`lf/http-guard-terminal`
    * - Identifier des Event-Listeners
      - :literal:`nr-http-guard/register`
      - :literal:`lf-http-guard/register`

Die Optionen der Policy, die Ursachencodes, die Felder eines
Entscheidungsereignisses und die Befehle :literal:`http-guard:*` behalten ihre
Namen. Dieselbe Policy hat unter beiden Namen dieselbe Policyrevision.

Das `neue Repository <https://github.com/lufox-digital/t3x-lf-http-guard>`_ enthält
die Releases, Issues und Pull Requests aller Versionen. Die frühere Adresse führt
zu einem anderen Repository, das nur den Quellcode der Versionen 0.1 und 0.2
enthält. Sie in eigenen Links und Skripten ändern, und in der
:file:`composer.json`, wenn dort ein Eintrag unter :literal:`repositories` sie
nennt.

.. _rename-lufox-steps:

Eine Installation umstellen
===========================

Ein späteres Release kann sich auch anders verhalten. Zuerst das
:ref:`changelog` ab der eigenen Version lesen und ein Staging-System vor dem
Live-System umstellen. In einer klassischen Installation werden die Befehle meist
mit :file:`typo3/sysext/core/bin/typo3` aufgerufen. Ohne Kommandozeile oder ohne
Zugriff auf PHP-FPM auch :ref:`rename-lufox-buttons` lesen.

1.  Die :literal:`policyRevision` notieren, die die alte Version auf dem
    Staging-System und auf dem Live-System meldet:

    .. code-block:: bash
        :caption: Vor dem Umstieg

        vendor/bin/typo3 http-guard:config-check

    Unterscheiden sich die beiden Werte oder ist eine Extension nur auf dem
    Live-System aktiv, eine Kopie des Live-Systems als Staging-System verwenden.
    Sonst zeigen sich manche Folgen des Umstiegs erst auf dem Live-System.

2.  Das Projekt nach den alten Namen durchsuchen:

    .. code-block:: bash
        :caption: Code und Einstellungen eines Composer-Projekts mit altem Namen

        grep -rnE 'nr[-_/]http[-_]guard|Netresearch[^A-Za-z]+(Nr)?HttpGuard' \
            composer.json config packages
        grep -rnE "['\"]Netresearch['\"]" config packages

    Weitere Ordner mit eigenem Code in beiden Befehlen ergänzen, zum Beispiel
    :file:`src`, :file:`local_packages` oder :file:`Tests`.

    In einer klassischen Installation liegen Einstellungen und Extensions unter
    :file:`typo3conf/`. HTTP Guard selbst dabei auslassen, denn beide Versionen
    enthalten alte Namen:

    .. code-block:: bash
        :caption: Dieselbe Suche in einer klassischen Installation

        grep -rnE 'nr[-_/]http[-_]guard|Netresearch[^A-Za-z]+(Nr)?HttpGuard' \
            --exclude-dir=nr_http_guard --exclude-dir=lf_http_guard \
            typo3conf/system typo3conf/ext
        grep -rnE "['\"]Netresearch['\"]" \
            --exclude-dir=nr_http_guard --exclude-dir=lf_http_guard \
            typo3conf/system typo3conf/ext

    Benötigt die Extension eines anderen Anbieters das alte Paket oder nennt einer
    ihrer Listener :literal:`nr-http-guard/register`, zuerst prüfen, ob es davon eine
    Version für :literal:`lufox/lf-http-guard` gibt. In einem Composer-Projekt nennt
    :literal:`composer why netresearch/nr-http-guard` die Pakete, die es benötigen,
    und eine Suche nach dem Identifier in :file:`vendor` findet die übrigen. Gibt es
    keine solche Version, bei 0.2.1 bleiben.

3.  Die Policy unter dem neuen Schlüssel eintragen, meist in
    :file:`config/system/additional.php`, ohne Composer in
    :file:`typo3conf/system/additional.php`. Ihr Inhalt bleibt gleich. Jede Version
    liest ihren eigenen Schlüssel, deshalb können während des Umstiegs beide
    vorhanden sein:

    .. code-block:: php
        :caption: Unterhalb der Policy in der Datei additional.php

        if (isset($GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['nr_http_guard'])) {
            $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['lf_http_guard'] =
                $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['nr_http_guard'];
        }

    Ohne Composer kann eine Policy auch in
    :file:`typo3conf/AdditionalConfiguration.php` stehen, denn diese Datei nennt das
    Handbuch von 0.2.1. TYPO3 beachtet sie nicht, wenn
    :file:`typo3conf/system/additional.php` vorhanden ist, und nichts meldet das.
    Ihre Zeilen vor den weiteren Schritten dorthin verschieben, denn sie wirken dann
    zum ersten Mal. Das zuerst auf dem Staging-System tun und den Befehl aus
    Schritt 1 noch einmal ausführen. Weicht :literal:`mode` oder
    :literal:`policyRevision` von vorher ab, ändern die Zeilen die Policy: Die nicht
    gewünschten löschen. Erst danach dieselbe Änderung auf dem Live-System vornehmen.
    Den neuen Wert beider Systeme notieren. Er ersetzt den Wert aus Schritt 1.

    In einem Projekt ohne eigene Policy haben die Zeilen, die sie kopieren, keine
    Wirkung. Bis Schritt 8 eine Policy nur oberhalb dieser Zeilen ändern, unter dem alten
    Schlüssel.

    Ergänzen oder ändern andere Dateien einen Teil der Policy, etwa die
    :file:`ext_localconf.php` einer Extension, diesen Teil dort unter beiden
    Schlüsseln eintragen. Die neue Version startet nicht, solange der alte
    Schlüssel eine Option enthält, die im neuen fehlt oder dort einen anderen
    Wert hat; siehe :ref:`rename-lufox-refusal`.

4.  Diese Einstellungen auch unter dem neuen Namen eintragen. Die neue Version
    beachtet die alten nicht, und **nichts meldet das**:

    *   Log-Einstellungen, wenn das Entscheidungsprotokoll einen eigenen Writer
        hat. Ein Writer unter :php:`['LOG']['Netresearch']['HttpGuard']` oder,
        für alle Extensions des Anbieters, unter :php:`['LOG']['Netresearch']`
        erhält keine Ereignisse mehr.
    *   Eine Hostliste unter
        :php:`['HTTP']['allowed_hosts']['nr_http_guard']`. Sie beschränkt die
        Clients von HTTP Guard nicht mehr.
    *   Die Komponente in den Filtern der Log-Auswertung.

5.  Den eigenen Code anpassen. In einer klassischen Installation die Namen und
    die Abhängigkeiten erst während Schritt 6 ändern, nachdem die eigenen
    Extensions deaktiviert sind: Solange die alte Version aktiv ist, kann mit den
    neuen Namen jede Seite mit dem Status 500 enden, und das Deaktivieren der
    eigenen Extension kann scheitern. Nur der Identifier des Event-Listeners und
    die Korrekturen zur Reihenfolge weiter unten kommen vor Schritt 6.

    Mit den Korrekturen zur Reihenfolge beginnen. TYPO3 lädt Extensions, die nicht
    voneinander abhängen, in der Reihenfolge ihrer Schlüssel und ruft die
    Listener eines Events in der Reihenfolge ihrer Identifier auf. Namen zwischen
    :literal:`lf` und :literal:`nr`, zum Beispiel :literal:`mask`,
    :literal:`my_site` oder :literal:`news`, standen vor HTTP Guard und stehen
    jetzt dahinter. Hat eine eigene Extension einen solchen Schlüssel oder einer
    ihrer Listener einen solchen Identifier, nach diesen vier Stellen suchen. Die
    Suche aus Schritt 2 findet sie nicht. Die Korrekturen funktionieren mit
    beiden Versionen, deshalb vor Schritt 6 vornehmen:

    *   Ein Listener für das :php:`BootCompletedEvent`, der einen Handler in
        :literal:`HTTP.handler` ergänzt oder die Policy ändert. Er braucht den
        Eintrag
        :literal:`before: 'nr-http-guard/register,lf-http-guard/register'`.
        Ohne ihn scheitert jede Anfrage, weil der Handler hinter dem letzten von
        HTTP Guard steht, oder die Änderung der Policy bleibt ohne Wirkung, und
        **nichts meldet das**. Den Eintrag allen solchen Listenern geben, gleich
        welchen Identifier sie haben: Sobald ein Listener HTTP Guard in
        :literal:`before` oder :literal:`after` nennt, ruft TYPO3 alle Listener
        ohne eigenen Eintrag erst nach HTTP Guard auf, auch mit der alten Version.
    *   Ein Eintrag für :php:`Psr\Http\Message\RequestFactoryInterface` in
        :file:`Services.yaml`, der eine :php:`RequestFactory` des Cores oder
        einer davon abgeleiteten Klasse erzeugt oder ein Alias eines solchen
        eigenen Services ist. Damit startet TYPO3 nicht mehr. Den Eintrag
        entfernen, oder er besteht nur noch aus
        :literal:`alias: TYPO3\CMS\Core\Http\RequestFactory` und, falls
        vorhanden, :literal:`public`.
    *   Eine Anfrage in einer :file:`ext_localconf.php`. HTTP Guard kann sie
        jetzt ablehnen, und fängt der eigene Code die Exception nicht ab, endet
        jede Seite mit dem Status 500. Die Anfrage in einem Listener für das
        :php:`BootCompletedEvent` mit dem Eintrag
        :literal:`after: 'nr-http-guard/register,lf-http-guard/register'`
        senden.
    *   Eine :file:`ext_localconf.php`, die das ganze Array
        :php:`$GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects']` zuweist. Damit fehlt
        der Eintrag von HTTP Guard, und TYPO3 startet nicht mehr. Darin nur den
        eigenen Schlüssel setzen.

    Eine Korrektur kann ändern, was die alte Version tut. Ein Teil der Policy, den
    sie bisher ignoriert hat, wird wirksam. Und sobald ein Listener einen solchen
    Eintrag hat, läuft ein Listener ohne Eintrag nach HTTP Guard: Sein Teil der
    Policy geht verloren, oder sein Handler lässt jede Anfrage scheitern. Deshalb
    die Korrekturen vor allen Umbenennungen vornehmen, auch in einem
    Composer-Projekt, und sie mit der alten Version prüfen:

    1.  :literal:`cache:flush`, :literal:`http-guard:config-check` und
        :literal:`http-guard:doctor` ausführen.
    2.  Weicht die :literal:`policyRevision` vom anfangs notierten Wert ab oder
        meldet :literal:`doctor` den Ursachencode
        :literal:`configuration_invalid`, in allen Extensions nach Listenern für
        das :php:`BootCompletedEvent` suchen, auch in denen anderer Anbieter. Ändert
        einer die Policy und hat keinen Eintrag, seinen Teil in der
        :file:`additional.php` unterhalb der Policy und oberhalb der Zeilen aus
        Schritt 3 eintragen. Ergänzt einer einen Handler, braucht auch er den Eintrag
        von oben. Bietet sein Anbieter keine solche Version an, die Korrekturen
        rückgängig machen und bei 0.2.1 bleiben. Diese Änderungen einzeln vornehmen
        und nach jeder die drei Befehle ausführen: Ein eingetragener Teil wirkt nur,
        wenn die :literal:`policyRevision` vom vorigen Lauf abweicht.
    3.  Die :literal:`policyRevision` des letzten Laufs notieren und in den
        Schritten 7 und 8 mit ihr vergleichen. Bei der Rückkehr zu Code ohne die
        Korrekturen gilt wieder der anfangs notierte Wert.

    Auf dem Live-System die Korrekturen und die Änderungen aus Punkt 2 zusammen
    ausliefern, sonst noch nichts: Mit den Korrekturen allein kann es Anfragen
    senden, die seine Policy verbietet, oder gar keine mehr. Hat es eine eigene
    :file:`additional.php`, die Änderungen in dieser Datei vornehmen, vor Schritt 6
    auch die aus den Schritten 3 und 4. Beim Kopieren einzelner Dateien zuerst die
    :file:`additional.php` ändern und PHP-FPM neu laden, erst dann die anderen
    kopieren: OPcache kann die bisherige Datei behalten, und die Befehle zeigen das
    nicht. Bis die anderen kopiert sind, wendet ein Listener seinen Teil ein zweites
    Mal an. Das schadet nicht, wenn er feste Werte setzt oder ergänzt. Entfernt er
    Einträge oder rechnet er mit dem vorgefundenen Wert, die Website und den Scheduler
    während des Kopierens anhalten. Danach die Prüfung dort wiederholen: Die :literal:`policyRevision` muss
    den Wert aus Punkt 3 haben.

    Die Namespaces in PHP-Code, :file:`Services.yaml` und Tests umbenennen, die
    die Interfaces verwenden. Das neue Paket enthält keine Aliase für die alten
    Klassennamen, und ein vergessener Name verursacht oft keinen Fehler: Ein
    :php:`catch`-Block greift nicht mehr, oder ein ersetzter Service bleibt ohne
    Wirkung.

    Auch die Schlüssel aus :literal:`HTTP.handler` und den Identifier des
    Event-Listeners ändern, wo der eigene Code sie nennt, zum Beispiel in
    :php:`before('nr/http-guard-terminal', ...)` oder in :php:`after` eines
    eigenen Listeners. Mit dem alten Schlüssel scheitert jede Anfrage dieses
    Clients, und ein Listener, der vor der Registrierung eine Anfrage sendet,
    kann jede Seite mit dem Status 500 enden lassen. In einem Eintrag für diesen
    Identifier vor Schritt 6 beide nennen:
    :literal:`nr-http-guard/register,lf-http-guard/register` funktioniert mit
    beiden Versionen.

    Eine Abhängigkeit vom alten Paket in den eigenen Extensions ebenfalls ändern,
    in :file:`composer.json` zu :literal:`"lufox/lf-http-guard": "^0.3"` und in
    :file:`ext_emconf.php` zu :literal:`'lf_http_guard' => '0.3.0-0.3.99'`. Mit
    dem alten Namen meldet Composer einen Konflikt, und der Extension Manager
    aktiviert wieder die alte Version. Mit dem neuen Namen und :literal:`^0.2`
    kann Composer den alten Code installieren, der die Policy unter dem neuen
    Schlüssel nicht liest.

    Wer eine solche Extension veröffentlicht, gibt diese Änderung als neue
    Hauptversion heraus: Eine Version funktioniert nur mit einem der beiden Namen.
    In den Update-Hinweisen Betreiber ohne Composer bitten, dieser Seite zu folgen
    und die neue Version in Schritt 6 zu installieren, solange die Extension
    deaktiviert ist. Ist sie noch aktiv, aktiviert der Extension Manager beim
    Update beide Versionen von HTTP Guard, und jede Seite endet mit dem Status 500.

6.  Die Extension austauschen.

    In einem Composer-Projekt das Ergebnis zusammen mit den Schritten 3 bis 5
    ausliefern:

    .. code-block:: bash
        :caption: Das Paket in einem Composer-Projekt austauschen

        composer remove --no-update netresearch/nr-http-guard
        composer require --no-update lufox/lf-http-guard:^0.3.1
        composer update lufox/lf-http-guard
        vendor/bin/typo3 extension:setup
        vendor/bin/typo3 cache:flush

    Pakete, in denen die Suche aus Schritt 2 nur :literal:`nr-http-guard/register`
    gefunden hat, im Befehl :literal:`composer update` ergänzen. Composer meldet für
    sie keinen Konflikt, aber eine Anfrage in einem solchen Listener kann nach dem
    Update jede Seite mit dem Status 500 enden lassen. Sie nicht früher
    aktualisieren: Dasselbe kann geschehen, wenn ihre neue Version auf 0.2.1 trifft.

    Die alte Version bleibt installiert, bis :literal:`composer update` gelingt.
    Nennt dieser Befehl Guzzle, enthält die Lock-Datei eine zu alte Version. Dann
    auch :literal:`"guzzlehttp/*"` im Befehl ergänzen, zum Beispiel
    :literal:`composer update lufox/lf-http-guard "guzzlehttp/*"`. Steht HTTP Guard
    in der :file:`composer.json` unter :literal:`require-dev`, die ersten beiden
    Befehle mit :literal:`--dev` aufrufen. Composer 2.9.0 und 2.9.1 können das
    Update ablehnen, wenn für ein anderes installiertes Paket, zum Beispiel TYPO3,
    eine Sicherheitslücke bekannt ist, deshalb zuerst Composer selbst aktualisieren.

    Composer installiert nicht beide Versionen von HTTP Guard. Meldet es einen
    Konflikt, benötigt ein anderes Paket noch das alte, und
    :literal:`composer why netresearch/nr-http-guard` nennt es. Auch dieses Paket im
    Befehl :literal:`composer update` ergänzen. Unterstützt erst eine spätere
    Hauptversion eines Pakets den neuen Namen, diese Version vorher in der
    :file:`composer.json` zulassen. Unterstützt ihn keine Version, Schritt 5 und die
    Änderung der :file:`composer.json` rückgängig machen und bei 0.2.1 bleiben. Die
    Lock-Datei und die installierten Pakete haben sich bis dahin nicht geändert.

    In einer klassischen Installation ein Wartungsfenster verwenden, weil keine
    Anfrage geprüft wird, solange keine der beiden Versionen aktiv ist. Erhält
    das Live-System seine Dateien von einem Staging-System, stattdessen
    :ref:`rename-lufox-copy` folgen. Sonst diese Reihenfolge einhalten:

    1.  Den Cronjob des TYPO3-Schedulers anhalten. TYPO3 kann einen fälligen
        Task abschalten, dessen Befehl oder Klasse fehlt, und nach dem Umstieg
        meldet das nichts.
    2.  Im Extension Manager alle Extensions deaktivieren, die HTTP Guard
        benötigen oder seine Interfaces verwenden, auch die anderer Anbieter. Mit
        ihnen kann TYPO3 seinen Service-Container nicht bauen, solange HTTP Guard
        fehlt. Ebenso die anderer Anbieter deaktivieren, in denen ein Listener nur
        :literal:`nr-http-guard/register` nennt: Eine Anfrage darin kann nach
        Punkt 4 jede Seite mit dem Status 500 enden lassen.
    3.  :literal:`nr_http_guard` deaktivieren.
    4.  :literal:`lf_http_guard` aus dem TER installieren und aktivieren.
    5.  Die eigenen Extensions wie in Schritt 5 ändern und die anderer Anbieter
        auf eine Version für den neuen Namen aktualisieren. PHP-FPM neu laden und
        die Extensions wieder aktivieren. Ohne das Neuladen kann OPcache noch die
        frühere :file:`ext_emconf.php` einer solchen Extension enthalten, und
        TYPO3 aktiviert dann :literal:`nr_http_guard` wieder.
    6.  :literal:`extension:setup` und :literal:`cache:flush` ausführen.
    7.  Den Cronjob wieder starten. Lief er in der Zwischenzeit, im
        Backend-Modul des Schedulers nach abgeschalteten Tasks suchen.

    In einer anderen Reihenfolge kann jede Seite mit dem Status 500 enden, und
    der Extension Manager öffnet sich nicht mehr: wenn einer Extension aus Punkt 2
    HTTP Guard fehlt oder wenn beide Versionen aktiv sind, was TYPO3 nicht
    verhindert. Eine Anfrage in einer :file:`ext_localconf.php` wirkt genauso.
    Dann die Einträge der eigenen Extensions, aller anderen aus Punkt 2 und jeder
    Extension mit einer solchen Anfrage aus
    :file:`typo3conf/PackageStates.php` entfernen und, wenn beide Versionen dort
    stehen, auch den Eintrag :literal:`lf_http_guard`. PHP-FPM neu laden,
    :literal:`dumpautoload` und :literal:`cache:flush` ausführen und in der
    richtigen Reihenfolge fortfahren.

7.  PHP-FPM und alle langlebigen Worker neu starten, dann eine Seite öffnen und
    das Ergebnis prüfen. Endet die Seite mit dem Status 500,
    :literal:`cache:flush` ausführen und PHP-FPM noch einmal neu starten:

    .. code-block:: bash
        :caption: Nach dem Umstieg

        vendor/bin/typo3 http-guard:config-check
        vendor/bin/typo3 http-guard:doctor

    :literal:`policyRevision` muss den Wert aus Schritt 1 haben oder den, der nach
    den Korrekturen in Schritt 5 notiert wurde. Bei einem anderen Wert ändert noch
    eine Datei die Policy nur unter dem alten Schlüssel, zum Beispiel indem sie ein
    Profil entfernt, oder ein Listener aus Schritt 5 ändert sie zu spät, oder die
    Optionen innerhalb eines Endpoint-Profils stehen in einer anderen Reihenfolge,
    was die Regeln nicht ändert.

    :literal:`doctor` muss im Modus :literal:`enforce` mit dem Exitcode 0 enden und
    darf in keinem Modus :literal:`configuration_invalid` melden. Der Exitcode 2 in
    den Modi :literal:`observe` und :literal:`disabled` kommt nicht vom Umstieg, der
    Ursachencode :literal:`proxy_unsupported` wegen eines Proxys auch nicht: Die alte
    Version meldet beides ebenfalls. Gibt es keinen Proxy und nennt
    :literal:`message` eine HTTP-Einstellung von TYPO3, diese Einstellung
    korrigieren. Mit ihr scheiterten Anfragen auch vorher, die alte Version nannte
    sie aber nicht; siehe :ref:`operations-http-settings`. Startet TYPO3 nicht oder
    schlägt :literal:`doctor` auf andere Weise fehl, und keine Meldung nennt eine
    Option der Policy, die Einträge für den Event-Listener und die vier Stellen aus
    Schritt 5 prüfen, auch in Extensions anderer Anbieter.

    Danach zwei echte Anfragen senden, eine erlaubte und eine verbotene, und die
    verbotene im Entscheidungsprotokoll suchen. :ref:`installation-check-request`
    beschreibt einen Weg ohne PHP-Code und das erwartete Ergebnis je Modus. Im Modus
    :literal:`disabled` beurteilt HTTP Guard keine Anfrage. Dort nur prüfen, ob die
    erlaubte ihr Ziel erreicht. Die Suche aus Schritt 2 wiederholen: Im eigenen Code und
    in den eigenen Einstellungen dürfen nur die Einstellungen aus den Schritten 3 und
    4, die Einträge mit beiden Identifiern aus Schritt 5 und die Einstellungen
    anderer Extensions dieses Anbieters noch einen alten Namen haben.

8.  Warten, bis jedes System, das diese Dateien erhält, die neue Version hat, denn
    die alte liest den neuen Schlüssel nicht. Dann :literal:`nr_http_guard` in der
    Policy selbst in :literal:`lf_http_guard` umbenennen und die Zeilen aus Schritt 3
    löschen, die sie nur kopieren. Die Teile unter dem alten Schlüssel aus anderen
    Dateien und die alten Einstellungen aus Schritt 4 entfernen und die Einträge aus
    Schritt 5 auf :literal:`lf-http-guard/register` kürzen. Einen Log-Writer unter
    :php:`['LOG']['Netresearch']` behalten, wenn weitere Extensions dieses Anbieters
    installiert sind.

    :literal:`cache:flush` ausführen, weil TYPO3 die Dateien
    :file:`ext_localconf.php` zwischenspeichert, und danach
    :literal:`http-guard:config-check` noch einmal. :literal:`policyRevision` muss
    weiterhin denselben Wert haben wie in Schritt 7. Bei einem anderen Wert stand
    ein Teil der Policy nur unter dem alten Schlüssel, oder der neue Schlüssel
    enthält einen Tippfehler. Die Warnung :literal:`misplacedPolicies`, die bisher
    den alten Schlüssel nannte, muss leer sein, und :literal:`policySource` muss
    :literal:`EXTCONF.lf_http_guard` sein oder :literal:`default` in einem Projekt
    ohne eigene Policy. Im eigenen Code und in den eigenen Einstellungen darf
    die Suche aus Schritt 2 nur noch Einstellungen solcher anderen Extensions
    finden. Eine Extension eines anderen Anbieters darf die alte Version noch neben
    der neuen nennen, zum Beispiel in einem Eintrag mit beiden Identifiern oder in
    ihrem Changelog.

    In einer klassischen Installation außerdem die inaktive Extension
    :literal:`nr_http_guard` im Extension Manager entfernen.

.. _rename-lufox-copy:

Dateien von einem Staging-System kopieren
=========================================

Erhält das Live-System einer klassischen Installation seine Dateien von einem
Staging-System, auf dem der Umstieg erledigt ist, treten diese Schritte an die
Stelle von Schritt 6. Ein Wartungsfenster verwenden, denn in der Zwischenzeit
können Seiten mit dem Status 500 enden:

1.  Den Cronjob des TYPO3-Schedulers anhalten.
2.  :file:`typo3conf/ext`, :file:`typo3conf/autoload` und die Einstellungen aus
    den Schritten 3 und 4 kopieren. Enthält eine Datei mit diesen Einstellungen auch
    andere Einstellungen des Live-Systems, sie nicht ersetzen, sondern die
    Änderungen aus den Schritten 3 und 4 in ihr vornehmen. Den Ordner
    :file:`typo3conf/ext/nr_http_guard` auf dem Live-System behalten, bis der
    nächste Schritt erledigt ist, auch wenn das Staging-System ihn nicht mehr hat.
3.  **Ganz zuletzt** :file:`typo3conf/PackageStates.php` kopieren. In dieser
    Datei steht die Liste der aktiven Extensions. Sind auf dem Live-System
    andere Extensions aktiv als auf dem Staging-System, die Datei des
    Live-Systems und die Ordner dieser Extensions behalten. Darin nur den
    Eintrag :literal:`nr_http_guard` durch :literal:`lf_http_guard` ersetzen,
    den Schlüssel und den Pfad, und danach :literal:`dumpautoload` ausführen.
    TYPO3 sortiert die Liste neu, sobald jemand eine Extension aktiviert oder
    deaktiviert. Die Stellen aus Schritt 5 deshalb auch prüfen, wenn jede Seite
    jetzt funktioniert.
4.  PHP-FPM neu laden, dann :literal:`cache:flush` und
    :literal:`extension:setup` ausführen.
5.  Den Cronjob wieder starten und mit Schritt 7 fortfahren.

Startet TYPO3, während :file:`PackageStates.php` eine Extension nennt, deren
Ordner fehlt, auch für einen Befehl oder einen Cronjob, entfernt es die
Extension dauerhaft aus der Datei, und die Website läuft dann ohne sie. Fehlt
der Eintrag :literal:`nr_http_guard` aus diesem Grund, den neuen von Hand
ergänzen:

.. code-block:: php
    :caption: Eintrag in der Liste von typo3conf/PackageStates.php

    'lf_http_guard' => [
        'packagePath' => 'typo3conf/ext/lf_http_guard/',
    ],

Verlangt eine andere aktive Extension die fehlende in ihrer
:file:`ext_emconf.php`, behält TYPO3 den Eintrag und bricht stattdessen ab:
Jeder Befehl und das Install Tool enden mit einem Fehler. Den Eintrag dann von
Hand ersetzen, wie in Schritt 3.

Ohne :file:`PackageStates.php` endet jede Seite mit dem Status 500 oder führt
zum Install Tool. Die Datei kopieren, bevor sich dort jemand anmeldet. Sonst
schreibt das Install Tool eine neue, die weder HTTP Guard noch die eigenen
Extensions nennt, und die Website läuft dann ohne sie. Ohne
:file:`typo3conf/autoload` endet jede Seite mit dem Status 500, bis der Befehl
:literal:`dumpautoload` gelaufen ist.

Prüft OPcache die Dateien nicht (:literal:`opcache.validate_timestamps=0`) und
lässt sich PHP-FPM nicht neu laden, die Dateien nicht kopieren: Jede Seite würde
mit dem Status 500 enden, bis jemand PHP-FPM neu lädt. Dann den Extension
Manager verwenden, wie in Schritt 6.

.. _rename-lufox-buttons:

Ohne Kommandozeile oder ohne Zugriff auf PHP-FPM
================================================

Das Backend und das Install Tool ersetzen die TYPO3-Befehle dieser Seite, auch
auf dem Rückweg. :ref:`installation-update` zeigt, wie sich das Install Tool
öffnen lässt, selbst wenn jede Seite mit dem Status 500 endet, und was zu tun ist,
wenn eine seiner Schaltflächen mit einem Fehler endet.

.. list-table:: Ersatz für die Befehle
    :header-rows: 1
    :widths: 36 64

    * - Befehl oder Schritt
      - Ersatz
    * - PHP-FPM neu laden oder neu starten
      - :guilabel:`Alle Caches leeren` im Cache-Menü oben im Backend. Das leert
        OPcache. Endet das Backend mit dem Status 500, mit dem Install Tool
        fortfahren.
    * - :literal:`cache:flush`
      - :guilabel:`Flush cache` im Install Tool, zweimal
    * - :literal:`extension:setup`
      - :guilabel:`Analyze Database Structure` im Install Tool
    * - :literal:`dumpautoload`
      - :guilabel:`Dump autoload` im Install Tool. OPcache bemerkt geänderte
        Dateien nicht sofort. So lange warten, wie
        :literal:`opcache.revalidate_freq` angibt, ohne eigene Einstellung 2
        Sekunden: nach einer Änderung an :file:`PackageStates.php` vor dieser
        Schaltfläche und danach vor der nächsten. Endet dann trotzdem jede Seite
        mit dem Status 500, warten, noch einmal :guilabel:`Dump autoload`
        wählen, wieder warten und danach zweimal :guilabel:`Flush cache` wählen.
    * - :literal:`http-guard:config-check` mit der alten Version
      - Das Feld :literal:`policyRevision` eines Ereignisses im
        Entscheidungsprotokoll, das neuer ist als die letzte Änderung und das Leeren
        der Caches danach. Ohne eigenen Log-Writer enthält das Log unter
        :file:`typo3temp/var/log/` nur abgelehnte Anfragen. Gibt es kein solches
        Ereignis, eine abgelehnte Anfrage auslösen, wie
        :ref:`installation-check-request` beschreibt. Im Modus :literal:`disabled` beurteilt HTTP Guard keine Anfrage,
        deshalb gibt es normalerweise kein Ereignis für den Vergleich. Dann in allen
        Extensions nach den Listenern aus Schritt 5 suchen. Ein Ereignis mit dem
        Ursachencode :literal:`configuration_invalid` weist auf einen Handler hinter
        HTTP Guard hin.
    * - :literal:`http-guard:config-check` mit der neuen Version
      - :guilabel:`Policyrevision` in der :ref:`control-center` oder dasselbe Feld
        eines Ereignisses der neuen Version, ebenfalls neuer als die letzte Änderung
        und das Leeren der Caches danach. Ein solches Ereignis hat die Komponente
        :literal:`Lufox.HttpGuard`.
    * - :literal:`http-guard:doctor`
      - Der Kasten oben in der :ref:`control-center`, der sagt, ob Anfragen geschützt
        sind, und eine erlaubte und eine abgelehnte Anfrage mit der RequestFactory,
        wie in Schritt 7. Die erlaubte muss ihr Ziel erreichen. Die abgelehnte hat
        im Modus :literal:`enforce` im Entscheidungsprotokoll die
        :literal:`decision` :literal:`deny` und erreicht ihr Ziel nicht.

.. _rename-lufox-back:

Zur alten Version zurückkehren
==============================

Die Extension, den eigenen Code und den Dependency-Lock gemeinsam
wiederherstellen, wie :ref:`operations-rollback` beschreibt. Bis Schritt 8 sind
die alten Einstellungen noch vorhanden, und die alte Version liest sie. Nach
Schritt 8 zuerst die Policy wieder unter dem alten Schlüssel ablegen, neben dem
neuen, und die Einstellungen aus Schritt 4 unter ihren alten Namen. Das gilt
auch für ein Live-System, das seine Einstellungen von einem Staging-System nach
Schritt 8 erhalten hat. Ohne sie verwendet die alte Version ihre Standard-Policy
statt der des Projekts. In den Einträgen, die Schritt 8 gekürzt hat, wieder beide
Identifier nennen. Sonst kann ein Listener, der eine Anfrage sendet, jede Seite
mit dem Status 500 enden lassen.

In einer klassischen Installation wie in Schritt 6 ein Wartungsfenster
verwenden, weil keine Anfrage geprüft wird, solange keine der beiden Versionen
aktiv ist. Den Cronjob des Schedulers anhalten und Schritt 6 im Extension Manager
rückwärts durchführen: dieselben Extensions wie dort deaktivieren,
:literal:`lf_http_guard` deaktivieren, :literal:`nr_http_guard` aktivieren (nach
Schritt 8 zuerst wieder aus dem TER installieren), die früheren Versionen dieser
Extensions wiederherstellen, PHP-FPM neu laden, sie wieder aktivieren,
:literal:`cache:flush` ausführen und den Cronjob wieder starten.

Werden stattdessen die Dateien zurückkopiert, sie aus einer Sicherung des
Live-Systems nehmen, weil auf einem anderen System andere Extensions aktiv sein
können. Die Reihenfolge aus :ref:`rename-lufox-copy` einhalten: den Cronjob
anhalten, :file:`typo3conf/ext`, :file:`typo3conf/autoload` und die
Einstellungen aus den Schritten 3 und 4 kopieren, ohne den Ordner
:file:`lf_http_guard` zu löschen, und erst danach
:file:`typo3conf/PackageStates.php` kopieren. PHP-FPM neu laden,
:literal:`cache:flush` ausführen und den Cronjob wieder starten. Derselbe
Abschnitt sagt, was zu tun ist, wenn eine dieser Dateien fehlt.

Am Ende PHP-FPM und alle Worker neu starten. :literal:`http-guard:config-check`
muss die :literal:`policyRevision` aus Schritt 1 zeigen oder, wenn der eigene Code
die Korrekturen noch enthält, die aus Schritt 5. Weicht der Wert ab, liest die alte
Version die Policy nicht oder nur zum Teil. Dann prüfen, unter welchen Schlüsseln
die Einstellungen stehen.

.. _rename-lufox-refusal:

Der alte Schlüssel stoppt TYPO3
===============================

In zwei Fällen stoppt HTTP Guard TYPO3 mit :literal:`configuration_invalid`, und
jede Seite endet mit dem Status 500:

*   Der alte Schlüssel enthält eine Option, die im neuen fehlt oder dort einen
    anderen Wert hat. Diese Unterschiede zählen nicht: die Reihenfolge in einer
    Liste, eine Option mit ihrem Standardwert, die im neuen Schlüssel fehlt, und
    :literal:`endpoints`, :literal:`connections` oder eine Liste außerhalb der
    Profile, die unter dem alten Schlüssel leer ist.
*   Der neue Schlüssel hat keinen Wert, zum Beispiel weil eine Zeile den alten
    Schlüssel kopiert, obwohl es ihn nicht mehr gibt.

Ein weiteres Profil, ein weiteres gesperrtes Netz oder eine Option, die nur der
neue Schlüssel enthält, stoppt TYPO3 nicht. Das zeigt nur die
:literal:`policyRevision`, die Schritt 7 vergleicht. Ein weiterer Eintrag in einer
Liste eines Profils oder eines statischen Hosts stoppt TYPO3, weil er mehr
erlaubt.

In vier seltenen Fällen startet TYPO3 ebenfalls, obwohl eine Regel des Projekts
fehlt, und nur die :literal:`policyRevision` zeigt es:

*   Eine andere Datei entfernt einen Teil der Policy nur unter dem alten
    Schlüssel, zum Beispiel ein Profil, alle :literal:`endpoints` oder
    :literal:`resolver.staticHosts` oder die Option :literal:`mode` oder
    :literal:`allowLoopback`. Unter dem neuen Schlüssel gilt der Teil weiter, und
    der Zugriff, den er erlaubt, bleibt möglich. Ihn unter beiden Schlüsseln
    entfernen.
*   Die Policy wurde zum neuen Schlüssel verschoben statt kopiert, und eine
    andere Datei kürzt eine Liste eines Profils nur unter dem alten Schlüssel.
*   Der neue Schlüssel hat keinen Wert, und eine Extension ergänzt darunter
    ihren eigenen Teil.
*   Ein Listener für das :php:`BootCompletedEvent` ändert die Policy und läuft
    jetzt später als :literal:`lf-http-guard/register`. Die Option in
    :file:`additional.php` setzen oder dem Listener den Eintrag aus Schritt 5
    geben.

Auch eine :file:`ext_localconf.php` kann die Policy zu spät ändern: wenn TYPO3 sie
nach der einer anderen Extension lädt, die dort schon einen Service von HTTP Guard
benutzt hat, zum Beispiel einen Verbindungsclient. TYPO3 startet dann nicht, auch
wenn die Option unter beiden Schlüsseln steht, und die Meldung nennt diesen Grund.
Die Option in :file:`additional.php` setzen.

Die Meldung steht im TYPO3-Log, und die Befehle zeigen sie an. Sie nennt die
ersten drei Optionen mit ihrem Pfad, zum Beispiel
:literal:`endpoints.acme-feed`; :literal:`http-guard:config-check` listet alle
auf. Hostnamen enthält sie nicht: Für einen statischen Host steht seine Position
unter dem alten Schlüssel, :literal:`resolver.staticHosts#2` ist also der zweite.

HTTP Guard startet weder mit dem Rest der Policy noch mit der Standardpolicy: Es
fehlten Profile, :literal:`deniedCidrs` oder andere Regeln des Projekts, und
niemand würde es bemerken.

Die genannten Optionen auch unter dem neuen Schlüssel eintragen, und zwar in der
Datei, die sie setzt: :file:`config/system/additional.php`, ohne Composer
:file:`typo3conf/system/additional.php`, oder die :file:`ext_localconf.php` einer
Extension. Benutzt eine andere Extension schon in ihrer
:file:`ext_localconf.php` einen Service von HTTP Guard, die Optionen in
:file:`additional.php` eintragen: TYPO3 startet nicht, wenn eine Datei, die es
später lädt, die Policy ändert. Ist die Policy unter dem neuen Schlüssel schon
vollständig, stattdessen den alten Schlüssel entfernen, aber erst, wenn jedes
System, das diese Datei erhält, die neue Version hat: Die alte liest nur den
alten Schlüssel. Bis dahin beide Schlüssel angleichen. Nach einer Änderung an
:file:`additional.php` PHP-FPM neu laden, nach einer Änderung an einer
:file:`ext_localconf.php` :literal:`cache:flush` ausführen.

Muss TYPO3 wieder starten, bevor die Ursache gefunden ist, am Ende
derselben :file:`additional.php` die ganze Policy durch eine leere ersetzen:

.. code-block:: php
    :caption: Notfall-Policy ohne Optionen

    $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['lf_http_guard'] = [];
    unset($GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['nr_http_guard']);

Dann gelten die Standardwerte, und Anfragen an öffentliche Ziele bleiben möglich
und geschützt. Die Policy enthält kein Profil, deshalb scheitert jeder Client,
der an eines gebunden ist, mit :literal:`grant_invalid`, und zusätzlich gesperrte
Netze des Projekts sind nicht gesperrt. Die beiden Zeilen helfen nicht gegen eine
Option, die eine :file:`ext_localconf.php` unter dem alten Schlüssel setzt, denn
TYPO3 lädt diese Datei später.
