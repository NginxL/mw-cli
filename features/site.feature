Feature: Show information about the wiki

  Scenario: Site info loads MediaWiki and reports the wiki
    When I run "mw site info --field=name"
    Then STDOUT should be:
      """
      Test Wiki
      """
    When I run "mw site info --fields=name,language --format=yaml"
    Then STDOUT should be:
      """
      ---
      name: Test Wiki
      language: en
      """
    When I run "mw site info --fields=name,language --format=csv"
    Then STDOUT should be:
      """
      Field,Value
      name,"Test Wiki"
      language,en
      """
    When I run "mw site info --format=json --fields=path"
    Then STDOUT should be:
      """
      {"path":"/var/www/html"}
      """

  Scenario: Site statistics are shown and rebuilt
    Given a file "/tmp/stats.sql" with:
      """
      UPDATE site_stats SET ss_good_articles = 98765432, ss_total_pages = 98765432, ss_total_edits = 98765432, ss_users = 98765432, ss_images = 98765432, ss_active_users = 0;
      """
    # An edit, so the rebuild finds an active user however old the test wiki is.
    When I run "echo Text | mw --user=Admin page create Stats"
    And I run "mw maint sql /tmp/stats.sql"
    And I run "mw site stats --format=json"
    Then STDOUT should be:
      """
      {"pages":98765432,"articles":98765432,"edits":98765432,"images":98765432,"users":98765432,"activeusers":0}
      """
    When I run "mw site stats --rebuild --field=images"
    Then STDOUT should be:
      """
      0
      """
    # Semantic MediaWiki adds pages, articles, edits and users of its own; {id} is any positive
    # number.
    When I run "mw site stats --fields=pages,edits,users,activeusers --format=csv"
    Then STDOUT should be like:
      """
      Field,Value
      pages,{id}
      edits,{id}
      users,{id}
      activeusers,{id}
      """
    When I run "mw site stats --format=json"
    Then STDOUT should not contain:
      """
      98765432
      """

  Scenario: Site info prints a box table on a terminal
    When I run "script -qec 'mw site info --fields=name' /dev/null"
    Then STDOUT should contain:
      """
      | name  | Test Wiki |
      """

  Scenario: Usage errors are reported before MediaWiki loads
    When I try "cd /tmp && mw site info --nope"
    Then the return code should be 1
    And STDERR should contain:
      """
      Error: Unknown parameter: --nope.
      """

  Scenario: The wiki is made read-only and editable again
    When I run "mw site read-only status"
    Then STDOUT should be:
      """
      The wiki isn't read-only.
      """
    When I try "mw site read-only is-active"
    Then the return code should be 1
    # MediaWiki ignores an empty lock file.
    When I try "mw site read-only activate --reason=' '"
    Then the return code should be 1
    And STDERR should contain:
      """
      Error: --reason needs a value.
      """
    When I run "mw site read-only activate --reason='Upgrading'"
    Then STDOUT should be:
      """
      Success: Activated read-only mode.
      """
    When I run "mw site read-only status && mw site read-only is-active"
    Then STDOUT should be:
      """
      The wiki is read-only: Upgrading.
      """
    When I try "echo x | mw page create Foo"
    Then the return code should be 1
    And STDERR should contain:
      """
      Upgrading
      """
    When I try "mw site read-only activate"
    Then the return code should be 1
    And STDERR should contain:
      """
      Error: The wiki is read-only already. Use --force to replace the reason.
      """
    When I run "mw site read-only activate --force && mw site read-only status"
    Then STDOUT should contain:
      """
      The wiki is read-only: The wiki is in read-only mode for maintenance.
      """
    When I run "mw site read-only deactivate"
    Then STDOUT should be:
      """
      Success: Deactivated read-only mode.
      """
    When I try "mw site read-only deactivate"
    Then the return code should be 1
    And STDERR should contain:
      """
      Error: The wiki isn't read-only through $wgReadOnlyFile.
      """
    When I run "echo x | mw page create Foo"
    And I run "MW_CLI_TEST_READ_ONLY='Set in LocalSettings' mw site read-only status"
    Then STDOUT should be:
      """
      The wiki is read-only: Set in LocalSettings.
      """
    When I run "MW_CLI_TEST_READ_ONLY='Back soon!' mw site read-only status"
    Then STDOUT should be:
      """
      The wiki is read-only: Back soon!
      """
    When I try "MW_CLI_TEST_READ_ONLY=Set mw site read-only deactivate"
    Then the return code should be 1
    And STDERR should contain:
      """
      Error: $wgReadOnly in LocalSettings.php decides whether the wiki is read-only.
      """
    When I try "MW_CLI_TEST_READ_ONLY=Set mw site read-only activate --force"
    Then the return code should be 1
    And STDERR should contain:
      """
      Error: $wgReadOnly in LocalSettings.php decides whether the wiki is read-only.
      """
