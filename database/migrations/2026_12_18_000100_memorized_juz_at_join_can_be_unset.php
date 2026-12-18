<?php

use App\Support\Juz;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * «عدد الأجزاء المحفوظة عند التسجيل» may now be left unset: the student then starts where the
 * first «حفظ جديد» record puts them (see MemorizationRecord::booted).
 *
 * Students saved with 0 were mostly left at the form's default, so the quality committee flagged
 * every juz above their first recitation as "moved on without a test". They now start from the
 * juz of their first «حفظ جديد» record; those with no record yet are left unset.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', fn (Blueprint $table) => $table->unsignedTinyInteger('memorized_juz_at_join')->nullable()->default(null)->change());

        $students = DB::table('students')->where('memorized_juz_at_join', 0)->pluck('id');
        foreach ($students->chunk(500) as $ids) {
            $first = DB::table('memorization_records')->whereIn('student_id', $ids)->where('type', 'new')
                ->orderBy('recorded_on')->orderBy('id')->get(['student_id', 'surah_id', 'from_ayah'])
                ->unique('student_id')->keyBy('student_id');
            foreach ($ids as $id) {
                $r = $first[$id] ?? null;
                DB::table('students')->where('id', $id)->update([
                    'memorized_juz_at_join' => $r ? 30 - Juz::of((int) $r->surah_id, (int) $r->from_ayah) : null,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('students')->whereNull('memorized_juz_at_join')->update(['memorized_juz_at_join' => 0]);
        Schema::table('students', fn (Blueprint $table) => $table->unsignedTinyInteger('memorized_juz_at_join')->default(0)->nullable(false)->change());
    }
};
