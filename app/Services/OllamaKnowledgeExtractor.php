<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OllamaKnowledgeExtractor
{
    private const ALLOWED_CATEGORIES = [
        'Ritual',
        'Kuliner',
        'Gotong Royong',
        'Kesenian',
        'Tradisi Lisan',
        'Kerajinan',
    ];

    public function extract($narasi): array
    {
        $judul = is_object($narasi)
            ? ($narasi->judul_narasi ?? $narasi->judul ?? $narasi->name ?? 'Narasi Budaya Bengkulu')
            : 'Narasi Budaya Bengkulu';

        $isiNarasi = is_object($narasi)
            ? ($narasi->isi_narasi ?? $narasi->narasi ?? '')
            : (string) $narasi;

        $lokasiDefault = is_object($narasi)
            ? ($narasi->lokasi_penelitian ?? 'Bengkulu')
            : 'Bengkulu';

        $sumberDefault = is_object($narasi)
            ? ($narasi->nama_sumber ?? null)
            : null;

        $kategoriList = implode(', ', self::ALLOWED_CATEGORIES);

        $prompt = "Bertindaklah sebagai peneliti budaya dan dokumentator warisan budaya Bengkulu yang teliti. "
            . "Ekstrak informasi HANYA berdasarkan fakta yang tersurat atau tersirat secara wajar pada teks narasi berikut, tanpa mengarang fakta baru. "
            . "Kembalikan HANYA satu objek JSON valid dengan TEPAT 10 kunci berikut:\n"
            . "{\n"
            . "  \"name\": \"string\",\n"
            . "  \"category\": \"string\",\n"
            . "  \"description\": \"string\",\n"
            . "  \"practice\": \"string\",\n"
            . "  \"cultural_term\": \"string\",\n"
            . "  \"community\": \"string\",\n"
            . "  \"people\": \"string\",\n"
            . "  \"location\": \"string\",\n"
            . "  \"time\": \"string\",\n"
            . "  \"meaning\": \"string\"\n"
            . "}\n\n"
            . "Aturan setiap kunci:\n"
            . "- name: Judul atau nama budaya yang ringkas dan akurat.\n"
            . "- category: Pilih HANYA salah satu dari [{$kategoriList}].\n"
            . "- description: Ringkasan deskriptif yang akurat dari isi narasi (jangan pakai kalimat placeholder seperti 'Ringkasan deskripsi lengkap budaya tersebut').\n"
            . "- practice: Uraian praktik atau tata cara kegiatan budaya; jika tidak disebutkan, isi \"Tidak ada praktik khusus\".\n"
            . "- cultural_term: Istilah khas daerah/bahasa lokal dari narasi; jika tidak ada, isi \"-\".\n"
            . "- community: Kelompok atau komunitas masyarakat terkait; jika tidak ada, isi \"-\".\n"
            . "- people: Tokoh, pelaku, atau peran terkait; jika tidak ada, isi \"-\".\n"
            . "- location: Lokasi spesifik yang disebut (atau gunakan \"{$lokasiDefault}\" jika tidak disebut spesifik).\n"
            . "- time: Waktu atau periode pelaksanaan; jika tidak disebut, isi \"-\".\n"
            . "- meaning: Makna, tujuan, atau nilai yang terkandung dalam narasi; jika tidak disebut, isi \"-\".\n\n"
            . "Judul Narasi Sumber: {$judul}\n"
            . ($sumberDefault ? "Sumber/Referensi: {$sumberDefault}\n" : '')
            . "Isi Narasi Mentah:\n\"{$isiNarasi}\"\n";

        try {
            $response = Http::timeout(120)->post('http://localhost:11434/api/generate', [
                'model' => 'gemma:2b',
                'prompt' => $prompt,
                'format' => 'json',
                'stream' => false,
                'options' => [
                    'temperature' => 0.2,
                ],
            ]);

            if ($response->failed()) {
                throw new RuntimeException('Ollama lokal gagal merespons.');
            }

            $result =$response->json();
            $textOutput =$result['response'] ?? null;

            if (!$textOutput) {
                throw new RuntimeException('Respon dari Ollama kosong.');
            }

            $textOutput = trim((string) $textOutput);$textOutput = preg_replace('/^```json\s*/i', '', $textOutput);
            $textOutput = preg_replace('/^```\s*/', '', $textOutput);$textOutput = preg_replace('/\s*```$/', '', $textOutput);

            if (preg_match('/\{[\s\S]*\}/', $textOutput, $matches)) {
                $textOutput = $matches[0];
            }

            $hasil = json_decode($textOutput, true);

            if (!is_array($hasil)) {
                $cleaned = preg_replace('/[\x00-\x1F\x7F-\x9F]/u', '', $textOutput);
                $hasil = json_decode($cleaned, true);
            }

            if (!is_array($hasil)) {
                throw new RuntimeException('Format JSON dari Ollama tidak valid.');
            }

            return $this->normalizeAttributes($hasil, $judul, $isiNarasi, $lokasiDefault);
        } catch (\Throwable $e) {
            throw new RuntimeException('Gagal mengekstrak via Ollama: ' . $e->getMessage(), 0, $e);
        }
    }

    private function normalizeAttributes(array $raw, string $judul, string $isiNarasi, string $lokasiDefault): array
    {
        $flatten = function ($val, string $fallback): string {
            if (is_array($val)) {
                $parts = array_values(array_filter(array_map(function ($item) {
                    if (is_scalar($item)) {
                        return trim((string) $item);
                    }
                    return '';
                }, $val), fn ($s) => $s !== ''));

                return $parts !== [] ? implode('; ', $parts) : $fallback;
            }

            if ($val === null) {
                return $fallback;
            }

            $str = trim((string) $val);
            return $str !== '' ? $str : $fallback;
        };

        $categoryRaw = $flatten($raw['category'] ?? null, 'Tradisi Lisan');
        $category = 'Tradisi Lisan';
        foreach (self::ALLOWED_CATEGORIES as $allowed) {
            if (strcasecmp($categoryRaw, $allowed) === 0) {
                $category = $allowed;
                break;
            }
        }

        $description = $flatten($raw['description'] ?? null, $isiNarasi);
        if (stripos($description, 'Ringkasan deskripsi lengkap budaya tersebut') !== false) {
            $description = $isiNarasi;
        }

        return [
            'name'          => $flatten($raw['name'] ?? null, $judul),
            'category'      => $category,
            'description'   => $description,
            'practice'      => $flatten($raw['practice'] ?? null, 'Tidak ada praktik khusus'),
            'cultural_term' => $flatten($raw['cultural_term'] ?? null, '-'),
            'community'     => $flatten($raw['community'] ?? null, '-'),
            'people'        => $flatten($raw['people'] ?? null, '-'),
            'location'      => $flatten($raw['location'] ?? null, $lokasiDefault),
            'time'          => $flatten($raw['time'] ?? null, '-'),
            'meaning'       => $flatten($raw['meaning'] ?? null, '-'),
        ];
    }
}