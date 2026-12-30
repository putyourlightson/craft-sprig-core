<?php

/**
 * Tests the handling of component requests.
 */

use putyourlightson\sprig\helpers\Security;
use putyourlightson\sprig\models\ConfigModel;
use putyourlightson\sprig\Sprig;
use yii\web\BadRequestHttpException;

beforeEach(function() {
    Sprig::bootstrap();
});

test('Get variables', function() {
    Craft::$app->request->setQueryParams([
        'page' => 1,
        '_secret' => 'xyz',
        'sprig:template' => 't',
    ]);

    $variables = Sprig::$core->requests->getVariables();

    expect($variables)
        ->toHaveKey('page', 1);
});

test('Get validated config values in query param', function() {
    Craft::$app->request->setQueryParams([
        'sprig:config' => (new ConfigModel(['template' => '_component']))->getHashed(),
    ]);

    $config = Sprig::$core->requests->getValidatedConfig();

    expect($config)
        ->toBeInstanceOf(ConfigModel::class)
        ->and($config->template)
        ->toBe('_component');
});

test('Craft rejects Sprig signatures as signed redirects', function() {
    $config = new ConfigModel(['variables' => ['search' => 'bicycles']]);
    $signedConfig = $config->getHashed();
    $request = Craft::$app->getRequest();
    $queryParams = $request->getQueryParams();
    $bodyParams = $request->getBodyParams();

    try {
        $request->setQueryParams(['sprig:config' => $signedConfig]);
        $request->setBodyParams([]);
        expect(Sprig::$core->requests->getValidatedConfig()->variables)
            ->toBe($config->variables);

        $redirect = 'entries/123';
        $request->setBodyParams([
            'redirect' => Craft::$app->getSecurity()->hashData($redirect),
        ]);

        expect($request->getValidatedBodyParam('redirect'))->toBe($redirect);

        $signatures = [
            $signedConfig,
            Security::sign('x/y/x'),
            Security::sign('["#component"]'),
        ];

        // Check redirect signatures without invoking the controller or rendering Twig.
        foreach ($signatures as $signature) {
            $request->setBodyParams(['redirect' => $signature]);

            expect(fn() => $request->getValidatedBodyParam('redirect'))
                ->toThrow(BadRequestHttpException::class);
        }
    } finally {
        $request->setQueryParams($queryParams);
        $request->setBodyParams($bodyParams);
    }
});

test('Get validated config with signed action and refresh sources', function() {
    Craft::$app->request->setQueryParams([
        'sprig:config' => (new ConfigModel())->getHashed(),
        'sprig:action' => Security::sign('x/y/x'),
        'sprig:triggerRefreshSources' => Security::sign('["#component"]'),
    ]);

    $config = Sprig::$core->requests->getValidatedConfig();

    expect($config->action)->toBe('x/y/x')
        ->and($config->triggerRefreshSources)->toBe(['#component']);
});

test('Rejects legacy Sprig signatures', function(string $field, string $payload) {
    $params = ['sprig:config' => (new ConfigModel())->getHashed()];
    $params[$field] = Craft::$app->getSecurity()->hashData($payload);
    Craft::$app->request->setQueryParams($params);

    expect(fn() => Sprig::$core->requests->getValidatedConfig())
        ->toThrow(BadRequestHttpException::class, 'Submitted data was tampered.');
})->with([
    'config' => ['sprig:config', '{}'],
    'action' => ['sprig:action', 'x/y/x'],
    'refresh sources' => ['sprig:triggerRefreshSources', '["#component"]'],
]);

test('Get default cache duration', function() {
    Craft::$app->getRequest()->getHeaders()->set('S-Cache', 'true');

    expect(Sprig::$core->requests->getCacheDuration())
        ->toBe(Sprig::$core->requests::DEFAULT_CACHE_DURATION);
});

test('Get cache duration provided an integer', function() {
    Craft::$app->getRequest()->getHeaders()->set('S-Cache', 10);

    expect(Sprig::$core->requests->getCacheDuration())
        ->toBe(10);
});

test('Get cache duration provided a decimal', function() {
    Craft::$app->getRequest()->getHeaders()->set('S-Cache', 10.2);

    expect(Sprig::$core->requests->getCacheDuration())
        ->toBe(10);
});

test('Get cache duration when false', function() {
    Craft::$app->getRequest()->getHeaders()->set('S-Cache', false);

    expect(Sprig::$core->requests->getCacheDuration())
        ->toBe(0);
});

test('Get cache duration provided a negative value', function() {
    Craft::$app->getRequest()->getHeaders()->set('S-Cache', -10);

    expect(Sprig::$core->requests->getCacheDuration())
        ->toBe(0);
});

test('Get registered HTML', function() {
    Sprig::$core->requests->registerHtml('xyz', 'swap:selector');

    expect(Sprig::$core->requests->getRegisteredHtml())
        ->toContain('swap-oob="swap:selector"')
        ->toContain('xyz');
});

test('Get registered HTML includes registered JS', function() {
    Sprig::$core->requests->registerJs('xyz');

    expect(Sprig::$core->requests->getRegisteredHtml())
        ->toContain('swap-oob="beforeend:body"')
        ->toContain('xyz');
});

test('Validate data', function() {
    $data = Security::sign('xyz') . 'abc';

    Sprig::$core->requests->validateData($data);
})->throws(BadRequestHttpException::class);
