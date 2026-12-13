<?php

namespace Tests\Unit;

use App\Services\Mikrotik\RouterOsClient;
use App\Services\Mikrotik\RouterOsException;
use PHPUnit\Framework\TestCase;

class RouterOsClientTest extends TestCase
{
    public function test_length_encoding_boundaries(): void
    {
        $this->assertSame("\x00", RouterOsClient::encodeLength(0));
        $this->assertSame("\x7F", RouterOsClient::encodeLength(127));
        $this->assertSame("\x80\x80", RouterOsClient::encodeLength(128));
        $this->assertSame("\xBF\xFF", RouterOsClient::encodeLength(0x3FFF));
        $this->assertSame("\xC0\x40\x00", RouterOsClient::encodeLength(0x4000));
        $this->assertSame("\xDF\xFF\xFF", RouterOsClient::encodeLength(0x1FFFFF));
        $this->assertSame("\xE0\x20\x00\x00", RouterOsClient::encodeLength(0x200000));
    }

    public function test_sentence_roundtrip_including_long_words(): void
    {
        $long = str_repeat('x', 300);
        $words = ['/ppp/secret/add', '=name=bob', '=comment='.$long];
        $this->assertSame([$words], RouterOsClient::decodeStream(RouterOsClient::encodeSentence($words)));
    }

    public function test_multiple_sentences_are_split(): void
    {
        $bytes = RouterOsClient::encodeSentence(['!re', '=a=1']).RouterOsClient::encodeSentence(['!done']);
        $this->assertSame([['!re', '=a=1'], ['!done']], RouterOsClient::decodeStream($bytes));
    }

    public function test_build_sentence_formats_attributes_and_skips_nulls(): void
    {
        $c = new RouterOsClient('h');
        $this->assertSame(
            ['/x/set', '=disabled=yes', '=name=bob', '?name=bob'],
            $c->buildSentence('/x/set', ['disabled' => true, 'skip' => null, 'name' => 'bob'], ['?name=bob']),
        );
        $this->assertSame(['/x', '=on=no'], $c->buildSentence('/x', ['on' => false]));
    }

    /** Drive the real read/write code through an in-process socket pair acting as the router. */
    private function clientWithReplies(array $sentences): array
    {
        $pair = stream_socket_pair(STREAM_PF_INET, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        $this->assertNotFalse($pair);
        foreach ($sentences as $s) {
            fwrite($pair[1], RouterOsClient::encodeSentence($s));
        }
        $client = new RouterOsClient('h', 8728, 2);
        $client->useSocket($pair[0]);

        return [$client, $pair[1]];
    }

    public function test_command_returns_rows_and_sends_encoded_request(): void
    {
        [$client, $router] = $this->clientWithReplies([
            ['!re', '=.id=*1', '=name=alice'], ['!re', '=.id=*2', '=name=bob'], ['!done'],
        ]);
        $rows = $client->command('/ppp/active/print', ['.proplist' => '.id,name']);
        $this->assertSame([['.id' => '*1', 'name' => 'alice'], ['.id' => '*2', 'name' => 'bob']], $rows);

        stream_set_blocking($router, false);
        $sent = RouterOsClient::decodeStream(fread($router, 4096));
        $this->assertSame([['/ppp/active/print', '=.proplist=.id,name']], $sent);
    }

    public function test_trap_raises_exception_with_router_message(): void
    {
        [$client, $keep] = $this->clientWithReplies([['!trap', '=message=no such item'], ['!done']]);
        $this->expectException(RouterOsException::class);
        $this->expectExceptionMessage('no such item');
        $client->command('/ppp/secret/set');
    }

    public function test_done_attributes_are_returned_for_login_challenge(): void
    {
        [$client, $keep] = $this->clientWithReplies([['!done', '=ret=abcd']]);
        $this->assertSame([['ret' => 'abcd']], $client->command('/login'));
    }

    public function test_fatal_closes_connection(): void
    {
        [$client, $keep] = $this->clientWithReplies([['!fatal', 'bye']]);
        try {
            $client->command('/x');
            $this->fail('expected exception');
        } catch (RouterOsException $e) {
            $this->assertStringContainsString('bye', $e->getMessage());
            $this->assertFalse($client->isConnected());
        }
    }

    public function test_connection_failure_gives_readable_error(): void
    {
        $client = new RouterOsClient('127.0.0.1', 1, 1);
        $this->expectException(RouterOsException::class);
        $this->expectExceptionMessage('Cannot connect');
        $client->connect('a', 'b');
    }
}
