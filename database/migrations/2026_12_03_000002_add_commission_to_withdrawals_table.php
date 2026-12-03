<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('withdrawals', function (Blueprint $table) {
            $table->decimal('commission_percent', 5, 2)->default(0)->after('amount');
            $table->unsignedBigInteger('commission_amount')->default(0)->after('commission_percent');
            $table->unsignedBigInteger('payout_amount')->default(0)->after('commission_amount'); // total yang ditransfer Admin
        });

        // data lama: tanpa komisi, total ditransfer = nominal diajukan
        DB::table('withdrawals')->update(['payout_amount' => DB::raw('amount')]);
    }

    public function down(): void
    {
        Schema::table('withdrawals', function (Blueprint $table) {
            $table->dropColumn(['commission_percent', 'commission_amount', 'payout_amount']);
        });
    }
};
