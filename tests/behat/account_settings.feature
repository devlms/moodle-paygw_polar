@paygw @paygw_polar @javascript
Feature: Set up Polar in a payment account
  In order to take course payments through Polar
  As an administrator
  I save the access token and webhook secret once, and they are never shown again

  Background:
    Given the following "core_payment > payment accounts" exist:
      | name     |
      | Account1 |
    And the following config values are set as admin:
      | paygw_plugins_sortorder | paypal,polar |

  @accessibility
  Scenario: Saved secrets stay hidden and are kept when the fields are left empty
    When I log in as "admin"
    And I navigate to "Payments > Payment accounts" in site administration
    And I click on "Polar" "link" in the "Account1" "table_row"
    Then I should see "/payment/gateway/polar/webhook.php"
    And the page should meet accessibility standards
    And I set the following fields to these values:
      | Environment                | Sandbox (test)        |
      | Organization access token  | polar_oat_behat_token |
      | Webhook secret             | whsec_behat_secret    |
      | Enable                     | 1                     |
    And I press "Save changes"
    And I should see "Polar" in the "Account1" "table_row"
    And I click on "Polar" "link" in the "Account1" "table_row"
    And the field "Organization access token" matches value ""
    And the field "Webhook secret" matches value ""
    And I should not see "polar_oat_behat_token"
    And I press "Save changes"
    And I should not see "Required to enable Polar."
    And I should see "Polar" in the "Account1" "table_row"

  Scenario: A product ID must be a Polar ID
    When I log in as "admin"
    And I navigate to "Payments > Payment accounts" in site administration
    And I click on "Polar" "link" in the "Account1" "table_row"
    And I set the field "Product ID (optional)" to "prod_123"
    And I press "Save changes"
    Then I should see "A Polar product ID looks like"
