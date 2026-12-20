<?php

/**
 * @file plugins/generic/publicStats/helpers/StatsAggregationHelper.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class StatsAggregationHelper
 * @ingroup plugins_generic_publicStats
 *
 * @brief Aggregates statistics by entity (sections, issues, etc.).
 *
 * Shared downloads/views/total accumulation logic for the per-entity services.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\helpers;

class StatsAggregationHelper
{
    public static function aggregate(
        iterable $downloadRecords,
        iterable $viewRecords,
        array $submissionToEntity,
        array $entities
    ): array {
        $stats = [];
        foreach (['downloads' => $downloadRecords, 'views' => $viewRecords] as $metric => $records) {
            foreach ($records as $record) {
                $submissionId = (int) ($record->submission_id ?? 0);
                $entityId = $submissionToEntity[$submissionId] ?? null;
                if ($entityId === null || !isset($entities[$entityId])) {
                    continue;
                }

                $stats[$entityId] ??= ['info' => $entities[$entityId], 'downloads' => 0, 'views' => 0, 'submissions' => []];
                $stats[$entityId][$metric] += (int) ($record->metric ?? 0);
                $stats[$entityId]['submissions'][$submissionId] = true;
            }
        }

        $results = [];
        foreach ($stats as $entry) {
            $results[] = array_merge($entry['info'], [
                'downloads' => $entry['downloads'],
                'views' => $entry['views'],
                'total' => $entry['downloads'] + $entry['views'],
                'articleCount' => count($entry['submissions']),
            ]);
        }

        usort($results, fn($a, $b) => $b['total'] <=> $a['total']);

        return $results;
    }

    public static function sortByName(array &$items, string $key): void
    {
        $collator = class_exists(\Collator::class) ? new \Collator(\PKP\facades\Locale::getLocale()) : null;
        usort($items, fn($a, $b) => $collator
            ? $collator->compare(trim((string) $a[$key]), trim((string) $b[$key]))
            : strcmp(trim((string) $a[$key]), trim((string) $b[$key])));
    }
}
