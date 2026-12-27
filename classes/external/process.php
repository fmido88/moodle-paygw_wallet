<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace paygw_wallet\external;

use core\context\system;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use core_payment\helper;
use enrol_wallet\local\wallet\balance_op;
use core_external\external_api;
use core\lock\lock_config;

/**
 * Class process
 *
 * @package    paygw_wallet
 * @copyright  2025 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process extends external_api {
    /**
     * Components whose payments can never be made from the wallet (they top up the wallet).
     * @var string[]
     */
    public const WALLET_COMPONENTS = ['enrol_wallet', 'auth_wallet', 'availability_wallet'];

    /**
     * Processing payment parameters.
     * @return external_function_parameters
     */
    public static function process_payment_parameters() {
        return new external_function_parameters([
            'component'   => new external_value(PARAM_COMPONENT, 'The component at which the payment belongs to.'),
            'paymentarea' => new external_value(PARAM_AREA, 'The payment area'),
            'itemid'      => new external_value(PARAM_INT, 'The payment item id.'),
            'description' => new external_value(PARAM_TEXT, 'Item description.'),
        ]);
    }

    /**
     * Process the payment with wallet.
     * @param  string $component
     * @param  string $paymentarea
     * @param  int    $itemid
     * @param  string $description
     * @return array{success: bool, url: string|array{success: bool}}
     */
    public static function process_payment($component, $paymentarea, $itemid, $description) {
        global $USER, $DB;
        [
            'component'   => $component,
            'paymentarea' => $paymentarea,
            'itemid'      => $itemid,
            'description' => $description,
        ] = self::validate_parameters(
            self::process_payment_parameters(),
            compact('component', 'paymentarea', 'itemid', 'description')
        );

        self::validate_context(system::instance());

        // Never let the wallet pay for the wallet: paying a wallet top up from the wallet would create money.
        // The client script checks this too, but only the server can enforce it.
        if (in_array($component, self::WALLET_COMPONENTS, true)) {
            return [
                'success' => false,
                'reason'  => get_string('walletnotforwallet', 'paygw_wallet'),
            ];
        }

        // One payment at a time for the same user, so two clicks cannot both pass the balance check.
        $lock = lock_config::get_lock_factory('paygw_wallet')->get_lock('user_' . $USER->id, 10);
        if (!$lock) {
            return [
                'success' => false,
                'reason'  => get_string('paymentbusy', 'paygw_wallet'),
            ];
        }

        try {
            $payable = helper::get_payable($component, $paymentarea, $itemid);
            $amount = $payable->get_amount();
            $balance = new balance_op($USER->id);

            if ($amount > $balance->get_valid_balance()) {
                return [
                    'success' => false,
                    'reason'  => get_string('noenoughbalance', 'paygw_wallet'),
                ];
            }

            // The amount is only valid in the currency of the wallet and for an account that uses this gateway.
            // The payment dialogue shows only valid gateways, but the request may not come from it.
            if (!in_array('wallet', helper::get_available_gateways($component, $paymentarea, $itemid), true)) {
                return [
                    'success' => false,
                    'reason'  => get_string('gatewaynotavailable', 'paygw_wallet'),
                ];
            }

            $description = shorten_text($description, 200);

            // The debit, the saved payment and the delivery succeed or fail together.
            $transaction = $DB->start_delegated_transaction();
            if (!$balance->debit($amount, balance_op::OTHER, 0, $description)) {
                $transaction->allow_commit();
                return [
                    'success' => false,
                    'reason'  => get_string('noenoughbalance', 'paygw_wallet'),
                ];
            }

            $paymentid = helper::save_payment(
                $payable->get_account_id(),
                $component,
                $paymentarea,
                $itemid,
                $USER->id,
                $amount,
                $payable->get_currency(),
                'wallet'
            );
            if (!static::deliver($component, $paymentarea, (int)$itemid, $paymentid)) {
                // Not delivered: the student keeps the money.
                throw new \moodle_exception('deliveryfailed', 'paygw_wallet');
            }
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            if (!empty($transaction) && !$transaction->is_disposed()) {
                $transaction->rollback($e);
            }
            throw $e;
        } finally {
            $lock->release();
        }

        $successurl = helper::get_success_url(
            $component,
            $paymentarea,
            $itemid
        );

        return [
            'success' => true,
            'url'     => $successurl->out(false),
        ];
    }

    /**
     * Give the current user what was paid for.
     *
     * @param  string $component
     * @param  string $paymentarea
     * @param  int    $itemid
     * @param  int    $paymentid
     * @return bool   false if it cannot be delivered.
     */
    protected static function deliver(string $component, string $paymentarea, int $itemid, int $paymentid): bool {
        global $USER;

        return helper::deliver_order($component, $paymentarea, $itemid, $paymentid, $USER->id);
    }

    /**
     * Return values of process_payment.
     * @return external_single_structure
     */
    public static function process_payment_returns() {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'If the payment is success'),
            'url'     => new external_value(PARAM_URL, 'The success url', VALUE_DEFAULT, ''),
            'reason'  => new external_value(PARAM_TEXT, 'Reason of unsuccess.', VALUE_DEFAULT, ''),
        ]);
    }
}
