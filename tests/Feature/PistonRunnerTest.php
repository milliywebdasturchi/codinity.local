<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\CodeRunner;
use App\Services\CodeRunnerException;
use App\Services\Judge0Runner;
use App\Services\JudgeSettings;
use App\Services\PistonRunner;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PistonRunnerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Setting::updateOrCreate(['key' => JudgeSettings::KEY_DRIVER], ['value' => 'piston']);
        Setting::updateOrCreate(['key' => JudgeSettings::KEY_PISTON_URL], ['value' => 'https://piston.test']);
    }

    public function test_accepted_run_sends_the_expected_request_and_maps_the_result(): void
    {
        Http::fake(['piston.test/api/v2/execute' => Http::response($this->piston(['stdout' => "4\n", 'output' => "4\n", 'memory' => 5120000, 'cpu_time' => 30, 'wall_time' => 12]))]);

        $result = app(CodeRunner::class)->execute('python', 'print(4)', "2\n", 2000, 128000);

        $this->assertSame('ok', $result['verdict']);
        $this->assertSame("4\n", $result['stdout']);
        $this->assertSame(12, $result['time_ms']);
        $this->assertSame(5000, $result['memory_kb']);
        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://piston.test/api/v2/execute'
                && $request['language'] === 'python'
                && $request['version'] === '*'
                && $request['files'][0]['name'] === 'main.py'
                && $request['files'][0]['content'] === 'print(4)'
                && $request['stdin'] === "2\n"
                && $request['run_timeout'] === 3000
                && $request['run_memory_limit'] === 128000 * 1024
                && $request['compile_timeout'] > 0;
        });
    }

    public function test_java_source_is_named_main_java_and_time_falls_back_to_wall_clock(): void
    {
        Http::fake(['piston.test/api/v2/execute' => Http::response($this->piston(['stdout' => "1\n"], ['code' => 0, 'signal' => null, 'stdout' => '', 'stderr' => '', 'output' => '']))]);

        $result = app(CodeRunner::class)->execute('java', 'class Main {}', '', 2000, 128000);

        $this->assertSame('ok', $result['verdict']);
        $this->assertNull($result['memory_kb']);
        $this->assertIsInt($result['time_ms']);
        Http::assertSent(fn (Request $request) => $request['files'][0]['name'] === 'Main.java' && $request['language'] === 'java');
    }

    public function test_wrong_output_is_still_a_clean_run_so_the_judge_can_compare_it(): void
    {
        Http::fake(['piston.test/api/v2/execute' => Http::response($this->piston(['stdout' => "5\n"]))]);

        $result = app(CodeRunner::class)->execute('php', '<?php echo 5;', '', 2000, 128000);

        $this->assertSame('ok', $result['verdict']);
        $this->assertSame("5\n", $result['stdout']);
    }

    public function test_runtime_error_keeps_stderr(): void
    {
        Http::fake(['piston.test/api/v2/execute' => Http::response($this->piston(['stdout' => '', 'stderr' => 'boom', 'code' => 1]))]);

        $result = app(CodeRunner::class)->execute('python', 'raise 1', '', 2000, 128000);

        $this->assertSame('runtime_error', $result['verdict']);
        $this->assertSame('boom', $result['stderr']);
    }

    public function test_compile_error(): void
    {
        Http::fake(['piston.test/api/v2/execute' => Http::response($this->piston(
            ['stdout' => '', 'code' => null, 'signal' => null],
            ['code' => 1, 'signal' => null, 'stdout' => '', 'stderr' => 'main.cpp:1: error: oops', 'output' => 'main.cpp:1: error: oops']
        ))]);

        $result = app(CodeRunner::class)->execute('cpp', 'int main(', '', 2000, 128000);

        $this->assertSame('compile_error', $result['verdict']);
        $this->assertSame('main.cpp:1: error: oops', $result['compile_output']);
    }

    public function test_java_source_launcher_compile_failure_is_a_compile_error(): void
    {
        Http::fake(['piston.test/api/v2/execute' => Http::response($this->piston([
            'stdout' => '', 'code' => 1, 'status' => 'RE',
            'stderr' => "Main.java.java:3: error: ';' expected\nerror: compilation failed\n",
        ]))]);

        $result = app(CodeRunner::class)->execute('java', 'x', '', 2000, 128000);

        $this->assertSame('compile_error', $result['verdict']);
        $this->assertStringContainsString("Main.java:3: error: ';' expected", $result['compile_output']);
    }

    public function test_java_imports_are_moved_above_the_driver_class(): void
    {
        $language = new \App\Models\ChallengeLanguage(['driver_code' => "import java.util.*;\n{{USER_IMPORTS}}\n\npublic class Main {}\n\n{{USER_CODE}}\n"]);

        $program = $language->buildProgram("import java.util.stream.*;\nclass Solution {}\n");

        $this->assertLessThan(strpos($program, 'public class Main'), strpos($program, 'import java.util.stream.*;'));
        $this->assertGreaterThan(strpos($program, 'public class Main'), strpos($program, 'class Solution'));
        $this->assertSame(1, substr_count($program, 'import java.util.stream.*;'));
    }

    public function test_timeout_by_status_or_by_sigkill(): void
    {
        Http::fake(['piston.test/api/v2/execute' => Http::sequence()
            ->push($this->piston(['stdout' => '', 'signal' => 'SIGKILL', 'code' => null, 'status' => 'TO', 'message' => 'Timed out']))
            ->push($this->piston(['stdout' => '', 'signal' => 'SIGKILL', 'code' => null]))
            ->push($this->piston(['stdout' => '', 'signal' => 'SIGSEGV', 'code' => null]))]);

        $runner = app(CodeRunner::class);

        $this->assertSame('time_limit', $runner->execute('python', 'while 1: pass', '', 1000, 128000)['verdict']);
        $this->assertSame('time_limit', $runner->execute('python', 'while 1: pass', '', 1000, 128000)['verdict']);
        $this->assertSame('runtime_error', $runner->execute('cpp', 'x', '', 1000, 128000)['verdict']);
    }

    public function test_unreachable_or_failing_service_throws(): void
    {
        Http::fake(['piston.test/api/v2/execute' => Http::response('boom', 500)]);

        $this->expectException(CodeRunnerException::class);
        app(CodeRunner::class)->execute('python', 'x', '', 1000, 128000);
    }

    public function test_the_binding_follows_the_driver_setting(): void
    {
        $this->assertInstanceOf(PistonRunner::class, app(CodeRunner::class));

        Setting::updateOrCreate(['key' => JudgeSettings::KEY_DRIVER], ['value' => 'judge0']);
        $this->assertInstanceOf(Judge0Runner::class, app(CodeRunner::class));

        Setting::where('key', JudgeSettings::KEY_DRIVER)->delete();
        config(['codinity.runner.driver' => 'piston']);
        $this->assertInstanceOf(PistonRunner::class, app(CodeRunner::class));

        config(['codinity.runner.driver' => 'nonsense']);
        $this->assertInstanceOf(Judge0Runner::class, app(CodeRunner::class));
    }

    public function test_token_is_sent_as_authorization_header(): void
    {
        Setting::updateOrCreate(['key' => JudgeSettings::KEY_PISTON_TOKEN], ['value' => Crypt::encryptString('piston-secret')]);
        Http::fake(['piston.test/*' => Http::response($this->piston(['stdout' => 'x']))]);

        app(CodeRunner::class)->execute('python', 'x', '', 1000, 128000);

        Http::assertSent(fn (Request $request) => $request->header('Authorization') === ['piston-secret']);
    }

    public function test_connection_check_lists_missing_languages(): void
    {
        $this->actingAs($this->administrator());

        Http::fake(['piston.test/api/v2/runtimes' => Http::sequence()
            ->push([
                ['language' => 'javascript', 'version' => '20.11.1', 'aliases' => ['js']],
                ['language' => 'python', 'version' => '3.12.0', 'aliases' => []],
                ['language' => 'php', 'version' => '8.2.3', 'aliases' => []],
                ['language' => 'java', 'version' => '15.0.2', 'aliases' => []],
                ['language' => 'c++', 'version' => '10.2.0', 'aliases' => ['cpp', 'g++']],
            ])
            ->push([['language' => 'python', 'version' => '3.12.0', 'aliases' => []]])
            ->push('no', 500)]);

        $this->post(route('admin.judge.test'))->assertSessionHas('judge_test.ok', true);
        $this->post(route('admin.judge.test'))
            ->assertSessionHas('judge_test.ok', false)
            ->assertSessionHas('judge_test.message', __('ui.piston_test_missing', ['languages' => 'JavaScript, PHP, Java, C++']));
        $this->post(route('admin.judge.test'))->assertSessionHas('judge_test.message', __('ui.judge_test_failed'));
    }

    public function test_admin_saves_driver_and_piston_settings(): void
    {
        $this->actingAs($this->administrator());
        Setting::where('key', JudgeSettings::KEY_DRIVER)->delete();
        Setting::where('key', JudgeSettings::KEY_PISTON_URL)->delete();

        $this->get(route('admin.judge.edit'))->assertOk()->assertSee('Piston');

        $this->put(route('admin.judge.update'), ['driver' => 'piston', 'auth_mode' => 'none', 'piston_url' => ''])
            ->assertSessionHasErrors('piston_url');

        $this->put(route('admin.judge.update'), ['driver' => 'piston', 'auth_mode' => 'none', 'piston_url' => 'http://piston:2000/', 'piston_token' => 'tok-123'])
            ->assertSessionHasNoErrors();
        $this->assertSame('piston', JudgeSettings::driver());
        $this->assertSame('http://piston:2000', JudgeSettings::pistonUrl());
        $this->assertNotSame('tok-123', Setting::read(JudgeSettings::KEY_PISTON_TOKEN));
        $this->assertSame(['Authorization' => 'tok-123'], JudgeSettings::pistonHeaders());
        $this->assertTrue(JudgeSettings::isConfigured());
        $this->get(route('admin.judge.edit'))->assertOk()->assertDontSee('tok-123');

        // Blank token keeps the stored one; clearing removes it; switching back keeps Judge0 settings intact.
        $this->put(route('admin.judge.update'), ['driver' => 'piston', 'auth_mode' => 'none', 'piston_url' => 'http://piston:2000'])->assertSessionHasNoErrors();
        $this->assertTrue(JudgeSettings::hasPistonToken());
        $this->put(route('admin.judge.update'), ['driver' => 'piston', 'auth_mode' => 'none', 'piston_url' => 'http://piston:2000', 'clear_piston_token' => '1'])->assertSessionHasNoErrors();
        $this->assertFalse(JudgeSettings::hasPistonToken());

        $this->put(route('admin.judge.update'), ['driver' => 'judge0', 'auth_mode' => 'none', 'base_url' => 'https://judge.example.org'])->assertSessionHasNoErrors();
        $this->assertSame('judge0', JudgeSettings::driver());
        $this->assertSame('https://judge.example.org', JudgeSettings::baseUrl());
        $this->assertSame('http://piston:2000', JudgeSettings::pistonUrl());

        $this->put(route('admin.judge.update'), ['driver' => 'magic', 'auth_mode' => 'none'])->assertSessionHasErrors('driver');
    }

    /** A Piston answer. $run and $compile override the defaults. */
    private function piston(array $run = [], ?array $compile = null): array
    {
        $data = [
            'language' => 'x',
            'version' => '1.0.0',
            'run' => array_merge(['stdout' => '', 'stderr' => '', 'output' => '', 'code' => 0, 'signal' => null], $run),
        ];
        if ($compile !== null) {
            $data['compile'] = $compile;
        }

        return $data;
    }

    private function administrator(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'administrator')->value('id'));

        return $user;
    }
}
