<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->replaceBillingCreditTrigger(preserveOverdue: true);
    }

    public function down(): void
    {
        $this->replaceBillingCreditTrigger(preserveOverdue: false);
    }

    private function replaceBillingCreditTrigger(bool $preserveOverdue): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS credit_billing_after_paymongo_payment');
        $overdueStatus = $preserveOverdue
            ? "WHEN DATE_ADD(billing_date, INTERVAL 7 DAY) < NOW() THEN 'overdue'\n"
            : '';

        DB::unprepared(<<<SQL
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
                {$overdueStatus}                WHEN amount_paid + v_credit > 0 THEN 'partial'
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
              AND reference_number <=> NEW.reference_number
        ) THEN
            INSERT INTO transaction_log (tenant_id, billing_id, amount, transaction_date, message, reference_number)
            VALUES (
                v_tenant_id,
                NEW.billing_id,
                NEW.amount,
                COALESCE(NEW.paid_at, NOW()),
                v_message,
                NEW.reference_number
            );
        END IF;
    END IF;
END
SQL);
    }
};
