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

use core_external\external_api;
use enrol_wallet\local\config;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;

/**
 * Tests for paying with the wallet.
 *
 * @package    paygw_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \paygw_wallet\external\process
 */
#[\PHPUnit\Framework\Attributes\CoversClass(process::class)]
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

    /**
     * Create a course with a fee enrolment that can be paid by the wallet, and log in a user with a balance.
     *
     * @param float  $balance  the balance of the user
     * @param string $currency the currency of the course fee, the wallet uses EGP
     * @param string $gateways gateways enabled in the payment account
     * @return array the user, the course and the enrolment instance id
     */
    private function create_fee_course(float $balance, string $currency = 'EGP', string $gateways = 'wallet'): array {
        $this->resetAfterTest();
        \core\plugininfo\paygw::enable_plugin('wallet', 1);
        config::make()->currency = 'EGP';

        $generator = $this->getDataGenerator();
        $account = $generator->get_plugin_generator('core_payment')->create_payment_account(['gateways' => $gateways]);
        $course = $generator->create_course();
        $instanceid = enrol_get_plugin('fee')->add_instance($course, [
            'status'     => ENROL_INSTANCE_ENABLED,
            'customint1' => $account->get('id'),
            'cost'       => 60,
            'currency'   => $currency,
            'roleid'     => 5,
        ]);

        $user = $generator->create_user();
        if ($balance > 0) {
            (new balance_op($user->id))->credit($balance, balance_op::OTHER, 0, 'test');
        }
        $this->setUser($user);

        return [$user, $course, $instanceid];
    }

    /**
     * Check that nothing was charged, recorded or delivered.
     *
     * @param \stdClass $user
     * @param \stdClass $course
     * @param float     $balance the balance before the payment
     */
    private function assert_not_paid(\stdClass $user, \stdClass $course, float $balance): void {
        global $DB;
        $this->assertEquals($balance, (new balance($user->id))->get_valid_balance());
        $this->assertSame(0, $DB->count_records('payments', ['userid' => $user->id]));
        $this->assertFalse(is_enrolled(\core\context\course::instance($course->id), $user));
    }

    /**
     * A payment takes the cost, records the payment and delivers the order.
     */
    public function test_payment(): void {
        global $DB;
        [$user, $course, $instanceid] = $this->create_fee_course(100);

        $result = process::process_payment('enrol_fee', 'fee', $instanceid, 'Course fee');
        $result = external_api::clean_returnvalue(process::process_payment_returns(), $result);

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('/course/view.php?id=' . $course->id, $result['url']);
        $this->assertEquals(40, (new balance($user->id))->get_valid_balance());
        $this->assertTrue(is_enrolled(\core\context\course::instance($course->id), $user));

        $payment = $DB->get_record('payments', ['userid' => $user->id], '*', MUST_EXIST);
        $this->assertSame('wallet', $payment->gateway);
        $this->assertEquals(60, $payment->amount);
        $this->assertSame('EGP', $payment->currency);
    }

    /**
     * A balance lower than the cost pays nothing.
     */
    public function test_not_enough_balance(): void {
        [$user, $course, $instanceid] = $this->create_fee_course(59);

        $result = process::process_payment('enrol_fee', 'fee', $instanceid, 'Course fee');

        $this->assertFalse($result['success']);
        $this->assertSame(get_string('noenoughbalance', 'paygw_wallet'), $result['reason']);
        $this->assert_not_paid($user, $course, 59);
    }

    /**
     * An item priced in another currency cannot be paid with the same number of units of the wallet currency.
     */
    public function test_other_currency(): void {
        [$user, $course, $instanceid] = $this->create_fee_course(100, 'USD');

        $result = process::process_payment('enrol_fee', 'fee', $instanceid, 'Course fee');

        $this->assertFalse($result['success']);
        $this->assertSame(get_string('gatewaynotavailable', 'paygw_wallet'), $result['reason']);
        $this->assert_not_paid($user, $course, 100);
    }

    /**
     * The wallet pays only for the payment accounts that have it enabled.
     */
    public function test_account_without_wallet(): void {
        [$user, $course, $instanceid] = $this->create_fee_course(100, 'EGP', 'paypal');

        $result = process::process_payment('enrol_fee', 'fee', $instanceid, 'Course fee');

        $this->assertFalse($result['success']);
        $this->assertSame(get_string('gatewaynotavailable', 'paygw_wallet'), $result['reason']);
        $this->assert_not_paid($user, $course, 100);
    }

    /**
     * The item says that it was not delivered: the money stays in the wallet and no payment is saved.
     */
    public function test_delivery_refused(): void {
        [$user, $course, $instanceid] = $this->create_fee_course(100);
        // The test needs a real rollback, the reset by rollback of the test would hide it.
        $this->preventResetByRollback();
        $process = new class extends process {
            #[\Override]
            protected static function deliver(string $component, string $paymentarea, int $itemid, int $paymentid): bool {
                return false;
            }
        };

        try {
            $process::process_payment('enrol_fee', 'fee', $instanceid, 'Course fee');
            $this->fail('The refused delivery is an error.');
        } catch (\moodle_exception $e) {
            $this->assertSame('deliveryfailed', $e->errorcode);
        }

        $this->assert_not_paid($user, $course, 100);
    }
}
