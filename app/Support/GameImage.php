<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Gambar ilustrasi game dari internet (ikon resmi di Google Play) untuk game yang belum punya foto
 * yang di-upload admin. Hanya ilustrasi sementara (keputusan owner 28-11-2026); begitu admin
 * meng-upload gambar di Master Game, gambar upload yang dipakai.
 */
class GameImage
{
    private const BASE = 'https://play-lh.googleusercontent.com/';

    /** kunci = kode game atau nama game yang dinormalisasi (huruf kecil, tanpa spasi/simbol) */
    private const MAP = [
        'ml' => 'r3VU-78TGaJWewvEll8oNl0SF-ESsOiS--jQkdcSOSblzu9fY0j3xWA49pIjsGXOfheldafcPQHV_eegp_Z-MQ',
        'mlbb' => 'r3VU-78TGaJWewvEll8oNl0SF-ESsOiS--jQkdcSOSblzu9fY0j3xWA49pIjsGXOfheldafcPQHV_eegp_Z-MQ',
        'mobilelegends' => 'r3VU-78TGaJWewvEll8oNl0SF-ESsOiS--jQkdcSOSblzu9fY0j3xWA49pIjsGXOfheldafcPQHV_eegp_Z-MQ',
        'ff' => 'hnnIRd5AAf7T2gWzwki00aA9aWMX9JUbr8N42WjGqSVEq36Ey5_T0GCvyekeBkn_rSknR3vXvF4zTkZh4j-KRw',
        'freefire' => 'hnnIRd5AAf7T2gWzwki00aA9aWMX9JUbr8N42WjGqSVEq36Ey5_T0GCvyekeBkn_rSknR3vXvF4zTkZh4j-KRw',
        'wuwa' => 'S4HjezIFmL17FpPu7Z8VzxZvFMABYUjfLkcrDSEKxpjCYIL3tWLQK76_16SDOTiZlVHm_KeoMawvC7BPcyW_',
        'wutheringwaves' => 'S4HjezIFmL17FpPu7Z8VzxZvFMABYUjfLkcrDSEKxpjCYIL3tWLQK76_16SDOTiZlVHm_KeoMawvC7BPcyW_',
        'genshin' => 'YQqyKaXX-63krqsfIzUEJWUWLINxcb5tbS6QVySdxbS7eZV7YB2dUjUvX27xA0TIGtfxQ5v-tQjwlT5tTB-O',
        'genshinimpact' => 'YQqyKaXX-63krqsfIzUEJWUWLINxcb5tbS6QVySdxbS7eZV7YB2dUjUvX27xA0TIGtfxQ5v-tQjwlT5tTB-O',
        'pubgm' => 'Se7jR6A5R0Mk9ClaIguf46yi2K3k32JsqKb3gAtrktIh3JwnFfxrQRmG9GLvdMpbxbMrReUOxzDkStxGxNo-5Q',
        'pubgmobile' => 'Se7jR6A5R0Mk9ClaIguf46yi2K3k32JsqKb3gAtrktIh3JwnFfxrQRmG9GLvdMpbxbMrReUOxzDkStxGxNo-5Q',
        'hsr' => 'aWrGocSA7hEuk1qAPe7L4T57LvLKrwwH26cK2_LOqxRQMQX7j3uHYojC-EKWgYEV2PdrmE0ahqvvhLhXrAGk6Q',
        'honkaistarrail' => 'aWrGocSA7hEuk1qAPe7L4T57LvLKrwwH26cK2_LOqxRQMQX7j3uHYojC-EKWgYEV2PdrmE0ahqvvhLhXrAGk6Q',
        'codm' => 'cKXlbU72_2wSXdjcD_zPWED3EVaaOQVqqHgiA9JoRQMprYen49arNUMTngcRc9UWLnv-ANT9gyQBDQpvAn61lg',
        'callofdutymobile' => 'cKXlbU72_2wSXdjcD_zPWED3EVaaOQVqqHgiA9JoRQMprYen49arNUMTngcRc9UWLnv-ANT9gyQBDQpvAn61lg',
        'roblox' => 'QqZj22aXblAyYDxLQw-Gg0ycW0QkKhrDnwqgERZU9BMRXZnMlgXfq-94sikG5mEpt_I0lzZxcUzfLblmQgwYzUE',
        'wr' => '7-kbcpgrCOE1mleJ9g0d61sJeoqKcQRIj4iFvJ8DjPlRIfocOWfOQsXzKWw2I5oHySVdbjR2fvzfCCz1FYQ-RQ',
        'wildrift' => '7-kbcpgrCOE1mleJ9g0d61sJeoqKcQRIj4iFvJ8DjPlRIfocOWfOQsXzKWw2I5oHySVdbjR2fvzfCCz1FYQ-RQ',
    ];

    /** URL ikon untuk kode/nama game, atau null bila tidak dikenal. */
    public static function url(?string $code, ?string $name = null, int $size = 256): ?string
    {
        foreach ([$code, $name] as $key) {
            $key = Str::of((string) $key)->lower()->replaceMatches('/[^a-z0-9]/', '')->toString();
            if ($key !== '' && isset(self::MAP[$key])) {
                return self::BASE . self::MAP[$key] . '=s' . $size;
            }
        }

        return null;
    }

    /** Ikon game populer untuk ilustrasi (hero beranda). */
    public static function showcase(): array
    {
        return array_map(fn ($k) => self::url($k, null, 192), ['mlbb', 'ff', 'genshin', 'pubgm', 'hsr', 'wuwa', 'codm', 'wr']);
    }
}
