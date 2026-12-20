<?php

/**
 * @file plugins/generic/publicStats/controllers/traits/EditorialStatsTrait.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief Trait providing editorial workflow HTTP endpoints.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\controllers\traits;

use PKP\core\PKPRequest;
use APP\plugins\generic\publicStats\classes\InputValidator;
use APP\plugins\generic\publicStats\classes\PublicStatsConstants;

trait EditorialStatsTrait
{
    public function editorial(array $args, PKPRequest $request): void
    {
        $range = $this->getDateRanges(InputValidator::validateYear($request->getUserVar('year')));
        $this->respond(
            $request,
            'editorial-submissions',
            fn(int $contextId) => $this->editorialService->getStats($contextId, $range['start'], $range['end']),
            "editorial_{$range['start']}_{$range['end']}"
        );
    }

    public function editorialAnnual(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            ['editorial-annual', 'rejection-rate'],
            fn(int $contextId) => $this->editorialService->getAnnualStats($contextId),
            'editorial_annual'
        );
    }

    public function firstDecision(array $args, PKPRequest $request): void
    {
        $range = $this->getDateRanges(InputValidator::validateYear($request->getUserVar('year')));
        $this->respond(
            $request,
            'first-decision-stats',
            fn(int $contextId) => $this->decisionService->getFirstDecisionStats($contextId, $range['start'], $range['end']),
            "first_decision_{$range['start']}_{$range['end']}",
            PublicStatsConstants::CACHE_TTL_INTERNAL * 2
        );
    }

    public function acceptancePublication(array $args, PKPRequest $request): void
    {
        $range = $this->getDateRanges(InputValidator::validateYear($request->getUserVar('year')));
        $this->respond(
            $request,
            'acceptance-publication-stats',
            fn(int $contextId) => $this->decisionService->getAcceptancePublicationStats($contextId, $range['start'], $range['end'], $request),
            "acceptance_publication_{$range['start']}_{$range['end']}",
            PublicStatsConstants::CACHE_TTL_INTERNAL * 2
        );
    }
}
