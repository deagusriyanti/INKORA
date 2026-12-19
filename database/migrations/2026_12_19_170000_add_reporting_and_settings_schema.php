<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'order_status')) {
                $table->string('order_status')->default('received');
            }

            if (! Schema::hasColumn('orders', 'created_by')) {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        if (Schema::hasColumn('orders', 'status')) {
            foreach ([
                'pending' => 'received',
                'ready_to_ship' => 'ready',
            ] as $legacyStatus => $currentStatus) {
                DB::table('orders')
                    ->where('status', $legacyStatus)
                    ->update(['order_status' => $currentStatus]);
            }

            DB::table('orders')
                ->whereIn('status', ['in_production', 'completed', 'cancelled'])
                ->update(['order_status' => DB::raw('status')]);
        }

        Schema::table('invoices', function (Blueprint $table) {
            if (! Schema::hasColumn('invoices', 'order_id')) {
                $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            }

            if (! Schema::hasColumn('invoices', 'invoice_number')) {
                $table->string('invoice_number')->nullable()->unique();
            }

            if (! Schema::hasColumn('invoices', 'invoice_date')) {
                $table->date('invoice_date')->nullable();
            }

            if (! Schema::hasColumn('invoices', 'due_date')) {
                $table->date('due_date')->nullable();
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'invoice_id')) {
                $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            }

            if (! Schema::hasColumn('payments', 'payment_date')) {
                $table->date('payment_date')->nullable();
            }

            if (! Schema::hasColumn('payments', 'payment_method')) {
                $table->string('payment_method')->nullable();
            }

            if (! Schema::hasColumn('payments', 'payment_type')) {
                $table->string('payment_type')->nullable();
            }

            if (! Schema::hasColumn('payments', 'notes')) {
                $table->text('notes')->nullable();
            }

            if (! Schema::hasColumn('payments', 'created_by')) {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name');
            $table->text('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('logo')->nullable();
            $table->text('invoice_footer_note')->nullable();
            $table->timestamps();
        });

        Schema::create('reminder_settings', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 20);
            $table->smallInteger('reminder_days');
            $table->string('subject')->nullable();
            $table->text('message_template');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['channel', 'reminder_days']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_settings');
        Schema::dropIfExists('company_settings');

        Schema::table('payments', function (Blueprint $table) {
            foreach (['created_by', 'invoice_id', 'payment_date', 'payment_method', 'payment_type', 'notes'] as $column) {
                if (Schema::hasColumn('payments', $column)) {
                    if (in_array($column, ['created_by', 'invoice_id'], true)) {
                        $table->dropConstrainedForeignId($column);
                    } else {
                        $table->dropColumn($column);
                    }
                }
            }
        });

        Schema::table('invoices', function (Blueprint $table) {
            foreach (['order_id', 'invoice_number', 'invoice_date', 'due_date'] as $column) {
                if (Schema::hasColumn('invoices', $column)) {
                    if ($column === 'order_id') {
                        $table->dropConstrainedForeignId($column);
                    } else {
                        $table->dropColumn($column);
                    }
                }
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            foreach (['created_by', 'order_status'] as $column) {
                if (Schema::hasColumn('orders', $column)) {
                    if ($column === 'created_by') {
                        $table->dropConstrainedForeignId($column);
                    } else {
                        $table->dropColumn($column);
                    }
                }
            }
        });
    }
};
