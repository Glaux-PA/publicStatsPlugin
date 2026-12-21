<?php

/**
 * @file PublicStatsSettingsForm.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class PublicStatsSettingsForm
 * @ingroup plugins_generic_publicStats
 *
 * @brief Settings modal form: OpenAlex contact email, primary colour
 *        and the per-subsection visibility toggles.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats;

use PKP\core\PKPString;
use PKP\form\Form;
use PKP\form\validation\FormValidatorPost;
use PKP\form\validation\FormValidatorCSRF;
use PKP\form\validation\FormValidatorEmail;
use PKP\form\validation\FormValidatorRegExp;
use APP\core\Application;
use APP\template\TemplateManager;
use APP\plugins\generic\publicStats\classes\ColorHelper;
use APP\plugins\generic\publicStats\classes\PublicStatsConstants;
use APP\plugins\generic\publicStats\services\EnrichedStatsService;
use APP\plugins\generic\publicStats\services\OpenAlexService;

class PublicStatsSettingsForm extends Form
{
    private PublicStatsPlugin $plugin;

    private const DEFAULT_PRIMARY_COLOR = ColorHelper::DEFAULT_COLOR;

    public function __construct(PublicStatsPlugin $plugin)
    {
        $this->plugin = $plugin;
        parent::__construct($plugin->getTemplateResource('settingsForm.tpl'));

        $this->addCheck(new FormValidatorPost($this));
        $this->addCheck(new FormValidatorCSRF($this));
        $this->addCheck(new FormValidatorEmail($this, 'openAlexEmail', 'optional', 'plugins.generic.publicStats.settings.openAlexEmailInvalid'));
        $this->addCheck(new FormValidatorRegExp($this, 'openAlexApiKey', 'optional', 'plugins.generic.publicStats.settings.openAlexApiKeyInvalid', '/^[\x21-\x7E]{1,255}$/'));
        $this->addCheck(new FormValidatorRegExp($this, 'mapTileUrl', 'optional', 'plugins.generic.publicStats.settings.mapTileUrlInvalid', PublicStatsConstants::MAP_TILE_URL_PATTERN));
    }

    /**
     * @copydoc Form::initData()
     */
    public function initData()
    {
        $contextId = Application::get()->getRequest()->getContext()->getId();

        $this->setData('openAlexEmail', $this->plugin->getSetting($contextId, 'openAlexEmail'));

        $primaryColor = $this->plugin->getSetting($contextId, 'primaryColor');
        $this->setData('primaryColor', $primaryColor ?: self::DEFAULT_PRIMARY_COLOR);

        $this->setData('mapTileUrl', $this->plugin->getSetting($contextId, 'mapTileUrl'));
        $this->setData('mapTileAttribution', $this->plugin->getSetting($contextId, 'mapTileAttribution'));

        $this->setData('enabledSubsections', $this->plugin->getEnabledSubsections($contextId));
    }

    /**
     * @copydoc Form::readInputData()
     */
    public function readInputData()
    {
        $this->readUserVars(['openAlexApiKey', 'removeOpenAlexApiKey', 'openAlexEmail', 'recalculateImpact', 'primaryColor', 'mapTileUrl', 'mapTileAttribution', 'enabledSubsections']);
        $this->setData('openAlexApiKey', trim((string) $this->getData('openAlexApiKey')));
        $this->setData('openAlexEmail', trim((string) $this->getData('openAlexEmail')));
        $this->setData('mapTileUrl', trim((string) $this->getData('mapTileUrl')));
        $this->setData('mapTileAttribution', trim((string) $this->getData('mapTileAttribution')));
    }

    /**
     * @copydoc Form::execute()
     */
    public function execute(...$functionArgs)
    {
        $contextId = Application::get()->getRequest()->getContext()->getId();

        if ($this->getData('removeOpenAlexApiKey')) {
            $this->plugin->updateSetting($contextId, 'openAlexApiKey', '');
        } elseif ($this->getData('openAlexApiKey') !== '') {
            $this->plugin->updateSetting($contextId, 'openAlexApiKey', $this->getData('openAlexApiKey'));
        }

        $this->plugin->updateSetting($contextId, 'openAlexEmail', $this->getData('openAlexEmail'));

        if ($this->getData('recalculateImpact')) {
            OpenAlexService::resetAggregates($contextId);
            app(EnrichedStatsService::class)->forgetWorks($contextId);
        }

        $primaryColor = $this->getData('primaryColor');
        if (empty($primaryColor) || !preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $primaryColor)) {
            $primaryColor = self::DEFAULT_PRIMARY_COLOR;
        }
        $primaryColor = ColorHelper::calculateVariants($primaryColor)['primary'];
        $this->plugin->updateSetting($contextId, 'primaryColor', $primaryColor);

        $this->plugin->updateSetting($contextId, 'mapTileUrl', $this->getData('mapTileUrl'));
        $this->plugin->updateSetting($contextId, 'mapTileAttribution', PKPString::stripUnsafeHtml($this->getData('mapTileAttribution')));

        // Whitelist against known subsections.
        $allSubsections = array_merge(...array_values(array_map('array_keys', PublicStatsConstants::SUBSECTIONS)));
        $submitted = $this->getData('enabledSubsections');
        $enabledSubsections = is_array($submitted)
            ? array_values(array_intersect($submitted, $allSubsections))
            : [];
        $this->plugin->updateSetting($contextId, 'enabledSubsections', $enabledSubsections);
        $this->plugin->updateSetting($contextId, 'knownSubsections', $allSubsections);

        parent::execute(...$functionArgs);
        
        return true;
    }

    /**
     * @copydoc Form::fetch()
     */
    public function fetch($request, $template = null, $display = false)
    {
        $templateMgr = TemplateManager::getManager($request);
        
        $templateMgr->assign([
            'pluginName'       => $this->plugin->getName(),
            'defaultPrimaryColor' => self::DEFAULT_PRIMARY_COLOR,
            'hasOpenAlexApiKey' => (bool) $this->plugin->getSetting($request->getContext()->getId(), 'openAlexApiKey'),
            'openAlexEmail'    => $this->getData('openAlexEmail'),
            'primaryColor'     => $this->getData('primaryColor') ?: self::DEFAULT_PRIMARY_COLOR,
            'mapTileUrl'       => $this->getData('mapTileUrl'),
            'mapTileAttribution' => $this->getData('mapTileAttribution'),
            'enabledSubsections' => $this->getData('enabledSubsections'),
            'sectionGroups'      => PublicStatsConstants::SECTION_GROUPS,
            'subsections'        => PublicStatsConstants::SUBSECTIONS,
        ]);

        return parent::fetch($request, $template, $display);
    }
}