<?php

namespace frontend\tests\functional;

use common\fixtures\UserFixture;
use common\models\User;
use frontend\tests\FunctionalTester;
use Yii;

class DashboardCest
{
    public function _fixtures()
    {
        return ['user' => ['class' => UserFixture::class, 'dataFile' => codecept_data_dir() . 'login_data.php']];
    }

    public function publicMapPrivatePanel(FunctionalTester $I)
    {
        $I->amOnRoute('site/cop-data');
        $I->seeResponseCodeIs(200);
        $I->seeInSource('FeatureCollection');
        $I->stopFollowingRedirects();
        $I->amOnRoute('dashboard/index');
        $I->dontSeeElement('.cop-dashboard');
        $I->seeResponseCodeIs(302);
    }

    public function emptyDashboardAndRefresh(FunctionalTester $I)
    {
        $user = User::findByUsername('erau');
        $auth = Yii::$app->authManager;
        foreach (['login.frontend', 'cop.view'] as $name) {
            $permission = $auth->createPermission($name);
            $auth->add($permission);
            $auth->assign($permission, $user->id);
        }
        $I->amLoggedInAs($user);
        $I->amOnRoute('dashboard/index');
        $I->seeElement('#copNav');
        $I->seeNumberOfElements('.cop-topbar .cop-kpi-card:not(#meteoCard) .cop-kpi-value.is-neutral', 3);
        $I->see('Sem dados', '.cop-topbar');
        $I->haveHttpHeader('X-COP-Refresh', '1');
        $I->amOnRoute('dashboard/index');
        $I->seeElement('.cop-dashboard[data-generated]');
        $I->dontSeeElement('#copNav');
    }
}
