<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('admin_accesses', function (Blueprint $table) {
            $table->string('role')->default('full-access');
        });
    }
};
