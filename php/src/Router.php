<?php
declare(strict_types=1);

namespace App;

final class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler): void
    {
        $regex = '';
        $offset = 0;
        preg_match_all('/\{([a-zA-Z_]+)\}/', $pattern, $matches, PREG_OFFSET_CAPTURE);
        foreach ($matches[0] as $index => $match) {
            $literal = substr($pattern, $offset, $match[1] - $offset);
            $regex .= preg_quote($literal, '#');
            $regex .= '(?P<' . $matches[1][$index][0] . '>\d+)';
            $offset = $match[1] + strlen($match[0]);
        }
        $regex .= preg_quote(substr($pattern, $offset), '#');

        $this->routes[] = [
            'method' => strtoupper($method),
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
        ];
    }

    public function get(string $pattern, callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function dispatch(string $method, string $path): void
    {
        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }
            if ($route['method'] !== strtoupper($method)) {
                $allowed[] = $route['method'];
                continue;
            }
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            ($route['handler'])($params);
            return;
        }

        if ($allowed !== []) {
            http_response_code(405);
            header('Allow: ' . implode(', ', array_unique($allowed)));
            render('error', ['code' => 405, 'message' => 'Metode permintaan tidak diizinkan.'], null);
            return;
        }

        http_response_code(404);
        render('error', ['code' => 404, 'message' => 'Halaman tidak ditemukan.'], null);
    }
}
