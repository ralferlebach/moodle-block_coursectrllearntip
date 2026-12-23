@block @block_coursectrllearntip
Feature: Learn Tip block shows the next learning step and the activity matrix
  As a teacher
  I want to add the Learn Tip block to my course
  So that learners see their next learning step and their progress there

  Background:
    Given the following "courses" exist:
      | fullname | shortname | enablecompletion |
      | Course 1 | C1        | 1                |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | One      | teacher1@example.com |
      | student1 | Student   | One      | student1@example.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity | name        | course | idnumber | completion |
      | page     | First page  | C1     | P1       | 1          |
      | page     | Second page | C1     | P2       | 1          |

  @javascript
  Scenario: A teacher adds the block through the user interface
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage with editing mode on
    When I add the "Learn Tip" block
    Then I should see "Learn Tip"
    And I should see "Your next step"

  Scenario: Students see their next step and their activities without a link to Course Control Hub
    Given the following "blocks" exist:
      | blockname          | contextlevel | reference | pagetypepattern | defaultregion |
      | coursectrllearntip | Course       | C1        | course-view-*   | side-pre      |
    When I am on the "Course 1" "course" page logged in as "student1"
    Then "[data-region='block_coursectrllearntip-content'][data-status='available']" "css_element" should exist
    And I should see "Your next step"
    And I should see "First page" in the "[data-region='block_coursectrllearntip-tip']" "css_element"
    And I should see "0 of 2 completed successfully, 2 open now"
    And "[data-region='block_coursectrllearntip-tile']" "css_element" should exist
    And I should not see "Open Course Control Hub"

  @javascript
  Scenario: After completing the first activity the tip moves on
    Given the following "blocks" exist:
      | blockname          | contextlevel | reference | pagetypepattern | defaultregion |
      | coursectrllearntip | Course       | C1        | course-view-*   | side-pre      |
    And I am on the "Course 1" "course" page logged in as "student1"
    When I toggle the manual completion state of "First page"
    Then I should see "Second page" in the "[data-region='block_coursectrllearntip-tip']" "css_element"
    And I should see "Done: First page"
    And I should see "1 of 2 completed successfully, 1 open now"
    And I reload the page
    And I should see "Second page" in the "[data-region='block_coursectrllearntip-tip']" "css_element"

  Scenario: A learner puts the suggestion aside for today and takes it back without JavaScript
    Given the following "blocks" exist:
      | blockname          | contextlevel | reference | pagetypepattern | defaultregion |
      | coursectrllearntip | Course       | C1        | course-view-*   | side-pre      |
    And I am on the "Course 1" "course" page logged in as "student1"
    When I press "Not today"
    Then I should see "Put aside for today."
    And I should see "Second page" in the "[data-region='block_coursectrllearntip-tiplink']" "css_element"
    And I should see "Put aside today: 1"
    And I press "Suggest again"
    And I should see "First page" in the "[data-region='block_coursectrllearntip-tiplink']" "css_element"

  Scenario: A learner sets a reminder at the tip and removes it on the settings page
    Given the following "activities" exist:
      | activity | name  | course | idnumber | completion | duedate      | assignsubmission_onlinetext_enabled |
      | assign   | Essay | C1     | A1       | 1          | ##+6 days##  | 1                                   |
    And the following "blocks" exist:
      | blockname          | contextlevel | reference | pagetypepattern | defaultregion |
      | coursectrllearntip | Course       | C1        | course-view-*   | side-pre      |
    And I am on the "Course 1" "course" page logged in as "student1"
    And I should see "Essay" in the "[data-region='block_coursectrllearntip-tiplink']" "css_element"
    When I press "1 day before"
    Then I should see "The reminder is set."
    And I should see "Reminder planned"
    And I follow "My study times and reminders"
    And I should see "Essay" in the "[data-region='local_coursectrl-reminders']" "css_element"
    And I press "Remove the reminder for “Essay”"
    And I should see "You have not set a reminder yet."

  Scenario: Teachers find the link to Course Control Hub in the block
    Given the following "blocks" exist:
      | blockname          | contextlevel | reference | pagetypepattern | defaultregion |
      | coursectrllearntip | Course       | C1        | course-view-*   | side-pre      |
    When I am on the "Course 1" "course" page logged in as "teacher1"
    And I click on "Open Course Control Hub" "link"
    Then "[data-region='local_coursectrl-navselect']" "css_element" should exist

  Scenario: The plugin is listed in the plugins overview
    Given I log in as "admin"
    When I navigate to "Plugins > Plugins overview" in site administration
    Then I should see "Learn Tip"

  Scenario Outline: A broken learner service answer keeps the course page and shows the fallback
    Given the following "blocks" exist:
      | blockname          | contextlevel | reference | pagetypepattern | defaultregion |
      | coursectrllearntip | Course       | C1        | course-view-*   | side-pre      |
    And the following config values are set as admin:
      | name        | value   | plugin                   |
      | behat_fault | <fault> | block_coursectrllearntip |
    When I am on the "Course 1" "course" page logged in as "student1"
    Then I should see "Course 1" in the "h1" "css_element"
    And I should see "First page" in the "region-main" "region"
    And "[data-region='block_coursectrllearntip-content'][data-status='error']" "css_element" should exist
    And I should see "Learn Tip is temporarily unavailable."
    And "[data-rel='fatalerror']" "css_element" should not exist
    And I should not see "Your next step"

    Examples:
      | fault     |
      | malformed |
      | exception |
