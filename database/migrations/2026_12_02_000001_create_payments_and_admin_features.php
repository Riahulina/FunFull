<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Satu pembayaran = satu checkout (bisa berisi beberapa pesanan dari toko berbeda)
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();              // dikirim ke gateway sebagai order_id
            $table->string('checkout_group', 40)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('method', 20);                       // bca | bri | dana | shopeepay | qris | cod
            $table->unsignedInteger('amount');
            // menunggu | lunas | kedaluwarsa | gagal | dibatalkan | cod
            $table->string('status', 20)->default('menunggu')->index();
            $table->string('provider', 30)->nullable();         // contoh: midtrans, xendit, manual
            $table->string('provider_ref')->nullable()->index(); // id transaksi dari gateway
            $table->string('payment_url', 500)->nullable();     // tautan / snap redirect url
            $table->string('payment_token')->nullable();        // snap token / VA number / QR string
            $table->json('payload')->nullable();                // respons/notifikasi terakhir dari gateway
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('payment_id')->nullable()->after('checkout_group')->constrained()->nullOnDelete();
        });

        Schema::table('complaints', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable()->change();
            $table->string('reporter_type', 20)->default('pelanggan')->after('store_id'); // pelanggan | seller
            $table->text('admin_response')->nullable()->after('seller_response');
            // tidak_ada | menunggu_proses | diproses | gagal  (eksekusi dana lewat payment gateway)
            $table->string('refund_status', 20)->default('tidak_ada')->after('refund_amount');
            $table->timestamp('refund_processed_at')->nullable()->after('refund_status');
        });

        // Voucher platform (store_id null) berlaku lintas toko, disubsidi Funfull
        Schema::table('promos', function (Blueprint $table) {
            $table->foreignId('store_id')->nullable()->change();
        });

        // Master kategori katalog yang diatur Admin (dipetakan ke kategori toko lewat slug)
        Schema::create('catalog_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('name', 80);
            $table->string('tagline')->nullable();
            $table->string('icon', 20)->default('tag');  // plate | snack | drink | gift | tag
            $table->string('tone', 20)->default('orange');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('admin_role', 40)->nullable()->after('role'); // Super Admin | Admin Operasional | Moderator Konten | Admin Keuangan
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('admin_role'));
        Schema::dropIfExists('catalog_categories');
        Schema::table('complaints', function (Blueprint $t) {
            $t->dropColumn(['reporter_type', 'admin_response', 'refund_status', 'refund_processed_at']);
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('payment_id');
        });
        Schema::dropIfExists('payments');
    }
};
