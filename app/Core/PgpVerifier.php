<?php

namespace App\Core;

use Exception;

use function chr;
use function defined;
use function ord;
use function strlen;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * PgpVerifier — Pure PHP OpenPGP Ed25519 Clearsigned Signature Verification
 *
 * Uses PHP's built-in sodium extension (bundled since PHP 7.2) to verify
 * PGP clearsigned messages with Ed25519 keys.
 *
 * No exec(), shell_exec(), gnupg extension, or any external dependencies needed.
 *
 * Supports:
 *  - Ed25519 (EdDSA, algorithm 22) public keys
 *  - SHA-256 and SHA-512 hash algorithms
 *  - v4 signature packets
 *  - Clearsigned message format (RFC 4880 §7)
 *
 * Architectural Role: Cryptographic Security & Two-Factor Authentication
 * Upstream Callers:
 *   - `App\Services\Auth\LoginService`: Challenge verification for high-privilege PGP 2FA logins.
 *   - `ApiAuthController`: PGP challenge-response validation.
 * Downstream Dependencies:
 *   - PHP ext-sodium (`sodium_crypto_sign_verify_detached`).
 */
class PgpVerifier
{
    /**
     * Verify a PGP clearsigned message against an armored public key.
     *
     * @param string $clearsignedMessage  The full clearsigned text (BEGIN PGP SIGNED MESSAGE ... END PGP SIGNATURE)
     * @param string $armoredPublicKey    The ASCII-armored PGP public key
     * @return array ['valid' => bool, 'text' => string|null, 'error' => string|null]
     */
    public static function verifyClearsigned(string $clearsignedMessage, string $armoredPublicKey): array
    {
        // 0. Check sodium availability
        if (!function_exists('sodium_crypto_sign_verify_detached')) {
            return ['valid' => false, 'text' => null, 'error' => 'PHP sodium extension is not available'];
        }

        // 1. Extract the raw 32-byte Ed25519 public key from armored key block
        $pubkey = self::extractEd25519PublicKey($armoredPublicKey);
        if (!$pubkey) {
            return ['valid' => false, 'text' => null, 'error' => 'Failed to extract Ed25519 public key from armored key'];
        }

        // 2. Parse the clearsigned message into text + signature armor
        $parsed = self::parseClearsigned($clearsignedMessage);
        if (!$parsed) {
            return ['valid' => false, 'text' => null, 'error' => 'Failed to parse clearsigned message format'];
        }

        // 3. Dearmor the signature block into raw binary packets
        $sigPacketData = self::dearmor($parsed['signature_armor']);
        if (!$sigPacketData) {
            return ['valid' => false, 'text' => null, 'error' => 'Failed to decode signature armor'];
        }

        // 4. Parse the signature packet to extract hash algo, trailer, and Ed25519 sig
        $sig = self::parseSignaturePacket($sigPacketData);
        if (!$sig) {
            return ['valid' => false, 'text' => null, 'error' => 'Failed to parse OpenPGP signature packet'];
        }

        // 5. Determine hash algorithm
        $hashAlgo = self::getHashAlgoName($sig['hash_algo']);
        if (!$hashAlgo) {
            return ['valid' => false, 'text' => null, 'error' => 'Unsupported hash algorithm ID: ' . $sig['hash_algo']];
        }

        // 6. Compute the hash over signed text + signature trailer
        //    Per RFC 4880 §5.2.4: strip trailing whitespace from each line, use \r\n
        $lines = explode("\n", $parsed['text']);
        $processedLines = [];
        foreach ($lines as $line) {
            $processedLines[] = rtrim($line, " \t\r");
        }
        $signedText = implode("\r\n", $processedLines);

        $ctx = hash_init($hashAlgo);
        hash_update($ctx, $signedText);
        // Append the hashed portion of the signature packet (the "trailer")
        hash_update($ctx, $sig['trailer']);
        // Append the final trailer: v4 marker + 0xFF + 4-byte big-endian length
        $trailerLen = strlen($sig['trailer']);
        hash_update($ctx, "\x04\xFF");
        hash_update($ctx, pack('N', $trailerLen));
        $hash = hash_final($ctx, true);

        // 7. Check hash prefix (first 2 bytes of hash must match sig's hash_prefix)
        if (substr($hash, 0, 2) !== $sig['hash_prefix']) {
            return ['valid' => false, 'text' => null, 'error' => 'Hash prefix mismatch — signature does not match this text/key combination'];
        }

        // 8. Verify the Ed25519 signature using sodium
        try {
            $valid = sodium_crypto_sign_verify_detached($sig['ed25519_sig'], $hash, $pubkey);
            return [
                'valid' => $valid,
                'text'  => $parsed['text'],
                'error' => $valid ? null : 'Ed25519 signature verification failed'
            ];
        } catch (Exception $e) {
            return ['valid' => false, 'text' => null, 'error' => 'Sodium verification exception: ' . $e->getMessage()];
        }
    }

    // ─── Armor Handling ──────────────────────────────────────────────────

    /**
     * Decode ASCII-armored PGP data to binary.
     * Strips headers, CRC24 checksum line, and base64-decodes the body.
     */
    private static function dearmor(string $armored): ?string
    {
        $lines = explode("\n", trim($armored));
        $dataLines = [];
        $inBody = false;
        $pastHeaders = false;

        foreach ($lines as $line) {
            $line = rtrim($line, "\r");

            if (strpos($line, '-----BEGIN') === 0) {
                $inBody = true;
                $pastHeaders = false;
                continue;
            }
            if (strpos($line, '-----END') === 0) {
                break;
            }
            if (!$inBody) {
                continue;
            }

            // Skip armor header lines (e.g., "Comment:", "Hash:", "Version:")
            if (!$pastHeaders) {
                if (preg_match('/^[A-Za-z]+:/', $line)) {
                    continue;
                }
                if (trim($line) === '') {
                    $pastHeaders = true;
                    continue;
                }
            }

            // CRC24 checksum line starts with '=' and is exactly 5 chars (= + 4 base64)
            if (preg_match('/^=[A-Za-z0-9+\/]{4}$/', trim($line))) {
                continue;
            }

            $dataLines[] = trim($line);
        }

        if (empty($dataLines)) {
            return null;
        }

        $data = base64_decode(implode('', $dataLines), true);
        return ($data !== false && strlen($data) > 0) ? $data : null;
    }

    // ─── Clearsigned Message Parsing ─────────────────────────────────────

    /**
     * Parse a PGP clearsigned message into its text body and signature armor.
     *
     * @return array|null ['text' => string, 'signature_armor' => string]
     */
    private static function parseClearsigned(string $message): ?array
    {
        // Find the boundary between text and signature
        $sigStart = strpos($message, '-----BEGIN PGP SIGNATURE-----');
        if ($sigStart === false) {
            return null;
        }

        $textPart = substr($message, 0, $sigStart);
        $sigPart  = substr($message, $sigStart);

        // Extract text: skip "-----BEGIN PGP SIGNED MESSAGE-----" and header lines
        $lines = explode("\n", $textPart);
        $headersPassed = false;
        $textLines = [];

        foreach ($lines as $line) {
            $line = rtrim($line, "\r");

            if (!$headersPassed) {
                if (strpos($line, '-----BEGIN PGP SIGNED MESSAGE-----') === 0) {
                    continue;
                }
                if (preg_match('/^[A-Za-z]+:/', $line)) {
                    continue;
                }
                if (trim($line) === '') {
                    $headersPassed = true;
                    continue;
                }
            }

            if ($headersPassed) {
                // Dash-unescape: "- " prefix is removed (RFC 4880 §7.1)
                if (strpos($line, '- ') === 0) {
                    $line = substr($line, 2);
                }
                $textLines[] = $line;
            }
        }

        // Remove trailing empty lines (the blank line before -----BEGIN PGP SIGNATURE-----)
        while (!empty($textLines) && trim(end($textLines)) === '') {
            array_pop($textLines);
        }

        if (empty($textLines)) {
            return null;
        }

        return [
            'text'            => implode("\n", $textLines),
            'signature_armor' => trim($sigPart)
        ];
    }

    // ─── OpenPGP Public Key Extraction ───────────────────────────────────

    /**
     * Extract the raw 32-byte Ed25519 public key from an armored PGP key block.
     */
    private static function extractEd25519PublicKey(string $armored): ?string
    {
        $data = self::dearmor($armored);
        if (!$data) {
            return null;
        }

        $offset = 0;
        $len = strlen($data);

        while ($offset < $len) {
            $parsed = self::readPacket($data, $offset);
            if (!$parsed) {
                break;
            }

            // Tag 6 = Public Key primary, Tag 14 = Public Subkey
            if ($parsed['tag'] === 6 || $parsed['tag'] === 14) {
                $key = self::parsePublicKeyPacket($parsed['body']);
                if ($key) {
                    return $key;
                }
            }

            $offset = $parsed['next_offset'];
        }

        return null;
    }

    /**
     * Parse a public key packet body to extract the raw Ed25519 key (32 bytes).
     */
    private static function parsePublicKeyPacket(string $body): ?string
    {
        if (strlen($body) < 6) {
            return null;
        }

        $offset = 0;
        $version = ord($body[$offset++]);

        if ($version === 4) {
            $offset += 4; // skip creation timestamp (4 bytes)
            $algo = ord($body[$offset++]);

            // Algorithm 22 = EdDSA (RFC 6637 / draft-ietf-openpgp-rfc4880bis)
            if ($algo === 22) {
                // Read OID: 1 byte length + OID bytes
                $oidLen = ord($body[$offset++]);
                $oid = substr($body, $offset, $oidLen);
                $offset += $oidLen;

                // Ed25519 OID: 1.3.6.1.4.1.11591.15.1
                $ed25519Oid = hex2bin('2B06010401DA470F01');
                if ($oid !== $ed25519Oid) {
                    return null;
                }

                // Public key is stored as an MPI
                $mpi = self::readMPI($body, $offset);
                if (!$mpi) {
                    return null;
                }

                $keyData = $mpi['data'];

                // Ed25519 public key: OpenPGP prepends 0x40 prefix byte
                if (strlen($keyData) === 33 && ord($keyData[0]) === 0x40) {
                    return substr($keyData, 1, 32);
                }
                if (strlen($keyData) === 32) {
                    return $keyData;
                }
                return null;
            }

            // Algorithm 27 = Ed25519 (RFC 9580 native)
            if ($algo === 27) {
                return substr($body, $offset, 32);
            }
        }

        return null;
    }

    // ─── OpenPGP Signature Parsing ───────────────────────────────────────

    /**
     * Find and parse the first signature packet (tag 2) from binary packet data.
     */
    private static function parseSignaturePacket(string $data): ?array
    {
        $offset = 0;
        $len = strlen($data);

        while ($offset < $len) {
            $parsed = self::readPacket($data, $offset);
            if (!$parsed) {
                break;
            }

            if ($parsed['tag'] === 2) {
                return self::parseSigBody($parsed['body']);
            }

            $offset = $parsed['next_offset'];
        }

        return null;
    }

    /**
     * Parse a v4 signature packet body.
     *
     * @return array|null ['hash_algo', 'trailer', 'hash_prefix', 'ed25519_sig']
     */
    private static function parseSigBody(string $body): ?array
    {
        if (strlen($body) < 10) {
            return null;
        }

        $offset = 0;
        $version = ord($body[$offset++]);
        if ($version !== 4) {
            return null;
        }

        $sigType  = ord($body[$offset++]);
        $pubAlgo  = ord($body[$offset++]);
        $hashAlgo = ord($body[$offset++]);

        // Hashed subpackets area
        if ($offset + 2 > strlen($body)) {
            return null;
        }
        $hashedLen = (ord($body[$offset]) << 8) | ord($body[$offset + 1]);
        $offset += 2;

        if ($offset + $hashedLen > strlen($body)) {
            return null;
        }
        $hashedSubpackets = substr($body, $offset, $hashedLen);
        $offset += $hashedLen;

        // Build the trailer (hashed portion used in hash computation)
        // = version(1) + sigType(1) + pubAlgo(1) + hashAlgo(1) + hashedLen(2) + hashedSubpackets
        $trailer = chr($version) . chr($sigType) . chr($pubAlgo) . chr($hashAlgo);
        $trailer .= pack('n', $hashedLen) . $hashedSubpackets;

        // Unhashed subpackets area (skip)
        if ($offset + 2 > strlen($body)) {
            return null;
        }
        $unhashedLen = (ord($body[$offset]) << 8) | ord($body[$offset + 1]);
        $offset += 2;
        $offset += $unhashedLen;

        // Hash prefix: first 2 bytes of the hash for quick rejection
        if ($offset + 2 > strlen($body)) {
            return null;
        }
        $hashPrefix = substr($body, $offset, 2);
        $offset += 2;

        // EdDSA signature: two MPIs (r, s) — each 32 bytes for Ed25519
        $rMpi = self::readMPI($body, $offset);
        if (!$rMpi) {
            return null;
        }
        $offset = $rMpi['next_offset'];

        $sMpi = self::readMPI($body, $offset);
        if (!$sMpi) {
            return null;
        }

        // Pad r and s to exactly 32 bytes each (left-pad with zeros)
        $r = str_pad($rMpi['data'], 32, "\x00", STR_PAD_LEFT);
        $s = str_pad($sMpi['data'], 32, "\x00", STR_PAD_LEFT);

        return [
            'hash_algo'   => $hashAlgo,
            'trailer'     => $trailer,
            'hash_prefix' => $hashPrefix,
            'ed25519_sig' => "$r$s", // 64 bytes total
        ];
    }

    // ─── Low-level OpenPGP Packet Reading ────────────────────────────────

    /**
     * Read a single OpenPGP packet from binary data at the given offset.
     *
     * @return array|null ['tag', 'body', 'next_offset']
     */
    private static function readPacket(string $data, int $offset): ?array
    {
        if ($offset >= strlen($data)) {
            return null;
        }

        $header = ord($data[$offset++]);
        if (($header & 0x80) === 0) {
            return null;
        } // Not a valid packet header

        if ($header & 0x40) {
            // ── New-format packet ──
            $tag = $header & 0x3F;

            if ($offset >= strlen($data)) {
                return null;
            }
            $firstOctet = ord($data[$offset++]);

            if ($firstOctet < 192) {
                $bodyLen = $firstOctet;
            } elseif ($firstOctet < 224) {
                if ($offset >= strlen($data)) {
                    return null;
                }
                $secondOctet = ord($data[$offset++]);
                $bodyLen = (($firstOctet - 192) << 8) + $secondOctet + 192;
            } elseif ($firstOctet === 255) {
                if ($offset + 4 > strlen($data)) {
                    return null;
                }
                $bodyLen = (ord($data[$offset]) << 24) | (ord($data[$offset + 1]) << 16) |
                    (ord($data[$offset + 2]) << 8) | ord($data[$offset + 3]);
                $offset += 4;
            } else {
                // Partial body length — not supported
                return null;
            }
        } else {
            // ── Old-format packet ──
            $tag = ($header >> 2) & 0x0F;
            $lengthType = $header & 0x03;

            if ($lengthType === 0) {
                if ($offset >= strlen($data)) {
                    return null;
                }
                $bodyLen = ord($data[$offset++]);
            } elseif ($lengthType === 1) {
                if ($offset + 2 > strlen($data)) {
                    return null;
                }
                $bodyLen = (ord($data[$offset]) << 8) | ord($data[$offset + 1]);
                $offset += 2;
            } elseif ($lengthType === 2) {
                if ($offset + 4 > strlen($data)) {
                    return null;
                }
                $bodyLen = (ord($data[$offset]) << 24) | (ord($data[$offset + 1]) << 16) |
                    (ord($data[$offset + 2]) << 8) | ord($data[$offset + 3]);
                $offset += 4;
            } else {
                // Indeterminate length — read rest of data
                $bodyLen = strlen($data) - $offset;
            }
        }

        if ($offset + $bodyLen > strlen($data)) {
            return null;
        }

        return [
            'tag'         => $tag,
            'body'        => substr($data, $offset, $bodyLen),
            'next_offset' => $offset + $bodyLen
        ];
    }

    /**
     * Read an OpenPGP MPI (Multi-Precision Integer) from binary data.
     *
     * @return array|null ['data' => string (big-endian bytes), 'next_offset' => int]
     */
    private static function readMPI(string $data, int $offset): ?array
    {
        if ($offset + 2 > strlen($data)) {
            return null;
        }

        $bitCount = (ord($data[$offset]) << 8) | ord($data[$offset + 1]);
        $offset += 2;

        $byteCount = (int) ceil($bitCount / 8);
        if ($byteCount === 0) {
            return ['data' => "\x00", 'next_offset' => $offset];
        }

        if ($offset + $byteCount > strlen($data)) {
            return null;
        }

        return [
            'data'        => substr($data, $offset, $byteCount),
            'next_offset' => $offset + $byteCount
        ];
    }

    // ─── Hash Algorithm Mapping ──────────────────────────────────────────

    /**
     * Map OpenPGP hash algorithm ID to PHP hash name.
     */
    private static function getHashAlgoName(int $algo): ?string
    {
        return [
            2  => 'sha1',
            8  => 'sha256',
            9  => 'sha384',
            10 => 'sha512',
            11 => 'sha224',
        ][$algo] ?? null;
    }
}
