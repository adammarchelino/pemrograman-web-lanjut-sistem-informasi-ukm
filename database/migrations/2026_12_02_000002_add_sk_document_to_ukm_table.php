<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ukm', function (Blueprint $table) {
            $table->string('sk_path')->nullable()->after('logo');
            $table->string('sk_nomor', 100)->nullable()->after('sk_path');
            $table->date('sk_tanggal')->nullable()->after('sk_nomor');
        });
    }

    public function down(): void
    {
        Schema::table('ukm', function (Blueprint $table) {
            $table->dropColumn(['sk_path', 'sk_nomor', 'sk_tanggal']);
        });
    }
};
