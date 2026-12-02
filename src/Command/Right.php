<?php

declare(strict_types=1);

namespace MwCli\Command;

use MwCli\Command;
use MwCli\Formatter;

/**
 * Lists the rights of user groups.
 */
class Right extends Command
{
    /**
     * Lists the rights a group grants, sorted by name.
     *
     * Rights come from $wgGroupPermissions and $wgGroupInheritsPermissions, minus
     * $wgRevokePermissions. Implicit groups such as * and user are included.
     *
     * ## OPTIONS
     *
     * <group>
     * : Internal group name, e.g. sysop.
     *
     * [--limit=<n>]
     * : List at most this many rights.
     *
     * [--format=<format>]
     * : table, json, csv, yaml, ids or count.
     *
     * ## EXAMPLES
     *
     *     mw right list sysop
     *     mw right list '*' --format=json
     *
     * @param string[] $args
     * @param array<string,string|bool> $assocArgs
     */
    public function list(array $args, array $assocArgs): void
    {
        $limit = $this->limit($assocArgs);
        self::checkGroups([$args[0]], $this->groupNames($this->groupMembers()));
        $rights = array_slice($this->groupRights($args[0]), 0, $limit);
        Formatter::items(
            array_map(static fn (string $right): array => ['right' => $right], $rights),
            $assocArgs,
            ['right']
        );
    }
}
