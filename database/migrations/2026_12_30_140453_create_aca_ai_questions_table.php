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
        Schema::create('aca_ai_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_set_id')->constrained('aca_ai_exam_sets')->cascadeOnDelete();
            $table->string('topic')->default('General');
            $table->string('question_type');
            $table->string('evaluation_type')->default('automatic')->comment('Automatic, Subjective');
            $table->string('difficulty_level')->default('medium')->comment('Easy, Medium, Hard');
            $table->string('bloom_level')->default('understand')->comment('Remember, Understand, Apply, Analyze, Evaluate, Create');
            $table->unsignedDecimal('marks', 5, 2)->default(1.00);
            $table->text('question_text');
            $table->string('option_a')->nullable();
            $table->string('option_b')->nullable();
            $table->string('option_c')->nullable();
            $table->string('option_d')->nullable();
            $table->longText('correct_answer')->nullable();
            $table->string('question_figure')->nullable();
            $table->unsignedInteger('question_order')->default(0);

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
        Schema::dropIfExists('aca_ai_questions');
    }
};
