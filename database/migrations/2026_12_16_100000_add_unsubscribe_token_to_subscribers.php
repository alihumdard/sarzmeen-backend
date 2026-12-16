<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Every newsletter has to carry a working unsubscribe link, or the mail
 * reads as spam to the receiving provider and the whole domain suffers
 * for it. The link needs a secret per subscriber, so that knowing an
 * address is not enough to remove somebody else.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscribers', function (Blueprint $table) {
            $table->string('unsubscribe_token', 64)->nullable()->unique();
        });

        DB::table('subscribers')->whereNull('unsubscribe_token')->orderBy('id')
            ->each(function ($row) {
                DB::table('subscribers')
                    ->where('id', $row->id)
                    ->update(['unsubscribe_token' => Str::random(48)]);
            });
    }

    public function down(): void
    {
        Schema::table('subscribers', function (Blueprint $table) {
            $table->dropColumn('unsubscribe_token');
        });
    }
};
