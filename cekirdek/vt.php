<?php
/** Veritabanı: tek PDO bağlantısı ve kısa yardımcılar (her sorgu hazırlanmış ifadeyle çalışır). */
declare(strict_types=1);

function vt(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $v = $GLOBALS['AYAR']['vt'];
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $v['host'], (int) ($v['port'] ?? 3306), $v['ad']),
            $v['kullanici'],
            $v['sifre'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        $pdo->exec("SET time_zone = '" . date('P') . "', NAMES utf8mb4 COLLATE utf8mb4_turkish_ci");
    }
    return $pdo;
}

function sorgu(string $sql, array $p = []): PDOStatement
{
    $s = vt()->prepare($sql);
    $s->execute($p);
    return $s;
}

function tek(string $sql, array $p = []): ?array
{
    $r = sorgu($sql, $p)->fetch();
    return $r === false ? null : $r;
}

function hepsi(string $sql, array $p = []): array
{
    return sorgu($sql, $p)->fetchAll();
}

function deger(string $sql, array $p = []): mixed
{
    $r = sorgu($sql, $p)->fetchColumn();
    return $r === false ? null : $r;
}

/** INSERT; $veri sütun => değer. Yeni kaydın kimliğini döndürür. */
function ekle(string $tablo, array $veri): int
{
    $sutunlar = array_keys($veri);
    $sql = 'INSERT INTO `' . $tablo . '` (`' . implode('`,`', $sutunlar) . '`) VALUES (' . implode(',', array_fill(0, count($sutunlar), '?')) . ')';
    sorgu($sql, array_values($veri));
    return (int) vt()->lastInsertId();
}

/** UPDATE ... WHERE id = ? */
function guncelle(string $tablo, int $id, array $veri): void
{
    if (!$veri) {
        return;
    }
    $parcalar = array_map(fn($s) => '`' . $s . '` = ?', array_keys($veri));
    sorgu('UPDATE `' . $tablo . '` SET ' . implode(', ', $parcalar) . ' WHERE id = ?', [...array_values($veri), $id]);
}

/** IN (?,?,?) yer tutucuları */
function yer_tutucu(array $dizi): string
{
    return implode(',', array_fill(0, max(1, count($dizi)), '?'));
}

function islem(callable $is): mixed
{
    $pdo = vt();
    $pdo->beginTransaction();
    try {
        $sonuc = $is();
        $pdo->commit();
        return $sonuc;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
