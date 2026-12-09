<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const STATUS = ['draf', 'menunggu', 'terbit', 'ditolak'];

    public function up(): void
    {
        Schema::create('difficulty_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('question_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users');
            $table->string('title')->nullable();
            $table->longText('passage')->nullable();
            $table->string('image_path')->nullable();
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users');
            $table->foreignId('question_group_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('exam_category_id')->nullable()->constrained()->nullOnDelete();
            $table->longText('body')->nullable();
            $table->string('image_path')->nullable();
            $table->foreignId('difficulty_level_id')->constrained();
            $table->enum('scoring_mode', ['single_key', 'per_option'])->default('single_key');
            $table->longText('explanation')->nullable();
            $table->string('explanation_image')->nullable();
            $table->string('explanation_video_url')->nullable();
            $table->enum('status', self::STATUS)->default('draf');
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->index(['owner_id', 'status', 'difficulty_level_id']);
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->string('label', 5);
            $table->text('body')->nullable();
            $table->string('image_path')->nullable();
            $table->decimal('score', 6, 2)->default(0);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('test_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users');
            $table->foreignId('exam_category_id')->constrained();
            $table->enum('type', ['kuis', 'tryout', 'test']);
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('timer_mode', ['per_subtest', 'overall'])->default('overall');
            $table->unsignedInteger('total_minutes')->nullable();
            $table->enum('selection_mode', ['random', 'fixed_shuffled'])->default('fixed_shuffled');
            $table->unsignedInteger('max_attempts')->nullable();
            $table->nullableMorphs('linkable');
            $table->enum('status', self::STATUS)->default('draf')->index();
            $table->text('review_note')->nullable();
            $table->timestamps();
        });

        Schema::create('test_subtests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_set_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->integer('sort_order')->default(0);
            $table->unsignedInteger('minutes')->nullable();
            $table->unsignedInteger('question_count')->nullable();
            $table->foreignId('difficulty_level_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('test_subtest_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_subtest_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('test_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('test_set_id')->constrained()->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('deadline_at');
            $table->timestamp('submitted_at')->nullable();
            $table->enum('submit_reason', ['manual', 'timeout'])->nullable();
            $table->decimal('score', 8, 2)->nullable();
            $table->unsignedInteger('tab_switch_count')->default(0);
            $table->timestamps();
            $table->index(['user_id', 'test_set_id']);
            $table->index(['submitted_at', 'deadline_at']);
        });

        Schema::create('attempt_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('test_subtest_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->integer('sort_order');
            $table->json('option_order');
            $table->timestamps();
        });

        Schema::create('attempt_subtests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('test_subtest_id')->constrained()->cascadeOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('deadline_at')->nullable();
            $table->decimal('score', 8, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_option_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_doubtful')->default(false);
            $table->decimal('score', 6, 2)->nullable();
            $table->timestamp('answered_at');
            $table->timestamps();
            $table->unique(['test_attempt_id', 'question_id']);
        });
    }

    public function down(): void
    {
        foreach (['attempt_answers', 'attempt_subtests', 'attempt_questions', 'test_attempts', 'test_subtest_questions', 'test_subtests', 'test_sets', 'question_options', 'questions', 'question_groups', 'difficulty_levels'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
