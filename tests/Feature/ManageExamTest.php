<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ManageExamTest extends TestCase
{
    use RefreshDatabase;

    public function test_excel_round_trip_and_confirmed_clear_are_scoped_to_one_exam(): void
    {
        $bank = [['=2+3', '01', '2', '3', '5', '4', '007'], ['سؤال', 'صح', 'خطأ', null, null, '2', null]];
        $exam = Exam::create(['subject' => 'Math', 'title' => 'Final', 'questions' => $bank]);
        $other = $exam->replicate();
        $other->save();
        $url = "/admin/exams/$exam->id";
        $this->get("$url/export")->assertForbidden();
        $this->withSession(['admin' => true]);
        $version = fn () => $this->get($url)->assertOk()->assertSee('تنزيل قالب Excel')->viewData('version');
        $path = $this->get("$url/export")->assertDownload("exam-$exam->id.xlsx")->baseResponse->getFile()->getPathname();
        $clear = ['action' => 'clear', 'version' => $version()];
        $this->post($url, $clear)->assertSessionHasErrors('confirm');
        $this->assertSame($bank, $exam->fresh()->questions);
        $this->post($url, $clear + ['confirm' => 'yes'])->assertRedirect($url);
        $this->assertSame([], $exam->fresh()->questions);
        $this->assertSame($bank, $other->fresh()->questions);
        $import = ['action' => 'import', 'version' => $version(), 'sheet' => new \Illuminate\Http\UploadedFile($path, 'bank.xlsx', null, null, true)];
        $this->post($url, $import)->assertSessionHasNoErrors();
        $this->assertSame($bank, $exam->fresh()->questions);
        $this->post($url, ['version' => $version()] + $import)->assertSessionHasNoErrors();
        $this->assertSame([...$bank, ...$bank], $exam->fresh()->questions);
        $bad = \Illuminate\Http\UploadedFile::fake()->createWithContent('bad.xlsx', 'invalid');
        $this->post($url, ['version' => $version(), 'sheet' => $bad] + $import)->assertSessionHasErrors('sheet');
        $this->assertCount(4, $exam->fresh()->questions);
    }

    public function test_exam_catalog_filters_by_code_name_and_type(): void
    {
        $id = DB::table('subjects')->insertGetId(['name' => 'التربية', 'code' => '5301']);
        foreach (['نهائي', 'نصفي'] as $title) {
            Exam::create(['subject_id' => $id, 'subject' => 'التربية', 'title' => $title, 'questions' => []]);
        }
        Exam::create(['subject' => 'رياضيات', 'title' => 'نهائي', 'questions' => []]);
        $this->withSession(['admin' => true]);
        foreach (['5301', 'ترب'] as $search) {
            $this->get('/admin/exams?'.http_build_query(['search' => $search, 'type' => 'نهائي']))
                ->assertOk()->assertSee('التربية · نهائي')->assertDontSee('التربية · نصفي')->assertDontSee('رياضيات · نهائي');
        }
        $this->get('/admin/exams?search=5301')->assertSee('التربية · نصفي')->assertSee('التربية · نهائي');
        $this->get('/admin/exams?type='.urlencode('نهائي'))->assertSee('رياضيات · نهائي')->assertDontSee('التربية · نصفي');
    }

    public function test_filter_preserves_question_numbers_and_search_across_pages(): void
    {
        $bank = array_fill(0, 16, ['Match binary', 'صح', 'خطأ', null, null, 1]);
        array_splice($bank, 1, 0, [['Match choice', 'a', 'b', 'c', 'd', 1]]);
        $bank[] = ['Other', 'صح', 'خطأ', null, null, 2];
        $exam = Exam::create(['subject' => 'Math', 'title' => 'Final', 'questions' => $bank]);
        $url = "/admin/exams/$exam->id";
        $this->withSession(['admin' => true])->get("$url?filter=binary&search=Match&page=2")
            ->assertOk()->assertSee('سؤال 17')->assertDontSee('Match choice')->assertDontSee('Other')
            ->assertViewHas('counts', ['all' => 17, 'choice' => 1, 'binary' => 16])
            ->assertViewHas('rows', fn ($rows) => str_contains($rows->previousPageUrl(), 'filter=binary'));
        $this->get("$url?filter=choice")->assertSee('سؤال 2')->assertSee('Match choice')->assertDontSee('Match binary');
    }

    public function test_active_attempt_keeps_original_answers_after_edit(): void
    {
        $exam = Exam::create(['subject' => 'Math', 'title' => 'Final', 'questions' => array_fill(0, 5, ['Original', 'صح', 'خطأ', null, null, 1])]);
        $url = "/exam/$exam->id";
        $this->post("$url/start", ['total' => 5, 'binary' => 5, 'choice' => 0, 'hours' => 0, 'minutes' => 10])->assertRedirect("$url/take");
        $exam->update(['questions' => array_fill(0, 5, ['Changed', 'صح', 'خطأ', null, null, 2])]);
        $this->get("$url/take")->assertSee('Original')->assertDontSee('Changed');
        $this->post($url, ['run' => session("quiz.$exam->id.token"), 'answers' => [1, 1, 1, 1, 1]])->assertViewHas('score', 5);
    }

    public function test_manage_questions_and_protect_attempts(): void
    {
        $exam = Exam::create(['subject' => 'Math', 'title' => 'Final', 'questions' => array_fill(0, 5, ['Original', 'صح', 'خطأ', null, null, 1])]);
        $url = "/admin/exams/$exam->id";
        $this->get('/admin/exams')->assertForbidden();
        $this->get($url)->assertForbidden();
        $this->post($url)->assertForbidden();
        $this->withSession(['admin' => true])->get('/admin')->assertSee('إدارة الامتحانات');
        $this->get('/admin/exams')->assertOk()->assertSee($url);
        $version = fn () => $this->get($url)->assertOk()->viewData('version');
        $v = $version();
        $this->post($url, ['version' => $v, 'action' => 'remove', 'number' => 1])->assertSessionHasErrors('number');
        $add = ['version' => $v, 'action' => 'add', 'type' => 'choice', 'text' => 'Added', 'options' => ['a','b','c','d'], 'answer' => 3];
        $this->post($url, $add)->assertSessionHasNoErrors();
        $this->get($url.'?edit=6')->assertOk()->assertSee('Added');
        $this->post($url, $add)->assertSessionHasErrors('version');
        $this->post($url, ['version' => $version(), 'action' => 'edit', 'number' => 6, 'type' => 'binary', 'text' => 'Edited', 'answer' => 2])->assertSessionHasNoErrors();
        $this->assertSame(['Edited', 'صح', 'خطأ', null, null, 2, null], $exam->fresh()->questions[5]);
        $this->post($url, ['version' => $version(), 'action' => 'remove', 'number' => 6]);
        $this->assertCount(5, $exam->fresh()->questions);
        $this->post($url, ['version' => $version(), 'action' => 'title', 'title' => 'Renamed']);
        $this->assertSame('Renamed', $exam->fresh()->title);
        DB::table('attempts')->insert(['user_id' => User::factory()->create()->id, 'exam_id' => $exam->id, 'score' => 3, 'total' => 5]);
        $this->post($url, ['version' => $version(), 'action' => 'delete'])->assertSessionHasErrors('exam');
        $this->assertDatabaseCount('attempts', 1);
        $other = $exam->replicate();
        $other->save();
        $url2 = "/admin/exams/$other->id";
        $this->post($url2, ['version' => $this->get($url2)->viewData('version'), 'action' => 'delete'])->assertRedirect('/admin/exams');
        $this->assertModelMissing($other);
    }
}
