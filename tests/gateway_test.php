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

namespace paygw_wallet;

use enrol_wallet\local\config;
use enrol_wallet\local\wallet\balance_op;

/**
 * Tests for the gateway class.
 *
 * @package    paygw_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \paygw_wallet\gateway
 */
#[\PHPUnit\Framework\Attributes\CoversClass(gateway::class)]
final class gateway_test extends \advanced_testcase {
    /**
     * The only currency is the one of the wallet, for users who have a balance and for administrators.
     */
    public function test_supported_currencies(): void {
        $this->resetAfterTest();
        config::make()->currency = 'EGP';

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->assertSame([], gateway::get_supported_currencies());

        (new balance_op($user->id))->credit(10, balance_op::OTHER, 0, 'test');
        $this->assertSame(['EGP'], gateway::get_supported_currencies());

        $this->setAdminUser();
        $this->assertSame(['EGP'], gateway::get_supported_currencies());
    }

    /**
     * No currency is supported when the wallet has none, or has one that Moodle does not know.
     */
    public function test_no_valid_currency(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        foreach (['', 'POINTS'] as $currency) {
            config::make()->currency = $currency;
            $this->assertSame([], gateway::get_supported_currencies());
        }
    }
}
