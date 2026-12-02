<?php
/** Basit yönlendirici: yöntem + kalıp ("/konu/{slug}-{id:\d+}") -> denetleyici fonksiyonu. */
declare(strict_types=1);

final class Yonlendirici
{
    private array $rotalar = [];

    public function ekle(string $yontemler, string $kalip, callable|string $is): void
    {
        $regex = preg_replace_callback('/\{(\w+)(?::([^}]+))?\}/', fn($m) => '(?P<' . $m[1] . '>' . ($m[2] ?? '[^/]+') . ')', $kalip);
        foreach (explode('|', $yontemler) as $y) {
            $this->rotalar[] = [$y, '#^' . $regex . '$#u', $is];
        }
    }

    public function calistir(string $yontem, string $yol): void
    {
        $yolEslesti = false;
        foreach ($this->rotalar as [$y, $regex, $is]) {
            if (!preg_match($regex, $yol, $m)) {
                continue;
            }
            $yolEslesti = true;
            if ($y !== $yontem && !($y === 'GET' && $yontem === 'HEAD')) {
                continue;
            }
            $param = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            if ($yontem === 'POST' && !str_starts_with($yol, '/api/')) {
                csrf_dogrula();
            }
            if (is_string($is) && str_contains($is, '@')) {
                [$dosya, $fonk] = explode('@', $is, 2);
                require_once KOK . '/denetleyici/' . $dosya . '.php';
                $is = $fonk;
            }
            $is(...$param);
            return;
        }
        if ($yolEslesti) {
            http_response_code(405);
            header('Allow: GET, POST');
            exit('İzin verilmeyen yöntem.');
        }
        if (str_starts_with($yol, '/api/')) {
            json_cevap(['hata' => 'bulunamadi', 'mesaj' => 'Uç nokta bulunamadı.'], 404);
        }
        bulunamadi();
    }
}
