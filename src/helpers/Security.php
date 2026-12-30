<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

namespace putyourlightson\sprig\helpers;

use Craft;
use yii\web\BadRequestHttpException;

/**
 * @internal
 */
final class Security
{
    private const KEY_INFO = 'putyourlightson/sprig';

    public static function sign(string $data): string
    {
        return Craft::$app->getSecurity()->hashData($data, self::getKey());
    }

    public static function validate(mixed $data): string
    {
        $value = is_string($data) ? Craft::$app->getSecurity()->validateData($data, self::getKey()) : false;
        if ($value === false) {
            throw new BadRequestHttpException('Submitted data was tampered.');
        }

        return $value;
    }

    private static function getKey(): string
    {
        // Keep Sprig's signing key separate from the key Craft uses for redirects.
        return hash_hkdf('sha256', Craft::$app->getConfig()->getGeneral()->securityKey, 32, self::KEY_INFO);
    }
}
