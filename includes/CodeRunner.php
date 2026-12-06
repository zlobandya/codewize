<?php

final class CodeRunner
{
    private array $config;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? require __DIR__ . '/../config/runner.php';
    }

    public function run(string $language, string $code, array $testCases): array
    {
        return $this->execute($language, $code, $testCases, false);
    }

    public function runPythonProgram(string $code): array
    {
        return $this->execute('python', $code, [], true);
    }

    private function execute(string $language, string $code, array $testCases, bool $runOnly): array
    {
        if (!in_array($language, ['python', 'javascript'], true)) {
            return $this->errorResult('Для этого языка проверка решений пока не настроена.');
        }

        if (trim($code) === '') {
            return $this->errorResult('Введите код решения.');
        }

        if (strlen($code) > (int)$this->config['max_code_bytes']) {
            return $this->errorResult('Решение слишком большое. Максимальный размер — 30 КБ.');
        }

        $tests = $this->normalizeTests($testCases);
        if (!$runOnly && !$tests) {
            return $this->errorResult('У задачи не настроены тесты.');
        }

        $worker = __DIR__ . '/../workers/' . ($language === 'python' ? 'python_runner.py' : 'javascript_runner.js');
        $executable = $this->config['executables'][$language] ?? '';
        if ($executable === '') {
            return $this->errorResult('Не найден интерпретатор для выбранного языка.');
        }

        $payload = json_encode([
            'code' => $code,
            'run_only' => $runOnly,
            'function' => $testCases['function'] ?? null,
            'tests' => $tests,
            'timeout_ms' => (int)round(((float)$this->config['timeout_seconds']) * 1000),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($payload === false) {
            return $this->errorResult('Не удалось подготовить тесты к запуску.');
        }

        $startedAt = microtime(true);
        $command = $language === 'python' ? [$executable, '-X', 'utf8', $worker] : [$executable, $worker];
        $processResult = $this->runProcess($command, $payload);
        $executionTime = round((microtime(true) - $startedAt) * 1000, 2);

        if ($processResult['timed_out']) {
            return $this->errorResult('Превышено время выполнения (3 секунды). Возможно, в решении бесконечный цикл.', $executionTime);
        }

        if ($processResult['error'] !== null) {
            return $this->errorResult($processResult['error'], $executionTime);
        }

        $response = json_decode($processResult['stdout'], true);
        if (!is_array($response)) {
            $details = trim($processResult['stderr']);
            $message = 'Среда выполнения вернула некорректный ответ.';
            if ($details !== '') {
                $message .= ' ' . $this->shorten($details, 500);
            }
            return $this->errorResult($message, $executionTime);
        }

        if (!empty($response['fatal_error'])) {
            return $this->errorResult((string)$response['fatal_error'], $executionTime);
        }

        if ($runOnly) {
            $error = $response['program_error'] ?? null;
            return [
                'status' => $error === null ? 'ran' : 'error',
                'errors' => $error === null ? [] : [$this->shorten((string)$error, 500)],
                'output' => (string)($response['output'] ?? ''),
                'execution_time' => $executionTime,
            ];
        }

        $errors = [];
        foreach (($response['results'] ?? []) as $index => $result) {
            if (!empty($result['error'])) {
                $errors[] = 'Тест ' . ($index + 1) . ': ' . $this->shorten((string)$result['error'], 500);
                continue;
            }

            $expected = $tests[$index]['expected'] ?? null;
            $actual = $result['actual'] ?? null;
            if (!$this->valuesEqual($actual, $expected)) {
                $errors[] = sprintf(
                    'Тест %d: ожидалось %s, получено %s',
                    $index + 1,
                    $this->formatValue($expected),
                    $this->formatValue($actual)
                );
            }
        }

        if (count($response['results'] ?? []) !== count($tests)) {
            $errors[] = 'Среда выполнения вернула не все результаты тестов.';
        }

        return [
            'status' => $errors ? 'wrong' : 'correct',
            'errors' => $errors,
            'execution_time' => $executionTime,
        ];
    }

    private function normalizeTests(array $testCases): array
    {
        $normalized = [];
        foreach (($testCases['tests'] ?? []) as $test) {
            if (!is_array($test) || !array_key_exists('expected', $test)) {
                continue;
            }

            if (array_key_exists('args', $test)) {
                $args = is_array($test['args']) ? array_values($test['args']) : [$test['args']];
            } else {
                $legacyInput = $test['input'] ?? '';
                if ($legacyInput === '') {
                    $args = [];
                } elseif (is_string($legacyInput)) {
                    $decoded = json_decode('[' . $legacyInput . ']', true);
                    $args = is_array($decoded) ? $decoded : [$legacyInput];
                } else {
                    $args = [$legacyInput];
                }
            }

            $normalized[] = [
                'args' => $args,
                'expected' => $test['expected'],
            ];
        }

        return $normalized;
    }

    private function runProcess(array $command, string $input): array
    {
        if (!function_exists('proc_open')) {
            return [
                'stdout' => '',
                'stderr' => '',
                'timed_out' => false,
                'error' => 'Функция proc_open отключена в PHP. Разрешите её в php.ini для проверки решений.',
            ];
        }

        $inputFile = tempnam(sys_get_temp_dir(), 'cw_in_');
        $stdoutFile = tempnam(sys_get_temp_dir(), 'cw_out_');
        $stderrFile = tempnam(sys_get_temp_dir(), 'cw_err_');

        if ($inputFile === false || $stdoutFile === false || $stderrFile === false) {
            return ['stdout' => '', 'stderr' => '', 'timed_out' => false, 'error' => 'Не удалось создать временные файлы для запуска.'];
        }

        file_put_contents($inputFile, $input);
        $descriptors = [
            0 => ['file', $inputFile, 'r'],
            1 => ['file', $stdoutFile, 'w'],
            2 => ['file', $stderrFile, 'w'],
        ];

        $process = @proc_open($command, $descriptors, $pipes, __DIR__ . '/../workers', null, ['bypass_shell' => true]);
        if (!is_resource($process)) {
            $this->cleanup([$inputFile, $stdoutFile, $stderrFile]);
            return ['stdout' => '', 'stderr' => '', 'timed_out' => false, 'error' => 'Не удалось запустить интерпретатор. Проверьте config/runner.php.'];
        }

        $deadline = microtime(true) + (float)$this->config['timeout_seconds'];
        $timedOut = false;
        do {
            $status = proc_get_status($process);
            if (!$status['running']) {
                break;
            }
            if (microtime(true) >= $deadline) {
                $timedOut = true;
                proc_terminate($process, 9);
                break;
            }
            usleep(10000);
        } while (true);

        proc_close($process);
        $maxBytes = (int)$this->config['max_output_bytes'];
        $stdout = (string)file_get_contents($stdoutFile, false, null, 0, $maxBytes + 1);
        $stderr = (string)file_get_contents($stderrFile, false, null, 0, $maxBytes + 1);
        $this->cleanup([$inputFile, $stdoutFile, $stderrFile]);

        if (strlen($stdout) > $maxBytes || strlen($stderr) > $maxBytes) {
            return ['stdout' => '', 'stderr' => '', 'timed_out' => false, 'error' => 'Превышен допустимый объём вывода программы.'];
        }

        return ['stdout' => $stdout, 'stderr' => $stderr, 'timed_out' => $timedOut, 'error' => null];
    }

    private function valuesEqual($actual, $expected): bool
    {
        if (is_float($actual) || is_float($expected)) {
            return is_numeric($actual) && is_numeric($expected) && abs((float)$actual - (float)$expected) < 1.0E-9;
        }

        if (is_array($actual) && is_array($expected)) {
            if (count($actual) !== count($expected)) {
                return false;
            }
            foreach ($expected as $key => $value) {
                if (!array_key_exists($key, $actual) || !$this->valuesEqual($actual[$key], $value)) {
                    return false;
                }
            }
            return true;
        }

        return $actual === $expected;
    }

    private function formatValue($value): string
    {
        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $encoded === false ? gettype($value) : $this->shorten($encoded, 250);
    }

    private function shorten(string $value, int $length): string
    {
        return mb_strlen($value) > $length ? mb_substr($value, 0, $length) . '…' : $value;
    }

    private function cleanup(array $files): void
    {
        foreach ($files as $file) {
            if ($file && is_file($file)) {
                @unlink($file);
            }
        }
    }

    private function errorResult(string $message, ?float $executionTime = null): array
    {
        return [
            'status' => 'error',
            'errors' => [$message],
            'execution_time' => $executionTime,
        ];
    }
}
