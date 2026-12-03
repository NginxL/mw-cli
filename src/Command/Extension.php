<?php

declare(strict_types=1);

namespace MwCli\Command;

use MediaWiki\MainConfigNames;
use MwCli\Command;
use MwCli\Extensions;
use MwCli\ExtensionStatus;
use MwCli\Formatter;

/**
 * Lists extensions.
 */
class Extension extends Command
{
    /**
     * Lists the installed extensions, sorted by name.
     *
     * Active extensions are loaded with wfLoadExtension(). Inactive ones have an extension.json in
     * the extensions directory but aren't loaded with it. An extension loaded the old way, with
     * require_once, therefore shows as inactive, or isn't listed if it has no extension.json.
     *
     * ## OPTIONS
     *
     * [--status=<status>]
     * : Only extensions with this status: active or inactive.
     *
     * [--limit=<n>]
     * : List at most this many extensions.
     *
     * [--format=<format>]
     * : table, json, csv, yaml, ids or count.
     *
     * [--fields=<fields>]
     * : Comma-separated fields to show: name, status, version, path (the extension's directory).
     * Default: name, status, version.
     *
     * [--field=<field>]
     * : Prints only the value of this field.
     *
     * ## EXAMPLES
     *
     *     mw extension list
     *     mw extension list --status=active --field=name
     *     mw extension list --format=json
     *
     * @param string[] $args
     * @param array<string,string|bool> $assocArgs
     */
    public function list(array $args, array $assocArgs): void
    {
        $limit = $this->limit($assocArgs);
        $status = ExtensionStatus::fromOption($assocArgs);
        $directory = $this->services()->getMainConfig()->get(MainConfigNames::ExtensionDirectory);
        $registry = $this->services()->getExtensionRegistry();
        $rows = Extensions::extensions($registry, (string) $directory)->rows($status);
        // A wiki has a few dozen extensions at most, so they are cut here.
        Formatter::items(array_slice($rows, 0, $limit), $assocArgs, ['name', 'status', 'version']);
    }
}
