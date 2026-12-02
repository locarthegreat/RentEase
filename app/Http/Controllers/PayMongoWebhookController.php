<?php

namespace App\Http\Controllers;

use App\Services\PaymentReceiptService;
use App\Services\PayMongoPaymentStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PayMongoWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        PaymentReceiptService $paymentReceiptService,
        PayMongoPaymentStatusService $payMongoPaymentStatus,
    ) {
        $rawPayload = $request->getContent();
        if (! $this->hasValidSignature($request->header('Paymongo-Signature'), $rawPayload)) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $event = $request->json()->all();
        $eventId = data_get($event, 'data.id') ?? data_get($event, 'data.attributes.id');
        $eventType = data_get($event, 'data.attributes.type')
            ?? data_get($event, 'data.type')
            ?? data_get($event, 'type');
        $resource = $this->resourceData($event);
        $resourceId = data_get($resource, 'id');
        $referenceNumber = data_get($resource, 'attributes.reference_number');
        $referenceNumber = is_string($referenceNumber) ? $referenceNumber : null;
        if ($referenceNumber !== null && trim($referenceNumber) === '') {
            $referenceNumber = null;
        }
        if ($referenceNumber !== null && strlen($referenceNumber) > 255) {
            Log::warning('PayMongo webhook reference number exceeds the supported length.', ['event_id' => $eventId]);
            $referenceNumber = null;
        }
        $metadataPaymentId = data_get($resource, 'attributes.metadata.payment_id');

        $outcome = $this->eventOutcome($eventType);
        if ($outcome === null) {
            return response()->json(['received' => true]);
        }

        if (! $resourceId && ! $referenceNumber && ! $metadataPaymentId) {
            Log::warning('PayMongo payment webhook has no payment reference.', [
                'event_id' => $eventId,
                'event_type' => $eventType,
            ]);

            return response()->json(['received' => true]);
        }

        $payment = DB::transaction(function () use ($event, $eventId, $resource, $resourceId, $referenceNumber, $metadataPaymentId, $outcome): ?object {
            if ($eventId && DB::table('paymongo_payments')->where('paymongo_event_id', $eventId)->exists()) {
                return null;
            }

            $paymentQuery = DB::table('paymongo_payments');
            if ($resourceId) {
                $paymentQuery->where('paymongo_link_id', $resourceId);
            } elseif ($referenceNumber) {
                $paymentQuery->where('reference_number', $referenceNumber);
            } else {
                $paymentQuery->where('id', $metadataPaymentId);
            }

            $payment = $paymentQuery->lockForUpdate()->first();
            if (! $payment) {
                return null;
            }

            if ($payment->status === 'paid') {
                if ($outcome === 'paid') {
                    if ($referenceNumber && $payment->reference_number !== $referenceNumber) {
                        $this->updateTransactionLogReference($payment, $referenceNumber);
                        $updated = [
                            'reference_number' => $referenceNumber,
                            'updated_at' => now(),
                        ];
                        if ($eventId) {
                            $updated['paymongo_event_id'] = $eventId;
                        }
                        DB::table('paymongo_payments')->where('id', $payment->id)->update($updated);
                    } elseif ($eventId) {
                        DB::table('paymongo_payments')->where('id', $payment->id)->update([
                            'paymongo_event_id' => $eventId,
                            'updated_at' => now(),
                        ]);
                    }
                }

                return null;
            }

            $paymentMethod = $outcome === 'paid' ? $this->paymentMethod($event) : $payment->payment_method;
            $failureReason = $outcome === 'cancelled'
                ? 'PayMongo checkout session was canceled or expired.'
                : $this->failureReason($resource);

            $updated = [
                'paymongo_event_id' => $eventId,
                'status' => $outcome,
                'payment_method' => $paymentMethod,
                'updated_at' => now(),
            ];
            if ($outcome === 'paid') {
                $updated['paid_at'] = now();
                $updated['failure_reason'] = null;
            } else {
                $updated['failure_reason'] = substr($failureReason, 0, 255);
            }
            if ($referenceNumber) {
                $updated['reference_number'] = $referenceNumber;
            }

            DB::table('paymongo_payments')->where('id', $payment->id)->update($updated);
            $payment->status = $outcome;
            $payment->payment_method = $paymentMethod;
            $payment->paid_at = $outcome === 'paid' ? now() : $payment->paid_at;
            $payment->reference_number = $referenceNumber ?: $payment->reference_number;

            return $payment;
        });

        if ($payment && $outcome === 'paid') {
            $payMongoPaymentStatus->recordTransactionLog(
                $payment,
                (string) ($payment->payment_method ?: 'paymongo'),
                $payment->reference_number,
            );
            $paymentReceiptService->send(
                $payment->billing_id,
                (float) $payment->amount,
                $payment->reference_number,
            );
        }

        return response()->json(['received' => true]);
    }

    private function updateTransactionLogReference(object $payment, string $referenceNumber): void
    {
        if (! $payment->reference_number) {
            return;
        }

        $transactionLogs = DB::table('transaction_log')
            ->where('tenant_id', $payment->tenant_id)
            ->where('billing_id', $payment->billing_id)
            ->where('amount', $payment->amount);

        $transactionLogs
            ->where('reference_number', $payment->reference_number)
            ->update(['reference_number' => $referenceNumber]);
    }

    private function eventOutcome(?string $eventType): ?string
    {
        return match ($eventType) {
            'link.payment.paid', 'checkout_session.payment.paid', 'payment.paid' => 'paid',
            'link.payment.failed', 'checkout_session.payment.failed', 'payment.failed' => 'failed',
            'checkout_session.cancelled', 'checkout_session.canceled',
            'checkout_session.expired', 'checkout_session.payment.cancelled',
            'checkout_session.payment.canceled', 'link.payment.cancelled', 'link.payment.canceled',
            'payment.cancelled', 'payment.canceled' => 'cancelled',
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $resource
     */
    private function failureReason(array $resource): string
    {
        return (string) (
            data_get($resource, 'attributes.last_payment_error.message')
            ?? data_get($resource, 'attributes.payments.0.attributes.failure_message')
            ?? 'PayMongo reported that the payment failed.'
        );
    }

    private function hasValidSignature(?string $signature, string $payload): bool
    {
        $webhookSecret = (string) config('services.paymongo.webhook_secret');
        if ($webhookSecret === '' || ! $signature) {
            return false;
        }

        $parts = collect(explode(',', $signature))
            ->mapWithKeys(function (string $part): array {
                [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);

                return [$key => $value];
            });
        $timestamp = $parts->get('t');
        if (! $timestamp) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $webhookSecret);
        $signatureValue = str_starts_with((string) config('services.paymongo.secret_key'), 'sk_live_')
            ? $parts->get('li')
            : $parts->get('te');

        return is_string($signatureValue) && hash_equals($expected, $signatureValue);
    }

    private function paymentMethod(array $event): string
    {
        $paidPayment = collect($this->resourceData($event)['attributes']['payments'] ?? [])
            ->first(fn (array $payment): bool => data_get($payment, 'attributes.status') === 'paid');

        $paymentMethod = strtolower((string) (data_get($paidPayment, 'attributes.source.type')
            ?? data_get($this->resourceData($event), 'attributes.source.type')
            ?? data_get($this->resourceData($event), 'attributes.payment_method.type')
            ?? ''));

        return match ($paymentMethod) {
            'gcash' => 'gcash',
            'maya', 'paymaya' => 'paymaya',
            'qrph' => 'qrph',
            default => 'paymongo',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function resourceData(array $event): array
    {
        return data_get($event, 'data.attributes.data')
            ?? data_get($event, 'data.data')
            ?? data_get($event, 'data')
            ?? [];
    }
}
