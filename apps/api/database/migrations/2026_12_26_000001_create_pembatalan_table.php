<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Requests to void a transaction: the kasir asks with a reason, the MO
 * decides (FR-DEP-04, FR-DEP-05).
 *
 * Only adds a table and nullable columns; no data changes. A voided
 * transaction keeps its row and gets dibatalkan_pada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembatalan', function (Blueprint $table) {
            $table->id('id_pembatalan');
            // aktivasi, depositReguler or depositKelas, and the id in that table
            $table->string('jenis', 20);
            $table->unsignedBigInteger('id_transaksi');
            $table->string('alasan', 500);
            // 0 pending, 1 approved, 2 rejected
            $table->unsignedTinyInteger('status')->default(0);
            $table->foreignId('requested_by')->constrained('pegawai', 'id_pegawai')->restrictOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('pegawai', 'id_pegawai')->restrictOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['jenis', 'id_transaksi']);
            $table->index('status');
            $table->index('requested_by');
            $table->index('decided_by');
        });

        // One request at a time; a rejected one can be asked again
        DB::statement('CREATE UNIQUE INDEX pembatalan_transaksi_open
            ON pembatalan (jenis, id_transaksi) WHERE status IN (0, 1)');

        Schema::table('aktivasi', fn (Blueprint $table) => $table->timestamp('dibatalkan_pada')->nullable());
        Schema::table('deposit_reguler', fn (Blueprint $table) => $table->timestamp('dibatalkan_pada')->nullable());
        Schema::table('deposit_paket', fn (Blueprint $table) => $table->timestamp('dibatalkan_pada')->nullable());
    }

    public function down(): void
    {
        Schema::table('aktivasi', fn (Blueprint $table) => $table->dropColumn('dibatalkan_pada'));
        Schema::table('deposit_reguler', fn (Blueprint $table) => $table->dropColumn('dibatalkan_pada'));
        Schema::table('deposit_paket', fn (Blueprint $table) => $table->dropColumn('dibatalkan_pada'));

        Schema::dropIfExists('pembatalan');
    }
};
