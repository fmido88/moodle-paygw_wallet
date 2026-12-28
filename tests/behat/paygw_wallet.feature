@paygw @paygw_wallet @javascript
Feature: Pay for a course with the wallet balance
  In order to enter a course without a card
  As a student
  I need to pay the course fee from my wallet

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | rich     | Rania     | Rich     | rich@example.com     |
      | poor     | Pat       | Poor     | poor@example.com     |
      | empty    | Essam     | Empty    | empty@example.com    |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following config values are set as admin:
      | enrol_plugins_enabled   | manual,fee,wallet |              |
      | paygw_plugins_sortorder | paypal,wallet     |              |
      | currency                | USD               | enrol_wallet |
    And the following "core_payment > payment accounts" exist:
      | name     | gateways |
      | Account1 | wallet   |
    And the following "enrol_wallet > balances" exist:
      | user | balance |
      | rich | 100     |
      | poor | 10      |
    And I log in as "admin"
    And I am on the "Course 1" "enrolment methods" page
    And I select "Enrolment on payment" from the "Add method" singleselect
    And I set the following fields to these values:
      | Payment account | Account1  |
      | Enrolment fee   | 60        |
      | Currency        | US Dollar |
    And I press "Add method"
    And I log out

  Scenario: A student with enough balance pays and enters the course
    Given I am on the "Course 1" "course" page logged in as "rich"
    And I press "Select payment type"
    And I should see "Wallet" in the "Select payment type" "dialogue"
    When I click on "Proceed" "button" in the "Select payment type" "dialogue"
    Then I should not see "This course requires a payment for entry"
    And the wallet balance of "rich" should be "40"

  Scenario: A student without enough balance is not charged
    Given I am on the "Course 1" "course" page logged in as "poor"
    And I press "Select payment type"
    And I should see "Wallet" in the "Select payment type" "dialogue"
    When I click on "Proceed" "button" in the "Select payment type" "dialogue"
    Then I should see "No enough balance."
    And the wallet balance of "poor" should be "10"

  Scenario: The wallet is not offered to a student without balance
    Given I am on the "Course 1" "course" page logged in as "empty"
    When I press "Select payment type"
    Then I should see "There is no payment gateway that can be used." in the "Select payment type" "dialogue"
    And I should not see "Pay with wallet balance." in the "Select payment type" "dialogue"
