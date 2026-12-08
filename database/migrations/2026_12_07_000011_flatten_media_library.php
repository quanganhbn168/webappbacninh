<?php

use App\Domain\Media\Actions\FlattenMediaLibrary;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(FlattenMediaLibrary::class)->execute();
    }

    /** The folders a file came from are not kept. */
    public function down(): void {}
};
