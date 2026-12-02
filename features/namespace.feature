Feature: List and show namespaces

  Scenario: Namespaces are listed by number
    # Semantic MediaWiki adds namespaces of its own, so the list is checked in parts.
    When I run "mw namespace list"
    Then STDOUT should contain:
      """
      id	name	canonical	aliases	content	subpages
      -2	Media	Media		false	false
      -1	Special	Special		false	false
      0				true	false
      1	Talk	Talk		false	true
      """
    And STDOUT should contain:
      """
      4	Test Wiki	Project		false	true
      """
    And STDOUT should contain:
      """
      6	File	File	Image	false	false
      7	File talk	File talk	Image talk	false	true
      """
    When I run "mw namespace list --limit=2 --format=ids"
    Then STDOUT should be:
      """
      -2 -1
      """

  Scenario: One namespace is shown by number, name, English name or alias
    When I run "mw namespace get Image --format=json"
    Then STDOUT should be:
      """
      {"id":6,"name":"File","canonical":"File","aliases":"Image","content":false,"subpages":false}
      """
    When I run "mw namespace get 'Test Wiki' --field=canonical"
    Then STDOUT should be:
      """
      Project
      """
    When I run "mw namespace get 'project_talk ' --field=name"
    Then STDOUT should be:
      """
      Test Wiki talk
      """
    When I run "mw namespace get 0 --fields=id,content"
    Then STDOUT should be:
      """
      Field	Value
      id	0
      content	true
      """
    When I run "mw namespace get -1 --field=name"
    Then STDOUT should be:
      """
      Special
      """
    When I try "mw namespace get 99"
    Then the return code should be 1
    And STDERR should contain:
      """
      Error: Unknown namespace '99'.
      """
    When I try "mw namespace get Nope"
    Then the return code should be 1
    And STDERR should contain:
      """
      Error: Unknown namespace 'Nope'.
      """
