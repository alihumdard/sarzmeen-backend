<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * People who asked to hear from us.
 *
 * The newsletter box on the site thanked the visitor and then threw the
 * address away; every address typed into it since launch is lost. This
 * is where they go now.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();

            /* Which strip they used, so we can tell the homepage band
               from the one at the foot of the blog. */
            $table->string('source', 40)->default('website');

            /* Unsubscribing keeps the row: re-adding a removed address
               would otherwise look like a fresh sign-up, and the law in
               most places expects us to remember the opt-out. */
            $table->timestamp('unsubscribed_at')->nullable();

            $table->timestamps();

            $table->index('unsubscribed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscribers');
    }
};
