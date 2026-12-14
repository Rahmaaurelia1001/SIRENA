<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sumber_danas', function (Blueprint $table) {
            $table->boolean('is_default')->default(false)->after('nama');
        });
        // Data yang sudah ada: jadikan sumber dana pertama sebagai bawaan (bisa diganti admin).
        if ($id = DB::table('sumber_danas')->orderBy('id')->value('id')) {
            DB::table('sumber_danas')->where('id', $id)->update(['is_default' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('sumber_danas', fn (Blueprint $table) => $table->dropColumn('is_default'));
    }
};
