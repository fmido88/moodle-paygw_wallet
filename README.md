# Pay with wallet #

[![Moodle Plugin CI](https://github.com/fmido88/moodle-paygw_wallet/actions/workflows/moodle-ci.yml/badge.svg)](https://github.com/fmido88/moodle-paygw_wallet/actions/workflows/moodle-ci.yml)

A payment gateway that lets users pay with the balance they have in the wallet of
[enrol_wallet](https://github.com/fmido88/moodle-enrol_wallet). It works wherever Moodle takes payments
through a payment account, for example _Enrolment on payment_.

## Features ##

- The user chooses _Wallet_ in the payment dialogue and the cost is taken from the balance at once.
- The gateway is offered only when the price is in the currency of the wallet and the user has a balance.
- The charge, the payment record and the delivery are saved together: if one fails, nothing is charged.
- The wallet cannot be used to top up the wallet itself, or for the payments of auth_wallet and availability_wallet.

## Requirements ##

- Moodle 5.0 to 5.3.
- [enrol_wallet](https://github.com/fmido88/moodle-enrol_wallet) 6.3.0 or later, with a currency set in its settings.

## Installing via uploaded ZIP file ##

1. Log in to your Moodle site as an admin and go to _Site administration >
   Plugins > Install plugins_.
2. Upload the ZIP file with the plugin code. You should only be prompted to add
   extra details if your plugin type is not automatically detected.
3. Check the plugin validation report and finish the installation.

## Installing manually ##

The plugin can be also installed by putting the contents of this directory to

    {your/moodle/dirroot}/payment/gateway/wallet

On Moodle 5.1 or later the directory is `{your/moodle/dirroot}/public/payment/gateway/wallet`.

Afterwards, log in to your Moodle site as an admin and go to _Site administration >
Notifications_ to complete the installation.

Alternatively, you can run

    $ php admin/cli/upgrade.php

to complete the installation from the command line.

## How to use ##

1. Set the currency of the wallet in the settings of enrol_wallet.
2. Go to _Site administration > Plugins > Payment gateways > Manage payment gateways_ and enable _Pay with wallet_.
3. Go to _Site administration > Payments > Payment accounts_, and enable the _Wallet_ gateway in the account you use. It has no settings of its own.
4. Use this payment account in the item to sell, with a price in the currency of the wallet.

## Privacy ##

The gateway does not store any personal data itself. Payments are stored by the core payment subsystem, balances and
transactions by enrol_wallet.

## Running the tests ##

The tests need enrol_wallet installed, including its test generators. With PHPUnit and Behat initialised for your site:

    $ vendor/bin/phpunit --testsuite paygw_wallet_testsuite
    $ vendor/bin/behat --config {behat_dataroot}/behatrun/behat/behat.yml --tags=@paygw_wallet

## Related plugins ##

- [enrol_wallet](https://github.com/fmido88/moodle-enrol_wallet)
- [auth_wallet](https://github.com/fmido88/moodle-auth_wallet)
- [availability_wallet](https://github.com/fmido88/moodle-availability_wallet)
- [block_wallet](https://github.com/fmido88/moodle-block_wallet)

## License ##

2025 Mohammad Farouk <phun.for.physics@gmail.com>

This program is free software: you can redistribute it and/or modify it under
the terms of the GNU General Public License as published by the Free Software
Foundation, either version 3 of the License, or (at your option) any later
version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY
WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A
PARTICULAR PURPOSE.  See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with
this program.  If not, see <https://www.gnu.org/licenses/>.
