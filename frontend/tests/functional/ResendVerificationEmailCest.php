<?php

namespace frontend\tests\functional;

use common\fixtures\UserFixture;
use frontend\tests\FunctionalTester;

class ResendVerificationEmailCest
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

    public function guestCannotResendMail(FunctionalTester $I)
    {
        $I->checkRestrictedForm('site/resend-verification-email', [
            'ResendVerificationEmailForm' => ['email' => 'test@mail.com'],
        ]);
        $I->seeRecord(\common\models\User::class, [
            'username' => 'test.test', 'status' => \common\models\User::STATUS_INACTIVE,
        ]);
    }
}
