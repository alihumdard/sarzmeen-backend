<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sends to one address do not change a campaign's status, since it has
 * not gone to the list and must stay sendable. That left it showing as
 * "Draft" after mail had demonstrably gone out, which reads as though
 * nothing happened. Counting them lets the screen say so.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->unsignedInteger('single_sends')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn('single_sends');
        });
    }
};
