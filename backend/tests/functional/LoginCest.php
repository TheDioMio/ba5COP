<?php

namespace backend\tests\functional;

use backend\tests\FunctionalTester;
use common\fixtures\UserFixture;

/**
 * Class LoginCest
 */
class LoginCest
{
    /**
     * Load fixtures before db transaction begin
     * Called in _before()
     * @see \Codeception\Module\Yii2::_before()
     * @see \Codeception\Module\Yii2::loadFixtures()
     * @return array
     */
    public function _fixtures()
    {
        return [
            'user' => [
                'class' => UserFixture::class,
                'dataFile' => codecept_data_dir() . 'login_data.php'
            ]
        ];
    }

    /**
     * @param FunctionalTester $I
     */
    public function loginUser(FunctionalTester $I)
    {
        $I->amOnRoute('/site/login');
        $auth = \Yii::$app->authManager;
        $permission = $auth->createPermission('login.backend');
        $auth->add($permission);
        $user = \common\models\User::findByUsername('erau');
        $auth->assign($permission, $user->id);
        $I->submitForm('#login-form', [
            'LoginForm[username]' => 'erau',
            'LoginForm[password]' => 'password_0',
        ]);
        $I->seeElement('a.sidebar-logout-btn');
        $I->dontSeeElement('#login-form');
        $I->dontSeeLink('Signup');

        // Verifica apenas os filtros, sem invocar operações de limpeza.
        foreach (['site/clean-database', 'location/clean-map', 'location/map-create'] as $route) {
            [$controller, $id] = \Yii::$app->createController($route);
            $access = $controller->getBehavior('access');
            \PHPUnit\Framework\Assert::assertFalse($access->beforeAction($controller->createAction($id)));
        }
    }
}
