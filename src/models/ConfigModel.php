<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

namespace putyourlightson\sprig\models;

use craft\base\Model;
use craft\helpers\Json;
use putyourlightson\sprig\helpers\Security;

/**
 * @since 3.0.0
 *
 * @property-read string $hashed
 */
class ConfigModel extends Model
{
    public ?string $id = null;
    public ?int $siteId = null;
    public ?string $component = null;
    public ?string $template = null;
    public array $variables = [];
    public ?string $action = null;
    public array $triggerRefreshSources = [];

    /**
     * Returns a hashed, JSON-encoded array of non-empty config attributes.
     */
    public function getHashed(): string
    {
        $attributes = array_filter($this->getAttributes());
        $encoded = Json::encode($attributes);

        return Security::sign($encoded);
    }
}
