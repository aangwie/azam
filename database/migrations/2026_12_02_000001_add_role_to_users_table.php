<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('user')->after('avatar')->index();
        });

        // Akun administrator bawaan tetap menjadi admin, sedangkan akun lain
        // (termasuk hasil login Google) otomatis berperan sebagai user.
        DB::table('users')->where('username', 'admin')->update(['role' => 'admin']);

        // Pastikan setiap transaksi lama memiliki pemilik agar data tetap
        // terpisah per pengguna.
        $adminId = DB::table('users')->where('role', 'admin')->value('id');

        if ($adminId !== null) {
            DB::table('transactions')->whereNull('user_id')->update(['user_id' => $adminId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });
    }
};
