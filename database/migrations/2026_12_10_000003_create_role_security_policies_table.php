<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_security_policies', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id')->primary();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_security_policies');
    }
};
