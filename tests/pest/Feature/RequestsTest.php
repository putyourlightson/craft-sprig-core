<?php

/**
 * Tests the handling of component requests.
 */

use putyourlightson\sprig\helpers\Security;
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
        'sprig:template' => Security::sign('_component'),
    ]);

    $template = Sprig::$core->requests->getValidatedParam('sprig:template');

    expect($template)
        ->toBe('_component');
});

test('Get validated config action value in body param', function() {
    Craft::$app->request->setQueryParams([
        'sprig:action' => Security::sign('x/y/x'),
    ]);

    $action = Sprig::$core->requests->getValidatedParam('sprig:action');

    expect($action)
        ->toBe('x/y/x');
});

test('Rejects legacy Sprig request signatures', function() {
    Craft::$app->getRequest()->setQueryParams([
        'sprig:template' => Craft::$app->getSecurity()->hashData('_component'),
        'sprig:variables' => ['search' => Craft::$app->getSecurity()->hashData('bicycles')],
    ]);

    expect(fn() => Sprig::$core->requests->getValidatedParam('sprig:template'))
        ->toThrow(BadRequestHttpException::class, 'Submitted data was tampered.');
    expect(fn() => Sprig::$core->requests->getValidatedParamValues('sprig:variables'))
        ->toThrow(BadRequestHttpException::class, 'Submitted data was tampered.');
});

test('Craft rejects a signed Sprig variable as a redirect', function() {
    $request = Craft::$app->getRequest();
    $queryParams = $request->getQueryParams();
    $bodyParams = $request->getBodyParams();

    try {
        $signedVariable = Security::sign('bicycles');
        $request->setQueryParams(['sprig:variables' => ['search' => $signedVariable]]);
        $request->setBodyParams(['redirect' => Craft::$app->getSecurity()->hashData('entries/123')]);

        expect(Sprig::$core->requests->getValidatedParamValues('sprig:variables'))
            ->toBe(['search' => 'bicycles']);
        expect($request->getValidatedBodyParam('redirect'))->toBe('entries/123');

        $request->setBodyParams(['redirect' => $signedVariable]);

        // Check the signature without invoking the controller or rendering Twig.
        expect(fn() => $request->getValidatedBodyParam('redirect'))
            ->toThrow(BadRequestHttpException::class);
    } finally {
        $request->setQueryParams($queryParams);
        $request->setBodyParams($bodyParams);
    }
});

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
