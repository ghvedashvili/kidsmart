<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * თემები ყველა კლასისთვის საერთოა: კლასი და დონე კითხვას აქვს (question_templates.grade_id + difficulty).
 *
 *  1. question_templates.grade_id — ივსება თემის ახლანდელი კლასით (ყველა კითხვა თავის კლასში რჩება).
 *  2. ერთნაირი სახელის თემები სხვადასხვა კლასიდან ერთ თემად ერთიანდება (რჩება ყველაზე პატარა id);
 *     მასზე გადადის კითხვები, ვიდეოები, მშობლის არჩეული თემები (child_topic), ვარჯიშის ისტორია.
 *  3. topics.grade_id აღარ გამოიყენება — ხდება ცარიელი (NULL).
 *  ვარჯიშის ისტორიას (practice_answer_logs) ემატება grade_id — რომ თემის გაერთიანების შემდეგაც ჩანდეს, რომელ კლასში ივარჯიშა.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('question_templates', 'grade_id')) {
            Schema::table('question_templates', function (Blueprint $table) {
                $table->foreignId('grade_id')->nullable()->after('topic_id')->constrained()->nullOnDelete();
            });
        }

        if (Schema::hasTable('practice_answer_logs') && ! Schema::hasColumn('practice_answer_logs', 'grade_id')) {
            Schema::table('practice_answer_logs', function (Blueprint $table) {
                $table->foreignId('grade_id')->nullable()->after('topic_id')->constrained()->nullOnDelete();
            });
        }

        // 1. კითხვის (და ვარჯიშის ჩანაწერის) კლასი = მისი თემის კლასი — თემების გაერთიანებამდე
        DB::statement('UPDATE question_templates qt JOIN topics t ON t.id = qt.topic_id SET qt.grade_id = t.grade_id WHERE qt.grade_id IS NULL AND t.grade_id IS NOT NULL');
        if (Schema::hasColumn('practice_answer_logs', 'grade_id')) {
            DB::statement('UPDATE practice_answer_logs l JOIN topics t ON t.id = l.topic_id SET l.grade_id = t.grade_id WHERE l.grade_id IS NULL AND t.grade_id IS NOT NULL');
        }

        // 2. ერთნაირი სახელის თემების გაერთიანება
        $groups = DB::table('topics')->orderBy('id')->get()
            ->groupBy(fn ($t) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $t->name))));

        foreach ($groups as $topics) {
            if ($topics->count() < 2) continue;
            $keep = $topics->first();
            $dupIds = $topics->slice(1)->pluck('id')->all();

            DB::table('question_templates')->whereIn('topic_id', $dupIds)->update(['topic_id' => $keep->id]);
            if (Schema::hasTable('topic_videos')) {
                DB::table('topic_videos')->whereIn('topic_id', $dupIds)->update(['topic_id' => $keep->id]);
            }
            if (Schema::hasTable('practice_answer_logs')) {
                DB::table('practice_answer_logs')->whereIn('topic_id', $dupIds)->update(['topic_id' => $keep->id]);
            }
            // child_topic: (user_id, topic_id) — გასაღები; ჯერ ჩავამატოთ დამტოვებელი, მერე წავშალოთ ძველები
            $users = DB::table('child_topic')->whereIn('topic_id', $dupIds)->pluck('user_id')->unique();
            foreach ($users as $uid) {
                DB::table('child_topic')->insertOrIgnore(['user_id' => $uid, 'topic_id' => $keep->id]);
            }
            DB::table('child_topic')->whereIn('topic_id', $dupIds)->delete();

            // აქტიურია, თუ ერთი მაინც იყო აქტიური; რიგი — ყველაზე პატარა
            $update = [];
            if (Schema::hasColumn('topics', 'is_active')) $update['is_active'] = $topics->contains(fn ($t) => (bool) $t->is_active);
            if (Schema::hasColumn('topics', 'sequence')) {
                $seq = $topics->pluck('sequence')->filter(fn ($v) => $v !== null)->min();
                $update['sequence'] = $seq;
            }
            if ($update) DB::table('topics')->where('id', $keep->id)->update($update);

            DB::table('topics')->whereIn('id', $dupIds)->delete();
        }

        // 3. თემას კლასი აღარ აქვს
        $fk = DB::selectOne("SELECT CONSTRAINT_NAME AS n FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'topics' AND COLUMN_NAME = 'grade_id' AND REFERENCED_TABLE_NAME IS NOT NULL LIMIT 1");
        if ($fk) DB::statement("ALTER TABLE topics DROP FOREIGN KEY `{$fk->n}`");
        DB::statement('ALTER TABLE topics MODIFY grade_id BIGINT UNSIGNED NULL');
        DB::table('topics')->update(['grade_id' => null]);

        // თემების რიგი შეიცვალა — ბავშვების თემების ციკლი თავიდან იწყება (ისევ ყველა თემა, გამეორების გარეშე)
        foreach (['topic_rotation', 'practice_topic_rotation'] as $col) {
            if (Schema::hasColumn('child_settings', $col)) DB::table('child_settings')->update([$col => null]);
        }
    }

    public function down(): void
    {
        // თემების გაერთიანება უკან ვერ დაბრუნდება; კითხვის კლასი თემას უბრუნდება მხოლოდ ერთნაირ შემთხვევაში
        DB::statement('UPDATE topics t JOIN (SELECT topic_id, MIN(grade_id) g FROM question_templates WHERE grade_id IS NOT NULL GROUP BY topic_id) x ON x.topic_id = t.id SET t.grade_id = x.g');
        Schema::table('question_templates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('grade_id');
        });
        if (Schema::hasColumn('practice_answer_logs', 'grade_id')) {
            Schema::table('practice_answer_logs', function (Blueprint $table) {
                $table->dropConstrainedForeignId('grade_id');
            });
        }
    }
};
