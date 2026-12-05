<?php
require_once __DIR__ . '/config.php';

/**
 * Chain = PHP ka "blockchain se baat karne wala qasid".
 * Hum node (RPC) ko JSON bhejte hain: "eth_call" = sirf padhna (free, gas nahi).
 * Jawab hex me aata hai, usay hum yahan decode karte hain.
 *
 * Function selectors (function ke naam ka 4-byte "ID card"):
 */
class Chain {
    const SEL_PRODUCT_COUNT = '0xe0f6ef87'; // productCount()
    const SEL_GET_PRODUCT   = '0xb9db15b4'; // getProduct(uint256)
    const SEL_HIST_COUNT    = '0xafa8880e'; // getHistoryCount(uint256)
    const SEL_HIST_ITEM     = '0x7a5c81e6'; // getHistoryItem(uint256,uint256)

    const STAGES = ['Manufactured', 'With Distributor', 'At Pharmacy', 'Sold'];

    private static function rpc(string $method, array $params) {
        $payload = json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params]);
        // curl ki zaroorat nahi: PHP ka built-in file_get_contents use karte hain
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\n",
            'content' => $payload,
            'timeout' => 20,
            'ignore_errors' => true,
        ]]);
        $res = @file_get_contents(RPC_URL, false, $context);
        if ($res === false) throw new Exception('RPC connection failed (internet ya RPC_URL check karo)');
        $json = json_decode($res, true);
        if (!is_array($json)) throw new Exception('RPC se galat jawab aaya');
        if (isset($json['error'])) throw new Exception($json['error']['message'] ?? 'RPC error');
        return $json['result'];
    }

    private static function call(string $selector, array $uintArgs = []): string {
        $data = $selector;
        foreach ($uintArgs as $n) $data .= str_pad(dechex($n), 64, '0', STR_PAD_LEFT);
        $hex = self::rpc('eth_call', [['to' => CONTRACT_ADDRESS, 'data' => $data], 'latest']);
        return substr($hex, 2); // "0x" hata do
    }

    // --- decode helpers: har "word" 32 bytes = 64 hex characters ---
    private static function word(string $hex, int $i): string { return substr($hex, $i * 64, 64); }
    private static function uint(string $hex, int $i): int { return (int) hexdec(self::word($hex, $i)); }
    private static function addr(string $hex, int $i): string { return '0x' . substr(self::word($hex, $i), 24); }
    private static function str(string $hex, int $i): string {
        $offset = self::uint($hex, $i) * 2;               // string kahan shuru hoti hai
        $len = (int) hexdec(substr($hex, $offset, 64));   // kitni lambi hai
        return hex2bin(substr($hex, $offset + 64, $len * 2));
    }

    public static function productCount(): int {
        return self::uint(self::call(self::SEL_PRODUCT_COUNT), 0);
    }

    public static function getProduct(int $id): array {
        $h = self::call(self::SEL_GET_PRODUCT, [$id]);
        return [
            'id' => self::uint($h, 0),
            'name' => self::str($h, 1),
            'batchNo' => self::str($h, 2),
            'manufacturer' => self::addr($h, 3),
            'currentOwner' => self::addr($h, 4),
            'stage' => self::STAGES[self::uint($h, 5)] ?? 'Unknown',
            'createdAt' => gmdate('c', self::uint($h, 6)),
        ];
    }

    public static function getHistory(int $id): array {
        $count = self::uint(self::call(self::SEL_HIST_COUNT, [$id]), 0);
        $items = [];
        for ($i = 0; $i < $count; $i++) {
            $h = self::call(self::SEL_HIST_ITEM, [$id, $i]);
            $items[] = [
                'stage' => self::STAGES[self::uint($h, 0)] ?? 'Unknown',
                'actor' => self::addr($h, 1),
                'location' => self::str($h, 2),
                'time' => gmdate('c', self::uint($h, 3)),
            ];
        }
        return $items;
    }
}