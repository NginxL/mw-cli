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
