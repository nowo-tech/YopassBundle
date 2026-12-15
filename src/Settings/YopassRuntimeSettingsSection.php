<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Settings;

use Nowo\InstanceSettingsBundle\Section\AbstractSettingsSection;
use Nowo\InstanceSettingsBundle\Section\SettingField;
use Nowo\YopassBundle\YopassBundle;
use Symfony\Component\Validator\Constraints\Range;

/**
 * The `yopass` Instance Settings section (REQ-RUNTIME-004): the runtime settings of {@see YopassSettings} that may come
 * from the database. Registered only with `runtime_settings.source: instance_settings`. A field left empty keeps the
 * configured value ({@see InstanceSettingsYopassConfigProvider}). The constraints match the clamp of {@see YopassConfig}.
 */
final class YopassRuntimeSettingsSection extends AbstractSettingsSection
{
    /**
     * `yopass`.
     */
    public function getName(): string
    {
        return YopassSettings::SECTION;
    }

    /**
     * Title key.
     */
    public function getLabel(): string
    {
        return 'settings.yopass.label';
    }

    /**
     * Translation domain of the bundle.
     */
    public function getTranslationDomain(): string
    {
        return YopassBundle::TRANSLATION_DOMAIN;
    }

    /**
     * Intro key.
     */
    public function getIntro(): string
    {
        return 'settings.yopass.intro';
    }

    /**
     * UiKit icon.
     */
    public function getIcon(): string
    {
        return 'tabler:share';
    }

    /**
     * Fields in form order.
     *
     * @return iterable<SettingField>
     */
    public function getFields(): iterable
    {
        yield SettingField::int(YopassSettings::LIST_PAGE_SIZE, null, 'settings.yopass.list_page_size', constraints: [new Range(min: YopassConfig::MIN_LIST_PAGE_SIZE, max: YopassConfig::MAX_LIST_PAGE_SIZE)]);
    }
}
