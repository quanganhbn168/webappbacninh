<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Changes an AI asked for: first waiting for the owner's yes, then the history to take them back from. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_changes', function (Blueprint $table): void {
            $table->id();
            $table->string('review_code', 20)->unique();
            $table->string('agent', 60);
            $table->json('changes');
            $table->timestamp('applied_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_changes');
    }
};
