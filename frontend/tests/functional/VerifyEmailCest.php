<?php

namespace frontend\tests\functional;

use common\fixtures\UserFixture;
use common\models\User;
use frontend\tests\FunctionalTester;

class VerifyEmailCest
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
                'dataFile' => codecept_data_dir() . 'user.php',
            ],
        ];
    }

    public function guestCannotActivateAccount(FunctionalTester $I)
    {
        foreach ([[], ['token' => 'wrong_token'], ['token' => '4ch0qbfhvWwkcuWqjN8SWRq72SOw1KYT_1548675330']] as $params) {
            $I->amOnRoute('site/verify-email', $params);
            $I->seeElement('#login-form');
            $I->seeRecord(User::class, ['username' => 'test.test', 'status' => User::STATUS_INACTIVE]);
        }
    }
}
