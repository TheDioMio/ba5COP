<?php

namespace frontend\tests\functional;

use frontend\tests\FunctionalTester;

class SignupCest
{
    public function guestCannotCreateAccount(FunctionalTester $I)
    {
        $I->checkRestrictedForm('site/signup', ['SignupForm' => [
            'username' => 'tester', 'email' => 'tester@example.com', 'password' => 'tester_password',
        ]]);
        $I->dontSeeRecord(\common\models\User::class, ['username' => 'tester']);
    }
}
