<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            // rich = HTML dari editor biasa (disanitasi); latex = teks biasa + rumus LaTeX.
            // Soal lama berisi teks biasa, jadi default latex.
            $table->enum('text_format', ['rich', 'latex'])->default('latex')->after('scoring_mode');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn('text_format');
        });
    }
};
