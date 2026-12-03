<?php

declare(strict_types=1);

namespace MwCli\Command;

use MediaWiki\MainConfigNames;
use MwCli\Command;
use MwCli\Formatter;
use MwCli\Runner;

/**
 * Lists extensions.
 */
class Extension extends Command
{
    private const STATUSES = ['active', 'inactive'];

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
        $status = $assocArgs['status'] ?? null;
        if ($status !== null && !in_array($status, self::STATUSES, true)) {
            $statuses = implode(', ', self::STATUSES);
            Runner::error("Invalid status '$status'. Use one of: $statuses.");
        }

        // Loaded extensions are active, wherever their extension.json is.
        $rows = match ($status) {
            'active' => $this->active(),
            'inactive' => array_diff_key($this->inactive(), $this->active()),
            default => $this->active() + $this->inactive(),
        };
        uksort($rows, 'strcasecmp');
        // A wiki has a few dozen extensions at most, so they are cut here.
        Formatter::items(array_slice($rows, 0, $limit), $assocArgs, ['name', 'status', 'version']);
    }

    /**
     * The loaded extensions.
     *
     * @return array<string,array<string,string|null>>
     */
    private function active(): array
    {
        $rows = [];
        foreach ($this->services()->getExtensionRegistry()->getAllThings() as $name => $credits) {
            // Skins are loaded from a skin.json; type is only a category such as specialpage.
            if (basename((string) ($credits['path'] ?? '')) !== 'skin.json') {
                // A numeric name is an int key.
                $rows[(string) $name] = self::row((string) $name, 'active', $credits);
            }
        }
        return $rows;
    }

    /**
     * Every extension.json in the extensions directory, as inactive extensions.
     *
     * @return array<string,array<string,string|null>>
     */
    private function inactive(): array
    {
        $config = $this->services()->getMainConfig();
        $directory = rtrim((string) $config->get(MainConfigNames::ExtensionDirectory), '/');
        $rows = [];
        foreach (glob("$directory/*/extension.json") ?: [] as $file) {
            $text = @file_get_contents($file);
            $json = json_decode((string) $text, true);
            if (!is_array($json)) {
                Runner::warning($text === false ? "Can't read '$file'." : "Invalid '$file'.");
                continue;
            }
            $name = $json['name'] ?? null;
            $name = is_string($name) && $name !== '' ? $name : basename(dirname($file));
            $rows[$name] = self::row($name, 'inactive', ['path' => $file] + $json);
        }
        return $rows;
    }

    /**
     * @param array<string,mixed> $credits From extension.json or the extension registry.
     * @return array<string,string|null>
     */
    private static function row(string $name, string $status, array $credits): array
    {
        $version = $credits['version'] ?? null;
        return [
            'name' => $name,
            'status' => $status,
            'version' => is_scalar($version) ? (string) $version : null,
            'path' => dirname((string) ($credits['path'] ?? '')),
        ];
    }
}
