<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('aca_structured_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->nullable()->constrained('aca_questions')->cascadeOnDelete();
            $table->foreignId('question_library_id')->nullable()->constrained('aca_question_libraries')->cascadeOnDelete();
            $table->foreignId('ai_question_id')->nullable()->constrained('aca_ai_questions')->cascadeOnDelete();
            $table->string('difficulty_level')->default('medium')->comment('Easy, Medium, Hard');
            $table->string('bloom_level')->default('understand')->comment('Remember, Understand, Apply, Analyze, Evaluate, Create');
            $table->unsignedDecimal('marks', 5, 2)->default(1.00);
            $table->text('question_text');
            $table->longText('correct_answer')->nullable();
            $table->string('question_figure')->nullable();
            $table->unsignedInteger('part_order')->default(0);

            $table->boolean('is_active')->default(true)->comment('0=Deactive, 1=Active');

            $table->string('aca_created_by')->nullable();
            $table->string('aca_updated_by')->nullable();
            $table->string('created_by')->nullable();
            $table->string('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('aca_structured_questions');
    }
};
