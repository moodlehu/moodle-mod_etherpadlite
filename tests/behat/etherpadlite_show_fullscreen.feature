@mod @mod_etherpadlite
Feature: Show the etherpadlite activity in fullscreen
  In order to edit the etherpadlite content

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Teacher   | 1        |
      | student1 | Student   | 1        |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |

  @javascript @accessibility
  Scenario: See the etherpadlite activity link as teacher
    # Set up a etherpadlite.
    When I log in as "teacher1"
    And I am on "Course 1" course homepage with editing mode on
    And I add a etherpadlite activity to course "Course 1" section "1" and I fill the form with:
      | Name               | testpad1          |
      | Etherpadlite Intro | Intro to Testpad2 |

    # Should See the etherpadlite and the button
    Then I should see "testpad1"
    And I click on "testpad1" "link" in the "#section-1" "css_element"

    # See that the iframe is shown.
    And "iframe.etherpadiframe[title='Etherpad: testpad1']" "css_element" should exist
    And I set the focus on the "h3 a[title='Close']" "css_element"
    And I press the tab key
    And the focused element is "iframe.etherpadiframe" "css_element"
    And I switch to "etherpadiframe" class iframe
    And I should see "dummyoutput"

    And I switch to the main frame
    And I set the focus on the "Fullscreen" "button"
    And I press the enter key
    # See that the iframe is shown.
    And "iframe.etherpadiframe2[title='Etherpad: testpad1']" "css_element" should be visible
    And I set the focus on the ".etherpadmodal .modal-header a" "css_element"
    And I press the tab key
    And the focused element is "iframe.etherpadiframe2" "css_element"
    And I switch to "etherpadiframe2" class iframe
    And I should see "dummyoutput"
    And I switch to the main frame
    And I set the focus on the "Restore window size" "button"
    And I press the enter key
    And "iframe.etherpadiframe[title='Etherpad: testpad1']" "css_element" should be visible

    # And I am on "Course 1" course homepage
