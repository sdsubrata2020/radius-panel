<?php

/**
 * Tiny in-memory RouterOS API server for testing the real TCP client/gateway.
 * Usage: php scripts/mock-routeros.php [port] [user] [password]
 * Speaks the real wire protocol (length-prefixed words) but implements only the
 * commands the panel uses. `/mock/dump` returns the state as JSON.
 */
require __DIR__.'/../app/Services/Mikrotik/RouterOsClient.php';

$port = (int) ($argv[1] ?? 18728);
$user = $argv[2] ?? 'api';
$pass = $argv[3] ?? 'secret';

$state = ['secrets' => [], 'profiles' => [], 'active' => [['.id' => '*A1', 'name' => 'online1', 'address' => '10.0.0.5', 'caller-id' => 'AA:AA', 'uptime' => '2h']], 'seq' => 1];

$server = stream_socket_server("tcp://127.0.0.1:$port", $errno, $errstr);
if (! $server) {
    fwrite(STDERR, "listen failed: $errstr\n");
    exit(1);
}

function read_exact($conn, int $n): ?string
{
    $buf = '';
    while (strlen($buf) < $n) {
        $chunk = fread($conn, $n - strlen($buf));
        if ($chunk === false || $chunk === '') {
            return null;
        }
        $buf .= $chunk;
    }

    return $buf;
}

function read_sentence($conn): ?array
{
    $words = [];
    while (true) {
        $b = read_exact($conn, 1);
        if ($b === null) {
            return null;
        }
        $c = ord($b);
        if ($c < 0x80) {
            $len = $c;
        } elseif (($c & 0xC0) === 0x80) {
            $len = (($c & 0x3F) << 8) | ord(read_exact($conn, 1));
        } elseif (($c & 0xE0) === 0xC0) {
            $r = read_exact($conn, 2);
            $len = (($c & 0x1F) << 16) | (ord($r[0]) << 8) | ord($r[1]);
        } else {
            return null; // not needed by the panel
        }
        if ($len === 0) {
            return $words;
        }
        $w = read_exact($conn, $len);
        if ($w === null) {
            return null;
        }
        $words[] = $w;
    }
}

function reply($conn, array $rows, ?string $trap = null): void
{
    foreach ($rows as $row) {
        $words = ['!re'];
        foreach ($row as $k => $v) {
            $words[] = "=$k=$v";
        }
        fwrite($conn, App\Services\Mikrotik\RouterOsClient::encodeSentence($words));
    }
    if ($trap !== null) {
        fwrite($conn, App\Services\Mikrotik\RouterOsClient::encodeSentence(['!trap', '=message='.$trap]));
    }
    fwrite($conn, App\Services\Mikrotik\RouterOsClient::encodeSentence(['!done']));
}

function parse(array $sentence): array
{
    $cmd = array_shift($sentence);
    $attrs = [];
    $query = [];
    foreach ($sentence as $w) {
        if ($w[0] === '=' && preg_match('/^=([^=]*)=(.*)$/s', $w, $m)) {
            $attrs[$m[1]] = $m[2];
        } elseif ($w[0] === '?' && preg_match('/^\?([^=]*)=(.*)$/s', $w, $m)) {
            $query[$m[1]] = $m[2];
        }
    }

    return [$cmd, $attrs, $query];
}

function match_rows(array $rows, array $query): array
{
    return array_values(array_filter($rows, function ($r) use ($query) {
        foreach ($query as $k => $v) {
            if (($r[$k] ?? null) !== $v) {
                return false;
            }
        }

        return true;
    }));
}

/** Handle one request sentence. Returns false when the connection must be closed. */
function handle($conn, array $sentence, array &$state, bool &$authed, string $user, string $pass): bool
{
    [$cmd, $a, $q] = parse($sentence);

    if ($cmd === '/login') {
        if (($a['name'] ?? '') === $user && ($a['password'] ?? '') === $pass) {
            $authed = true;
            reply($conn, []);
        } else {
            reply($conn, [], 'invalid user name or password (6)');
        }

        return true;
    }
    if (! $authed) {
        fwrite($conn, App\Services\Mikrotik\RouterOsClient::encodeSentence(['!fatal', 'not logged in']));

        return false;
    }
        switch ($cmd) {
            case '/system/resource/print': reply($conn, [['version' => '7.14 (stable)', 'uptime' => '3d']]); break;
            case '/system/identity/print': reply($conn, [['name' => 'mock-router']]); break;
            case '/ppp/profile/print': reply($conn, match_rows($state['profiles'], $q)); break;
            case '/ppp/profile/add':
                $state['profiles'][] = ['.id' => '*P'.$state['seq']++] + $a;
                reply($conn, []);
                break;
            case '/ppp/profile/set':
                foreach ($state['profiles'] as &$p) {
                    if ($p['.id'] === ($a['.id'] ?? '')) {
                        $p = array_merge($p, array_diff_key($a, ['.id' => 1]));
                    }
                }
                unset($p);
                reply($conn, []);
                break;
            case '/ppp/secret/print': reply($conn, match_rows($state['secrets'], $q)); break;
            case '/ppp/secret/add':
                $state['secrets'][] = ['.id' => '*S'.$state['seq']++] + $a;
                reply($conn, []);
                break;
            case '/ppp/secret/set':
                $found = false;
                foreach ($state['secrets'] as &$s) {
                    if ($s['.id'] === ($a['.id'] ?? '')) {
                        $s = array_merge($s, array_diff_key($a, ['.id' => 1]));
                        $found = true;
                    }
                }
                unset($s);
                reply($conn, [], $found ? null : 'no such item (4)');
                break;
            case '/ppp/secret/remove':
                $state['secrets'] = array_values(array_filter($state['secrets'], fn ($s) => $s['.id'] !== ($a['.id'] ?? '')));
                reply($conn, []);
                break;
            case '/ppp/active/print': reply($conn, match_rows($state['active'], $q)); break;
            case '/ppp/active/remove':
                $state['active'] = array_values(array_filter($state['active'], fn ($s) => $s['.id'] !== ($a['.id'] ?? '')));
                reply($conn, []);
                break;
            case '/mock/dump': reply($conn, [['json' => json_encode($state)]]); break;
            case '/mock/addactive':
                $state['active'][] = ['.id' => '*A'.$state['seq']++, 'name' => $a['name'], 'address' => '10.0.0.9', 'caller-id' => 'BB:BB', 'uptime' => '1m'];
                reply($conn, []);
                break;
            default: reply($conn, [], 'no such command ('.$cmd.')');
        }

    return true;
}

$clients = [];
$auth = [];
while (true) {
    $read = array_merge([$server], $clients);
    $w = $e = null;
    if (@stream_select($read, $w, $e, 1) === false) {
        continue;
    }
    foreach ($read as $sock) {
        if ($sock === $server) {
            if ($c = @stream_socket_accept($server, 0)) {
                $clients[(int) $c] = $c;
                $auth[(int) $c] = false;
            }

            continue;
        }
        $id = (int) $sock;
        $sentence = read_sentence($sock);
        if ($sentence === null || ! handle($sock, $sentence, $state, $auth[$id], $user, $pass)) {
            fclose($sock);
            unset($clients[$id], $auth[$id]);
        }
    }
}
