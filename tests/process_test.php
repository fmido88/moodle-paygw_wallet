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

namespace paygw_wallet\external;

use enrol_wallet\local\wallet\balance_op;

/**
 * Tests for paying with the wallet.
 *
 * @package    paygw_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class process_test extends \advanced_testcase {

    /**
     * The wallet can never pay for wallet top ups, whatever the client script does.
     */
    public function test_wallet_cannot_pay_for_wallet_components(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        (new balance_op($user->id))->credit(100, balance_op::OTHER, 0, 'test');
        $payments = $DB->count_records('payments');
        $transactions = $DB->count_records('enrol_wallet_transactions');

        foreach (process::WALLET_COMPONENTS as $component) {
            $result = process::process_payment($component, 'walletbalance', 1, 'top up');
            $this->assertFalse($result['success'], $component);
            $this->assertSame(get_string('walletnotforwallet', 'paygw_wallet'), $result['reason']);
        }

        $this->assertEquals(100, (new balance_op($user->id))->get_valid_balance());
        $this->assertEquals($payments, $DB->count_records('payments'));
        $this->assertEquals($transactions, $DB->count_records('enrol_wallet_transactions'));
    }

    /**
     * The three wallet components of the family are all on the list.
     */
    public function test_wallet_components_list(): void {
        $this->assertEqualsCanonicalizing(
            ['enrol_wallet', 'auth_wallet', 'availability_wallet'],
            process::WALLET_COMPONENTS
        );
    }
}
