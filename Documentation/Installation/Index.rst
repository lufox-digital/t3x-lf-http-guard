.. _installation:

============
Installation
============

Install and activate the extension to protect existing calls through
TYPO3's registered :literal:`RequestFactory` automatically. The default
:literal:`enforce` mode blocks private, loopback, cloud metadata and
special-purpose destinations, including URLs supplied by users, imports
or external payloads. No application rewrite or endpoint configuration
is required to enable this default protection.

.. _installation-composer:

With Composer
=============

Install the extension from
`Packagist <https://packagist.org/packages/lufox/lf-http-guard>`_:

.. code-block:: bash
    :caption: Installation in a TYPO3 project

    composer require lufox/lf-http-guard:^0.3.1
    vendor/bin/typo3 cache:flush
    vendor/bin/typo3 http-guard:config-check
    vendor/bin/typo3 http-guard:doctor

If Guzzle or :literal:`symfony/console` in the lock file is too old, for example
Guzzle 8.5.4, Composer refuses the first command. Then let it update both as well:

.. code-block:: bash
    :caption: With an older Guzzle in the lock file

    composer require --no-update lufox/lf-http-guard:^0.3.1
    composer update lufox/lf-http-guard "guzzlehttp/*" symfony/console

Do not use the option :literal:`--with-all-dependencies`, which Composer suggests.
It also releases the TYPO3 Core, and Composer 2.9 or later then fails if the
installed TYPO3 version has a known security advisory. Composer 2.9.0 and 2.9.1
can refuse both ways above as well if another installed package, for example
TYPO3, has a known security advisory, so update Composer itself first.

Composer registers the extension automatically. After rebuilding caches,
ordinary RequestFactory calls use the protected default. Version 0.3.1
is an alpha for evaluation. Review the project's resolved dependencies
against :ref:`installation-requirements` before deployment. No separate HTTP
Guard library is needed.

.. note::
    The 0.1 and 0.2 releases are called :literal:`nr_http_guard`, as a Composer
    package :literal:`netresearch/nr-http-guard`. Such an installation is not
    updated to the new name; see :ref:`rename-lufox`.

.. _installation-classic:

Classic installation without Composer
=====================================

Install :literal:`lf_http_guard` from the
`TYPO3 Extension Repository
<https://extensions.typo3.org/extension/lf_http_guard>`_.
Activate it in the Extension Manager and rebuild caches. This enables
default protection without a custom policy.

The TER package contains extension files directly at its root.
The source archives from
`GitHub releases <https://github.com/lufox-digital/t3x-lf-http-guard/releases>`_
contain one :file:`lf-http-guard/` directory. Neither archive includes an
additional vendor directory. The official TYPO3 installation supplies
Guzzle, PSR components and Symfony.

1. Prepare a supported classic TYPO3 installation. The official Core
   archives tested at 13.4.42 and 14.3.14 contain Guzzle 8.6.0, Promises
   3.2.0 and PSR-7 3.6.0, within the supported ranges. The archives of 13.4.36
   to 13.4.40 and 14.3.8 to 14.3.12 contain a Guzzle before 8.5.5. The runtime
   accepts these versions; the Composer range for Guzzle starts later, see
   :ref:`installation-requirements`.
2. Install from TER or import its extension ZIP using the Extension
   Manager's upload function. For a manual installation from a GitHub
   release, extract the source archive and copy the **contents** of its
   :file:`lf-http-guard/` directory into
   :file:`typo3conf/ext/lf_http_guard/`. The extension's
   :file:`composer.json` must be directly inside that target directory.
   Activate the extension in the Extension Manager.
3. Rebuild the system and dependency injection caches. Retain the supplied
   :file:`composer.json`: TYPO3 needs its metadata even in classic mode
   and registers both embedded PHP namespaces itself.
4. Run diagnostics. Custom policy configuration is optional for public
   requests; internal integrations need explicitly bound endpoint clients.
   In classic projects, the CLI entry point is usually
   :file:`typo3/sysext/core/bin/typo3`. The actual path depends on how
   the project links the Core.

.. code-block:: bash
    :caption: Diagnostics for a classic installation

    php typo3/sysext/core/bin/typo3 cache:flush
    php typo3/sysext/core/bin/typo3 http-guard:config-check
    php typo3/sysext/core/bin/typo3 http-guard:doctor

The official guides explain
`classic TYPO3 installation using archives
<https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/Administration/Installation/ClassicMode/TarballZip.html>`_
and an extension's
`composer.json for classic compatibility
<https://docs.typo3.org/permalink/t3coreapi:ext-composer-json-classic-compatible>`_.

.. _installation-requirements:

Requirements
============

Composer supports TYPO3 :literal:`^13.4.12 || ^14.3` and PHP
:literal:`^8.2`. Core 13.4.12 is the first 13.4 release whose
:literal:`RequestFactory::request()` accepts the :literal:`$context` argument that
the guarded factory requires. PHP must also meet the selected Core's
requirements.
Compatible updates within these ranges do not require a new HTTP Guard
release. The runtime checks the actual Core parent API and SDK capabilities
and rejects incompatible APIs before a native send.

.. list-table:: Supported transport dependency ranges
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

Guzzle 8.0.0 to 8.5.4 can send to another host than an application has read
from the URI of another PSR-7 library
(`GHSA-2g6w-c7gx-fxj8 <https://github.com/advisories/GHSA-2g6w-c7gx-fxj8>`_),
so Composer installs 8.5.5 or later. The guard judges the server that Guzzle
contacts, but it does not repeat a check of the application. Without Composer,
TYPO3 supplies Guzzle, and the runtime accepts it from 8.2.0 on.

The other minima provide the required transport APIs. Composer must resolve a
compatible complete graph within the supported majors. Each transfer
lease allocates at most one native handle; hidden SDK retries cannot
bypass the per-attempt policy boundary.

The fixed Core/SDK fixtures record reproducible tests at specific versions,
not the full set of installable dependencies. Current compatibility checks
are described in :ref:`verification-semantic-support`. Historical kernel
coverage spans PHP 8.2–8.5; future compatible PHP versions are permitted
but are not claimed as already tested. Classic extension metadata permits
TYPO3 13.4.12–14.3.99 and PHP 8.2.0–8.99.99. The classic TYPO3 upper bound
is narrower than the Composer ranges and currently targets the 13.4/14.3
LTS branches. The contiguous TER notation cannot express the separate
Core 14 minimum: the runtime rejects Core 14.0–14.2. Core's own PHP requirements and the same runtime checks apply.

The controlled transport requires :literal:`ext-curl`, the
:literal:`curl_multi_exec` function and, for its functionality, at least
libcurl 7.59.0. This minimum version is not a security assessment.
Install operating system and PHP security updates according to the
respective vendor's guidance. The process needs access to its controlled
DNS servers or explicitly configured static host entries.

.. warning::
    HTTP, HTTPS, ALL and NO_PROXY process variables are conservatively
    rejected regardless of case. This includes :literal:`NO_PROXY=*`.
    A corporate proxy requires a separately qualified adapter; this
    version does not support proxy operation.

.. _installation-check:

Verify the installation
=======================

:literal:`config-check` validates the schema and reports the policy
revision. :literal:`doctor` checks the mode, registry, service container, Core
and SDK versions, cURL capabilities and proxy variables. Neither command sends
HTTP to a target. Exit code 0 from :literal:`doctor` confirms the
supported protected mode. Exit code 2 identifies an explicitly
unprotected mode; exit code 3 indicates invalid configuration or an
unsupported capability. See :ref:`operations-diagnostics` for details.

After activation, test a controlled public target followed by a forbidden
internal target. The latter must leave the target's TCP and HTTP counters
unchanged. Project tests must call the actual RequestFactory or bound
client in use. Successful diagnostics do not qualify an arbitrary SDK path.

Two static routes can send these requests without PHP code of your own. Create both
in the site configuration, below :guilabel:`Static Routes`, with the type
:guilabel:`Page, File or URL`: one with a public URL and one with
:literal:`http://127.0.0.1:9/`. When you open the address of such a route, TYPO3
requests its URL with the RequestFactory. The first address shows the answer of the
public target. In :literal:`enforce` mode, the second one ends with status 500, and
the decision log then holds an event with the :literal:`decision` :literal:`deny` and
the reason code :literal:`address_forbidden`. In :literal:`observe` mode, the
:literal:`decision` is :literal:`would_deny` and the request is sent, so a status 500
only shows that nothing answers at this address. In :literal:`disabled` mode, there is
normally no event. Remove both routes afterwards.

.. _installation-update:

Updates and removal
===================

The 0.1 and 0.2 releases have the package name
:literal:`netresearch/nr-http-guard`. Neither Composer nor the Extension Manager
updates them to 0.3.0 or a later version; :ref:`rename-lufox` describes the
switch.

The constraint decides which versions of the extension Composer installs. With
:literal:`^0.3.1` from :ref:`installation-composer`, :literal:`composer update`
stays on 0.3.x and does not name a later version;
:literal:`composer outdated lufox/lf-http-guard` does. If a later 0.3.x version
needs a newer Guzzle than the lock file holds,
:literal:`composer update lufox/lf-http-guard` stays on the installed version and
does not say so. Then name Guzzle as well:
:literal:`composer update lufox/lf-http-guard "guzzlehttp/*"`. For another release
line, read the :ref:`changelog` first and then change the constraint with
:literal:`composer require`.

Update the other packages in the project dependency lock within the supported
ranges. A compatible dependency patch or minor does not require updating the
extension. Review extension and address-rule updates separately when those
components change.
Rebuild caches and restart long-lived workers after each policy or
package change. Existing clients retain their immutable configuration
snapshot until they are replaced.

When the files of the extension change in a running installation, take these
steps in this order:

1.  Reload PHP-FPM. OPcache can still hold the former PHP files. TYPO3 would
    build its new service container from them and keep it until the next flush.
2.  Flush all caches with the command :literal:`cache:flush`.
3.  If OPcache does not check the files
    (:literal:`opcache.validate_timestamps=0`), reload PHP-FPM once more. It can
    still hold the former service container. Otherwise it notices the new one after
    the time in :literal:`opcache.revalidate_freq`, 2 seconds by default. Until
    then, a page can still end with an error.
4.  Open a page and run :literal:`http-guard:doctor`. If the page answers with an
    error or the command reports :literal:`configuration_invalid`, repeat the
    steps. The command does not notice a forgotten step 2.

Without access to PHP-FPM or without a command line, replace the steps:

*   In place of a reload, choose :guilabel:`Flush all caches` in the cache menu
    at the top of the backend. This empties OPcache, but the service container
    only in the development context.
*   In place of :literal:`cache:flush`, choose
    :guilabel:`Flush TYPO3 and PHP Cache` in the Maintenance module twice
    (:guilabel:`System > Maintenance` on TYPO3 14.3,
    :guilabel:`Admin Tools > Maintenance` on TYPO3 13.4). The button empties
    OPcache last, so the first time TYPO3 can still build the service container
    from the former files.
*   If the backend answers with an error, use the Install Tool. It opens in this
    state as well. Create the file :file:`typo3conf/ENABLE_INSTALL_TOOL` (in a
    Composer project :file:`var/transient/ENABLE_INSTALL_TOOL`), open
    :literal:`/?__typo3_install` on TYPO3 14.3 or :literal:`/typo3/install.php`
    on TYPO3 13.4, log in with the password of the Install Tool and choose
    :guilabel:`Maintenance > Flush cache` twice.
*   If this ends with an error too, OPcache still holds former PHP files, and
    TYPO3 cannot build its container from them. Wait as long as
    :literal:`opcache.revalidate_freq` says, 2 seconds by default, and try
    again. With :literal:`opcache.validate_timestamps=0`, only a reload of PHP
    helps then.

If you replace the folder :file:`typo3conf/ext/lf_http_guard` by hand, stop the
cron job of the TYPO3 scheduler first. If you have just flushed the caches, open
a page before you remove the old folder. Run no command and do not use the
Install Tool until the new folder is complete. Otherwise TYPO3 can remove the
extension from :file:`typo3conf/PackageStates.php` for good, and the site then
runs without the guard. Step 4 shows this, because the command
:literal:`http-guard:doctor` does not exist then. The Extension Manager lists
the extension as inactive in this state.

Without Composer, TYPO3 keeps its former service container until the flush, also
after an update in the Extension Manager. If it does not fit the new files, pages
end with an error, or the guard judges the HTTP client in the container only as
the former version did.

The Extension Manager can update HTTP Guard together with another extension that
needs the new version. If that extension sends a request with the HTTP client in
the container during its own setup, the update can end with the error
:literal:`Call to undefined method`. The request is not
sent and the site keeps running, but the setup of the other extension is
incomplete. Flush all caches, then deactivate the other extension in the
Extension Manager and activate it again, together with the extensions that
depend on it. The command :literal:`extension:setup` does not repeat all steps
of an activation. To avoid the error, update HTTP Guard on its own first, flush
the caches and then install the other extension.

The way back to an earlier version needs the same steps. Until the flush the
website and the backend can answer with HTTP 500, because an earlier version
does not fit the service container of a later one. The command
:literal:`cache:flush` works in this state as well. For the way back to
:literal:`nr_http_guard`, follow :ref:`rename-lufox-back` instead.

If the policy has :ref:`connection profiles <connections>`, remove the key
:literal:`connections` before you return to a version before 0.2.0, with and
without Composer. Such a version rejects the key: every page and almost every
command then ends with :literal:`configuration_invalid`, :literal:`cache:flush`
included. Before you remove the key, change or disable each service that uses
:php:`ConnectionClientFactoryInterface`, such as the example in
:ref:`connections-usage`. Without its profile a service gets no client, and a
version before 0.2.0 does not have this interface. These versions have the former
name: require :literal:`netresearch/nr-http-guard` and follow
:ref:`rename-lufox-back`.

Before removing the extension, adjust bound clients and service aliases
in the project. Deactivation removes the additional protection from the
TYPO3 HTTP path. Deployment and rollback steps are described in
:ref:`operations-rollout` and :ref:`operations-rollback`.

.. toctree::
    :maxdepth: 1

    Renaming
