<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\StockMovementType;
use App\Mail\OrderPaidMail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderNeedsRefundNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Menerapkan status transaksi Midtrans ke payments dan orders (PRD Alur 1 langkah 6–8, Aturan 19).
 *
 * Dipakai oleh webhook dan oleh cek status cadangan. Aman dipanggil berkali-kali
 * untuk status yang sama (idempoten): stok hanya dipotong sekali, yaitu saat
 * payment berubah dari belum lunas menjadi lunas.
 */
class HandleMidtransNotification
{
    public function __construct(
        private ApplyStockMovement $applyStockMovement,
        private SendOrderEmail $sendOrderEmail,
    ) {}

    /**
     * @param  array<string, mixed>  $payload  Isi notifikasi atau balasan GET /v2/{order_id}/status.
     */
    public function handle(array $payload): ?Payment
    {
        return DB::transaction(function () use ($payload): ?Payment {
            $payment = Payment::query()
                ->where('midtrans_order_id', (string) ($payload['order_id'] ?? ''))
                ->lockForUpdate()
                ->first();

            if ($payment === null) {
                Log::warning('Notifikasi Midtrans untuk order_id yang tidak dikenal', ['order_id' => $payload['order_id'] ?? null]);

                return null;
            }

            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);

            match ($payload['transaction_status'] ?? null) {
                'settlement' => $this->markPaid($payment, $order, $payload),
                'expire' => $this->markExpired($payment, $order),
                'cancel', 'deny', 'failure' => $this->markFailed($payment),
                default => null,
            };

            return $payment;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function markPaid(Payment $payment, Order $order, array $payload): void
    {
        if ($payment->status === PaymentStatus::Paid) {
            return;
        }

        $payment->update([
            'status' => PaymentStatus::Paid,
            'paid_at' => isset($payload['settlement_time'])
                ? Carbon::parse($payload['settlement_time'], 'Asia/Jakarta')
                : now(),
        ]);

        // Pesanan yang sudah lunas lewat VA lain tidak diproses ulang; admin menangani dana ganda.
        if (! in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::Expired], true)) {
            Log::warning('Pembayaran masuk untuk pesanan yang sudah tidak menunggu pembayaran', [
                'order' => $order->code,
                'status' => $order->status->value,
                'midtrans_order_id' => $payment->midtrans_order_id,
            ]);

            return;
        }

        $paidAmount = (int) round((float) ($payload['gross_amount'] ?? 0));

        if ($paidAmount !== $order->total) {
            Log::error('Jumlah bayar Midtrans tidak sama dengan total pesanan', [
                'order' => $order->code,
                'paid' => $paidAmount,
                'total' => $order->total,
            ]);
            $this->markNeedsRefund($order, 'Jumlah yang dibayar tidak sama dengan total pesanan.');

            return;
        }

        $this->deductStock($order);
    }

    /**
     * Potong stok semua item, atau tandai needs_refund bila ada yang tidak cukup (Aturan 19).
     */
    private function deductStock(Order $order): void
    {
        $order->load('items');

        $products = Product::query()
            ->whereKey($order->items->pluck('product_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $shortItem = $order->items->first(
            fn ($item): bool => (float) $products[$item->product_id]->stock_kg < $item->qty_kg,
        );

        if ($shortItem !== null) {
            Log::error('Stok fisik tidak cukup untuk pesanan yang sudah dibayar', [
                'order' => $order->code,
                'product_id' => $shortItem->product_id,
                'qty_kg' => $shortItem->qty_kg,
                'stock_kg' => $products[$shortItem->product_id]->stock_kg,
            ]);
            $this->markNeedsRefund($order, 'Pembayaran sudah diterima, tetapi stok fisik tidak cukup.');

            return;
        }

        foreach ($order->items as $item) {
            $this->applyStockMovement->handle(
                $products[$item->product_id],
                -$item->qty_kg,
                StockMovementType::Sale,
                note: "Pesanan {$order->code}",
            );
        }

        $order->update(['status' => OrderStatus::Paid]);

        DB::afterCommit(fn (): bool => $this->sendOrderEmail->handle($order, new OrderPaidMail($order)));
    }

    /**
     * Tandai needs_refund dan beri tahu semua admin setelah transaksi selesai (Aturan 19).
     */
    private function markNeedsRefund(Order $order, string $reason): void
    {
        $order->update(['status' => OrderStatus::NeedsRefund]);

        DB::afterCommit(function () use ($order, $reason): void {
            Notification::send(User::query()->admins()->get(), new OrderNeedsRefundNotification($order, $reason));
        });
    }

    private function markExpired(Payment $payment, Order $order): void
    {
        if ($payment->status !== PaymentStatus::Pending) {
            return;
        }

        $payment->update(['status' => PaymentStatus::Expired]);

        $hasOtherActivePayment = $order->activePayment()->whereKeyNot($payment->id)->exists();

        if ($order->status === OrderStatus::PendingPayment && ! $hasOtherActivePayment) {
            $order->update(['status' => OrderStatus::Expired]);
        }
    }

    /**
     * VA dibatalkan/ditolak: pesanan tetap menunggu, pelanggan bisa membuat VA baru selama masih dalam batas waktu.
     */
    private function markFailed(Payment $payment): void
    {
        if ($payment->status === PaymentStatus::Pending) {
            $payment->update(['status' => PaymentStatus::Failed]);
        }
    }
}
