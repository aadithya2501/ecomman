<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_user', fn (Blueprint $t) => $t->timestamp('removed_at')->nullable()->after('is_active'));
    }

    public function down(): void
    {
        Schema::table('business_user', fn (Blueprint $t) => $t->dropColumn('removed_at'));
    }
};
