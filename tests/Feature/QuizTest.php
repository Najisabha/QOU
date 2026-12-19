<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class QuizTest extends TestCase
{
    use RefreshDatabase;

    public function test_workflow(): void
    {
        $this->withoutExceptionHandling();
        config(['quiz.email' => 'admin@example.com', 'quiz.password' => 'testpassword']);
        $this->get('/login')->assertOk();
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'testpassword'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        $this->get('/admin/subjects')->assertOk();
        $this->post('/admin/subjects', ['name' => 'math', 'code' => '001'])->assertRedirect('/admin/create?subject=1');
        $base = ['subject_id' => 1, 'exam_name_id' => 1];
        $this->post('/admin', $base + ['mode' => 'manual', 'q' => array_fill(0, 5, ['1+2', '1', '2', '3', '4', '3'])])->assertRedirect('/admin')->assertSessionHas('notice');
        $file = $this->get('/template')->baseResponse->getFile()->getPathname();
        $this->post('/admin', $base + ['mode' => 'file', 'sheet' => new UploadedFile($file, 'test.xlsx', null, null, true)])->assertRedirect('/admin')->assertSessionHas('notice');
        $this->post('/logout');
        $this->get('/exams')->assertOk()->assertSee('math');
        $this->get('/exam/2')->assertSee('5 أسئلة على الأقل');
        $this->get('/exam/1')->assertOk()->assertSee('<select name="total"', false)->assertSee('id="distribution" class="stack" hidden', false)->assertDontSee('<option value="10"', false);
        $this->post('/exam/1/start', ['choice' => 5, 'binary' => 0, 'total' => 5, 'hours' => 1, 'minutes' => 0])->assertRedirect('/exam/1/take');
        $this->post('/exam/1', ['run' => session('quiz.1.token'), 'answers' => [3]])->assertOk()->assertViewHas('score', 1);
        $this->assertDatabaseCount('attempts', 0);
        $this->get('/register')->assertOk();
        $this->post('/register', ['name' => 'Student', 'email' => 'a@example.com', 'password' => 'password', 'password_confirmation' => 'password'])->assertRedirect('/');
        $this->post('/exam/1/start', ['choice' => 5, 'binary' => 0, 'total' => 5, 'hours' => 1, 'minutes' => 0])->assertRedirect('/exam/1/take');
        $this->post('/exam/1', ['run' => session('quiz.1.token'), 'answers' => [2]])->assertViewHas('score', 0);
        $this->get('/history')->assertSee('math');
        $this->post('/logout');
        $this->post('/login', ['email' => 'a@example.com', 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->withExceptionHandling();
        $this->get('/admin')->assertForbidden();
        $this->post('/admin')->assertForbidden();
    }

    public function test_invalid_questions(): void
    {
        $this->withSession(['admin' => true])->post('/admin/subjects', ['name' => 'A', 'code' => '1']);
        $this->post('/admin', ['subject_id' => 1, 'exam_name_id' => 1, 'mode' => 'manual', 'q' => [['q', '1', '1', '2', '3', '1']]])->assertSessionHasErrors();
        $this->assertDatabaseCount('exams', 0);
    }

    public function test_clock_and_selection(): void
    {
        $this->withSession(['admin' => true])->post('/admin/subjects', ['name' => 'A', 'code' => '5301']);
        $this->post('/admin', ['subject_id' => 1, 'mode' => 'manual', 'exam_name_id' => 1, 'q' => [['a', '1'], ['b', '1'], ['d', '1'], ['e', '1'], ['f', '1'], ['c', 'a', 'b', 'c', 'd', '1']]])->assertRedirect('/admin')->assertSessionHas('notice');
        $start = ['binary' => 4, 'choice' => 1, 'total' => 5, 'hours' => 2, 'minutes' => 0];
        foreach ([['total' => 1], ['total' => 0], ['minutes' => 1], ['hours' => 0], ['binary' => 3], ['choice' => 2], ['binary' => 0, 'choice' => 0]] as $invalid) {
            $this->post('/exam/1/start', $invalid + $start)->assertSessionHasErrors();
        }
        $this->post('/exam/1/start', $start)->assertRedirect('/exam/1/take');
        $run = session('quiz.1');
        $this->assertCount(5, $run['indices']);
        $this->assertEquals(5, $run['indices'][4]);
        $this->get('/exam/1/take')->assertOk()->assertSee('id="timer"', false);
        $payload = ['run' => $run['token'], 'answers' => [1, 2]];
        $this->post('/exam/1/save', $payload)->assertOk();
        $this->travel(119)->minutes();
        $this->get('/exam/1/take')->assertViewHas('answers', [1, 2]);
        $this->post('/exam/1/start', $start);
        $this->assertEquals($run['deadline'], session('quiz.1.deadline'));
        $this->travel(61)->seconds();
        $this->post('/exam/1', ['answers' => [1, 1]] + $payload)->assertViewHas('score', 1);
        $this->post('/exam/1', $payload)->assertRedirect('/exam/1');
    }
}

