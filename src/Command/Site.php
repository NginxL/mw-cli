<?php

declare(strict_types=1);

namespace MwCli\Command;

use MediaWiki\MainConfigNames;
use MediaWiki\SiteStats\SiteStats;
use MediaWiki\SiteStats\SiteStatsInit;
use MwCli\Command;
use MwCli\Formatter;

/**
 * Shows information and statistics about the wiki.
 */
class Site extends Command
{
    /**
     * Shows the wiki's name, MediaWiki version, server, install path, database type and language.
     *
     * ## OPTIONS
     *
     * [--format=<format>]
     * : table, json, csv or yaml.
     *
     * [--fields=<fields>]
     * : Comma-separated fields to show.
     *
     * [--field=<field>]
     * : Prints only the value of this field.
     *
     * ## EXAMPLES
     *
     *     mw site info
     *     mw @prod site info --field=version
     *
     * @param string[] $args
     * @param array<string,string|bool> $assocArgs
     */
    public function info(array $args, array $assocArgs): void
    {
        $config = $this->services()->getMainConfig();
        Formatter::item([
            'name' => $config->get(MainConfigNames::Sitename),
            'version' => MW_VERSION,
            'server' => $config->get(MainConfigNames::Server),
            'path' => $this->cli->wikiPath(),
            'database' => $config->get(MainConfigNames::DBtype),
            'language' => $config->get(MainConfigNames::LanguageCode),
        ], $assocArgs);
    }

    /**
     * Shows how many pages, articles, edits, files and users the wiki has.
     *
     * $wgArticleCountMethod decides which pages are articles. activeusers is the number of users,
     * not counting bots, who made changes in the last $wgActiveUserDays days; MediaWiki updates it
     * only from time to time. The other counts can drift after imports or direct database changes.
     *
     * ## OPTIONS
     *
     * [--rebuild]
     * : Counts everything again and saves the result before showing it.
     *
     * [--format=<format>]
     * : table, json, csv or yaml.
     *
     * [--fields=<fields>]
     * : Comma-separated fields to show.
     *
     * [--field=<field>]
     * : Prints only the value of this field.
     *
     * ## EXAMPLES
     *
     *     mw site stats
     *     mw site stats --field=articles
     *     mw site stats --rebuild
     *
     * @param string[] $args
     * @param array<string,string|bool> $assocArgs
     */
    public function stats(array $args, array $assocArgs): void
    {
        if (!empty($assocArgs['rebuild'])) {
            SiteStatsInit::doAllAndCommit(false, ['activeUsers' => true]);
        }
        Formatter::item([
            'pages' => SiteStats::pages(),
            'articles' => SiteStats::articles(),
            'edits' => SiteStats::edits(),
            'images' => SiteStats::images(),
            'users' => SiteStats::users(),
            'activeusers' => SiteStats::activeUsers(),
        ], $assocArgs);
    }
}
