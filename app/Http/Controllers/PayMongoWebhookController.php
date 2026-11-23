<?php

namespace App\Http\Controllers;

use App\Services\PaymentReceiptService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PayMongoWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentReceiptService $paymentReceiptService)
    {
        $rawPayload = $request->getContent();
        if (! $this->hasValidSignature($request->header('Paymongo-Signature'), $rawPayload)) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $event = $request->json()->all();
        $eventId = data_get($event, 'data.id') ?? data_get($event, 'data.attributes.id');
        $eventType = data_get($event, 'data.attributes.type') ?? data_get($event, 'data.type');
        $linkId = data_get($event, 'data.attributes.data.id') ?? data_get($event, 'data.data.id');

        if (! in_array($eventType, ['link.payment.paid', 'checkout_session.payment.paid'], true)) {
            return response()->json(['received' => true]);
        }

        if (! $linkId) {
            Log::warning('PayMongo paid webhook has no payment-link ID.', ['event_id' => $eventId]);

            return response()->json(['received' => true]);
        }

        $payment = DB::transaction(function () use ($event, $eventId, $linkId): ?object {
            if ($eventId && DB::table('paymongo_payments')->where('paymongo_event_id', $eventId)->exists()) {
                return null;
            }

            $payment = DB::table('paymongo_payments')->where('paymongo_link_id', $linkId)->lockForUpdate()->first();
            if (! $payment || $payment->status === 'paid') {
                return null;
            }

            DB::table('paymongo_payments')->where('id', $payment->id)->update([
                'paymongo_event_id' => $eventId,
                'payment_method' => $this->paymentMethod($event),
                'status' => 'paid',
                'paid_at' => now(),
                'updated_at' => now(),
            ]);

            return $payment;
        });

        if ($payment) {
            $paymentReceiptService->send($payment->billing_id, (float) $payment->amount);
        }

        return response()->json(['received' => true]);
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
            ?? [];
    }
}
