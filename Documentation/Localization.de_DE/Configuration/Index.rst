.. _configuration:

=============
Konfiguration
=============

Die Policy liegt ausschließlich unter
:php:`$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['lf_http_guard']`.
Sie wird als unveränderlicher Snapshot geladen. Änderungen an
:literal:`HTTP.allowed_hosts` oder Vaults bisherigen Hostlisten erzeugen
keine HTTP-Guard-Endpoint-Freigabe. TYPO3 startet nicht, solange der frühere
Schlüssel :literal:`nr_http_guard` Optionen enthält, die in diesem fehlen oder
dort einen anderen Wert haben, und auch nicht, wenn dieser ohne Wert vorhanden
ist; siehe :ref:`rename-lufox-refusal`.

Die Beispiele gehören in die Projektkonfiguration, also in
:file:`config/system/additional.php`, ohne Composer in
:file:`typo3conf/system/additional.php`. Das frühere
:file:`typo3conf/AdditionalConfiguration.php` beachten TYPO3 13.4 und 14.3 nicht
mehr, sobald die neue Datei vorhanden ist. HTTP Guard bietet keinen
Backend-Editor für Sicherheitsfreigaben.

Der Guard liest die Policy einmal je Prozess, sobald etwas einen seiner Services
braucht. Das kann geschehen, während TYPO3 noch die Dateien
:file:`ext_localconf.php` lädt, zum Beispiel wenn eine Extension dort einen
Request sendet. Eine Policy aus der :file:`ext_localconf.php` einer Extension
oder die Log-Writer für die Entscheidungen des Guards können dann zu spät
kommen. Beides gehört in die Projektkonfiguration.

.. _configuration-example:

Internes Endpoint-Beispiel
=========================

Der Beispielhost und seine Adresse sind durch die konkret genehmigte
Produktionsintegration zu ersetzen. Das Profil wirkt nur für einen Client,
den die vertrauenswürdige Serviceverdrahtung an :literal:`erp-orders` bindet.

.. literalinclude:: _Policy.php
    :language: php
    :caption: Projektkonfiguration für einen gebundenen ERP-Client

Die statische Auflösung ist optional. Ohne sie erfolgt die kontrollierte
DNS-Auflösung. Alle gefundenen IP-Adressen müssen zum erlaubten Netz passen.
Ein gültiger öffentlicher Kandidat neben einem verbotenen privaten Kandidaten
macht die Antwort nicht zulässig.

.. _configuration-schema:

Schema und Validierung
======================

Unbekannte Felder, falsche Typen, ungültige Origins und ungültige CIDRs führen
zu :literal:`configuration_invalid`. Zeichenketten wie :literal:`"5"` oder
:literal:`"true"` ersetzen keine Integer oder Boolean. :literal:`CONNECT`
ist als Endpoint-Methode verboten. Profil-IDs bestehen aus höchstens 64
ASCII-Zeichen; erlaubt sind Buchstaben, Ziffern, Punkt, Unterstrich und
Bindestrich, beginnend mit Buchstabe oder Ziffer.

Die normalisierte Policy und der SHA-256-Hash der mitgelieferten Adressregeln
bestimmen die Revision. Gleichwertige Schreibweisen werden normalisiert.
Eine geänderte Regeldatei erzeugt eine andere Revision. Zur Verwendung neuer
Revisionen müssen Registry, Engine und Clients neu erzeugt werden; daraus
folgt keine automatische Widerrufsfunktion für alte Worker.

.. toctree::
    :maxdepth: 1

    Options
    Endpoints
