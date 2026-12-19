<?php

namespace Tests\Feature;

use App\Models\Exam;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_large_quiz_submission(): void
    {
        $questions = array_fill(0, 1200, ['q', 'صح', 'خطأ', null, null, 1]);
        $exam = Exam::create(['subject' => 'test', 'title' => 'test', 'questions' => $questions]);
        foreach ([0, 1, 4, 6, 49, 51, 55, 1200] as $n) {
            $this->post('/exam/1/start', ['binary' => $n, 'choice' => 0, 'total' => $n, 'hours' => 1, 'minutes' => 0])->assertSessionHasErrors('total');
        }
        $this->get('/exam/1')->assertViewHas('totals', range(5, 50, 5));
        $this->post('/exam/1/start', ['binary' => 50, 'choice' => 0, 'total' => 50, 'hours' => 1, 'minutes' => 0]);
        $this->post('/exam/'.$exam->id, ['run' => session('quiz.1.token'), 'packed' => json_encode(array_fill(0, 50, 1))])->assertOk()->assertViewHas('score', 50);
        $this->get('/exams')->assertSee('1200');
    }

    public function test_mixed_file(): void
    {
        $path = getenv('QUIZ_SAMPLE');
        if (! $path) {
            $path = tempnam(sys_get_temp_dir(), 'quiz');
            $w = new Writer;
            $w->openToFile($path);
            $w->getCurrentSheet()->setName('صح و خطأ');
            $w->addRow(Row::fromValues(['الفصل الدراسي ', 'السوال ', 'الإجابة ', 'رقم صفحة المرجع']));
            for ($i = 0; $i < 161; $i++) {
                $w->addRow(Row::fromValues([1191, "سؤال $i", 'صح', 105]));
            }
            $w->addNewSheetAndMakeItCurrent()->setName('ضع دائرة');
            for ($i = 1; $i <= 568; $i += 2) {
                $w->addRow(Row::fromValues(["سؤال $i", '', '', '', in_array($i, [355, 377, 567]) ? '' : 'ج']));
                $w->addRow(Row::fromValues(['a', 'b', 'c', 'd', 110]));
            }
            $w->close();
        }
        try {
            DB::table('subjects')->insert(['code' => '5301', 'name' => 'test']);
            $data = ['subject_id' => 1, 'exam_name_id' => 1, 'mode' => 'file', 'sheet' => new UploadedFile($path, '5301.xlsx', null, null, true)];
            $this->post('/admin/preview', $data)->assertForbidden();
            $this->withSession(['admin' => true]);
            $this->post('/admin/preview', $data)->assertOk()->assertJsonPath('counts.binary', 161)->assertJsonPath('counts.choice', 284)->assertJsonCount(3, 'missing')->assertJsonPath('missing.0.index', 338);
            $this->post('/admin/preview', $data)->assertJsonPath('issues', [])->assertJsonPath('missing.0.cell', 'E355')->assertJsonPath('missing.1.cell', 'E377')->assertJsonPath('missing.2.cell', 'E567');
            $this->post('/admin', $data)->assertSessionHasErrors('sheet');
            $this->post('/admin', $data + ['fixes' => '{"338":"skip","349":2,"444":3}'])->assertSessionHasErrors('sheet');
            $this->assertDatabaseCount('exams', 0);
            $this->post('/admin', $data + ['fixes' => '{"338":1,"349":2,"444":3}'])->assertRedirect('/admin')->assertSessionHas('notice');
            $questions = Exam::first()->questions;
            $this->assertCount(445, $questions);
            $this->assertNull($questions[0][3]);
            $real = (bool) getenv('QUIZ_SAMPLE');
            $this->assertSame($real ? '160' : '105', $questions[0][6]);
            $this->assertSame($real ? '178' : '110', $questions[161][6]);
            $this->assertSame($real ? 1 : 3, $questions[161][5]);
            $this->assertCount($real ? 444 : 445, array_filter(array_column($questions, 6)));
            $this->post('/exam/1/start', ['binary' => 20, 'choice' => 30, 'total' => 50, 'hours' => 1, 'minutes' => 0]);
            $this->get('/exam/1/take')->assertOk()->assertDontSee('صفحة المرجع')->assertDontSee('name="answers[0]" value="3"', false);
            $this->post('/exam/1', ['run' => session('quiz.1.token'), 'packed' => json_encode(array_map(fn ($i) => $questions[$i][5], session('quiz.1.indices')))])->assertViewHas('score', 50)->assertSee('صفحة المرجع');
            $all = $questions;
            $this->assertCount(445, $all);
            if ($real) {
                $this->assertSame('310', $all[338][6]);
                $this->assertSame('316', $all[349][6]);
                $this->assertNull($all[444][6]);
            }
        } finally {
            if (! getenv('QUIZ_SAMPLE')) {
                unlink($path);
            }
        }
    }

    public function test_structural_warnings_block_publication(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'quiz');
        try {
            $writer = new Writer;
            $writer->openToFile($path);
            $writer->getCurrentSheet()->setName('ضع دائرة');
            foreach ([['Question', '', '', '', 'أ'], ['a', '', 'c', 'd', 23], ['a', 'b', 'c', 'd', 24], ['missing options', '', '', '', 'ب'], ['Last', '', '', '', 'د'], ['a', 'b', 'c', 'd', 26]] as $row) {
                $writer->addRow(Row::fromValues($row));
            }
            $writer->close();
            DB::table('subjects')->insert(['code' => '5301', 'name' => 'test']);
            $data = ['subject_id' => 1, 'exam_name_id' => 1, 'mode' => 'file', 'sheet' => new UploadedFile($path, 'test.xlsx', null, null, true)];
            $this->withSession(['admin' => true]);
            $result = $this->post('/admin/preview', $data)->assertOk()->assertJsonCount(3, 'issues')->assertJsonPath('questions.1.0', 'Last');
            $issues = $result->json('issues');
            $this->assertStringContainsString('B2', $issues[0]);
            $this->assertStringContainsString('A3:D3', $issues[1]);
            $this->assertStringContainsString('A4', $issues[2]);
            $this->post('/admin', $data)->assertSessionHasErrors('sheet');
            $this->assertDatabaseCount('exams', 0);
        } finally {
            unlink($path);
        }
    }
}

