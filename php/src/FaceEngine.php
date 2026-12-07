<?php
declare(strict_types=1);

namespace App;

use RuntimeException;

final class FaceEngine
{
    public function __construct(private string $dataDir, private string $python)
    {
        foreach (['faces', 'photos'] as $dir) {
            $path = $this->dataDir . '/' . $dir;
            if (!is_dir($path)) {
                mkdir($path, 0775, true);
            }
        }
    }

    public static function make(): self
    {
        return new self((string) config('data_dir'), (string) config('python'));
    }

    private function call(array $payload): array
    {
        $payload['data_dir'] = $this->dataDir;
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $proc = proc_open([$this->python, APP_ROOT . '/bin/face_cli.py'], $descriptors, $pipes, APP_ROOT);
        if (!is_resource($proc)) {
            throw new RuntimeException('Mesin pengenalan wajah tidak dapat dijalankan.');
        }
        fwrite($pipes[0], (string) $json);
        fclose($pipes[0]);
        stream_set_timeout($pipes[1], 30);
        $stdout = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $code = proc_close($proc);

        $data = json_decode($stdout, true);
        if (!is_array($data)) {
            return [
                'ok' => false,
                'error' => 'engine_failed',
                'message' => trim($stderr) !== '' ? trim($stderr) : 'Mesin wajah tidak merespons.',
                'exit_code' => $code,
            ];
        }
        return $data;
    }

    public function status(): array
    {
        return $this->call(['cmd' => 'status']);
    }

    public function train(): array
    {
        return $this->call(['cmd' => 'train']);
    }

    public function enroll(int $label, array $images): array
    {
        return $this->call(['cmd' => 'enroll', 'label' => $label, 'images' => array_values($images)]);
    }

    public function recognize(string $image, float $threshold, bool $single = true): array
    {
        return $this->call([
            'cmd' => 'recognize',
            'image' => $image,
            'threshold' => $threshold,
            'single' => $single,
        ]);
    }

    public function remove(int $label): array
    {
        return $this->call(['cmd' => 'remove', 'label' => $label]);
    }

    public function sampleCount(int $label): int
    {
        return count(glob($this->dataDir . '/faces/' . $label . '/*.png') ?: []);
    }

    public function labelsWithSamples(): array
    {
        $labels = [];
        foreach (glob($this->dataDir . '/faces/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $name = basename($dir);
            if (ctype_digit($name) && glob($dir . '/*.png')) {
                $labels[] = (int) $name;
            }
        }
        return $labels;
    }

    public function photoPath(int $label): ?string
    {
        $path = $this->dataDir . '/photos/' . $label . '.jpg';
        return is_file($path) ? $path : null;
    }
}
