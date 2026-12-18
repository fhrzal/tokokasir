<?php

declare(strict_types=1);

if ($argc !== 5 || ! in_array($argv[1], ['encrypt', 'decrypt'], true)) {
    fwrite(STDERR, "Penggunaan: php database/snapshots/snapshot.php encrypt|decrypt <file-masuk> <file-keluar> <file-kunci>\n");
    exit(1);
}

[, $action, $inputPath, $outputPath, $keyPath] = $argv;

try {
    $key = base64_decode(trim((string) file_get_contents($keyPath)), true);
    if ($key === false || strlen($key) !== 32) {
        throw new RuntimeException('File kunci snapshot tidak valid.');
    }

    $input = file_get_contents($inputPath);
    if ($input === false) {
        throw new RuntimeException('File masukan tidak dapat dibaca.');
    }

    $version = "TOKOKASIR-SNAPSHOT-1\n";
    $cipher = 'aes-256-gcm';
    $nonceLength = openssl_cipher_iv_length($cipher);
    $tagLength = 16;

    if ($action === 'encrypt') {
        $nonce = random_bytes($nonceLength);
        $encrypted = openssl_encrypt($input, $cipher, $key, OPENSSL_RAW_DATA, $nonce, $tag, $version, $tagLength);
        if ($encrypted === false) {
            throw new RuntimeException('Enkripsi snapshot gagal.');
        }
        $output = $version.$nonce.$tag.$encrypted;
    } else {
        $headerLength = strlen($version);
        $payloadOffset = $headerLength + $nonceLength + $tagLength;
        if (! str_starts_with($input, $version) || strlen($input) <= $payloadOffset) {
            throw new RuntimeException('Format snapshot tidak valid.');
        }
        $nonce = substr($input, $headerLength, $nonceLength);
        $tag = substr($input, $headerLength + $nonceLength, $tagLength);
        $encrypted = substr($input, $payloadOffset);
        $output = openssl_decrypt($encrypted, $cipher, $key, OPENSSL_RAW_DATA, $nonce, $tag, $version);
        if ($output === false) {
            throw new RuntimeException('Dekripsi gagal. Periksa kunci dan file snapshot.');
        }
    }

    $file = fopen($outputPath, 'xb');
    if ($file === false) {
        throw new RuntimeException('File keluaran tidak dapat dibuat atau sudah ada.');
    }
    try {
        $written = fwrite($file, $output);
    } finally {
        fclose($file);
    }
    if ($written !== strlen($output)) {
        unlink($outputPath);
        throw new RuntimeException('File keluaran tidak selesai ditulis.');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
}
