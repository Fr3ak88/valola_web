<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('plan')->default('basic')->after('tenant_id');
            $table->string('payment_status')->default('pending')->after('plan');
            $table->string('mollie_payment_id')->nullable()->after('payment_status');
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->foreignId('billing_user_id')->nullable()->after('mollie_payment_id')->constrained('users')->nullOnDelete();
        });

        DB::table('tenants')->orderBy('id')->each(function (object $tenant): void {
            $billingUser = DB::table('users')
                ->where('tenant_id', $tenant->id)
                ->orderByRaw('case when role = ? then 0 else 1 end', [User::ROLE_FIRMENADMIN])
                ->orderBy('id')
                ->first();

            if (! $billingUser) {
                return;
            }

            DB::table('users')->where('id', $billingUser->id)->update([
                'plan' => $tenant->plan ?? 'basic',
                'payment_status' => $tenant->payment_status ?? 'pending',
                'mollie_payment_id' => $tenant->mollie_payment_id,
            ]);

            DB::table('tenants')->where('id', $tenant->id)->update([
                'billing_user_id' => $billingUser->id,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('billing_user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['plan', 'payment_status', 'mollie_payment_id']);
        });
    }
};
