<?php

use App\Enums\ConsentFormStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the private consent form registry.
     *
     * Each row is one uploaded document for one girl. A girl may have several
     * forms (for example, signed and unsigned copies), while each file belongs
     * to exactly one girl. uploaded_by records the Admin who uploaded the file.
     */
    public function up(): void
    {
        Schema::create('consent_forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('girl_id')
                ->constrained('girls')
                ->cascadeOnDelete();
            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('original_name');
            $table->string('storage_path');
            $table->string('mime_type');
            $table->unsignedInteger('size');
            $table->string('status', 20)
                ->default(ConsentFormStatus::Unsigned->value);
            $table->timestamps();

            $table->index(['girl_id', 'status']);
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('consent_forms');
    }
};
