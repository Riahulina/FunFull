<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Jejak aktivitas pengunjung situs publik (pengguna login maupun anonim). Tidak menyimpan IP / User-Agent mentah.
        Schema::create('visit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('visitor_id', 40)->index();           // acak, dari cookie ff_vid (anonim)
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // view | search | cart | order
            $table->string('type', 12);
            $table->string('page', 60)->nullable();              // label halaman: Beranda, Katalog Menu, Detail Menu, ...
            $table->string('path', 191)->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('keyword', 100)->nullable();
            $table->string('device', 10)->default('desktop');    // desktop | mobile | tablet
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['type', 'created_at']);
            $table->index(['product_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_logs');
    }
};
