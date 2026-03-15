<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('group_student')) {
            return;
        }

        Schema::table('group_student', function (Blueprint $table) {
            if (! Schema::hasColumn('group_student', 'school_year_id')) {
                $table->foreignId('school_year_id')->nullable()->after('student_id')
                    ->constrained('school_years')->nullOnDelete();
            }

            if (! Schema::hasColumn('group_student', 'withdrawn_at')) {
                $table->timestamp('withdrawn_at')->nullable()->after('enrolled_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('group_student')) {
            return;
        }

        Schema::table('group_student', function (Blueprint $table) {
            if (Schema::hasColumn('group_student', 'school_year_id')) {
                $table->dropConstrainedForeignId('school_year_id');
            }
            if (Schema::hasColumn('group_student', 'withdrawn_at')) {
                $table->dropColumn('withdrawn_at');
            }
        });
    }
};
