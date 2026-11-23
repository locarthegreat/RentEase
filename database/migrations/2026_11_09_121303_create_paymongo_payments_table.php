<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paymongo_payments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('billing_id');
            $table->unsignedInteger('tenant_id');
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('PHP');
            $table->enum('status', ['pending', 'paid', 'failed'])->default('pending');
            $table->string('paymongo_link_id')->nullable()->unique();
            $table->string('paymongo_event_id')->nullable()->unique();
            $table->string('paymongo_payment_id')->nullable()->unique();
            $table->string('checkout_url')->nullable();
            $table->string('payment_method')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('failure_reason')->nullable();
            $table->timestamps();
        });

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE billings MODIFY payment_method ENUM('cash', 'advance payment', 'gcash', 'paymaya', 'grab_pay', 'shopeepay', 'qrph', 'paymongo') NULL DEFAULT NULL");
            DB::unprepared(<<<'SQL'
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
                WHEN NEW.payment_method IN ('gcash', 'paymaya', 'grab_pay', 'shopeepay', 'qrph') THEN NEW.payment_method
                ELSE 'paymongo'
            END
        WHERE billing_id = NEW.billing_id;
    END IF;
END
SQL);
        }
    }

    public function down(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::unprepared('DROP TRIGGER IF EXISTS credit_billing_after_paymongo_payment');
        }

        Schema::dropIfExists('paymongo_payments');
    }
};
