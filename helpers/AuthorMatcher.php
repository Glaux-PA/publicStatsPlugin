<?php

/**
 * @file plugins/generic/publicStats/helpers/AuthorMatcher.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class AuthorMatcher
 * @ingroup plugins_generic_publicStats
 *
 * @brief Decides when two author records belong to the same person.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\helpers;

class AuthorMatcher
{
    public static function withPublicKeys(array $authorMap): array
    {
        $result = [];
        foreach ($authorMap as $key => $entry) {
            if (str_starts_with($key, 'name_email:')) {
                $key = 'author:' . min($entry['ids']);
            }
            $result[$key] = $entry;
        }

        return $result;
    }

    public static function matchName($author): string
    {
        $name = trim($author->getFullName(true, false, $author->getDefaultLocale()));
        if ($name !== '') {
            return $name;
        }

        $names = array_filter(array_map('trim', $author->getFullNames()));
        ksort($names);

        return (string) reset($names);
    }

    public static function createAuthorKey($author): string
    {
        $orcid = $author->getOrcid();
        if (!empty($orcid)) {
            return 'orcid:' . self::normalizeOrcid($orcid);
        }
        
        $name = self::normalizeString(self::matchName($author));
        $emailRaw = $author->getEmail() ?? '';

        if (!empty($emailRaw)) {
            $nameWords = array_filter(
                explode(' ', $name),
                fn($word) => strlen($word) >= 2
            );
            sort($nameWords);
            $nameKey = implode('_', $nameWords);

            $atPos = strpos($emailRaw, '@');
            $emailDomain = $atPos !== false ? substr($emailRaw, $atPos + 1) : $emailRaw;
            $emailKey = preg_replace('/[^a-z0-9]/i', '', mb_strtolower($emailDomain, 'UTF-8'));
            
            return 'name_email:' . $nameKey . '__' . $emailKey;
        }
        
        $nameWords = array_filter(
            explode(' ', $name),
            fn($word) => strlen($word) >= 2
        );
        sort($nameWords);
        $nameKey = implode('_', $nameWords);
        
        return 'name_only:' . $nameKey;
    }

    /**
     * Merge author entries that share the same ORCID but were keyed differently.
     *
     * This handles the case where the same author appears with ORCID in one
     * submission and without ORCID in another, producing different map keys
     * (e.g. 'orcid:0000-...' vs 'name_only:john_doe').
     */
    public static function mergeByOrcid(array $authorMap): array
    {
        $orcidGroups = []; // normalized_orcid => [key1, key2, ...]
        
        foreach ($authorMap as $key => $data) {
            $orcid = $data['orcid'] ?? '';
            if (empty($orcid)) continue;
            
            $normalizedOrcid = self::normalizeOrcid($orcid);
            if (empty($normalizedOrcid)) continue;
            
            $orcidGroups[$normalizedOrcid][] = $key;
        }
        
        foreach ($orcidGroups as $normalizedOrcid => $keys) {
            if (count($keys) <= 1) continue;

            $primaryKey = null;
            foreach ($keys as $k) {
                if (str_starts_with($k, 'orcid:')) {
                    $primaryKey = $k;
                    break;
                }
            }
            if ($primaryKey === null) {
                $primaryKey = $keys[0];
            }
            
            foreach ($keys as $k) {
                if ($k === $primaryKey) continue;
                
                $secondary = $authorMap[$k];
                
                $authorMap[$primaryKey]['ids'] = array_unique(
                    array_merge($authorMap[$primaryKey]['ids'], $secondary['ids'])
                );
                $authorMap[$primaryKey]['submissionIds'] = array_unique(
                    array_merge($authorMap[$primaryKey]['submissionIds'], $secondary['submissionIds'])
                );
                
                if (strlen($secondary['name']) > strlen($authorMap[$primaryKey]['name'])) {
                    $authorMap[$primaryKey]['name'] = $secondary['name'];
                }
                if (empty($authorMap[$primaryKey]['email']) && !empty($secondary['email'])) {
                    $authorMap[$primaryKey]['email'] = $secondary['email'];
                }
                if (empty($authorMap[$primaryKey]['affiliation']) && !empty($secondary['affiliation'])) {
                    $authorMap[$primaryKey]['affiliation'] = $secondary['affiliation'];
                }
                if (empty($authorMap[$primaryKey]['orcid']) && !empty($secondary['orcid'])) {
                    $authorMap[$primaryKey]['orcid'] = $secondary['orcid'];
                }
                
                unset($authorMap[$k]);
            }
        }
        
        return $authorMap;
    }
    
    public static function mergeSimilarAuthorsWithoutEmail(array $authorMap): array
    {
        $noEmailGroups = [];
        $withEmailGroups = [];
        
        foreach ($authorMap as $key => $group) {
            if (str_starts_with($key, 'name_only:')) {
                $noEmailGroups[$key] = $group;
            } else {
                $withEmailGroups[$key] = $group;
            }
        }
        
        $merged = [];
        $processed = [];
        
        foreach ($noEmailGroups as $key1 => $group1) {
            if (in_array($key1, $processed)) continue;
            
            $mergedGroup = $group1;
            
            foreach ($noEmailGroups as $key2 => $group2) {
                if ($key1 === $key2 || in_array($key2, $processed)) continue;
                
                if (self::areNamesSimilar($group1['matchName'], $group2['matchName'])) {
                    $mergedGroup['ids'] = array_merge($mergedGroup['ids'], $group2['ids']);
                    $mergedGroup['submissionIds'] = array_merge($mergedGroup['submissionIds'], $group2['submissionIds']);
                    
                    if (strlen($group2['name']) > strlen($mergedGroup['name'])) {
                        $mergedGroup['name'] = $group2['name'];
                    }
                    
                    if (empty($mergedGroup['affiliation']) && !empty($group2['affiliation'])) {
                        $mergedGroup['affiliation'] = $group2['affiliation'];
                    }
                    if (empty($mergedGroup['orcid']) && !empty($group2['orcid'])) {
                        $mergedGroup['orcid'] = $group2['orcid'];
                    }
                    
                    $processed[] = $key2;
                }
            }
            
            $merged[$key1] = $mergedGroup;
        }
        
        return array_merge($withEmailGroups, $merged);
    }
    
    private static function areNamesSimilar(string $name1, string $name2): bool {
        $words1 = explode(' ', self::normalizeString($name1));
        $words2 = explode(' ', self::normalizeString($name2));

        if (end($words1) !== end($words2)) return false;

        if (reset($words1) !== reset($words2)) return false;

        $similarity = 0;
        similar_text($name1, $name2, $similarity);
        return $similarity > 80;
    }
    
    /**
     * Normalize string for comparison.
     *
     * Strips accents and punctuation, lowercases, and collapses multiple spaces.
     */
    private static function normalizeString(string $text): string
    {
        if (empty($text)) return '';
        
        $text = mb_strtolower($text, 'UTF-8');
        
        $replacements = [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ã' => 'a', 'å' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o', 'õ' => 'o', 'ø' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
            'ñ' => 'n', 'ç' => 'c',
            'ý' => 'y', 'ÿ' => 'y',
            'æ' => 'ae', 'œ' => 'oe'
        ];
        
        $text = strtr($text, $replacements);
        
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
        
        $text = preg_replace('/\s+/', ' ', $text);
        
        return trim($text);
    }


    /**
     * Normalize ORCID to bare ID format (e.g. 0000-0002-1234-5678)
     * Handles full URLs, http/https variants, and bare IDs.
     */
    private static function normalizeOrcid(string $orcid): string
    {
        $orcid = strtolower(trim($orcid));
        $orcid = preg_replace('#^https?://orcid\.org/#', '', $orcid);
        $orcid = preg_replace('#^orcid\.org/#', '', $orcid);
        return trim($orcid, '/');
    }
}
