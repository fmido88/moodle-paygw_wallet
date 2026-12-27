# Pay with wallet #

## Unreleased ##
- If the item reports that it could not be delivered, the payment is cancelled and the money stays in the wallet. It was taken anyway.

## V 6.0.1 ##
- The server checks that the item is priced in the currency of the wallet and that its payment account has the wallet gateway enabled. Before, a request made outside the payment dialogue could pay a price in another currency with the same number of units of the wallet currency.
- The server refuses to pay for a wallet top up from the wallet. Before, only the page checked it.
- The charge, the payment record and the delivery are saved together, and one payment runs at a time for each user.
- The wallet is offered only to users who have a balance.
- Requires Moodle 5.0 or later and enrol_wallet 6.3.0 or later.
- Added a privacy provider: the gateway stores no personal data itself.
- Added the Arabic language file.
- Added PHPUnit and Behat tests, a GitHub CI workflow and a workflow that submits new releases to Moodle Marketplace.
- Updated the README and added this changelog.

## V 6.0.0 ##
- First release.
