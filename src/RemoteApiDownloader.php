<?php

namespace IlBronza\DemoDBReplicator;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class RemoteApiDownloader
{
    public function download(array $profile, string $path): string
    {
        $partial = $path . '.partial';
        $output = fopen($partial, 'xb');
        if ($output === false) {
            throw new RuntimeException('Cannot create the downloaded dump.');
        }

        try {
            if (! chmod($partial, 0600)) {
                throw new RuntimeException('Cannot protect the downloaded dump.');
            }

            $accept = extension_loaded('zlib') ? 'application/gzip, application/sql;q=0.9' : 'application/sql';
            $response = Http::withToken($profile['token'])
                ->accept($accept)
                ->withHeaders(['Accept-Encoding' => 'identity'])
                ->connectTimeout(15)
                ->timeout(config('dbreplicator.timeout', 1800))
                ->withOptions(['verify' => true, 'allow_redirects' => false, 'decode_content' => false])
                ->sink($output)
                ->post($profile['url']);

            // Do not include remote response bodies or authorization in exceptions/logs.
            if ($response->status() !== 200) {
                throw new RuntimeException('The production export API returned HTTP ' . $response->status() . '.');
            }

            if (is_resource($output)) {
                if (! fflush($output) || ! fclose($output)) {
                    throw new RuntimeException('Cannot finish writing the downloaded dump.');
                }
            }
            $output = null;
            clearstatcache(true, $partial);
            $size = filesize($partial);
            $checksum = $response->header('X-DBReplicator-SHA256');
            $source = $response->header('X-DBReplicator-Source');
            $expectedSize = $response->header('X-DBReplicator-Size');

            if (! $size || ! ctype_digit($expectedSize) || (string) $size !== $expectedSize
                || ! preg_match('/^[a-f0-9]{64}$/D', $checksum)
                || ! preg_match('/^[a-f0-9]{64}$/D', $source)
                || ! hash_equals($checksum, hash_file('sha256', $partial))) {
                throw new RuntimeException('The downloaded dump is incomplete or its checksum/metadata is invalid.');
            }

            $contentType = strtolower(trim(explode(';', $response->header('Content-Type'), 2)[0]));
            if ($contentType === 'application/gzip') {
                $this->unpackGzip($partial, $path, $size);
            } elseif (! rename($partial, $path)) {
                throw new RuntimeException('Cannot save the verified production dump.');
            }

            return $source;
        } finally {
            if (is_resource($output)) {
                fclose($output);
            }
            if (is_file($partial)) {
                unlink($partial);
            }
        }
    }

    private function unpackGzip(string $archive, string $path, int $size): void
    {
        if (! extension_loaded('zlib')) {
            throw new RuntimeException('PHP zlib is required to decompress the downloaded dump.');
        }

        $partial = $path . '.decoded.partial';
        $output = fopen($partial, 'xb');
        if ($output === false) {
            throw new RuntimeException('Cannot create the decompressed dump.');
        }

        $input = null;
        try {
            if (! chmod($partial, 0600)) {
                throw new RuntimeException('Cannot protect the decompressed dump.');
            }

            $input = fopen($archive, 'rb');
            $inflater = inflate_init(ZLIB_ENCODING_GZIP);
            if ($input === false || $inflater === false) {
                throw new RuntimeException('Cannot open the downloaded gzip dump.');
            }

            while (($chunk = fread($input, 8192)) !== false && $chunk !== '') {
                $sql = @inflate_add($inflater, $chunk);
                if ($sql === false) {
                    throw new RuntimeException('The downloaded gzip dump is invalid.');
                }
                if (fwrite($output, $sql) !== strlen($sql)) {
                    throw new RuntimeException('Cannot write the decompressed dump.');
                }
                if (inflate_get_status($inflater) === ZLIB_STREAM_END) {
                    break;
                }
            }

            if (inflate_get_status($inflater) !== ZLIB_STREAM_END || inflate_get_read_len($inflater) !== $size
                || ! ftell($output)) {
                throw new RuntimeException('The downloaded gzip dump is incomplete, invalid or empty.');
            }

            if (! fflush($output) || ! fclose($output) || ! rename($partial, $path)) {
                throw new RuntimeException('Cannot save the decompressed dump.');
            }
        } finally {
            if (is_resource($input)) {
                fclose($input);
            }
            if (is_resource($output)) {
                fclose($output);
            }
            if (is_file($partial)) {
                unlink($partial);
            }
        }
    }
}
