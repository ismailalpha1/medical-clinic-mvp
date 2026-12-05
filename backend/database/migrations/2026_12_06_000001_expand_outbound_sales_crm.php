<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('commission_rate_basis_points')->nullable();
        });

        Schema::table('outbound_leads', function (Blueprint $table) {
            $table->string('source', 80)->nullable();
            $table->foreignId('duplicate_of_id')->nullable()->constrained('outbound_leads')->nullOnDelete();
            $table->timestamp('follow_up_at')->nullable()->index();
            $table->timestamp('qualified_at')->nullable();
            $table->timestamp('last_activity_at')->nullable()->index();
        });
        DB::table('outbound_leads')
            ->where('status', 'qualified')
            ->whereNull('qualified_at')
            ->update(['qualified_at' => DB::raw('updated_at')]);

        Schema::create('outbound_lead_identifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('outbound_leads')->cascadeOnDelete();
            $table->string('type', 10);
            $table->char('value_hash', 64)->unique();
            $table->timestamps();
            $table->index(['lead_id', 'type']);
        });

        Schema::create('outbound_lead_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('outbound_leads')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('follow_up_owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('completed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20);
            $table->string('outcome', 30)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamp('follow_up_due_at')->nullable()->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['lead_id', 'occurred_at']);
            $table->index(['user_id', 'type', 'occurred_at']);
        });

        Schema::create('outbound_lead_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('outbound_leads')->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('from_owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_owner_id')->constrained('users')->restrictOnDelete();
            $table->string('reason', 255)->nullable();
            $table->timestamps();
            $table->index(['to_owner_id', 'created_at']);
        });

        Schema::create('outbound_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('outbound_leads')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 180);
            $table->unsignedBigInteger('contract_value_cents');
            $table->unsignedBigInteger('direct_cost_cents')->default(0);
            $table->string('currency', 3)->default('EUR');
            $table->string('status', 20)->default('open');
            $table->unsignedSmallInteger('commission_rate_basis_points')->default(0);
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['seller_id', 'status', 'closed_at']);
            $table->index(['lead_id', 'status']);
        });

        Schema::create('outbound_sale_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('outbound_sales')->cascadeOnDelete();
            $table->foreignId('entered_by')->constrained('users')->restrictOnDelete();
            $table->string('type', 10);
            $table->unsignedBigInteger('amount_cents');
            $table->date('transaction_date');
            $table->string('reference', 120)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['sale_id', 'transaction_date']);
        });

        Schema::create('seller_monthly_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->date('month');
            $table->unsignedInteger('calls_target')->default(0);
            $table->unsignedInteger('connections_target')->default(0);
            $table->unsignedInteger('qualified_target')->default(0);
            $table->unsignedInteger('sales_target')->default(0);
            $table->unsignedBigInteger('net_revenue_target_cents')->default(0);
            $table->unsignedTinyInteger('follow_up_target_percent')->default(0);
            $table->unsignedTinyInteger('weight_sales')->default(40);
            $table->unsignedTinyInteger('weight_revenue')->default(40);
            $table->unsignedTinyInteger('weight_qualified')->default(15);
            $table->unsignedTinyInteger('weight_follow_up')->default(5);
            $table->timestamps();
            $table->unique(['seller_id', 'month']);
        });

        $leads = DB::table('outbound_leads')->select('id', 'phone', 'email')->orderBy('id')->get();
        foreach ($leads as $lead) {
            $identifiers = [];
            $phone = preg_replace('/\D+/', '', (string) $lead->phone);
            $email = mb_strtolower(trim((string) $lead->email));
            if ($phone !== '') {
                $identifiers[] = ['type' => 'phone', 'value' => $phone];
            }
            if ($email !== '') {
                $identifiers[] = ['type' => 'email', 'value' => $email];
            }
            foreach ($identifiers as $identifier) {
                $hash = hash('sha256', $identifier['type'].':'.$identifier['value']);
                $existing = DB::table('outbound_lead_identifiers')->where('value_hash', $hash)->value('lead_id');
                if ($existing) {
                    DB::table('outbound_leads')->where('id', $lead->id)
                        ->whereNull('duplicate_of_id')->update(['duplicate_of_id' => $existing]);

                    continue;
                }
                DB::table('outbound_lead_identifiers')->insert([
                    'lead_id' => $lead->id,
                    'type' => $identifier['type'],
                    'value_hash' => $hash,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_monthly_targets');
        Schema::dropIfExists('outbound_sale_transactions');
        Schema::dropIfExists('outbound_sales');
        Schema::dropIfExists('outbound_lead_assignments');
        Schema::dropIfExists('outbound_lead_activities');
        Schema::dropIfExists('outbound_lead_identifiers');
        Schema::table('outbound_leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('duplicate_of_id');
            $table->dropColumn(['source', 'follow_up_at', 'qualified_at', 'last_activity_at']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('commission_rate_basis_points');
        });
    }
};
