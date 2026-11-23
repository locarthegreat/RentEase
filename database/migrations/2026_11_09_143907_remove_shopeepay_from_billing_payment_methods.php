<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS credit_billing_after_paymongo_payment');
        DB::statement("ALTER TABLE billings MODIFY payment_method ENUM('cash', 'advance payment', 'gcash', 'paymaya', 'grab_pay', 'qrph', 'paymongo') NULL DEFAULT NULL");
        $this->createBillingCreditTrigger();
    }

    public function down(): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS credit_billing_after_paymongo_payment');
        DB::statement("ALTER TABLE billings MODIFY payment_method ENUM('cash', 'advance payment', 'gcash', 'paymaya', 'grab_pay', 'shopeepay', 'qrph', 'paymongo') NULL DEFAULT NULL");
        $this->createBillingCreditTrigger(includeShopeePay: true);
    }

    private function createBillingCreditTrigger(bool $includeShopeePay = false): void
    {
        $onlinePaymentMethods = $includeShopeePay
            ? "'gcash', 'paymaya', 'grab_pay', 'shopeepay', 'qrph'"
            : "'gcash', 'paymaya', 'grab_pay', 'qrph'";

        DB::unprepared(<<<SQL
CREATE TRIGGER credit_billing_after_paymongo_payment
AFTER UPDATE ON paymongo_payments
FOR EACH ROW
BEGIN
    DECLARE v_total DECIMAL(10,2);
    DECLARE v_credit DECIMAL(10,2);

    IF NEW.status = 'paid' AND OLD.status <> 'paid' THEN
        SELECT rent_amount + water_bill + electricity_bill + others INTO v_total
        FROM billings
        WHERE billing_id = NEW.billing_id;

        SET v_credit = NEW.amount;

        UPDATE billings
        SET status = CASE
                WHEN amount_paid + v_credit >= v_total THEN 'paid'
                WHEN amount_paid + v_credit > 0 THEN 'partial'
                ELSE status
            END,
            amount_paid = amount_paid + v_credit,
            last_pay_date = DATE(COALESCE(NEW.paid_at, NOW())),
            payment_method = CASE
                WHEN NEW.payment_method IN ($onlinePaymentMethods) THEN NEW.payment_method
                ELSE 'paymongo'
            END
        WHERE billing_id = NEW.billing_id;
    END IF;
END
SQL);
    }
};
