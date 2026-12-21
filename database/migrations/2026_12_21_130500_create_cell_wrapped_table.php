<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cell_wrapped', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('cell_id')->unique()->constrained('cells')->cascadeOnDelete();
            $table->text('upload_key');
            $table->text('claim_url')->nullable();
            $table->string('url');
            $table->boolean('enabled')->default(true);
            $table->string('frequency')->default('monthly');
            $table->timestamp('next_upload_at')->nullable()->index();
            $table->timestamp('last_upload_at')->nullable();
            $table->string('snapshot_id')->nullable();
            $table->string('error')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('cell_wrapped'); }
};
