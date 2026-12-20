<?php

namespace backend\tests\functional;

use backend\controllers\LodgingEntryController;
use backend\tests\FunctionalTester;
use common\models\Entity;
use common\models\LodgingEntry;
use common\models\LodgingSite;
use common\models\Task;
use PHPUnit\Framework\Assert;
use Yii;

class IntegrityCest
{
    public function invalidTaskRollsBackEntity(FunctionalTester $I)
    {
        $db = Yii::$app->db;
        if (!$db->createCommand('SELECT 1 FROM entity_type WHERE id = 3')->queryScalar()) {
            $db->createCommand()->insert('entity_type', ['id' => Entity::TASK_ID, 'name' => 'Task'])->execute();
        }
        $before = Entity::find()->count();
        $task = new Task();
        Assert::assertFalse(Entity::saveWithEntity($task));
        Assert::assertTrue($task->hasErrors('incident_id'));
        Assert::assertNull($task->entity_id);
        Assert::assertSame($before, Entity::find()->count());
    }

    public function validateTaskDeadline(FunctionalTester $I)
    {
        $task = new Task();
        $task->created_at = '2024-02-29 17:00:00';
        $task->due_at = '2024-02-29';
        Assert::assertTrue($task->validate(['due_at']));
        $task->due_at = '2024-02-28';
        Assert::assertFalse($task->validate(['due_at']));
        $task->due_at = '2024-02-30';
        Assert::assertFalse($task->validate(['due_at']));
    }

    public function bedCapacity(FunctionalTester $I)
    {
        $db = Yii::$app->db;
        $db->createCommand()->insert('branch', ['description' => 'Teste'])->execute();
        $db->createCommand()->insert('unit', ['branch_id' => $db->lastInsertID, 'name' => 'Teste'])->execute();
        $unit = $db->lastInsertID;
        $site = new LodgingSite(['name' => 'Teste', 'capacity_total' => 3, 'capacity_available' => 3]);
        Assert::assertTrue($site->save());
        $controller = new LodgingEntryController('lodging-entry', Yii::$app);
        Yii::$app->controller = $controller;
        Yii::$app->request->setUrl('/lodging-entry/create');
        $controller->layout = false;
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $create = function ($count) use ($controller, $site, $unit) {
            Yii::$app->request->setBodyParams(['LodgingEntry' => [
                'people_count' => $count, 'unit_id' => $unit, 'checkin_at' => '2025-01-01',
            ]]);
            $controller->actionCreate($site->id);
            $site->refresh();
        };
        $create(2);
        Assert::assertEquals(1, $site->capacity_available);
        $create(2);
        Assert::assertEquals(1, $site->capacity_available);
        $entries = LodgingEntry::find()->where(['lodging_site_id' => $site->id]);
        Assert::assertEquals(1, $entries->count());
        $id = $entries->one()->id;
        $controller->actionCheckout($id);
        $controller->actionCheckout($id);
        $controller->actionDelete($id);
        $site->refresh();
        Assert::assertEquals(3, $site->capacity_available);
        $create(3);
        $controller->actionDelete($entries->one()->id);
        $site->refresh();
        Assert::assertEquals(3, $site->capacity_available);
        Assert::assertEquals(0, $entries->count());
    }
}
