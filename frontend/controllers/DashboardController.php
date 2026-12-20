<?php

namespace frontend\controllers;

use common\models\DecisionLog;
use common\models\Entity;
use common\models\Incident;
use common\models\IncidentType;
use common\models\Location;
use common\models\LocationType;
use common\models\LodgingEntry;
use common\models\LodgingSite;
use common\models\Request;
use common\models\RequestType;
use common\models\StatusType;
use common\models\Task;
use Yii;
use yii\data\ActiveDataProvider;
use yii\data\ArrayDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

class DashboardController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'denyCallback' => function () {
                    if (Yii::$app->user->can('login.frontend')) {
                        return Yii::$app->response->redirect(['/site/index']);
                    }
                    return Yii::$app->response->redirect('/site/login');
                },
                'except' => ['error'],
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['login.frontend', 'cop.view'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                    'cop-data' => ['get'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => \yii\web\ErrorAction::class,
            ],
            'captcha' => [
                'class' => \yii\captcha\CaptchaAction::class,
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
        ];
    }
    public function actionIndex()
    {
        if (!Yii::$app->user->can('cop.view')) {
            throw new ForbiddenHttpException('Sem permissão para ver a dashboard do COP');
        }

        $now = time();
        $yesterday = date('Y-m-d H:i:s', $now - 86400);

        //--- INCIDENTES - SEGURANÇA ---
        //total de incidentes (geral)
        $securityIncidents = Incident::incidentTotal(IncidentType::SECURITY);
        //total de incidentes (que estão abertos)
        $activeSecurityIncidents = Incident::incidentActiveTotal(IncidentType::SECURITY);
        //total de incidentes (que estão fechados)
        $closedSecurityIncidents = Incident::incidentDoneTotal(IncidentType::SECURITY);
        //Data provider para o widget do KPI (listagem dos incidentes ativos)
        $securityIncidentsProvider = new ActiveDataProvider([
            'query' => Incident::findActiveByType(IncidentType::SECURITY),
            'pagination' => false,
            'sort' => false,
        ]);
        //--- FIM INCIDENTES - SEGURANÇA ---


        //--- CAMAS ---
        //total de alojamentos que tenham camas disponíveis
        $availableLodgings = LodgingSite::findWithAvailableBeds();
        $totalBeds = LodgingSite::getTotalBedsAll();
        $operationalBeds = LodgingSite::getTotalOperationalBeds();
        $occupiedBeds = LodgingSite::getTotalOccupiedBeds();
        $availableBeds = LodgingSite::getTotalAvailableBeds();
        $unavailableBeds = LodgingSite::getTotalUnavailableBeds();
        $availableBedsYesterday = LodgingSite::getTotalAvailableBedsAt($yesterday);
        $availableBedsDifference24H = $availableBeds - $availableBedsYesterday;

        //Data provider para o widget do KPI (listagem dos alojamentos com camas disponíveis)
        $availableLodgingsProvider = new ArrayDataProvider([
            'allModels' => $availableLodgings,
            'pagination' => false,
            'sort' => false,
        ]);
        //--- FIM CAMAS ---


        // --- INCIDENTES - ÁGUA ---
        //total de incidentes relacionados a àgua
        $waterIncidents = Incident::incidentTotal(IncidentType::WATER_LEAK);
        //total de incidentes (que estão abertos)
        $activeWaterIncidents = Incident::incidentActiveTotal(IncidentType::WATER_LEAK);
        //total de incidentes (que estão fechados)
        $closedWaterIncidents = Incident::incidentDoneTotal(IncidentType::WATER_LEAK);
        //Data provider para o widget do KPI (listagem dos incidentes relacionados com àgua)
        $waterIncidentsProvider = new ActiveDataProvider([
            'query' => Incident::findActiveByType(IncidentType::WATER_LEAK),
            'pagination' => false,
            'sort' => false,
        ]);
        // --- FIM INCIDENTES - ÁGUA ---


        // --- PEDIDOS EXTERNOS ---
        //pedidos externos (em todos os estados, done, rejected, in_progress... etc)
        $externalRequests = Request::getExternalRequests();
        //pedidos externos que estão ativos
        $activeExternalRequests = Request::getActiveExternal();
        //pedidos externos que já estão feitos, ou seja, foram aceites e depois fechados.
        $closedExternalRequests = Request::getExternalDone();
        //pedidos externos que foram recusados
        $rejectedExternalRequests = Request::getExternalRejected();
        //pedidos externos em análise
        $inAnalisisExternalRequests = Request::getExternalInAnalisis();
        //pedidos externos aceites
        $acceptedExternalRequests = Request::getExternalAccepted();
        //pedidos novos nas ultimas 24h e que ainda estao no status "new"
        $newExternalRequests = Request::getExternalNew();

        //Data provider para o widget do KPI
        $externalRequestsProvider = new ActiveDataProvider([
            'query' => Request::findActiveExternal(),
            'pagination' => false,
            'sort' => false,
        ]);
        // --- FIM PEDIDOS EXTERNOS ---


        // --- TAREFAS CRÍTICAS ---
        //tarefas críticas (em todos os estados)
        $criticalTasks = Task::getCriticalTasks();
        //tarefas críticas que estejam ativas (new, doing)
        $activeCriticalTasks = Task::getActiveCriticalTasks();
        //tarefas críticas que estejam feitas
        $closedCriticalTasks = Task::getClosedCriticalTasks();
        //Data provider para o widget do KPI
        $criticalTasksProvider = new ActiveDataProvider([
            'query' => Task::findActiveCritical(),
            'pagination' => false,
            'sort' => false,
        ]);

        // --- FIM TAREFAS CRÍTICAS ---


        // --- EFETIVOS EXTERNOS ---
        //Efetivos externos, devolve um INT.
        $externalOccupancy = (int) LodgingEntry::getExternalOccupancy();
        //Diferença de efetivos de hoje para ontem
        $yesterdayOccupancy = LodgingEntry::getExternalOccupancyAt($yesterday);
        $externalOccupancyDifference24H = $externalOccupancy - $yesterdayOccupancy;
        //Data provider para o widget do KPI
        $externalOccupancyProvider = new ActiveDataProvider([
            'query' => LodgingEntry::findActiveExternalOccupancy(),
            'pagination' => false,
            'sort' => false,
        ]);

        $externalEntries24H = LodgingEntry::getExternalEntriesWithin24H();
        $externalExits24H = LodgingEntry::getExternalExitsWithin24H();
        // --- FIM EFETIVOS EXTERNOS ---


        // --- MOBILIDADE ---
        $totalCriticalRoads = Location::getCriticalCorridors();
        $openCriticalRoads = Location::getCriticalCorridors('GREEN');
        $totalCriticalParkings = Location::getCriticalParkings();
        $openCriticalParkings = Location::getCriticalParkings('GREEN');
        //Data provider para o widget do KPI - ESTRADAS CRÍTICAS
        $criticalRoadsProvider = new ActiveDataProvider([
            'query' => Location::findCriticalRoads(),
            'pagination' => false,
            'sort' => false,
        ]);
        //Data provider para o widget do KPI - ESTACIONAMENTOS CRÍTICOS
        $criticalParkingsProvider = new ActiveDataProvider([
            'query' => Location::findCriticalParkings(),
            'pagination' => false,
            'sort' => false,
        ]);
        // --- FIM MOBILIDADE ---

        // --- ENERGIA ---
        $totalPts = Location::getLocationsOfType(LocationType::TYPE_PT);
        $inopPts = Location::getLocationsInopOfType(LocationType::TYPE_PT);
        $totalOpPts = count($totalPts) - count($inopPts);
        $inopPtsProvider = new ActiveDataProvider([
           'query' => Location::findLocationsInopOfType(LocationType::TYPE_PT),
           'pagination' => false,
           'sort' => false,
        ]);
        // --- FIM ENERGIA ---



        // --- VEDAÇÃO ---
        //% do perimetro operacional
        $perimeterPercentage = Location::getPerimeterOperationalPercentage();
        $inopPerimeterProvider = new ActiveDataProvider([
            'query' => Location::findPerimeterInop(),
            'pagination' => false,
            'sort' => false,
        ]);
        // --- FIM VEDAÇÃO ---


        // --- APOIOS PRESTADOS  ---
        //externo e interno
        $bathsGivenAccOverall = Request::getAllNumberRequestsOfType(RequestType::TYPE_BATH);
        $bathsGivenOntOverall = Request::getRequestsOfTypeWithin(RequestType::TYPE_BATH, 'yesterday');
        $bathsGivenHjOverall = Request::getRequestsOfTypeWithin(RequestType::TYPE_BATH, 'today');

        $mealsGivenAccOverall = Request::getAllNumberRequestsOfType(RequestType::TYPE_MEAL);
        $mealsGivenOntOverall = Request::getRequestsOfTypeWithin(RequestType::TYPE_MEAL, 'yesterday');
        $mealsGivenHjOverall = Request::getRequestsOfTypeWithin(RequestType::TYPE_MEAL, 'today');

        $bedsGivenAccOverall = Request::getAllNumberRequestsOfType(RequestType::TYPE_BED);
        $bedsGivenOntOverall = Request::getRequestsOfTypeWithin(RequestType::TYPE_BED, 'yesterday');
        $bedsGivenHjOverall = Request::getRequestsOfTypeWithin(RequestType::TYPE_BED, 'today');


        //interno
        $bathsGivenAccInternal = Request::getAllNumberRequestsOfType(RequestType::TYPE_BATH, 'internal');
        $bathsGivenOntInternal = Request::getRequestsOfTypeWithin(RequestType::TYPE_BATH, 'yesterday', 'internal');
        $bathsGivenHjInternal = Request::getRequestsOfTypeWithin(RequestType::TYPE_BATH, 'today', 'internal');

        $mealsGivenAccInternal = Request::getAllNumberRequestsOfType(RequestType::TYPE_MEAL, 'internal');
        $mealsGivenOntInternal = Request::getRequestsOfTypeWithin(RequestType::TYPE_MEAL, 'yesterday', 'internal');
        $mealsGivenHjInternal = Request::getRequestsOfTypeWithin(RequestType::TYPE_MEAL, 'today', 'internal');

        $bedsGivenAccInternal = Request::getAllNumberRequestsOfType(RequestType::TYPE_BED, 'internal');
        $bedsGivenOntInternal = Request::getRequestsOfTypeWithin(RequestType::TYPE_BED, 'yesterday', 'internal');
        $bedsGivenHjInternal = Request::getRequestsOfTypeWithin(RequestType::TYPE_BED, 'today', 'internal');


        //externo
        $bathsGivenAccExternal = Request::getAllNumberRequestsOfType(RequestType::TYPE_BATH, 'external');
        $bathsGivenOntExternal = Request::getRequestsOfTypeWithin(RequestType::TYPE_BATH, 'yesterday', 'external');
        $bathsGivenHjExternal = Request::getRequestsOfTypeWithin(RequestType::TYPE_BATH, 'today', 'external');

        $mealsGivenAccExternal = Request::getAllNumberRequestsOfType(RequestType::TYPE_MEAL, 'external');
        $mealsGivenOntExternal = Request::getRequestsOfTypeWithin(RequestType::TYPE_MEAL, 'yesterday', 'external');
        $mealsGivenHjExternal = Request::getRequestsOfTypeWithin(RequestType::TYPE_MEAL, 'today', 'external');

        $bedsGivenAccExternal = Request::getAllNumberRequestsOfType(RequestType::TYPE_BED, 'external');
        $bedsGivenOntExternal = Request::getRequestsOfTypeWithin(RequestType::TYPE_BED, 'yesterday', 'external');
        $bedsGivenHjExternal = Request::getRequestsOfTypeWithin(RequestType::TYPE_BED, 'today', 'external');
        // --- FIM APOIOS PRESTADOS ---


        // --- SITUAÇÃO SANITÁRIA  ---

        // --- FIM SITUAÇÃO SANITÁRIA  ---


        // --- ESTADO DE SISTEMAS NAVids ---
        $navIDsArray = Location::getLocationsOfType(LocationType::TYPE_NAVAIDS);
        // --- FIM ESTADO DE SISTEMAS NAVids ---


        // --- TOP 10 TAREFAS  ---
        $taskStatusFilter = Yii::$app->request->get('task_status_filter');

        $taskStatusFilter = $taskStatusFilter !== null && $taskStatusFilter !== ''
            ? (int)$taskStatusFilter
            : null;

        $taskStatusOptions = StatusType::getStatusDropdown(Entity::TASK_ID);

        $latest10Tasks = Task::getLatest10Tasks($taskStatusFilter);
        // --- FIM TOP 10 TAREFAS  ---


        // --- DECISIONS LOG ---
        $latest10Decisions = DecisionLog::getLatest10Decisions();
        // --- FIM DECISIONS LOG ---

        // --- RISCOS DO DIA ---
        $dailyRisks = Incident::getToBeCompletedToday();
        // --- FIM RISCOS DO DIA ---





        // --- KPI STATES / SEMÁFOROS ---

        $securityCount = count($activeSecurityIncidents);
        $securityState = $securityCount === 0
            ? 'success'
            : ($securityCount <= 2 ? 'warning' : 'danger');

        $waterCount = count($activeWaterIncidents);
        $waterState = $waterCount === 0
            ? 'success'
            : ($waterCount <= 2 ? 'warning' : 'danger');

        $externalRequestsCount = count($activeExternalRequests);
        $externalRequestsState = $externalRequestsCount <= 2
            ? 'success'
            : ($externalRequestsCount <= 5 ? 'warning' : 'danger');

        $criticalTasksCount = count($activeCriticalTasks);
        $criticalTasksState = $criticalTasksCount === 0
            ? 'success'
            : ($criticalTasksCount <= 3 ? 'warning' : 'danger');

        $perimeterState = $perimeterPercentage >= 95
            ? 'success'
            : ($perimeterPercentage >= 80 ? 'warning' : 'danger');

        $totalPtsCount = count($totalPts);
        $energyPercentage = $totalPtsCount > 0
            ? round(($totalOpPts / $totalPtsCount) * 100)
            : 100;

        $energyState = $energyPercentage >= 95
            ? 'success'
            : ($energyPercentage >= 80 ? 'warning' : 'danger');

        $totalMobilityCritical = $totalCriticalRoads + $totalCriticalParkings;
        $openMobilityCritical = $openCriticalRoads + $openCriticalParkings;

        $mobilityPercentage = $totalMobilityCritical > 0
            ? round(($openMobilityCritical / $totalMobilityCritical) * 100)
            : 100;

        $mobilityState = $mobilityPercentage >= 90
            ? 'success'
            : ($mobilityPercentage >= 70 ? 'warning' : 'danger');

        $bedsState = $availableBeds > 20
            ? 'success'
            : ($availableBeds > 5 ? 'warning' : 'danger');

        $externalOccupancyState = $externalOccupancy > 0 ? 'success' : 'danger';

        // Os estados atuais não permitem reconstruir quantos registos estavam ativos ontem.
        $counts = [
            'security' => $securityCount,
            'water' => $waterCount,
            'externalRequests' => $externalRequestsCount,
            'criticalTasks' => $criticalTasksCount,
        ];
        $baseline = $this->recordCounts($counts, $now);

        $kpis = [
            'perimeter' => $this->buildKpi($perimeterState),
            'energy' => $this->buildKpi($energyState),
            'mobility' => $this->buildKpi($mobilityState),
            'meteo' => $this->buildKpi('success'),
            'beds' => $this->buildKpi($bedsState, $availableBedsDifference24H, true),
            'externalOccupancy' => $this->buildKpi($externalOccupancyState, $externalOccupancyDifference24H, true),
        ];

        // Menos incidentes, pedidos pendentes ou tarefas críticas em aberto é favorável.
        foreach ([
            'security' => $securityState,
            'water' => $waterState,
            'externalRequests' => $externalRequestsState,
            'criticalTasks' => $criticalTasksState,
        ] as $key => $state) {
            $difference = $baseline ? $counts[$key] - $baseline['counts'][$key] : null;
            $kpis[$key] = $this->buildKpi($state, $difference, false);
        }

        return $this->render('index', [
            'availableBeds' => $availableBeds,
            'totalBeds' => $totalBeds,
            'operationalBeds' => $operationalBeds,
            'unavailableBeds' => $unavailableBeds,
            'occupiedBeds' => $occupiedBeds,
            'waterIncidents' => $waterIncidents,
            'securityIncidents' => $securityIncidents,
            'activeSecurityIncidents' => $activeSecurityIncidents,
            'externalOccupancy' => $externalOccupancy,
            'externalRequests' => $externalRequests,
            'criticalTasks' => $criticalTasks,
            'perimeterPercentage' => $perimeterPercentage,
            'totalCriticalRoads' => $totalCriticalRoads,
            'openCriticalRoads' => $openCriticalRoads,
            'closedSecurityIncidents' => $closedSecurityIncidents,
            'securityIncidentsProvider' => $securityIncidentsProvider,
            'availableLodgingsProvider' => $availableLodgingsProvider,
            'activeWaterIncidents' => $activeWaterIncidents,
            'closedWaterIncidents' => $closedWaterIncidents,
            'waterIncidentsProvider' => $waterIncidentsProvider,
            'activeExternalRequests' => $activeExternalRequests,
            'closedExternalRequests' => $closedExternalRequests,
            'externalRequestsProvider' => $externalRequestsProvider,
            'activeCriticalTasks' => $activeCriticalTasks,
            'closedCriticalTasks' => $closedCriticalTasks,
            'criticalTasksProvider' => $criticalTasksProvider,
            'externalOccupancyDifference24H' => $externalOccupancyDifference24H,
            'externalOccupancyProvider' => $externalOccupancyProvider,
            'totalCriticalParkings' => $totalCriticalParkings,
            'openCriticalParkings' => $openCriticalParkings,
            'criticalRoadsProvider' => $criticalRoadsProvider,
            'criticalParkingsProvider' => $criticalParkingsProvider,
            'inopPerimeterProvider' => $inopPerimeterProvider,
            'rejectedExternalRequests' => $rejectedExternalRequests,
            'inAnalisisExternalRequests' => $inAnalisisExternalRequests,
            'acceptedExternalRequests' => $acceptedExternalRequests,
            'newExternalRequests' => $newExternalRequests,
            'bathsGivenAccOverall' => $bathsGivenAccOverall,
            'mealsGivenAccOverall' => $mealsGivenAccOverall,
            'mealsGivenOntOverall' => $mealsGivenOntOverall,
            'mealsGivenHjOverall' => $mealsGivenHjOverall,
            'bathsGivenOntOverall' => $bathsGivenOntOverall,
            'bathsGivenHjOverall' => $bathsGivenHjOverall,
            'bathsGivenAccInternal' => $bathsGivenAccInternal,
            'bathsGivenOntInternal' => $bathsGivenOntInternal,
            'bathsGivenHjInternal' => $bathsGivenHjInternal,
            'mealsGivenAccInternal' => $mealsGivenAccInternal,
            'mealsGivenOntInternal' => $mealsGivenOntInternal,
            'mealsGivenHjInternal' => $mealsGivenHjInternal,
            'bathsGivenAccExternal' => $bathsGivenAccExternal,
            'bathsGivenOntExternal' => $bathsGivenOntExternal,
            'bathsGivenHjExternal' => $bathsGivenHjExternal,
            'mealsGivenAccExternal' => $mealsGivenAccExternal,
            'mealsGivenOntExternal' => $mealsGivenOntExternal,
            'mealsGivenHjExternal' => $mealsGivenHjExternal,
            'bedsGivenAccOverall' => $bedsGivenAccOverall,
            'bedsGivenOntOverall' => $bedsGivenOntOverall,
            'bedsGivenHjOverall' => $bedsGivenHjOverall,
            'bedsGivenAccInternal' => $bedsGivenAccInternal,
            'bedsGivenOntInternal' => $bedsGivenOntInternal,
            'bedsGivenHjInternal' => $bedsGivenHjInternal,
            'bedsGivenAccExternal' => $bedsGivenAccExternal,
            'bedsGivenOntExternal' => $bedsGivenOntExternal,
            'bedsGivenHjExternal' => $bedsGivenHjExternal,
            'navIDsArray' => $navIDsArray,
            'latest10Tasks' => $latest10Tasks,
            'latest10Decisions' => $latest10Decisions,
            'dailyRisks' => $dailyRisks,
            'totalPts' => $totalPts,
            'inopPts' => $inopPts,
            'inopPtsProvider' => $inopPtsProvider,
            'totalOpPts' => $totalOpPts,
            'kpis' => $kpis,
            'observedSince' => $baseline['time'] ?? null,
            'taskStatusFilter' => $taskStatusFilter,
            'taskStatusOptions' => $taskStatusOptions,
            'externalEntries24H' => $externalEntries24H,
            'externalExits24H' => $externalExits24H,
        ]);
    }


    public function actionMeteo()
    {
        return $this->weatherReport('metar');
    }

    public function actionTaf()
    {
        return $this->weatherReport('taf');
    }

    private function weatherReport(string $report): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $url = "https://aviationweather.gov/api/data/{$report}?ids=LPMR&format=json";
        $context = stream_context_create(['http' => ['timeout' => 5]]);
        try {
            $json = file_get_contents($url, false, $context);
            $data = $json === false ? null : json_decode($json, true);
            if (is_array($data) && isset($data[0]) && is_array($data[0])) {
                return ['success' => true, 'data' => $data];
            }
        } catch (\ErrorException $error) {
            Yii::warning($error->getMessage(), __METHOD__);
        }

        Yii::$app->response->statusCode = 503;
        return ['success' => false, 'message' => 'Sem dados meteorológicos disponíveis.'];
    }

    /**
     * Compara com a primeira leitura disponível nas últimas 24 h.
     * Guarda apenas totais e limita o histórico a uma amostra por cinco minutos.
     */
    private function recordCounts(array $counts, int $now): ?array
    {
        $key = [__METHOD__, Yii::$app->db->dsn];
        $history = Yii::$app->cache->get($key) ?: [];
        $history = array_filter($history, static fn($row) =>
            $row['time'] >= $now - 86400 && $row['time'] <= $now
        );
        $baseline = reset($history) ?: null;
        $last = end($history);
        if (!$last || $now - $last['time'] >= 300) {
            $history[] = ['time' => $now, 'counts' => $counts];
            Yii::$app->cache->set($key, array_values($history), 86400);
        }
        return $baseline;
    }

    private function buildKpi(string $state, ?int $difference = null, bool $trendUpIsGood = true): array
    {
        $trend = $difference === null ? null : $this->getTrendFromDifference($difference);
        return [
            'difference' => $difference,
            'state' => $state,
            'stateClass' => $this->kpiStateClass($state),

            'hasTrend' => $trend !== null,
            'trend' => $trend,
            'trendIcon' => $trend !== null ? $this->kpiTrendIcon($trend) : null,
            'trendClass' => $trend !== null ? $this->kpiTrendClass($trend, $trendUpIsGood) : null,
            'trendLabel' => $trend !== null ? $this->kpiTrendLabel($trend) : null,
        ];
    }

    private function kpiStateClass(string $state): string
    {
        return match ($state) {
            'success' => 'is-success',
            'danger' => 'is-danger',
            default => 'is-warning',
        };
    }

    private function kpiTrendIcon(string $trend): string
    {
        return match ($trend) {
            'up' => '↗︎',
            'down' => '↘︎',
            default => '→',
        };
    }

    private function kpiTrendClass(string $trend, bool $upIsGood = true): string
    {
        if ($trend === 'stable') {
            return 'is-neutral';
        }

        if ($trend === 'up') {
            return $upIsGood ? 'is-success' : 'is-danger';
        }

        if ($trend === 'down') {
            return $upIsGood ? 'is-danger' : 'is-success';
        }

        return 'is-neutral';
    }

    private function kpiTrendLabel(string $trend): string
    {
        return match ($trend) {
            'up' => 'A subir',
            'down' => 'A descer',
            default => 'Estável',
        };
    }

    private function getTrendFromDifference(int|float $difference): string
    {
        if ($difference > 0) {
            return 'up';
        }

        if ($difference < 0) {
            return 'down';
        }

        return 'stable';
    }
}