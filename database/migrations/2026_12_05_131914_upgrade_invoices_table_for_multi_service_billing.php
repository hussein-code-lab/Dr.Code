<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('invoice_number')->nullable()->unique()->after('id');
            $table->unsignedBigInteger('appointment_id')->nullable()->change();
            $table->foreignId('cash_shift_id')->nullable()->after('appointment_id')->constrained('cash_shifts')->nullOnDelete();
            $table->decimal('amount', 10, 2)->default(0)->change();
            $table->string('payment_method')->nullable()->change();
            $table->decimal('subtotal', 10, 2)->default(0)->after('cash_shift_id');
            $table->decimal('discount_amount', 10, 2)->default(0)->after('subtotal');
            $table->string('discount_reason')->nullable()->after('discount_amount');
            $table->decimal('total_amount', 10, 2)->default(0)->after('discount_reason');
            $table->decimal('paid_amount', 10, 2)->default(0)->after('total_amount');
            $table->decimal('remaining_amount', 10, 2)->default(0)->after('paid_amount');
            $table->string('status')->default('unpaid')->index()->after('remaining_amount');
            $table->foreignId('created_by')->nullable()->after('status')->constrained('admins')->nullOnDelete();
        });

        DB::table('invoices')
            ->whereNull('invoice_number')
            ->orderBy('id')
            ->each(function (object $invoice): void {
                $amount = (float) ($invoice->amount ?? 0);
                $isPaid = ! empty($invoice->paid_at);

                DB::table('invoices')
                    ->where('id', $invoice->id)
                    ->update([
                        'invoice_number' => 'INV-'.date('Y').'-'.str_pad((string) $invoice->id, 5, '0', STR_PAD_LEFT),
                        'subtotal' => $amount,
                        'total_amount' => $amount,
                        'paid_amount' => $isPaid ? $amount : 0,
                        'remaining_amount' => $isPaid ? 0 : $amount,
                        'status' => $isPaid ? 'paid' : 'unpaid',
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cash_shift_id');
            $table->dropConstrainedForeignId('created_by');
            $table->dropUnique(['invoice_number']);
            $table->dropIndex(['status']);
            $table->dropColumn([
                'invoice_number',
                'subtotal',
                'discount_amount',
                'discount_reason',
                'total_amount',
                'paid_amount',
                'remaining_amount',
                'status',
            ]);
        });
    }
};
