.. _rename-lufox:

==========================================
Switch from nr_http_guard to lf_http_guard
==========================================

HTTP Guard has a new name. The 0.1 and 0.2 releases are called
:literal:`netresearch/nr-http-guard` and have the extension key
:literal:`nr_http_guard`; version 0.2.1 is the last one of them. From version
0.3.0 on, the package is called :literal:`lufox/lf-http-guard` and has the
extension key :literal:`lf_http_guard`.

For Composer and the TYPO3 Extension Repository (TER), the new name is another
extension. An installation of :literal:`nr_http_guard` therefore receives no
version from 0.3.0 on, security fixes included, until the project switches.
This page describes the switch. A new installation starts with
:ref:`installation`.

Packagist marks the former package as abandoned and names the new one. Do not
follow this hint with :literal:`composer require lufox/lf-http-guard` alone: beside
the former package, Composer then installs version 0.2.1 of the new one, which still
has the old names, and ends with an error.
:literal:`composer remove lufox/lf-http-guard` takes that back. The steps below lead
to version 0.3.

Because of the same mark, :literal:`composer audit` ends with an error after an
update to 0.2.1, although no security advisory exists for this version. The switch
removes this cause. With TYPO3 13.4 the error can stay, because
:literal:`doctrine/annotations` is marked as well.
:literal:`composer config audit.abandoned report` turns the error into a notice, for
every abandoned package of the project, and
:literal:`composer config --unset audit.abandoned` takes that back.

.. _rename-lufox-names:

Old and new names
=================

.. list-table:: Names before and after the switch
    :header-rows: 1
    :widths: 28 36 36

    * - Name
      - 0.1 and 0.2 releases
      - From 0.3.0 on
    * - Composer package
      - :literal:`netresearch/nr-http-guard`
      - :literal:`lufox/lf-http-guard`
    * - Extension key
      - :literal:`nr_http_guard`
      - :literal:`lf_http_guard`
    * - Repository on GitHub, below :literal:`lufox-digital`
      - :literal:`typo3_http_guard`
      - :literal:`t3x-lf-http-guard`
    * - Policy, below :php:`$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']`
      - :php:`['nr_http_guard']`
      - :php:`['lf_http_guard']`
    * - Log settings, below :php:`$GLOBALS['TYPO3_CONF_VARS']['LOG']`
      - :php:`['Netresearch']['HttpGuard']`
      - :php:`['Lufox']['HttpGuard']`
    * - Host list for the clients of HTTP Guard, below
        :php:`$GLOBALS['TYPO3_CONF_VARS']['HTTP']['allowed_hosts']`
      - :php:`['nr_http_guard']`
      - :php:`['lf_http_guard']`
    * - Component in the decision log
      - :literal:`Netresearch.HttpGuard`
      - :literal:`Lufox.HttpGuard`
    * - Namespace of the public PHP interfaces
      - :php:`Netresearch\HttpGuard`
      - :php:`Lufox\HttpGuard`
    * - Namespace of the TYPO3 adapter
      - :php:`Netresearch\NrHttpGuard`
      - :php:`Lufox\LfHttpGuard`
    * - Keys in :literal:`HTTP.handler`
      - :literal:`nr/http-guard-boundary`, :literal:`nr/http-guard-terminal`
      - :literal:`lf/http-guard-boundary`, :literal:`lf/http-guard-terminal`
    * - Identifier of the event listener
      - :literal:`nr-http-guard/register`
      - :literal:`lf-http-guard/register`

The options of the policy, the reason codes, the fields of a decision event and
the :literal:`http-guard:*` commands keep their names. The same policy has the
same policy revision under both names.

The `new repository <https://github.com/lufox-digital/t3x-lf-http-guard>`_ holds
the releases, issues and pull requests of all versions. The former address leads to
another repository with only the source code of the versions 0.1 and 0.2. Change it
in your links and scripts, and in :file:`composer.json` if an entry under
:literal:`repositories` names it.

.. _rename-lufox-steps:

Switch an installation
======================

A later release can also behave differently. Read the :ref:`changelog` from your
version on first, and switch a staging system before the live system. In a
classic installation the entry point of the commands is usually
:file:`typo3/sysext/core/bin/typo3`. Without a command line or access to PHP-FPM,
read :ref:`rename-lufox-buttons` as well.

1.  Note the :literal:`policyRevision` that the old version reports on the staging
    system and on the live system:

    .. code-block:: bash
        :caption: Before the switch

        vendor/bin/typo3 http-guard:config-check

    If the two values differ, or if an extension is active only on the live system,
    use a copy of the live system as the staging system. Otherwise some effects of
    the switch appear only on the live system.

2.  Search the project for the old names:

    .. code-block:: bash
        :caption: Code and settings of a Composer project that use an old name

        grep -rnE 'nr[-_/]http[-_]guard|Netresearch[^A-Za-z]+(Nr)?HttpGuard' \
            composer.json config packages
        grep -rnE "['\"]Netresearch['\"]" config packages

    Add further folders with code of your own to both commands, for example
    :file:`src`, :file:`local_packages` or :file:`Tests`.

    A classic installation has its settings and extensions below
    :file:`typo3conf/`. Leave out HTTP Guard itself, which contains old names in
    both versions:

    .. code-block:: bash
        :caption: The same search in a classic installation

        grep -rnE 'nr[-_/]http[-_]guard|Netresearch[^A-Za-z]+(Nr)?HttpGuard' \
            --exclude-dir=nr_http_guard --exclude-dir=lf_http_guard \
            typo3conf/system typo3conf/ext
        grep -rnE "['\"]Netresearch['\"]" \
            --exclude-dir=nr_http_guard --exclude-dir=lf_http_guard \
            typo3conf/system typo3conf/ext

    If an extension of another vendor requires the old package, or if one of its
    listeners names :literal:`nr-http-guard/register`, check first that it has a
    version for :literal:`lufox/lf-http-guard`. In a Composer project,
    :literal:`composer why netresearch/nr-http-guard` lists the packages that
    require it, and a search for the identifier in :file:`vendor` finds the others.
    Without such a version, stay with 0.2.1.

3.  Store the policy under the new key, usually in
    :file:`config/system/additional.php`, without Composer in
    :file:`typo3conf/system/additional.php`. Its content stays the same. Each
    version reads its own key, so both keys can exist during the switch:

    .. code-block:: php
        :caption: Below the policy in the file additional.php

        if (isset($GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['nr_http_guard'])) {
            $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['lf_http_guard'] =
                $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['nr_http_guard'];
        }

    Without Composer, a policy can also stand in
    :file:`typo3conf/AdditionalConfiguration.php`, which the manual of 0.2.1 names.
    TYPO3 ignores that file when :file:`typo3conf/system/additional.php` exists, and
    nothing reports it. Move its lines before you go on, because they then take
    effect for the first time. Do this on the staging system first and run the
    command from step 1 again. If :literal:`mode` or :literal:`policyRevision` differs
    from before, the lines change the policy: delete those that you do not want. Only
    then make the same change on the live system. Note the new value of both systems.
    It replaces the value from step 1.

    The lines that copy the policy have no effect in a project without a policy of
    its own. Until step 8, change a policy only above them, under the old key.

    If other files add or change a part of the policy, for example the
    :file:`ext_localconf.php` of an extension, store this part under both keys
    there. The new version does not start while the old key holds an option that
    the new one lacks or sets differently; see :ref:`rename-lufox-refusal`.

4.  Store these settings under the new name as well. The new version ignores the
    old ones, and **nothing reports this**:

    *   Log settings, if the decision log has a writer of its own. A writer
        under :php:`['LOG']['Netresearch']['HttpGuard']`, or under
        :php:`['LOG']['Netresearch']` for all extensions of the vendor, receives
        no more events.
    *   A host list under :php:`['HTTP']['allowed_hosts']['nr_http_guard']`. It
        no longer restricts the clients of HTTP Guard.
    *   The component in the filters of your log analysis.

5.  Adapt your own code. In a classic installation, change the names and the
    requirements only during step 6, after you have deactivated your extensions:
    while the old version is active, the new names can make every page end with
    status 500, and deactivating your extension can fail. Only the identifier of
    the event listener and the corrections of the order below come before step 6.

    Begin with the corrections of the order. TYPO3 loads extensions that do not
    depend on each other in the order of their keys, and it calls the listeners
    of an event in the order of their identifiers. Names between :literal:`lf`
    and :literal:`nr`, for example :literal:`mask`, :literal:`my_site` or
    :literal:`news`, stood before HTTP Guard and now stand after it. If one of
    your extensions has such a key, or one of its listeners such an identifier,
    look for these four places. The search from step 2 does not find them. The
    corrections work with both versions, so make them before step 6:

    *   A listener for the :php:`BootCompletedEvent` that adds a handler to
        :literal:`HTTP.handler` or changes the policy. Give it the entry
        :literal:`before: 'nr-http-guard/register,lf-http-guard/register'`.
        Without it, every request fails because the handler stands behind the
        last one of HTTP Guard, or the change of the policy has no effect, and
        **nothing reports this**. Give the entry to all such listeners, whatever
        their identifiers are: as soon as one listener names HTTP Guard in
        :literal:`before` or :literal:`after`, TYPO3 calls all listeners without an
        entry of their own after HTTP Guard, also with the old version.
    *   An entry for :php:`Psr\Http\Message\RequestFactoryInterface` in
        :file:`Services.yaml` that creates a :php:`RequestFactory` of the Core or
        of a class derived from it, or that is an alias of such a service of your
        own. TYPO3 no longer starts with it. Remove the entry, or let it consist
        only of :literal:`alias: TYPO3\CMS\Core\Http\RequestFactory` and, if
        present, :literal:`public`.
    *   A request in an :file:`ext_localconf.php`. HTTP Guard may refuse it now,
        and if your code does not catch the exception, every page ends with
        status 500. Send it in a listener for the :php:`BootCompletedEvent` with
        the entry
        :literal:`after: 'nr-http-guard/register,lf-http-guard/register'`.
    *   An :file:`ext_localconf.php` that assigns the whole array
        :php:`$GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects']`. This removes the
        entry of HTTP Guard, and TYPO3 no longer starts. Set only your own key in
        it.

    A correction can change what the old version does. A part of the policy that it
    has ignored so far becomes effective. And as soon as one listener has such an
    entry, a listener without one runs after HTTP Guard: its part of the policy gets
    lost, or its handler makes every request fail. So make the corrections before
    you change a name, also in a Composer project, and check them with the old
    version:

    1.  Run :literal:`cache:flush`, :literal:`http-guard:config-check` and
        :literal:`http-guard:doctor`.
    2.  If :literal:`policyRevision` differs from the value that you noted at the
        beginning, or if :literal:`doctor` reports the reason code
        :literal:`configuration_invalid`, look for listeners for the
        :php:`BootCompletedEvent` in all extensions, also in those of other vendors.
        If one changes the policy and has no entry, store its part in
        :file:`additional.php`, below the policy and above the lines from step 3. If
        one adds a handler, it needs the entry from above too. If its vendor offers
        no such version, undo the corrections and stay with 0.2.1. Make these changes
        one at a time, and run the three commands after each of them: a stored part
        has an effect only if :literal:`policyRevision` differs from the run before.
    3.  Note the :literal:`policyRevision` of the last run, and compare with it in
        steps 7 and 8. If you return to code without the corrections, the value from
        the beginning applies again.

    On the live system, deploy the corrections and the changes from item 2 together,
    and nothing else yet: with the corrections alone, it can send requests that its
    policy forbids, or none at all. If it has an :file:`additional.php` of its own,
    make the changes in that file, before step 6 also those of steps 3 and 4. If you
    copy single files, change :file:`additional.php` first and reload PHP-FPM before
    you copy the others: OPcache can keep the former file, and the commands do not
    show this. Until the others are copied, a listener applies its part a second time.
    That does no harm if it sets or adds fixed values. If it removes entries or
    calculates with the value that it finds, stop the website and the scheduler while
    you copy. Then repeat the check there: :literal:`policyRevision` must have the
    value from item 3.

    Rename the namespaces in PHP code, :file:`Services.yaml` and tests that use
    the interfaces. The new package has no aliases for the old class names, and
    a forgotten name often causes no error: a :php:`catch` block no longer
    matches, or a replaced service has no effect.

    Also change the keys from :literal:`HTTP.handler` and the identifier of the
    event listener where your code names them, for example in
    :php:`before('nr/http-guard-terminal', ...)` or in :php:`after` of a
    listener of your own. With the old key every request of this client fails,
    and a listener that sends a request before the registration can stop every
    page. In an entry for this identifier, name both before step 6:
    :literal:`nr-http-guard/register,lf-http-guard/register` works with both
    versions.

    Change a requirement for the old package in your extensions too: in
    :file:`composer.json` to :literal:`"lufox/lf-http-guard": "^0.3"` and in
    :file:`ext_emconf.php` to
    :literal:`'lf_http_guard' => '0.3.0-0.3.99'`. With the old name, Composer
    reports a conflict, and the Extension Manager activates the old version
    again. With the new name and :literal:`^0.2`, Composer can install the old
    code, which does not read the policy under the new key.

    If you publish such an extension, release this change as a new major version:
    one version works with only one of the two names. Ask users without Composer in
    its update notes to follow this page and to install the new version in step 6,
    while your extension is deactivated. If it is still active, the Extension
    Manager activates both versions of HTTP Guard during the update, and every page
    ends with status 500.

6.  Exchange the extension.

    In a Composer project, deploy the result together with steps 3 to 5:

    .. code-block:: bash
        :caption: Exchange the package in a Composer project

        composer remove --no-update netresearch/nr-http-guard
        composer require --no-update lufox/lf-http-guard:^0.3.1
        composer update lufox/lf-http-guard
        vendor/bin/typo3 extension:setup
        vendor/bin/typo3 cache:flush

    If you have found packages in step 2 that name only
    :literal:`nr-http-guard/register`, add them to the :literal:`composer update`
    command. Composer reports no conflict for them, but a request in such a
    listener can end every page with status 500 after the update. Do not update
    them earlier: the same can happen when their new version meets 0.2.1.

    The old version stays installed until :literal:`composer update` succeeds. If
    this command names Guzzle, the lock file holds a version that is too old. Then
    add :literal:`"guzzlehttp/*"` to the command as well, for example
    :literal:`composer update lufox/lf-http-guard "guzzlehttp/*"`. If
    :file:`composer.json` lists HTTP Guard under :literal:`require-dev`, add
    :literal:`--dev` to the first two commands. Composer 2.9.0 and 2.9.1 can
    refuse the update if another installed package, for example TYPO3, has a known
    security advisory, so update Composer itself first.

    Composer does not install both versions of HTTP Guard. If it reports a
    conflict, another package still requires the old one, and
    :literal:`composer why netresearch/nr-http-guard` names it. Add this package to
    the :literal:`composer update` command too. If only a later major version of a
    package supports the new name, allow that version in :file:`composer.json`
    first. If no version does, undo step 5 and the change of
    :file:`composer.json`, and stay with 0.2.1. The lock file and the installed
    packages have not changed until then.

    In a classic installation, use a maintenance window, because no request is
    checked while neither version is active. If the live system gets its files
    from a staging system, follow :ref:`rename-lufox-copy` instead. Otherwise
    keep to this order:

    1.  Stop the cron job of the TYPO3 scheduler. TYPO3 can switch off a due
        task whose command or class is missing, and nothing reports this after
        the switch.
    2.  In the Extension Manager, deactivate all extensions that require HTTP
        Guard or use its interfaces, also those of other vendors. TYPO3 cannot
        build its service container with them while HTTP Guard is missing. Also
        deactivate those of other vendors in which a listener names only
        :literal:`nr-http-guard/register`: a request in it can end every page with
        status 500 after item 4.
    3.  Deactivate :literal:`nr_http_guard`.
    4.  Install :literal:`lf_http_guard` from TER and activate it.
    5.  Change your own extensions as described in step 5, and update those of
        other vendors to a version for the new name. Reload PHP-FPM and activate
        them again. Without the reload, OPcache can still hold the former
        :file:`ext_emconf.php` of such an extension, and TYPO3 then activates
        :literal:`nr_http_guard` again.
    6.  Run :literal:`extension:setup` and :literal:`cache:flush`.
    7.  Start the cron job again. If it ran in the meantime, look in the
        :guilabel:`Scheduler` module for tasks that are switched off.

    In another order, every page can end with status 500, and the Extension
    Manager no longer opens: when an extension from item 2 misses HTTP Guard, or
    when both versions are active, which TYPO3 does not prevent. A request in an
    :file:`ext_localconf.php` has the same effect. Then remove the entries of
    your extensions, of all others from item 2 and of every extension with such a
    request from :file:`typo3conf/PackageStates.php`, and also the entry
    :literal:`lf_http_guard` if both versions stand there. Reload PHP-FPM, run
    :literal:`dumpautoload` and :literal:`cache:flush`, and continue in the right
    order.

7.  Restart PHP-FPM and all long-lived workers, then open a page and check the
    result. If the page ends with status 500, run :literal:`cache:flush` and
    restart PHP-FPM once more:

    .. code-block:: bash
        :caption: After the switch

        vendor/bin/typo3 http-guard:config-check
        vendor/bin/typo3 http-guard:doctor

    :literal:`policyRevision` must have the value from step 1, or the one that
    you noted after the corrections in step 5. With another value, a file still
    changes the policy only under the old key, for example by removing a profile,
    or a listener from step 5 changes it too late, or the options within an
    endpoint profile stand in another order, which does not change the rules.

    :literal:`doctor` must end with exit code 0 in :literal:`enforce` mode, and must
    not report :literal:`configuration_invalid` in any mode. Exit code 2 in the modes
    :literal:`observe` and :literal:`disabled` does not come from the switch, and
    neither does the reason code :literal:`proxy_unsupported` for a proxy: the old
    version reports both too. If there is no proxy and :literal:`message` names an
    HTTP setting of TYPO3, correct that setting. Requests failed with it before as
    well, but the old version did not name it; see :ref:`operations-http-settings`.
    If TYPO3 does not start or :literal:`doctor` fails in another way, and no
    message names an option of the policy, look at the entries for the event
    listener and at the four places in step 5, also in extensions of other vendors.

    Then send two real requests, a permitted and a forbidden one, and look for the
    forbidden one in the decision log. :ref:`installation-check-request` describes a
    way without PHP code and what to expect in each mode. In :literal:`disabled`
    mode, HTTP Guard judges no request, so check only that the permitted one reaches
    its target. Repeat the search from step 2: in your own code and settings,
    only the settings of steps 3 and 4, the entries with both identifiers from
    step 5, and the settings of other extensions of this vendor may still have an old
    name.

8.  Wait until every system that gets these files has the new version, because the
    old one does not read the new key. Then rename :literal:`nr_http_guard` to
    :literal:`lf_http_guard` in the policy itself, and delete the lines from step 3,
    which only copy it. Remove the parts under the old key from other files and the
    old settings from step 4, and shorten the entries from step 5 to
    :literal:`lf-http-guard/register`. Keep a log writer under
    :php:`['LOG']['Netresearch']` if other extensions of this vendor are installed.

    Run :literal:`cache:flush`, because TYPO3 caches the
    :file:`ext_localconf.php` files, and then :literal:`http-guard:config-check`
    again. :literal:`policyRevision` must still have the value from step 7. With
    another value, a part of the policy stood only under the old key, or the new
    key has a typing error. The warning :literal:`misplacedPolicies`, which named
    the old key until now, must be empty, and :literal:`policySource` must be
    :literal:`EXTCONF.lf_http_guard`, or :literal:`default` in a project without a
    policy of its own. In your own code and settings, the search from step 2
    must find only settings of such other extensions. An extension of another vendor
    may still name the old version beside the new one, for example in an entry with
    both identifiers or in its changelog.

    In a classic installation, also remove the inactive extension
    :literal:`nr_http_guard` in the Extension Manager.

.. _rename-lufox-copy:

Copy the files from a staging system
====================================

If the live system of a classic installation gets its files from a staging
system on which the switch is done, these steps replace step 6. Use a
maintenance window, because pages can end with status 500 in the meantime:

1.  Stop the cron job of the TYPO3 scheduler.
2.  Copy :file:`typo3conf/ext`, :file:`typo3conf/autoload` and the settings of
    steps 3 and 4. If a file with these settings also holds other settings of the
    live system, do not replace it, but make the changes of steps 3 and 4 in it.
    Keep the folder :file:`typo3conf/ext/nr_http_guard` on the live system until the
    next step is done, even if the staging system no longer has it.
3.  Copy :file:`typo3conf/PackageStates.php` **last of all**. This file holds
    the list of active extensions. If other extensions are active on the live
    system than on the staging system, keep the file of the live system and the
    folders of these extensions. Replace only the entry :literal:`nr_http_guard`
    by :literal:`lf_http_guard` in it, both the key and the path, and then run
    :literal:`dumpautoload`. TYPO3 sorts the list again when somebody activates or
    deactivates an extension, so check the places in step 5 even if every page
    works now.
4.  Reload PHP-FPM, then run :literal:`cache:flush` and
    :literal:`extension:setup`.
5.  Start the cron job again and continue with step 7.

If TYPO3 starts while :file:`PackageStates.php` names an extension whose folder
is missing, also for a command or a cron job, it removes the extension from the
file for good, and the site then runs without it. If the entry
:literal:`nr_http_guard` is gone for this reason, add the new one by hand:

.. code-block:: php
    :caption: Entry in the list of typo3conf/PackageStates.php

    'lf_http_guard' => [
        'packagePath' => 'typo3conf/ext/lf_http_guard/',
    ],

If another active extension requires the missing one in its
:file:`ext_emconf.php`, TYPO3 keeps the entry and stops instead: every command
and the Install Tool end with an error. Replace the entry by hand then, as in
step 3.

Without :file:`PackageStates.php`, every page ends with status 500 or leads to
the Install Tool. Copy the file before you log in there. Otherwise the Install
Tool writes a new one that names neither HTTP Guard nor your extensions, and the
site then runs without them. Without :file:`typo3conf/autoload`, every page ends
with status 500 until the command :literal:`dumpautoload` has run.

If OPcache does not check the files (:literal:`opcache.validate_timestamps=0`)
and you cannot reload PHP-FPM, do not copy the files: every page would end with
status 500 until somebody reloads PHP-FPM. Use the Extension Manager then, as in
step 6.

.. _rename-lufox-buttons:

Without a command line or access to PHP-FPM
===========================================

The backend and the Install Tool replace the TYPO3 commands of this page, also
on the way back. :ref:`installation-update` shows how to open the Install Tool,
even while every page ends with status 500, and what to do if one of its buttons
ends with an error.

.. list-table:: Replacements for the commands
    :header-rows: 1
    :widths: 36 64

    * - Command or step
      - Replacement
    * - Reload or restart PHP-FPM
      - :guilabel:`Flush all caches` in the cache menu at the top of the
        backend. This empties OPcache. If the backend ends with status 500, go
        on with the Install Tool.
    * - :literal:`cache:flush`
      - :guilabel:`Flush cache` in the Install Tool, twice
    * - :literal:`extension:setup`
      - :guilabel:`Analyze Database Structure` in the Install Tool
    * - :literal:`dumpautoload`
      - :guilabel:`Dump autoload` in the Install Tool. OPcache does not notice
        changed files at once. Wait as long as
        :literal:`opcache.revalidate_freq` says, 2 seconds by default: before
        this button if you have changed :file:`PackageStates.php`, and again
        before the next one. If every page ends with status 500 after that,
        wait, choose :guilabel:`Dump autoload` once more, wait again and then
        choose :guilabel:`Flush cache` twice.
    * - :literal:`http-guard:config-check` with the old version
      - The field :literal:`policyRevision` of an event in the decision log that
        is newer than your last change and the cache flush after it. Without a log
        writer of your own, the log in :file:`typo3temp/var/log/` holds only
        refused requests. If there is no such event, cause a refused request, as
        :ref:`installation-check-request` describes. In :literal:`disabled` mode,
        HTTP Guard judges no request, so there is normally no event to compare. Then
        look for the listeners from step 5 in all extensions. An event with the
        reason code :literal:`configuration_invalid` points to a handler behind HTTP
        Guard.
    * - :literal:`http-guard:config-check` with the new version
      - :guilabel:`Policy revision` in the :ref:`control-center`, or the same field
        of an event of the new version, again newer than your last change and the
        cache flush after it. Such an event has the component
        :literal:`Lufox.HttpGuard`.
    * - :literal:`http-guard:doctor`
      - The box at the top of the :ref:`control-center`, which says whether requests
        are protected, and a permitted and a refused request with the
        RequestFactory, as in step 7. The permitted one must reach its target. In
        :literal:`enforce` mode, the refused one has the :literal:`decision`
        :literal:`deny` in the decision log and does not reach its target.

.. _rename-lufox-back:

Return to the old version
=========================

Restore the extension, your code and the dependency lock together, as
:ref:`operations-rollback` describes. Until step 8 the old settings are still
there, and the old version reads them. After step 8, first store the policy
under the old key again, beside the new one, and the settings of step 4 under
their old names. This also holds for a live system that got its settings from a
staging system after step 8. Without them, the old version uses its default
policy in place of yours. In the entries that step 8 shortened, name both
identifiers again. Otherwise a listener that sends a request can stop every page.

In a classic installation, use a maintenance window as in step 6, because no
request is checked while neither version is active. Stop the cron job of the
scheduler and go through step 6 backwards in the Extension Manager: deactivate
the same extensions as there, deactivate :literal:`lf_http_guard`, activate
:literal:`nr_http_guard` (after step 8, install it from TER again first), restore
the former versions of these extensions, reload PHP-FPM, activate them again, run
:literal:`cache:flush` and start the cron job again.

If you copy the files back instead, take them from a backup of the live system,
because other extensions can be active on another system. Keep to the order of
:ref:`rename-lufox-copy`: stop the cron job, copy :file:`typo3conf/ext`,
:file:`typo3conf/autoload` and the settings of steps 3 and 4 without deleting
the folder :file:`lf_http_guard`, and then copy
:file:`typo3conf/PackageStates.php`. Reload PHP-FPM, run :literal:`cache:flush`
and start the cron job again. The same section says what to do when one of these
files is missing.

At the end, restart PHP-FPM and all workers.
:literal:`http-guard:config-check` must show the :literal:`policyRevision` from
step 1 or, if your code still contains the corrections, the one from step 5. If
the value differs, the old version does not read your policy, or only a part of
it. Then check under which keys the settings stand.

.. _rename-lufox-refusal:

The old key stops TYPO3
=======================

HTTP Guard stops TYPO3 with :literal:`configuration_invalid`, and every page
ends with status 500, in these two cases:

*   The old key holds an option that the new key lacks or sets to another value.
    These differences do not count: the order of a list, an option with its
    default value that the new key lacks, and :literal:`endpoints`,
    :literal:`connections` or a list outside the profiles that is empty under the
    old key.
*   The new key has no value, for example because a line copies the old key
    although it no longer exists.

A further profile, a further denied network or an option that only the new key
holds does not stop TYPO3. Only :literal:`policyRevision` shows it, which step 7
compares. A further entry in a list of a profile or of a static host does stop
TYPO3, because it permits more.

In four rare cases TYPO3 also starts although a rule of the project is missing,
and only :literal:`policyRevision` shows it:

*   Another file removes a part of the policy only under the old key, for example
    a profile, all of :literal:`endpoints` or :literal:`resolver.staticHosts`, or
    the option :literal:`mode` or :literal:`allowLoopback`. The part still applies
    under the new key, and the access that it permits stays possible. Remove it
    under both keys.
*   The policy was moved to the new key instead of being copied, and another
    file still shortens a list of a profile only under the old key.
*   The new key has no value, and an extension adds its own part under it.
*   A listener for the :php:`BootCompletedEvent` changes the policy and now runs
    later than :literal:`lf-http-guard/register`. Set the option in
    :file:`additional.php`, or give the listener the entry from step 5.

An :file:`ext_localconf.php` can change the policy too late as well: if TYPO3
loads it after the one of another extension that has already used a service of
HTTP Guard there, for example a connection client. TYPO3 then does not start, even
with the option under both keys, and the message names this reason. Set the option
in :file:`additional.php`.

The message stands in the TYPO3 log, and the commands show it. It names the
first three options with their path, for example
:literal:`endpoints.acme-feed`; :literal:`http-guard:config-check` lists all of
them. It contains no host names: a static host is named by its position under the
old key, so :literal:`resolver.staticHosts#2` is the second one.

HTTP Guard does not start with the rest of the policy or with the default
policy: profiles, :literal:`deniedCidrs` or other rules of the project would be
missing, and nobody would notice.

Store the named options under the new key as well, in the file that sets them:
:file:`config/system/additional.php`, without Composer
:file:`typo3conf/system/additional.php`, or the :file:`ext_localconf.php` of an
extension. If another extension already uses a service of HTTP Guard in its
:file:`ext_localconf.php`, store them in :file:`additional.php`: TYPO3 does not
start when a file that it loads later changes the policy. If the policy under the
new key is already complete, remove the old key instead, but only when every
system that gets this file has the new version: the old one reads only the old
key. Until then, make both keys equal. Reload PHP-FPM after a change of
:file:`additional.php`, and run :literal:`cache:flush` after a change of an
:file:`ext_localconf.php`.

If TYPO3 has to start again before the cause is found, replace the whole policy
by an empty one at the end of the same :file:`additional.php`:

.. code-block:: php
    :caption: Emergency policy without any option

    $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['lf_http_guard'] = [];
    unset($GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['nr_http_guard']);

The defaults then apply, so requests to public targets remain possible and
protected. The policy contains no profile, so every client that is bound to one
fails with :literal:`grant_invalid`, and networks that only the project denies
are permitted. The two lines do not help against an option that an
:file:`ext_localconf.php` sets under the old key, because TYPO3 loads that file
later.
