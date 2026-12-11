<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class PaymentService
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {
    }

    public function submitProof(User $customer, Order $order, UploadedFile $proofImage): Payment
    {
        $newPath = null;
        $oldPath = null;

        try {
            $payment = DB::transaction(function () use ($customer, $order, $proofImage, &$newPath, &$oldPath): Payment {
                $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

                if ($lockedOrder->customer_id !== $customer->id) {
                    throw new AuthorizationException('Pesanan ini bukan milik Anda.');
                }

                if ($lockedOrder->status !== 'pending_payment') {
                    throw ValidationException::withMessages([
                        'order' => 'Bukti pembayaran hanya dapat diunggah untuk pesanan yang menunggu pembayaran.',
                    ]);
                }

                $payment = Payment::query()
                    ->where('order_id', $lockedOrder->id)
                    ->lockForUpdate()
                    ->first();

                if (! $payment) {
                    throw new ModelNotFoundException('Data pembayaran untuk pesanan tidak ditemukan.');
                }

                if (! in_array($payment->status, ['unpaid', 'rejected'], true)) {
                    throw ValidationException::withMessages([
                        'proof_image' => 'Bukti pembayaran tidak dapat diunggah pada status pembayaran saat ini.',
                    ]);
                }

                if ($payment->status === 'rejected') {
                    $oldPath = $payment->proof_image_path;
                }

                $storedPath = $proofImage->store('payments/proofs', 'public');
                if (! is_string($storedPath) || $storedPath === '') {
                    throw new RuntimeException('Bukti pembayaran gagal disimpan.');
                }

                $newPath = $storedPath;
                $payment->update([
                    'proof_image_path' => $storedPath,
                    'status' => 'proof_submitted',
                    'rejection_reason' => null,
                ]);

                return $payment->refresh();
            });
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                Storage::disk('public')->delete($newPath);
            }

            throw $exception;
        }

        if ($oldPath !== null && $oldPath !== $newPath && Storage::disk('public')->exists($oldPath)) {
            if (! Storage::disk('public')->delete($oldPath)) {
                throw new RuntimeException('Bukti pembayaran lama gagal dihapus.');
            }
        }

        return $payment;
    }

    public function verifyPayment(
        User $verifier,
        Order $order,
        string $decision,
        ?string $rejectionReason = null
    ): Payment {
        if (! in_array($decision, ['verified', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Keputusan pembayaran tidak valid.',
            ]);
        }

        if ($decision === 'rejected' && blank($rejectionReason)) {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($verifier, $order, $decision, $rejectionReason): Payment {
            $lockedOrder = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ($lockedOrder->business_id !== $verifier->currentBusiness()?->id) {
                throw new AuthorizationException('Pesanan ini bukan milik usaha Anda.');
            }

            if ($lockedOrder->status !== 'pending_payment') {
                throw ValidationException::withMessages([
                    'order' => 'Pembayaran hanya dapat diproses untuk pesanan yang menunggu pembayaran.',
                ]);
            }

            $payment = Payment::query()
                ->where('order_id', $lockedOrder->id)
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                throw new ModelNotFoundException('Data pembayaran untuk pesanan tidak ditemukan.');
            }

            if ($payment->status !== 'proof_submitted') {
                throw ValidationException::withMessages([
                    'payment' => 'Pesanan belum memiliki bukti pembayaran yang menunggu verifikasi.',
                ]);
            }

            if ($decision === 'verified') {
                $lockedOrder->load(['business', 'items']);

                foreach ($lockedOrder->items as $item) {
                    if ($item->item_type_snapshot !== 'physical') {
                        continue;
                    }

                    $product = $lockedOrder->business
                        ->products()
                        ->whereKey($item->product_id)
                        ->firstOrFail();
                    $this->inventoryService->recordMovement(
                        $lockedOrder->business,
                        $product,
                        $verifier,
                        -$item->qty,
                        'sale_out',
                        "Penjualan pesanan {$lockedOrder->order_number}",
                        'order',
                        $lockedOrder->id
                    );
                }

                $payment->update([
                    'status' => 'verified',
                    'verified_by' => $verifier->id,
                    'verified_at' => now(),
                    'rejection_reason' => null,
                ]);
                $lockedOrder->update(['status' => 'paid']);
            } else {
                $payment->update([
                    'status' => 'rejected',
                    'verified_by' => $verifier->id,
                    'verified_at' => now(),
                    'rejection_reason' => trim((string) $rejectionReason),
                ]);
            }

            return $payment->refresh();
        });
    }
}
