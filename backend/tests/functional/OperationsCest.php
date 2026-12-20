<?php

namespace backend\tests\functional;

use backend\models\UserForm;
use backend\tests\FunctionalTester;
use common\models\{DashboardTrend, DecisionLog, Entity, Incident, Location, LodgingEntry, LodgingSite, Request, StatusType, Task, User};
use PHPUnit\Framework\Assert;
use Yii;
use yii\rbac\DbManager;

class OperationsCest
{
    private function insert(string $table, array $values): int
    {
        $db = Yii::$app->db;
        $db->createCommand()->insert($table, $values)->execute();
        return (int)$db->lastInsertID;
    }

    private function setupOperator(): int
    {
        $id = $this->insert('user', [
            'username' => 'tester', 'email' => 'tester@example.invalid', 'auth_key' => '',
            'password_hash' => '!', 'created_at' => time(), 'updated_at' => time(),
        ]);
        Yii::$app->user->setIdentity(User::findOne($id));
        foreach ([1 => 'Location', 2 => 'Incident', 3 => 'Task', 4 => 'Request', 5 => 'Decision'] as $type => $name) {
            $this->insert('entity_type', ['id' => $type, 'name' => $name]);
        }
        foreach ([1 => [1,'GREEN'], 4 => [2,'ABERTO'], 6 => [2,'RESOLVIDO'], 7 => [3,'NOVO'],
            10 => [3,'FEITO'], 11 => [4,'NOVO'], 12 => [4,'APROVADO'], 14 => [4,'EM ANÁLISE']] as $status => $data) {
            $this->insert('status_type', ['id' => $status, 'entity_type_id' => $data[0], 'description' => $data[1]]);
        }
        $this->insert('priority', ['id' => 1, 'description' => 'A']);
        $this->insert('priority', ['id' => 2, 'description' => 'B']);
        return $id;
    }

    private function controller(string $name, array $post = [])
    {
        $controller = Yii::$app->createController($name . '/index')[0];
        Yii::$app->controller = $controller;
        $controller->layout = false;
        Yii::$app->request->setUrl('/' . $name . '/index');
        $_SERVER['REQUEST_METHOD'] = $post ? 'POST' : 'GET';
        Yii::$app->request->setBodyParams($post);
        return $controller;
    }

    public function incidentLifecycle(FunctionalTester $I)
    {
        $user = $this->setupOperator();
        $this->insert('incident_type', ['id' => 3, 'description' => 'SECURITY']);
        $this->insert('location_type', ['id' => 1, 'description' => 'BUILDING']);
        foreach (['A', 'B'] as $name) {
            $location = new Location(['location_type_id' => 1, 'name' => $name,
                'geometry' => '{"type":"Point","coordinates":[10,20]}', 'status_type_id' => 1]);
            Assert::assertTrue(Entity::saveWithEntity($location));
            $locations[$name] = $location->id;
        }
        $data = ['title' => 'Teste', 'description' => 'Teste', 'priority_id' => 1,
            'location_id' => $locations['A'], 'status_type_id' => 4, 'incident_type_id' => 3, 'reported_by' => $user];
        $incident = new Incident($data);
        Assert::assertTrue(Entity::saveWithEntity($incident));
        $task = ['title' => 'Tarefa', 'description' => 'Teste', 'priority_id' => 1, 'incident_id' => $incident->id,
            'assigned_to' => $user, 'due_at' => date('Y-m-d', strtotime('+1 week'))];
        $this->controller('task', ['Task' => $task])->actionCreate();
        $existing = Task::find()->one();
        $this->controller('incident', ['post' => true])->actionDone($incident->id);
        $incident->refresh();
        Assert::assertEquals(4, $incident->status_type_id);
        $incident->status_type_id = StatusType::STATUS_INCIDENT_RESOLVED;
        Assert::assertFalse($incident->save());
        Assert::assertTrue($incident->hasErrors('status_type_id'));
        $incident->refresh();
        $incident->location_id = $locations['B'];
        Assert::assertTrue($incident->save());
        $existing->refresh();
        Assert::assertEquals($locations['B'], $existing->location_id);
        Assert::assertEquals(1, DashboardTrend::lastDay(time())['criticalTasks']);
        $existing->status_type_id = StatusType::STATUS_TASK_DONE;
        Assert::assertTrue($existing->save());
        $this->controller('incident', ['post' => true])->actionDone($incident->id);
        $incident->refresh();
        Assert::assertEquals(6, $incident->status_type_id);
        Assert::assertArrayNotHasKey($incident->id, Incident::dropDown(true));
        $html = $this->controller('task', ['Task' => $task])->actionCreate($incident->id);
        Assert::assertStringContainsString('Escolha um incidente que ainda esteja ativo.', $html);
        $this->controller('task', ['Task' => $task])->actionCreate();
        Assert::assertEquals(1, Task::find()->count());
        Assert::assertEquals(1, (new \app\models\IncidentSearch())->search([])->getModels()[0]->tasks_count);
        Assert::assertEquals(0, DashboardTrend::lastDay(time())['security']);

        for ($i = 0; $i < 6; $i++) {
            $risk = new Incident($data + ['mitigate_by' => date('Y-m-d 23:00:00')]);
            Assert::assertTrue(Entity::saveWithEntity($risk));
        }
        Assert::assertCount(5, Incident::getToBeCompletedToday());
        for ($i = 0; $i < 11; $i++) {
            $task['priority_id'] = $i === 10 ? 2 : 1;
            $task['incident_id'] = $risk->id;
            $this->controller('task', ['Task' => $task])->actionCreate();
        }
        $latest = Task::getLatest10Tasks();
        Assert::assertCount(10, $latest);
        Assert::assertEquals(Task::find()->max('id'), $latest[0]->id);
        Assert::assertEquals(2, $latest[0]->priority_id);
    }

    public function occupancyAndHistory(FunctionalTester $I)
    {
        $branch = $this->insert('branch', ['description' => 'Teste']);
        $unit = $this->insert('unit', ['name' => 'Equipa', 'branch_id' => $branch]);
        $site = new LodgingSite(['name' => 'Teste', 'capacity_total' => 4, 'capacity_available' => 4]);
        Assert::assertTrue($site->save());
        // A criação está fora da janela de comparação. Nenhuma visita ao painel entre alterações.
        Yii::$app->db->createCommand()->update('dashboard_change', ['recorded_at' => time() - 90000], ['metric' => 'beds'])->execute();
        $entry = ['people_count' => 3, 'unit_id' => $unit, 'checkin_at' => date('Y-m-d', strtotime('+1 day'))];
        $this->controller('lodging-entry', ['LodgingEntry' => $entry])->actionCreate($site->id);
        Assert::assertEquals(0, LodgingEntry::find()->count());
        $entry['checkin_at'] = date('Y-m-d');
        $this->controller('lodging-entry', ['LodgingEntry' => $entry])->actionCreate($site->id);
        $site->refresh();
        Assert::assertEquals(1, $site->capacity_available);
        $site->capacity_available = 4;
        Assert::assertFalse($site->save());
        $controller = $this->controller('lodging-site', ['post' => true]);
        Yii::$app->request->setRawBody(json_encode(['capacity_available' => 4]));
        Assert::assertFalse($controller->actionMapUpdate($site->id)['ok']);
        Assert::assertFalse($controller->actionMapDelete($site->id)['ok']);
        Yii::$app->response->statusCode = 200;
        $entry['people_count'] = 2;
        $this->controller('lodging-entry', ['LodgingEntry' => $entry])->actionCreate($site->id);
        $site->refresh();
        Assert::assertEquals(3, $site->getOccupiedBeds());
        Assert::assertEquals(1, $site->capacity_available);
        $site->capacity_available = 0;
        Assert::assertTrue($site->save());
        Assert::assertSame(-4, DashboardTrend::lastDay(time())['beds']);
        $this->controller('lodging-site', ['post' => true])->actionDelete($site->id);
        Assert::assertNotNull(LodgingSite::findOne($site->id));
        $this->controller('lodging-entry', ['post' => true])->actionCheckout(LodgingEntry::find()->one()->id);
        Assert::assertSame(-1, DashboardTrend::lastDay(time())['beds']);
    }

    public function requestApprovalAndTotals(FunctionalTester $I)
    {
        $user = $this->setupOperator();
        $decision = new DecisionLog(['decided_by' => $user, 'status_type_id' => '']);
        Assert::assertFalse(Entity::saveWithEntity($decision));
        Assert::assertTrue($decision->hasErrors('status_type_id'));
        foreach ([1 => 'MEAL', 2 => 'BATH', 3 => 'BED'] as $id => $description) {
            $this->insert('request_type', compact('id', 'description'));
        }
        $data = ['origin' => 'Origem', 'details' => 'Teste', 'priority_id' => 1, 'status_type_id' => 11,
            'is_external' => 1, 'request_type_id' => 1, 'quantity' => 0, 'created_at' => date('Y-m-d H:i:s')];
        $model = new Request($data);
        Assert::assertFalse($model->validate(['quantity']));
        $model->quantity = 8;
        Assert::assertTrue(Entity::saveWithEntity($model));
        $this->controller('request')->actionView($model->id);
        $model->refresh();
        Assert::assertEquals(11, $model->status_type_id);
        Assert::assertCount(1, Request::getExternalNew());
        $this->controller('request', ['post' => true])->actionStartReview($model->id);
        $model->refresh();
        Assert::assertEquals(14, $model->status_type_id);
        Assert::assertCount(0, Request::getExternalNew());
        $model->created_at = date('Y-m-d 12:00:00', strtotime('yesterday'));
        Assert::assertTrue($model->save());
        $this->controller('request', ['post' => true])->actionAcceptRequest($model->id);
        $totals = Request::supportTotals();
        Assert::assertSame(8, $totals['external']['meals']['today']);
        Assert::assertSame(0, $totals['overall']['meals']['yesterday']);
        foreach ([1, 2, 3] as $type) {
            foreach ([0, 1] as $external) {
                foreach (['yesterday', 'today', '-3 days'] as $day) {
                    $sample = new Request(array_replace($data, ['request_type_id' => $type, 'is_external' => $external,
                        'quantity' => $type + $external, 'status_type_id' => 12]));
                    Assert::assertTrue(Entity::saveWithEntity($sample));
                    Request::updateAll(['approved_at' => date('Y-m-d 12:00:00', strtotime($day))], ['id' => $sample->id]);
                }
            }
        }
        $totals = Request::supportTotals();
        foreach (['overall' => null, 'external' => 'external', 'internal' => 'internal'] as $key => $scope) {
            foreach ([1 => 'meals', 2 => 'baths', 3 => 'beds'] as $type => $label) {
                $values = $totals[$key][$label];
                Assert::assertEquals(Request::getAllNumberRequestsOfType($type, $scope), $values['total']);
                foreach (['yesterday', 'today'] as $day) {
                    Assert::assertSame(Request::getRequestsOfTypeWithin($type, $day, $scope), $values[$day]);
                }
            }
        }
    }

    public function accountAndPermissionsAreAtomic(FunctionalTester $I)
    {
        $auth = Yii::$app->authManager;
        $auth->add($auth->createRole('first'));
        $auth->add($auth->createRole('second'));
        $form = new UserForm(['email' => 'user@example.invalid', 'username' => 'user', 'role_name' => 'first']);
        $form->password = str_repeat('a', Yii::$app->params['user.passwordMinLength'] - 1);
        Assert::assertFalse($form->save());
        Assert::assertTrue($form->hasErrors('password'));
        $form->password .= 'b';
        Assert::assertTrue($form->save());
        $id = $form->id;
        $form->password = '';
        $form->role_name = 'second';
        $form->username = 'updated';
        Yii::$app->set('authManager', new class extends DbManager {
            public function assign($role, $userId)
            {
                throw new \RuntimeException('Falha simulada ao atribuir o perfil');
            }
        });
        try {
            Assert::assertFalse($form->save());
        } finally {
            Yii::$app->set('authManager', $auth);
        }
        Assert::assertSame('user', User::findOne($id)->username);
        Assert::assertArrayHasKey('first', $auth->getRolesByUser($id));
        Assert::assertTrue($form->save());
        Assert::assertSame('updated', User::findOne($id)->username);
        Assert::assertArrayHasKey('second', $auth->getRolesByUser($id));
        Assert::assertArrayNotHasKey('first', $auth->getRolesByUser($id));
    }
}
