<?php

namespace frontend\tests\functional;

use frontend\tests\FunctionalTester;

/* @var $scenario \Codeception\Scenario */

class ContactCest
{
    public function guestCannotSendContactMail(FunctionalTester $I)
    {
        $I->checkRestrictedForm('site/contact', ['ContactForm' => [
            'name' => 'tester', 'email' => 'tester@example.com',
            'subject' => 'test subject', 'body' => 'test content', 'verifyCode' => 'testme',
        ]]);
    }
}
