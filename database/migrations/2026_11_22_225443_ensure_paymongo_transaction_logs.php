<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $paidPayments = DB::table('paymongo_payments')
            ->where('status', 'paid')
            ->orderBy('paid_at')
            ->get();
        $cumulativePaid = [];

        foreach ($paidPayments as $payment) {
            $billing = DB::table('billings')->where('billing_id', $payment->billing_id)->first();
            if (! $billing) {
                continue;
            }

            $total = (float) $billing->rent_amount
                + (float) $billing->water_bill
                + (float) $billing->electricity_bill
                + (float) $billing->others;
            $cumulativePaid[$payment->billing_id] = ($cumulativePaid[$payment->billing_id] ?? 0)
                + (float) $payment->amount;
            $kind = $cumulativePaid[$payment->billing_id] >= $total ? 'Full' : 'Partial';
            $method = (string) ($payment->payment_method ?: 'paymongo');
            $message = $kind.' payment received through '.$method.'.';

            $exists = DB::table('transaction_log')
                ->where('tenant_id', $payment->tenant_id)
                ->where('billing_id', $payment->billing_id)
                ->where('amount', (float) $payment->amount)
                ->where('message', $message)
                ->exists();

            if (! $exists) {
                DB::table('transaction_log')->insert([
                    'tenant_id' => $payment->tenant_id,
                    'billing_id' => $payment->billing_id,
                    'amount' => $payment->amount,
                    'transaction_date' => $payment->paid_at ?: $payment->updated_at ?: $payment->created_at,
                    'message' => $message,
                ]);
            }
        }

        DB::unprepared('DROP TRIGGER IF EXISTS credit_billing_after_paymongo_payment');
        $this->createLoggingTrigger();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS credit_billing_after_paymongo_payment');
    }

    private function createLoggingTrigger(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TRIGGER credit_billing_after_paymongo_payment
AFTER UPDATE ON paymongo_payments
FOR EACH ROW
BEGIN
    DECLARE v_total DECIMAL(10,2);
    DECLARE v_credit DECIMAL(10,2);
    DECLARE v_tenant_id INT;
    DECLARE v_method VARCHAR(20);
    DECLARE v_payment_kind VARCHAR(20);
    DECLARE v_message TEXT;

    IF NEW.status = 'paid' AND OLD.status <> 'paid' THEN
        SELECT tenant_id, rent_amount + water_bill + electricity_bill + others
        INTO v_tenant_id, v_total
        FROM billings
        WHERE billing_id = NEW.billing_id;

        SET v_credit = NEW.amount;
        SET v_method = CASE
            WHEN NEW.payment_method IN ('gcash', 'paymaya', 'grab_pay', 'qrph') THEN NEW.payment_method
            ELSE 'paymongo'
        END;
        SET v_payment_kind = CASE
            WHEN (SELECT amount_paid FROM billings WHERE billing_id = NEW.billing_id) + v_credit >= v_total
                THEN 'Full'
            ELSE 'Partial'
        END;
        SET v_message = CONCAT(v_payment_kind, ' payment received through ', v_method, '.');

        UPDATE billings
        SET status = CASE
                WHEN amount_paid + v_credit >= v_total THEN 'paid'
                WHEN amount_paid + v_credit > 0 THEN 'partial'
                ELSE status
            END,
            amount_paid = amount_paid + v_credit,
            last_pay_date = DATE(COALESCE(NEW.paid_at, NOW())),
            payment_method = v_method
        WHERE billing_id = NEW.billing_id;

        IF NOT EXISTS (
            SELECT 1 FROM transaction_log
            WHERE tenant_id = v_tenant_id
              AND billing_id = NEW.billing_id
              AND amount = NEW.amount
              AND message = v_message
        ) THEN
            INSERT INTO transaction_log (tenant_id, billing_id, amount, transaction_date, message)
            VALUES (
                v_tenant_id,
                NEW.billing_id,
                NEW.amount,
                COALESCE(NEW.paid_at, NOW()),
                v_message
            );
        END IF;
    END IF;
END
SQL);
    }
};
