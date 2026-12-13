<?php

namespace App\Services\Mikrotik;

use RuntimeException;

/**
 * Minimal MikroTik RouterOS API client (TCP 8728 / TLS 8729).
 * Protocol: sentences made of length-prefixed words, terminated by an empty word.
 */
class RouterOsClient
{
    /** @var resource|null */
    private $socket = null;

    public function __construct(
        private string $host,
        private int $port = 8728,
        private int $timeout = 5,
        private bool $ssl = false,
    ) {
    }

    public function connect(string $username, string $password): void
    {
        $scheme = $this->ssl ? 'ssl' : 'tcp';
        $context = stream_context_create($this->ssl ? ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false]] : []);
        $socket = @stream_socket_client("$scheme://{$this->host}:{$this->port}", $errno, $errstr, $this->timeout, STREAM_CLIENT_CONNECT, $context);
        if (! $socket) {
            throw new RouterOsException("Cannot connect to {$this->host}:{$this->port} ($errstr)");
        }
        stream_set_timeout($socket, $this->timeout);
        $this->socket = $socket;

        // RouterOS >= 6.43: plain login
        $reply = $this->command('/login', ['name' => $username, 'password' => $password]);
        if (isset($reply[0]['ret'])) {
            // legacy challenge-response login (RouterOS < 6.43)
            $challenge = hex2bin($reply[0]['ret']);
            $response = '00'.md5(chr(0).$password.$challenge);
            $this->command('/login', ['name' => $username, 'response' => $response]);
        }
    }

    /** Attach an already-open stream (used by tests with stream_socket_pair). */
    public function useSocket($socket): void
    {
        stream_set_timeout($socket, $this->timeout);
        $this->socket = $socket;
    }

    public function disconnect(): void
    {
        if ($this->socket) {
            @fclose($this->socket);
            $this->socket = null;
        }
    }

    public function isConnected(): bool
    {
        return $this->socket !== null;
    }

    /**
     * Run a command and return the data sentences as arrays of attributes.
     *
     * @param  array<string,string|int|bool|null>  $attributes  sent as =key=value
     * @param  array<int,string>  $queries  raw query words, e.g. ['?name=bob']
     * @return array<int,array<string,string>>
     */
    public function command(string $command, array $attributes = [], array $queries = []): array
    {
        $this->writeSentence($this->buildSentence($command, $attributes, $queries));

        return $this->readReplies();
    }

    /** @return array<int,string> */
    public function buildSentence(string $command, array $attributes = [], array $queries = []): array
    {
        $words = [$command];
        foreach ($attributes as $key => $value) {
            if ($value === null) {
                continue;
            }
            if (is_bool($value)) {
                $value = $value ? 'yes' : 'no';
            }
            $words[] = '='.$key.'='.$value;
        }
        foreach ($queries as $query) {
            $words[] = $query;
        }

        return $words;
    }

    /** Encode a word length per the RouterOS API spec. */
    public static function encodeLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }
        if ($length < 0x4000) {
            return pack('n', $length | 0x8000);
        }
        if ($length < 0x200000) {
            $length |= 0xC00000;

            return chr(($length >> 16) & 0xFF).chr(($length >> 8) & 0xFF).chr($length & 0xFF);
        }
        if ($length < 0x10000000) {
            return pack('N', $length | 0xE0000000);
        }

        return chr(0xF0).pack('N', $length);
    }

    /** @param  array<int,string>  $words */
    public static function encodeSentence(array $words): string
    {
        $out = '';
        foreach ($words as $word) {
            $out .= self::encodeLength(strlen($word)).$word;
        }

        return $out.chr(0);
    }

    /**
     * Parse a raw byte string of one or more sentences (used by tests and by the socket reader).
     *
     * @return array<int,array<int,string>> list of sentences, each a list of words
     */
    public static function decodeStream(string $bytes): array
    {
        $sentences = [];
        $current = [];
        $pos = 0;
        $len = strlen($bytes);
        while ($pos < $len) {
            $b = ord($bytes[$pos]);
            if ($b < 0x80) {
                $wordLen = $b;
                $pos += 1;
            } elseif (($b & 0xC0) === 0x80) {
                $wordLen = ((($b & 0x3F) << 8) | ord($bytes[$pos + 1]));
                $pos += 2;
            } elseif (($b & 0xE0) === 0xC0) {
                $wordLen = ((($b & 0x1F) << 16) | (ord($bytes[$pos + 1]) << 8) | ord($bytes[$pos + 2]));
                $pos += 3;
            } elseif (($b & 0xF0) === 0xE0) {
                $wordLen = ((($b & 0x0F) << 24) | (ord($bytes[$pos + 1]) << 16) | (ord($bytes[$pos + 2]) << 8) | ord($bytes[$pos + 3]));
                $pos += 4;
            } else {
                $wordLen = unpack('N', substr($bytes, $pos + 1, 4))[1];
                $pos += 5;
            }
            if ($wordLen === 0) {
                if ($current !== []) {
                    $sentences[] = $current;
                }
                $current = [];

                continue;
            }
            $current[] = substr($bytes, $pos, $wordLen);
            $pos += $wordLen;
        }

        return $sentences;
    }

    private function writeSentence(array $words): void
    {
        $this->ensureConnected();
        $data = self::encodeSentence($words);
        $written = 0;
        $total = strlen($data);
        while ($written < $total) {
            $n = @fwrite($this->socket, substr($data, $written));
            if ($n === false || $n === 0) {
                throw new RouterOsException('Write to router failed');
            }
            $written += $n;
        }
    }

    /** @return array<int,array<string,string>> */
    private function readReplies(): array
    {
        $rows = [];
        $error = null;
        while (true) {
            $sentence = $this->readSentence();
            $type = $sentence[0] ?? '';
            $attrs = [];
            foreach (array_slice($sentence, 1) as $word) {
                if (preg_match('/^=([^=]*)=(.*)$/s', $word, $m)) {
                    $attrs[$m[1]] = $m[2];
                } elseif (preg_match('/^=([^=]*)$/', $word, $m)) {
                    $attrs[$m[1]] = '';
                }
            }
            if ($type === '!re') {
                $rows[] = $attrs;
            } elseif ($type === '!trap') {
                $error = $attrs['message'] ?? 'Router returned an error';
            } elseif ($type === '!fatal') {
                $this->disconnect();
                throw new RouterOsException('Router closed the connection: '.($sentence[1] ?? 'fatal'));
            } elseif ($type === '!done') {
                if ($attrs !== []) {
                    $rows[] = $attrs; // e.g. =ret=...
                }
                break;
            }
        }
        if ($error !== null) {
            throw new RouterOsException($error);
        }

        return $rows;
    }

    /** @return array<int,string> */
    private function readSentence(): array
    {
        $words = [];
        while (true) {
            $len = $this->readLength();
            if ($len === 0) {
                return $words;
            }
            $words[] = $this->readBytes($len);
        }
    }

    private function readLength(): int
    {
        $b = ord($this->readBytes(1));
        if ($b < 0x80) {
            return $b;
        }
        if (($b & 0xC0) === 0x80) {
            return (($b & 0x3F) << 8) | ord($this->readBytes(1));
        }
        if (($b & 0xE0) === 0xC0) {
            $rest = $this->readBytes(2);

            return (($b & 0x1F) << 16) | (ord($rest[0]) << 8) | ord($rest[1]);
        }
        if (($b & 0xF0) === 0xE0) {
            $rest = $this->readBytes(3);

            return (($b & 0x0F) << 24) | (ord($rest[0]) << 16) | (ord($rest[1]) << 8) | ord($rest[2]);
        }

        return unpack('N', $this->readBytes(4))[1];
    }

    private function readBytes(int $length): string
    {
        $this->ensureConnected();
        $buffer = '';
        while (strlen($buffer) < $length) {
            $chunk = @fread($this->socket, $length - strlen($buffer));
            if ($chunk === false || $chunk === '') {
                $meta = stream_get_meta_data($this->socket);
                throw new RouterOsException($meta['timed_out'] ? 'Router response timed out' : 'Connection to router lost');
            }
            $buffer .= $chunk;
        }

        return $buffer;
    }

    private function ensureConnected(): void
    {
        if (! $this->socket) {
            throw new RuntimeException('Not connected to router');
        }
    }
}
