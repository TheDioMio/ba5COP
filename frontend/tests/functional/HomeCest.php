<?php

namespace frontend\tests\functional;

use frontend\tests\FunctionalTester;

class HomeCest
{
    public function checkOpen(FunctionalTester $I)
    {
        $I->amOnRoute('site/index');
        $I->see('Bem-vindo ao COP');
        $I->seeLink('Sobre o COP');
        $I->click('Sobre o COP');
        $I->see('Sobre o COP', 'h1');
    }
}
