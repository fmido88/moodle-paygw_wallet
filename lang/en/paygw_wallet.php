<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Plugin strings are defined here.
 *
 * @package     paygw_wallet
 * @category    string
 * @copyright   2025 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['deliveryfailed'] = 'The item could not be delivered, and nothing was charged. Please contact the site support.';
$string['gatewaydescription'] = 'Pay with wallet balance.';
$string['gatewayname'] = 'Wallet';
$string['gatewaynotavailable'] = 'The wallet cannot be used to pay for this item.';
$string['noenoughbalance'] = 'No enough balance.';
$string['paymentbusy'] = 'Another payment of yours is being processed, please try again in a moment.';
$string['paymentsuccessfull'] = 'Payment processed successfully, you will be redirected now <a href="{$a}">Go now</a>';
$string['pluginname'] = 'Pay with wallet';
$string['privacy:metadata'] = 'The Pay with wallet gateway does not store any personal data itself. Payments and wallet transactions are stored by the core payment subsystem and the enrol_wallet plugin.';
$string['walletnotforwallet'] = 'Cannot use wallet to pay for wallet, please choose another gateway.';
