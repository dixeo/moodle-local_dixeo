@local @local_dixeo @javascript
Feature: Dixeo course settings modal
  In order to choose what Dixeo does in a course
  As a teacher or a course creator
  I need the course settings modal to say what saving will do

  Background:
    Given Dixeo is on
    And the following config values are set as admin:
      | config  | value                     | plugin      |
      | api_key | behat-key                 | local_dixeo |
      | api_url | https://api.dixeo.invalid | local_dixeo |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Terry     | Teacher  | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "local_dixeo > terms acceptances" exist:
      | user     |
      | admin    |
      | teacher1 |

  Scenario: A teacher who may not send files turns Dixeo on with File Sync declined
    Given the Dixeo setting "local_dixeo" "enabled" is "0" in course "C1"
    And the Dixeo setting "local_dixeo" "filesync_enabled" is "1" in course "C1"
    And the following "permission overrides" exist:
      | capability            | permission | role           | contextlevel | reference |
      | local/dixeo:syncfiles | Prohibit   | editingteacher | Course       | C1        |
    And I am on the "C1" "Course editing" page logged in as "teacher1"
    And I expand all fieldsets
    When I click on "Open settings" "button"
    And I click on ".ldx-cm-master .ldx-switch" "css_element" in the "Dixeo in this course" "dialogue"
    Then "Turn on Dixeo" "dialogue" should exist
    And I should see "When you save, Dixeo will be enabled in this course. You are not allowed to turn File Sync on, so please ask someone with permission to enable it." in the "Turn on Dixeo" "dialogue"
    And I should not see "Turn on Dixeo with File Sync on"
    And I click on "Turn on Dixeo" "button" in the "Turn on Dixeo" "dialogue"
    And the field "ldx-f-local_dixeo__filesync_enabled" matches value "0"
    And the "#ldx-f-local_dixeo__filesync_enabled" "css_element" should be disabled
    And I should see "File Sync will be off when you save, because you can't send this course's files to Dixeo." in the "Dixeo in this course" "dialogue"
    And I click on "Cancel" "button" in the "Dixeo in this course" "dialogue"
    And I click on "Discard" "button" in the "Unsaved changes" "dialogue"
    And "Dixeo in this course" "dialogue" should not exist

  Scenario: An admin who turns Dixeo on is told that File Sync will send the files
    Given the Dixeo setting "local_dixeo" "enabled" is "0" in course "C1"
    And the Dixeo setting "local_dixeo" "filesync_enabled" is "1" in course "C1"
    And I am on the "C1" "Course editing" page logged in as "admin"
    And I expand all fieldsets
    When I click on "Open settings" "button"
    And I click on ".ldx-cm-master .ldx-switch" "css_element" in the "Dixeo in this course" "dialogue"
    Then "Turn on Dixeo with File Sync on" "dialogue" should exist
    And I click on "Cancel" "button" in the "Turn on Dixeo with File Sync on" "dialogue"
    And "Turn on Dixeo with File Sync on" "dialogue" should not exist

  Scenario: A course creator who turns Dixeo on sees the declined settings Off before and after creating the course
    Given the following "categories" exist:
      | name       | category | idnumber |
      | Category 1 | 0        | CAT1     |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | creator  | Cory      | Creator  | creator@example.com  |
    And the following "role assigns" exist:
      | user    | role          | contextlevel | reference |
      | creator | coursecreator | Category     | CAT1      |
    And the following "permission overrides" exist:
      | capability                    | permission | role           | contextlevel | reference |
      | block/dixeo_tutor:addinstance | Prohibit   | editingteacher | System       |           |
      | local/dixeo:syncfiles         | Prohibit   | editingteacher | System       |           |
    And the following "local_dixeo > terms acceptances" exist:
      | user    |
      | creator |
    And the Dixeo setting "local_dixeo" "enabled_default" is "0"
    And the Dixeo setting "local_dixeo" "filesync_enabled_default" is "1"
    And I am on the "CAT1" "Category" page logged in as "creator"
    And I click on "More" "button" in the "#action_bar" "css_element"
    And I click on "Add a new course" "link" in the "#action_bar" "css_element"
    And I expand all fieldsets
    When I click on "Open settings" "button"
    And I click on ".ldx-cm-master .ldx-switch" "css_element" in the "Dixeo in this course" "dialogue"
    And I click on "Turn on Dixeo" "button" in the "Turn on Dixeo" "dialogue"
    And I click on "Save" "button" in the "Dixeo in this course" "dialogue"
    Then I should see "Dixeo On · File Sync Off · Tutor Off" in the "[data-region='local_dixeo-newcourse-summary']" "css_element"
    And I set the following fields to these values:
      | Course full name  | Course 2 |
      | Course short name | C2       |
    And I press "Save and display"
    And I am on the "C2" "Course editing" page
    And I expand all fieldsets
    And I should see "Dixeo On · File Sync Off · Tutor Off" in the "[data-region='local_dixeo-course-summary']" "css_element"

  Scenario: The course form shows Saved after each save of the course settings
    Given I am on the "C1" "Course editing" page logged in as "admin"
    And I expand all fieldsets
    And I should see "Dixeo On" in the "[data-region='local_dixeo-course-summary']" "css_element"
    When I click on "Open settings" "button"
    And I click on ".ldx-cm-master .ldx-switch" "css_element" in the "Dixeo in this course" "dialogue"
    And I click on "Save" "button" in the "Dixeo in this course" "dialogue"
    Then I should see "Dixeo Off" in the "[data-region='local_dixeo-course-summary']" "css_element"
    And I should see "Saved" in the "[data-region='local_dixeo-course-saved']" "css_element"
    And I click on "Open settings" "button"
    And I should not see "Saved" in the "[data-region='local_dixeo-course-saved']" "css_element"
    And I click on ".ldx-cm-master .ldx-switch" "css_element" in the "Dixeo in this course" "dialogue"
    And I click on "Save" "button" in the "Dixeo in this course" "dialogue"
    And I should see "Dixeo On" in the "[data-region='local_dixeo-course-summary']" "css_element"
    And I should see "Saved" in the "[data-region='local_dixeo-course-saved']" "css_element"
