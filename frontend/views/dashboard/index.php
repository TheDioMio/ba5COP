<?php

use common\assets\CopMapReadOnlyAsset;
use common\models\StatusType;
use frontend\assets\DashboardAsset;
use yii\bootstrap5\Modal;
use yii\data\ArrayDataProvider;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use common\assets\MeteoAsset;

$this->title = 'COP BA5';
$this->params['breadcrumbs'] = [];
$this->params['bodyClass'] = 'dashboard-page-body';

DashboardAsset::register($this);
MeteoAsset::register($this);

$asset = CopMapReadOnlyAsset::register($this);
$imageUrl = $asset->baseUrl . '/img/img_mapa.jpg';
$mapIconsBaseUrl = $asset->baseUrl . '/img/map-icons';

$renderTrend = static function (array $kpi): string {
    if (!$kpi['hasTrend']) {
        return Html::tag('span', '—', [
            'class' => 'cop-kpi-indicators',
            'title' => 'Sem leitura anterior para comparar',
        ]);
    }

    $dotClass = $kpi['trend'] === 'stable' ? 'is-warning' : $kpi['trendClass'];
    $dot = Html::tag('span', '', ['class' => 'cop-kpi-semaphore ' . $dotClass, 'aria-hidden' => 'true']);
    $arrow = Html::tag('span', Html::encode($kpi['trendIcon']), [
        'class' => 'cop-kpi-trend ' . $kpi['trendClass'],
        'title' => $kpi['trendLabel'],
    ]);

    return Html::tag('span', $dot . $arrow, ['class' => 'cop-kpi-indicators']);
};

$renderDelta = static function (array $kpi, ?int $since = null): string {
    if (!$kpi['hasTrend']) {
        return '';
    }

    $period = $since === null ? '24 h' : date('H:i', $since);
    $title = $since === null ? 'Variação nas últimas 24 horas' : 'Variação desde ' . date('d/m/Y H:i', $since);
    return Html::tag('small', sprintf('%+d · %s', $kpi['difference'], $period), [
        'class' => 'cop-kpi-delta',
        'title' => $title,
    ]);
};

$copMapOptions = [
    'elId' => 'cop-map',
    'mode' => 'image',
    'imageUrl' => $imageUrl,
    'imageWidth' => 1066,
    'imageHeight' => 701,
    'minZoom' => -4,
    'maxZoom' => 4,
    'scrollWheelZoom' => true,
    'zoomControls' => true,
    'locationsIndexUrl' => Url::to(['/site/cop-data']),
    'iconsBaseUrl' => $mapIconsBaseUrl,
    'refreshInterval' => 0,
    'deferLoad' => true,
];
?>
    <div class="cop-dashboard" data-generated="<?= Html::encode($generatedAt) ?>">
        <!--Zona KPI's-->
        <section class="cop-topbar">

            <button type="button"
                    id="copNavbarToggle" aria-controls="copNav"
                    class="cop-navbar-toggle-inline"
                    title="Esconder barra superior"
                    aria-label="Esconder barra superior">
                <i class="fa-solid fa-chevron-up"></i>
            </button>

            <article class="cop-kpi-card kpi-clickable"
                     role="button"
                     tabindex="0"
                     data-bs-toggle="modal"
                     data-bs-target="#securityModal">
                <div class="cop-kpi-head">
                    <span class="cop-kpi-label"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> <?=Html::encode('Segurança')?></span>
                    <?= $renderTrend($kpis['security']) ?>
                </div>
                <div class="cop-kpi-value <?= Html::encode($kpis['security']['stateClass']) ?>"><?=Html::encode(count($activeSecurityIncidents))?></div>
                <p>incidentes ativos <?= $renderDelta($kpis['security'], $observedSince) ?></p>
            </article>

            <article class="cop-kpi-card kpi-clickable"
                     role="button"
                     tabindex="0"
                     data-bs-toggle="modal"
                     data-bs-target="#perimeterModal">
                <div class="cop-kpi-head">
                    <span class="cop-kpi-label"><i class="fa-solid fa-vector-square" aria-hidden="true"></i> <?=Html::encode('Perímetro')?></span>
                    <span class="cop-kpi-indicators"></span>
                </div>
                <div class="cop-kpi-value <?= Html::encode($kpis['perimeter']['stateClass']) ?>"><?=Html::encode($perimeterPercentage === null ? 'Sem dados' : $perimeterPercentage . '%')?></div>
                <p><?=Html::encode('vedação operacional')?></p>
            </article>

            <article class="cop-kpi-card kpi-clickable"
                     role="button"
                     tabindex="0"
                     data-bs-toggle="modal"
                     data-bs-target="#energyModal">
                <div class="cop-kpi-head">
                    <span class="cop-kpi-label"><i class="fa-solid fa-bolt" aria-hidden="true"></i> <?=Html::encode('Energia')?></span>
                    <span class="cop-kpi-indicators"></span>
                </div>
                <div class="cop-kpi-value <?= Html::encode($kpis['energy']['stateClass'] )?>">
                    <?=Html::encode($totalPts ? $totalOpPts . '/' . count($totalPts) : 'Sem dados')?>
                </div>
                <p><?=Html::encode('PT operacionais')?></p>
            </article>

            <article class="cop-kpi-card kpi-clickable"
                     role="button"
                     tabindex="0"
                     data-bs-toggle="modal"
                     data-bs-target="#waterModal">
                <div class="cop-kpi-head">
                    <span class="cop-kpi-label"><i class="fa-solid fa-droplet" aria-hidden="true"></i> <?=Html::encode('Água')?></span>
                    <?= $renderTrend($kpis['water']) ?>
                </div>
                <div class="cop-kpi-value <?=Html::encode($kpis['water']['stateClass'])?>">
                    <?=Html::encode(count($activeWaterIncidents))?>
                </div>
                <p>incidentes ativos <?= $renderDelta($kpis['water'], $observedSince) ?></p>
            </article>

            <article class="cop-kpi-card kpi-clickable"
                     role="button"
                     tabindex="0"
                     data-bs-toggle="modal"
                     data-bs-target="#mobilityModal">
                <div class="cop-kpi-head">
                    <span class="cop-kpi-label"><i class="fa-solid fa-route" aria-hidden="true"></i> <?=Html::encode('Mobilidade')?></span>
                    <span class="cop-kpi-indicators"></span>
                </div>
                <div class="cop-kpi-value <?= Html::encode($kpis['mobility']['stateClass']) ?>">
                    <?= ($totalCriticalRoads + $totalCriticalParkings) === 0 ? 'Sem dados' : ($openCriticalRoads + $openCriticalParkings) . '/' . ($totalCriticalRoads + $totalCriticalParkings) ?>
                </div>
                <p title="Corredores e estacionamentos críticos operacionais">corredores e parques</p>
            </article>

            <article class="cop-kpi-card kpi-clickable"
                     role="button"
                     tabindex="0"
                     data-bs-toggle="modal"
                     data-bs-target="#bedsModal">
                <div class="cop-kpi-head">
                    <span class="cop-kpi-label"><i class="fa-solid fa-bed" aria-hidden="true"></i> <?=Html::encode('Camas')?></span>
                    <?= $renderTrend($kpis['beds']) ?>
                </div>

                <div class="cop-kpi-value <?=Html::encode($kpis['beds']['stateClass'])?>">
                    <?= Html::encode($availableBeds ?? 0 )?>
                </div>

                <p>
                    <?=Html::encode('disponíveis')?>
                    <?= $renderDelta($kpis['beds'], $observedSince) ?>
                </p>
            </article>

            <article class="cop-kpi-card kpi-clickable"
                     role="button"
                     tabindex="0"
                     data-bs-toggle="modal"
                     data-bs-target="#externalManpower">
                <div class="cop-kpi-head">
                    <span class="cop-kpi-label"><i class="fa-solid fa-users" aria-hidden="true"></i> <?=Html::encode('Efetivos externos')?></span>
                    <?= $renderTrend($kpis['externalOccupancy']) ?>
                </div>

                <div class="cop-kpi-value <?=Html::encode($kpis['externalOccupancy']['stateClass'])?>">
                    <?=Html::encode($externalOccupancy ?? 0)?>
                </div>

                <p>
                    <?=Html::encode('ativos')?>
                    <?= $renderDelta($kpis['externalOccupancy']) ?>
                </p>
            </article>

            <article class="cop-kpi-card kpi-clickable"
                     role="button"
                     tabindex="0"
                     data-bs-toggle="modal"
                     data-bs-target="#externalRequestsModal">

                <div class="cop-kpi-head">
                    <span class="cop-kpi-label"><i class="fa-solid fa-inbox" aria-hidden="true"></i> <?=Html::encode('Pedidos externos')?></span>

                    <?= $renderTrend($kpis['externalRequests']) ?>
                </div>

                <div class="cop-kpi-value <?=Html::encode($kpis['externalRequests']['stateClass'])?>">
                    <?=Html::encode(count($activeExternalRequests))?>
                </div>

                <p>
                    <?=Html::encode('pendentes')?>
                    <?= $renderDelta($kpis['externalRequests'], $observedSince) ?>
                </p>
            </article>

            <article class="cop-kpi-card kpi-clickable"
                     role="button"
                     tabindex="0"
                     data-bs-toggle="modal"
                     data-bs-target="#criticalTasksModal">

                <div class="cop-kpi-head">
                    <span class="cop-kpi-label"><i class="fa-solid fa-list-check" aria-hidden="true"></i> <?=Html::encode('Tarefas críticas')?></span>

                    <?= $renderTrend($kpis['criticalTasks']) ?>
                </div>

                <div class="cop-kpi-value <?=Html::encode($kpis['criticalTasks']['stateClass'])?>">
                    <?=Html::encode(count($activeCriticalTasks))?>
                </div>

                <p>
                    <?=Html::encode('planeadas')?>
                    <?= $renderDelta($kpis['criticalTasks'], $observedSince) ?>
                </p>
            </article>

            <article id="meteoCard" class="cop-kpi-card kpi-clickable"
                     role="button"
                     tabindex="0"
                     data-bs-toggle="modal"
                     data-bs-target="#meteoModal">
                <div class="cop-kpi-head">
                    <span class="cop-kpi-label"><i class="fa-solid fa-cloud-sun" aria-hidden="true"></i> <?=Html::encode('Meteorologia')?></span>
                    <span class="cop-kpi-indicators">
                    <small id="meteoTime" class="cop-kpi-time">--:--</small>
                    </span>
                </div>
                <div id="meteoStatus" class="cop-kpi-value is-neutral">---</div>
                <p id="meteoSummary"><?=Html::encode('A carregar…')?></p>
            </article>
        </section>

        <!-- FIM Zona KPI's-->

        <section class="cop-main">

            <aside class="cop-side cop-side-left">

                <article class="cop-card cop-module cop-systems-card">
                    <header class="cop-module-head">
                        <div>
                            <span class="cop-eyebrow"><?=Html::encode('Estado de Sistemas NAVAids')?></span>
                        </div>
                    </header>

                    <div class="cop-systems-list">
                        <?php if (!empty($navIDsArray)): ?>
                            <?php foreach ($navIDsArray as $navAid): ?>
                                <?php
                                $statusRaw = $navAid->statusType->description ?? null;

                                // Badge + label
                                $badgeClass = 'is-warning';
                                $statusLabel = '—';

                                switch ($statusRaw) {
                                    case 'GREEN':
                                        $badgeClass = 'is-success';
                                        $statusLabel = 'OK';
                                        $defaultText = 'Operacional';
                                        break;

                                    case 'YELLOW':
                                        $badgeClass = 'is-warning';
                                        $statusLabel = 'ALERTA';
                                        $defaultText = 'Condicionado';
                                        break;

                                    case 'RED':
                                        $badgeClass = 'is-danger';
                                        $statusLabel = 'CRÍTICO';
                                        $defaultText = 'Indisponível';
                                        break;

                                    default:
                                        $defaultText = 'Sem informação';
                                }

                                // Texto final (notes têm prioridade)
                                $statusText = !empty($navAid->notes) ? $navAid->notes : $defaultText;
                                ?>

                                <div class="cop-system-row">
                                    <div class="cop-system-main">
                                        <span class="cop-system-name"><?=Html::encode($navAid->name)?></span>
                                        <small class="cop-system-detail"><?=Html::encode($statusText)?></small>
                                    </div>
                                    <span class="cop-badge <?=Html::encode($badgeClass)?>"><?=Html::encode($statusLabel)?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="cop-empty-state">
                                <?=Html::encode('Não existem sistemas NAVAids registados neste momento.')?>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>

            </aside>

            <section class="cop-center">
                <article class="cop-card cop-map-card">
                    <div class="cop-map-wrap">
                        <div id="cop-map" class="cop-map"></div>
                        <time class="cop-data-time cop-map-time" data-sync-time></time>
                        <div class="cop-map-actions">
                            <button type="button" class="cop-tool" id="copReset" title="Repor enquadramento" aria-label="Repor enquadramento"><i class="fa-solid fa-crosshairs"></i></button>
                            <button type="button" class="cop-tool" data-expand="Mapa" title="Expandir mapa" aria-label="Expandir mapa"><i class="fa-solid fa-expand"></i></button>
                        </div>
                    </div>
                </article>
            </section>
            <aside class="cop-side cop-side-right">

                <article class="cop-card cop-module">
                    <header class="cop-module-head">
                        <div>
                            <span class="cop-eyebrow"><?=Html::encode('Pedidos externos')?></span>
                        </div>
<!--                        <span class="cop-badge">11 backlog</span>-->
<!--                        PARA O FUTURO, FAZER EXTERNO/INTERNO COMO NOS APOIOS ABAIXO-->
                    </header>

                    <div class="cop-request-kpis">
                        <div class="cop-request-kpi">
                            <span class="cop-kpi-label"><?=Html::encode('Novos (24 h)')?></span>
                            <div class="cop-kpi-value is-warning"><?=Html::encode(count($newExternalRequests))?></div>
                        </div>

                        <div class="cop-request-kpi">
                            <span class="cop-kpi-label"><?=Html::encode('Em análise')?></span>
                            <div class="cop-kpi-value is-warning"><?=Html::encode(count($inAnalisisExternalRequests))?></div>
                        </div>

                        <div class="cop-request-kpi">
                            <span class="cop-kpi-label"><?=Html::encode('Aprovados')?></span>
                            <div class="cop-kpi-value is-success"><?=Html::encode(count($acceptedExternalRequests))?></div>
                        </div>

                        <div class="cop-request-kpi">
                            <span class="cop-kpi-label"><?=Html::encode('Recusados')?></span>
                            <div class="cop-kpi-value is-danger"><?=Html::encode(count($rejectedExternalRequests))?></div>
                        </div>
                    </div>
                </article>

                <article class="cop-card cop-module">
                    <header class="cop-module-head">
                        <div>
                            <span class="cop-eyebrow"><?=Html::encode('Apoios')?></span>
                            <h3><?=Html::encode('Apoios Internos')?></h3>
                        </div>

                        <div class="cop-support-switch" role="tablist">
                            <button type="button"
                                    class="cop-support-switch-btn is-active"
                                    data-support-target="internal"
                                    title="Apoios internos">
                                <i class="fa-solid fa-arrow-right-to-bracket"></i>
                            </button>

                            <button type="button"
                                    class="cop-support-switch-btn"
                                    data-support-target="external"
                                    title="Apoios externos">
                                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                            </button>

                            <button type="button"
                                    class="cop-support-switch-btn"
                                    data-support-target="combined"
                                    title="Visão geral">
                                <i class="fa-solid fa-globe"></i>
                            </button>
                        </div>
                    </header>

                    <div class="cop-support-panels">
                        <!-- INTERNOS -->
                        <div class="cop-support-panel is-active" data-support-panel="internal">
                            <div class="cop-support-grid">
                                <div class="cop-support-item">
                                    <strong><?=Html::encode('Banhos')?></strong>
                                    <div class="cop-support-values">
                                        <span><b><?=Html::encode($support['internal']['baths']['yesterday'])?></b><?=Html::encode(' ontem')?></span>
                                        <span><b><?=Html::encode($support['internal']['baths']['today'])?></b><?=Html::encode(' hoje')?></span>
                                        <span><b><?=Html::encode($support['internal']['baths']['total'])?></b><?=Html::encode(' acumulado')?></span>
                                    </div>
                                </div>

                                <div class="cop-support-item">
                                    <strong><?=Html::encode('Refeições')?></strong>
                                    <div class="cop-support-values">
                                        <span><b><?=Html::encode($support['internal']['meals']['yesterday'])?></b><?=Html::encode(' ontem')?></span>
                                        <span><b><?=Html::encode($support['internal']['meals']['today'])?></b><?=Html::encode(' hoje')?></span>
                                        <span><b><?=Html::encode($support['internal']['meals']['total'])?></b><?=Html::encode(' acumulado')?></span>
                                    </div>
                                </div>

                                <div class="cop-support-item">
                                    <strong><?=Html::encode('Camas')?></strong>
                                    <div class="cop-support-values">
                                        <span><b><?=Html::encode($support['internal']['beds']['yesterday'])?></b><?=Html::encode(' ontem')?></span>
                                        <span><b><?=Html::encode($support['internal']['beds']['today'])?></b><?=Html::encode(' hoje')?></span>
                                        <span><b><?=Html::encode($support['internal']['beds']['total'])?></b><?=Html::encode(' acumulado')?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- EXTERNOS -->
                        <div class="cop-support-panel" data-support-panel="external">
                            <div class="cop-support-grid">
                                <div class="cop-support-item">
                                    <strong><?=Html::encode('Banhos')?></strong>
                                    <div class="cop-support-values">
                                        <span><b><?=Html::encode($support['external']['baths']['yesterday'])?></b><?=Html::encode(' ontem')?></span>
                                        <span><b><?=Html::encode($support['external']['baths']['today'])?></b><?=Html::encode(' hoje')?></span>
                                        <span><b><?=Html::encode($support['external']['baths']['total'])?></b><?=Html::encode(' acumulado')?></span>
                                    </div>
                                </div>

                                <div class="cop-support-item">
                                    <strong><?=Html::encode('Refeições')?></strong>
                                    <div class="cop-support-values">
                                        <span><b><?=Html::encode($support['external']['meals']['yesterday'])?></b><?=Html::encode(' ontem')?></span>
                                        <span><b><?=Html::encode($support['external']['meals']['today'])?></b><?=Html::encode(' hoje')?></span>
                                        <span><b><?=Html::encode($support['external']['meals']['total'])?></b><?=Html::encode(' acumulado')?></span>
                                    </div>
                                </div>

                                <div class="cop-support-item">
                                    <strong><?=Html::encode('Camas')?></strong>
                                    <div class="cop-support-values">
                                        <span><b><?=Html::encode($support['external']['beds']['yesterday'])?></b><?=Html::encode(' ontem')?></span>
                                        <span><b><?=Html::encode($support['external']['beds']['today'])?></b><?=Html::encode(' hoje')?></span>
                                        <span><b><?=Html::encode($support['external']['beds']['total'])?></b><?=Html::encode(' acumulado')?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- GERAL -->
                        <div class="cop-support-panel" data-support-panel="combined">
                            <div class="cop-support-grid">
                                <div class="cop-support-item">
                                    <strong><?=Html::encode('Banhos')?></strong>
                                    <div class="cop-support-values">
                                        <span><b><?=Html::encode($support['overall']['baths']['yesterday'])?></b><?=Html::encode(' ontem')?></span>
                                        <span><b><?=Html::encode($support['overall']['baths']['today'])?></b><?=Html::encode(' hoje')?></span>
                                        <span><b><?=Html::encode($support['overall']['baths']['total'])?></b><?=Html::encode(' acumulado')?></span>
                                    </div>
                                </div>

                                <div class="cop-support-item">
                                    <strong><?=Html::encode('Refeições')?></strong>
                                    <div class="cop-support-values">
                                        <span><b><?=Html::encode($support['overall']['meals']['yesterday'])?></b><?=Html::encode(' ontem')?></span>
                                        <span><b><?=Html::encode($support['overall']['meals']['today'])?></b><?=Html::encode(' hoje')?></span>
                                        <span><b><?=Html::encode($support['overall']['meals']['total'])?></b><?=Html::encode(' acumulado')?></span>
                                    </div>
                                </div>

                                <div class="cop-support-item">
                                    <strong><?=Html::encode('Camas')?></strong>
                                    <div class="cop-support-values">
                                        <span><b><?=Html::encode($support['overall']['beds']['yesterday'])?></b><?=Html::encode(' ontem')?></span>
                                        <span><b><?=Html::encode($support['overall']['beds']['today'])?></b><?=Html::encode(' hoje')?></span>
                                        <span><b><?=Html::encode($support['overall']['beds']['total'])?></b><?=Html::encode(' acumulado')?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </article>

<!--                <article class="cop-card cop-module cop-sanitary-card">-->
<!--                    <header class="cop-module-head">-->
<!--                        <div>-->
<!--                            <span class="cop-eyebrow">Situação sanitária</span>-->
<!--                            <h3>Estado sanitário e restrições</h3>-->
<!--                        </div>-->
<!--                        <span class="cop-badge cop-badge-warning">Atenção</span>-->
<!--                    </header>-->
<!---->
<!--                    <div class="cop-sanitary-grid">-->
<!---->
<!--                        <div class="cop-sanitary-item is-danger">-->
<!--                            <span class="cop-sanitary-label">Avarias críticas</span>-->
<!--                            <strong class="cop-sanitary-value">1</strong>-->
<!--                        </div>-->
<!---->
<!--                        <div class="cop-sanitary-item is-warning">-->
<!--                            <span class="cop-sanitary-label">Restrições de uso</span>-->
<!--                            <strong class="cop-sanitary-value">2</strong>-->
<!--                            <small>balneários condicionados</small>-->
<!--                        </div>-->
<!---->
<!--                    </div>-->
<!--                </article>-->

            </aside>

        </section>

        <?php
        $estado = static function ($item) {
            $cor = match ((int)$item->status_type_id) {
                StatusType::STATUS_DECISION_BEING_FOLLOWED => 'badge bg-success',
                StatusType::STATUS_DECISION_CANCELLED => 'badge bg-danger',
                default => StatusType::getStatusLabels($item->status_type_id),
            };
            return Html::tag('span', Html::encode($item->statusType->description ?? '—'), ['class' => $cor]);
        };
        ?>
        <section class="cop-bottom">
            <article class="cop-card cop-bottom-wide">

                <?php
                $selectedTaskStatusLabel = 'TODOS';

                if (!empty($taskStatusFilter) && isset($taskStatusOptions[$taskStatusFilter])) {
                    $selectedTaskStatusLabel = $taskStatusOptions[$taskStatusFilter];
                }
                ?>

                <header class="cop-module-head cop-module-head-with-filter">
                    <div>
                        <span class="cop-eyebrow"><?=Html::encode('Últimas 10 tarefas')?></span>
                    </div>

                    <div class="dropdown cop-wo-status-dropdown">
                        <button class="cop-wo-status-toggle"
                                type="button"
                                data-bs-toggle="dropdown"
                                aria-expanded="false">

            <span class="cop-wo-status-icon">
                <i class="fa-solid fa-filter"></i>
            </span>

                            <span class="cop-wo-status-label">
                <?= Html::encode($selectedTaskStatusLabel) ?>
            </span>

                            <span class="cop-wo-status-caret">
                <i class="fa-solid fa-chevron-down"></i>
            </span>
                        </button>

                        <ul class="dropdown-menu dropdown-menu-end cop-wo-status-menu">
                            <li>
                                <?= Html::a(
                                    'TODOS',
                                    Url::current(['task_status_filter' => null]),
                                    [
                                        'class' => 'dropdown-item cop-wo-status-item' . (empty($taskStatusFilter) ? ' is-active' : ''),
                                    ]
                                ) ?>
                            </li>

                            <?php foreach ($taskStatusOptions as $statusId => $statusLabel): ?>
                                <li>
                                    <?= Html::a(
                                        Html::encode($statusLabel),
                                        Url::current(['task_status_filter' => $statusId]),
                                        [
                                            'class' => 'dropdown-item cop-wo-status-item' . ((int)$taskStatusFilter === (int)$statusId ? ' is-active' : ''),
                                        ]
                                    ) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <button class="cop-tool" type="button" data-expand="Tarefas" aria-label="Expandir tarefas" title="Expandir tarefas"><i class="fa-solid fa-expand"></i></button>
                </header>

                <div class="cop-table-scroll">
                    <table class="cop-table">
                        <thead>
                        <tr>
                            <th><?=Html::encode('N.º')?></th>
                            <th><?=Html::encode('Prioridade')?></th>
                            <th><?=Html::encode('Tarefa')?></th>
                            <th><?=Html::encode('Responsável')?></th>
                            <th><?=Html::encode('Estado')?></th>
                            <th><?=Html::encode('Bloqueio')?></th>
                            <th><?=Html::encode('Prazo')?></th>
                        </tr>
                        </thead>
                        <tbody data-cop-list="tasks">
                        <?php if (!empty($latest10Tasks)): ?>
                            <?php foreach ($latest10Tasks as $task): ?>
                                <?php $late = $task->due_at && $task->due_at < date('Y-m-d') && (int)$task->status_type_id !== StatusType::STATUS_TASK_DONE; ?>
                                <tr class="<?= $late ? 'cop-overdue' : '' ?>">
                                    <td><?=Html::encode('#' . $task->id)?></td>

                                    <td>
                                        <?=Html::encode($task->priority->description ?? '—')?>
                                    </td>

                                    <td>
                                        <?=Html::encode($task->title ?? '—')?>
                                    </td>

                                    <td>
                                        <?=Html::encode($task->assignedTo->username ?? '—')?>
                                    </td>

                                    <td>
                                        <?= $estado($task) ?>
                                    </td>

                                    <td>
                                        <?=Html::encode($task->block_reason ?? 'Sem bloqueio')?>
                                    </td>
                                    <td>
                                        <?= $task->due_at ? date('d/m/Y', strtotime($task->due_at)) : '—' ?>
                                        <?php if ($late): ?><strong class="d-block">Em atraso</strong><?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">
                                    <?=Html::encode('Não existem tarefas no momento.')?>
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="cop-card">
                <header class="cop-module-head">
                    <div>
                        <span class="cop-eyebrow"><?=Html::encode('Registo de decisões')?></span>
                    </div>
                    <span class="cop-badge"><?=Html::encode('Últimas 10')?></span>
                    <button class="cop-tool" type="button" data-expand="Decisões" aria-label="Expandir decisões" title="Expandir decisões"><i class="fa-solid fa-expand"></i></button>
                </header>
                <div class="cop-table-scroll">
                    <table class="cop-table">
                        <thead>
                        <tr>
                            <th><?=Html::encode('Hora')?></th>
                            <th><?=Html::encode('Decisão')?></th>
                            <th><?=Html::encode('Decisor')?></th>
                            <th><?=Html::encode('Impacto')?></th>
                            <th><?=Html::encode('Estado')?></th>
                        </tr>
                        </thead>
                        <tbody data-cop-list="decisions">
                        <?php if (!empty($latest10Decisions)): ?>
                            <?php foreach ($latest10Decisions as $decision): ?>
                                <tr>
                                    <td>
                                        <?=$decision->decided_at ? date('d/m/Y H:i', strtotime($decision->decided_at)) : '—'?>
                                    </td>

                                    <td>
                                        <?=Html::encode($decision->reason)?>
                                    </td>

                                    <td>
                                        <?=Html::encode($decision->decidedBy->username ?? '—')?>
                                    </td>

                                    <td>
                                        <?=Html::encode($decision->impact)?>
                                    </td>

                                    <td>
                                        <?= $estado($decision) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center">
                                    <?=Html::encode('Não existem decisões no momento')?>
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="cop-card">
                <header class="cop-module-head">
                    <div>
                        <span class="cop-eyebrow"><?=Html::encode('Riscos do Dia')?></span>
                    </div>
                    <span class="cop-badge"><?=Html::encode('5 principais')?></span>
                    <button class="cop-tool" type="button" data-expand="Riscos" aria-label="Expandir riscos" title="Expandir riscos"><i class="fa-solid fa-expand"></i></button>
                </header>

                <div class="cop-table-scroll">
                <table class="cop-table">
                    <thead>
                    <tr>
                        <th><?=Html::encode('Risco')?></th>
                        <th><?=Html::encode('Controlo')?></th>
                        <th><?=Html::encode('Resp.')?></th>
                        <th><?=Html::encode('Estado')?></th>
                    </tr>
                    </thead>
                    <tbody data-cop-list="risks">
                    <?php if (!empty($dailyRisks)): ?>
                        <?php foreach ($dailyRisks as $risk): ?>
                            <?php
                            $taskTitles = [];
                            $assignedUsers = [];

                            foreach ($risk->tasks as $task) {
                                $taskTitles[] = $task->title;

                                if ($task->assignedTo) {
                                    $assignedUsers[] = $task->assignedTo->username;
                                }
                            }

                            $taskTitlesText = !empty($taskTitles)
                                ? implode(', ', $taskTitles)
                                : '-';

                            $assignedUsersText = !empty($assignedUsers)
                                ? implode(', ', array_unique($assignedUsers))
                                : '-';
                            ?>
                            <tr>
                                <td><?=Html::encode($risk->title) ?></td>

                                <td>
                                    <?=Html::encode($taskTitlesText) ?>
                                </td>

                                <td>
                                    <?=Html::encode($assignedUsersText) ?>
                                </td>

                                <td>
                                    <?= $estado($risk) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center">
                                <?=Html::encode('Não existem riscos do dia no momento')?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </article>
        </section>
    </div>


    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                        MODAL - KPI DAS CAMAS                                                           -->
    <!---------------------------------------------------------------------------------------------------------------------------->
<?php Modal::begin([
    'id' => 'bedsModal',
    'title' => '<span class="cop-modal-title-text">Situação de Habitabilidade</span>',
    'size' => Modal::SIZE_LARGE,
    'centerVertical' => true,
    'options' => ['class' => 'fade cop-modal'],
    'headerOptions' => ['class' => 'cop-modal-header'],
    'bodyOptions' => ['class' => 'cop-modal-body'],
    'closeButton' => [
        'class' => 'btn-close btn-close-white cop-modal-close',
        'aria-label' => 'Fechar',
    ],
]);
?>

    <div class="cop-modal-summary-2">
        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Camas disponíveis')?></span>
            <strong class="cop-modal-kpi-value is-success"><?=Html::encode($availableBeds ?? 0)?></strong>
        </div>

        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Camas ocupadas')?></span>
            <strong class="cop-modal-kpi-value is-warning"><?= Html::encode($occupiedBeds ?? 0) ?></strong>
        </div>
    </div>

    <div class="cop-modal-section-head">
        <span class="cop-eyebrow"><?=Html::encode('Habitabilidade')?></span>
        <h6><?=Html::encode('Estado por alojamento')?></h6>
    </div>

<?php if ($availableLodgingsProvider->getCount() > 0): ?>
    <div class="cop-modal-table-wrap">
        <div class="cop-modal-table-scroll">
            <?= GridView::widget([
                'dataProvider' => $availableLodgingsProvider,
                'tableOptions' => ['class' => 'table cop-modal-table align-middle mb-0'],
                'layout' => '{items}',
                'summary' => '',
                'columns' => [
                    [
                        'label' => 'Alojamento',
                        'value' => function ($model) {
                            return Html::encode($model->name ?? '—');
                        },
                    ],
                    [
                        'label' => 'Capacidade',
                        'value' => function ($model) {
                            return Html::encode($model->capacity_total ?? '—');
                        },
                    ],
                    [
                        'label' => 'Ocupadas',
                        'value' => function ($model) {
                            return Html::encode($model->getOccupiedBeds() ?? 0);
                        },
                    ],
                    [
                        'label' => 'Disponíveis',
                        'value' => function ($model) {
                            return Html::encode($model->getAvailableBeds(false) ?? 0);
                        },
                    ],
                ],
            ]) ?>
        </div>
    </div>
<?php else: ?>
    <div class="cop-empty-state">
        <?=Html::encode('Não existem alojamentos com camas disponíveis neste momento.')?>
    </div>
<?php endif; ?>

<?php Modal::end(); ?>
    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                     FIM MODAL - KPI DAS CAMAS                                                          -->
    <!---------------------------------------------------------------------------------------------------------------------------->





    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                        MODAL - KPI DA SEGURANÇA                                                        -->
    <!---------------------------------------------------------------------------------------------------------------------------->
<?php Modal::begin([
    'id' => 'securityModal',
    'title' => '<span class="cop-modal-title-text">KPI - Incidentes relacionados à segurança</span>',
    'size' => Modal::SIZE_LARGE,
    'centerVertical' => true,
    'options' => ['class' => 'fade cop-modal'],
    'headerOptions' => ['class' => 'cop-modal-header'],
    'bodyOptions' => ['class' => 'cop-modal-body'],
    'closeButton' => [
        'class' => 'btn-close btn-close-white cop-modal-close',
        'aria-label' => 'Fechar',
    ],
]);
?>

    <div class="cop-modal-summary">
        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Incidentes ativos')?></span>
            <strong class="cop-modal-kpi-value <?=Html::encode($kpis['security']['stateClass'])?>">
                <?=Html::encode(count($activeSecurityIncidents))?>
            </strong>
        </div>

        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Incidentes concluídos')?></span>
            <strong class="cop-modal-kpi-value is-success"><?=Html::encode(count($closedSecurityIncidents))?></strong>
        </div>
    </div>

    <div class="cop-modal-section-head">
        <span class="cop-eyebrow"><?=Html::encode('Incidentes ativos')?></span>
    </div>
<?php if (!empty($activeSecurityIncidents)): ?>
    <div class="cop-modal-table-wrap">
        <div class="cop-modal-table-scroll">
            <?= GridView::widget([
                'dataProvider' => $securityIncidentsProvider,
                'tableOptions' => ['class' => 'table cop-modal-table align-middle mb-0'],
                'layout' => '{items}',
                'summary' => '',
                'columns' => [
                    [
                        'attribute' => 'title',
                        'label' => 'Título',
                    ],
                    [
                        'label' => 'Local',
                        'value' => 'location.name',
                    ],
                    [
                        'label' => 'Prioridade',
                        'value' => 'priority.description',
                        'contentOptions' => ['class' => 'cop-col-priority'],
                    ],
                    [
                        'label' => 'Estado',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $badge = StatusType::getStatusLabels($model->status_type_id);

                            return Html::tag('span', Html::encode($model->statusType->description), [
                                'class' => $badge,
                                'style' => 'font-size: 0.95rem; color: black;',
                            ]);
                        }
                    ],
                ],
            ]) ?>
        </div>
    </div>
<?php else: ?>
    <div class="cop-empty-state">
        <?=Html::encode('Não existem incidentes de segurança ativos neste momento.')?>
    </div>
<?php endif; ?>
<?php Modal::end(); ?>
    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                        FIM MODAL - KPI DA SEGURANÇA                                                    -->
    <!---------------------------------------------------------------------------------------------------------------------------->


    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                        MODAL - KPI DA ÀGUA                                                             -->
    <!---------------------------------------------------------------------------------------------------------------------------->
<?php Modal::begin([
    'id' => 'waterModal',
    'title' => '<span class="cop-modal-title-text">KPI - Incidentes relacionados à àgua</span>',
    'size' => Modal::SIZE_LARGE,
    'centerVertical' => true,
    'options' => ['class' => 'fade cop-modal'],
    'headerOptions' => ['class' => 'cop-modal-header'],
    'bodyOptions' => ['class' => 'cop-modal-body'],
    'closeButton' => [
        'class' => 'btn-close btn-close-white cop-modal-close',
        'aria-label' => 'Fechar',
    ],
]);
?>

    <div class="cop-modal-summary">
        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Incidentes ativos')?></span>
            <strong class="cop-modal-kpi-value <?=Html::encode($kpis['water']['stateClass'])?>">
                <?=Html::encode(count($activeWaterIncidents))?>
            </strong>
        </div>

        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Incidentes concluídos')?></span>
            <strong class="cop-modal-kpi-value is-success"><?=Html::encode(count($closedWaterIncidents))?></strong>
        </div>
    </div>

    <div class="cop-modal-section-head">
        <span class="cop-eyebrow"><?=Html::encode('Incidentes ativos')?></span>
    </div>

<?php if ($waterIncidentsProvider->getCount() > 0): ?>
    <div class="cop-modal-table-wrap">
        <div class="cop-modal-table-scroll">
            <?= GridView::widget([
                'dataProvider' => $waterIncidentsProvider,
                'tableOptions' => ['class' => 'table cop-modal-table align-middle mb-0'],
                'layout' => '{items}',
                'summary' => '',
                'columns' => [
                    [
                        'attribute' => 'title',
                        'label' => 'Título',
                    ],
                    [
                        'label' => 'Local',
                        'value' => 'location.name',
                    ],
                    [
                        'label' => 'Prioridade',
                        'value' => 'priority.description',
                    ],
                    [
                        'label' => 'Estado',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $badge = StatusType::getStatusLabels($model->status_type_id);

                            return Html::tag('span', Html::encode($model->statusType->description), [
                                'class' => $badge,
                                'style' => 'font-size: 0.95rem; color: black;',
                            ]);
                        }
                    ],
                ],
            ]) ?>
        </div>
    </div>
<?php else: ?>
    <div class="cop-empty-state">
        <?=Html::encode('Não existem incidentes de àgua ativos neste momento.')?>
    </div>
<?php endif; ?>

<?php Modal::end(); ?>

    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                        FIM MODAL - KPI DA ÀGUA                                                         -->
    <!---------------------------------------------------------------------------------------------------------------------------->


    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                        MODAL - KPI PEDIDOS EXTERNOS                                                    -->
    <!---------------------------------------------------------------------------------------------------------------------------->
<?php Modal::begin([
    'id' => 'externalRequestsModal',
    'title' => '<span class="cop-modal-title-text">KPI - Pedidos externos</span>',
    'size' => Modal::SIZE_LARGE,
    'centerVertical' => true,
    'options' => ['class' => 'fade cop-modal'],
    'headerOptions' => ['class' => 'cop-modal-header'],
    'bodyOptions' => ['class' => 'cop-modal-body'],
    'closeButton' => [
        'class' => 'btn-close btn-close-white cop-modal-close',
        'aria-label' => 'Fechar',
    ],
]);
?>

    <div class="cop-modal-summary">
        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Pedidos pendentes')?></span>
            <strong class="cop-modal-kpi-value is-warning"><?=Html::encode(count($activeExternalRequests))?></strong>
        </div>

        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Pedidos concluídos')?></span>
            <strong class="cop-modal-kpi-value is-success"><?=Html::encode(count($closedExternalRequests))?></strong>
        </div>
    </div>

    <div class="cop-modal-section-head">
        <span class="cop-eyebrow"><?=Html::encode('Coordenação externa')?></span>
        <h6><?=Html::encode('Pedidos externos ativos neste momento')?></h6>
    </div>

<?php if ($externalRequestsProvider->getCount() > 0): ?>
    <div class="cop-modal-table-wrap">
        <div class="cop-modal-table-scroll">
            <?= GridView::widget([
                'dataProvider' => $externalRequestsProvider,
                'tableOptions' => ['class' => 'table cop-modal-table align-middle mb-0'],
                'layout' => '{items}',
                'summary' => '',
                'columns' => [
                    [
                        'label' => 'Origem',
                        'value' => 'origin'
                    ],
                    [
                        'label' => 'Detalhes',
                        'value' => 'details',
                    ],
                    [
                        'label' => 'Prioridade',
                        'value' => 'priority.description',
                    ],
                    [
                        'label' => 'Estado',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $badge = StatusType::getStatusLabels($model->statusType->id);

                            return Html::tag('span', Html::encode($model->statusType->description), [
                                'class' => $badge,
                                'style' => 'font-size: 0.95rem; color: black;',
                            ]);
                        }
                    ],
                ],
            ]) ?>
        </div>
    </div>
<?php else: ?>
    <div class="cop-empty-state">
        <?=Html::encode('Não existem pedidos externos ativos neste momento.')?>
    </div>
<?php endif; ?>

<?php Modal::end(); ?>
    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                    FIM MODAL - KPI PEDIDOS EXTERNOS                                                    -->
    <!---------------------------------------------------------------------------------------------------------------------------->


    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                    MODAL - KPI WO'S CRÍTICAS                                                           -->
    <!---------------------------------------------------------------------------------------------------------------------------->
<?php Modal::begin([
    'id' => 'criticalTasksModal',
    'title' => '<span class="cop-modal-title-text">KPI - Tarefas Críticas</span>',
    'size' => Modal::SIZE_LARGE,
    'centerVertical' => true,
    'options' => ['class' => 'fade cop-modal'],
    'headerOptions' => ['class' => 'cop-modal-header'],
    'bodyOptions' => ['class' => 'cop-modal-body'],
    'closeButton' => [
        'class' => 'btn-close btn-close-white cop-modal-close',
        'aria-label' => 'Fechar',
    ],
]);
?>

    <div class="cop-modal-summary">
        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Tarefas críticas pendentes')?></span>
            <strong class="cop-modal-kpi-value <?= Html::encode($kpis['criticalTasks']['stateClass']) ?>"><?= Html::encode(count($activeCriticalTasks)) ?></strong>
        </div>

        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Tarefas críticas concluídas')?></span>
            <strong class="cop-modal-kpi-value is-success"><?=Html::encode(count($closedCriticalTasks))?></strong>
        </div>
    </div>

    <div class="cop-modal-section-head">
        <span class="cop-eyebrow"><?=Html::encode('Coordenação externa')?></span>
        <h6><?=Html::encode('Tarefas críticas ativas')?></h6>
    </div>

<?php if ($criticalTasksProvider->getCount() ): ?>
    <div class="cop-modal-table-wrap">
        <div class="cop-modal-table-scroll">
            <?= GridView::widget([
                'dataProvider' => $criticalTasksProvider,
                'tableOptions' => ['class' => 'table cop-modal-table align-middle mb-0'],
                'layout' => '{items}',
                'summary' => '',
                'columns' => [
                    'title',
                    'description',
                    [
                        'label' => 'Estado',
                        'format' => 'raw',
                        'contentOptions' => [
                            'class' => 'text-center'
                        ],
                        'value' => function ($model) {
                            $badge = StatusType::getStatusLabels($model->status_type_id);

                            return Html::tag('span', Html::encode($model->statusType->description), [
                                'class' => $badge,
                                'style' => 'font-size: 0.95rem; color: black;',
                            ]);
                        }
                    ],
                ],
            ]) ?>
        </div>
    </div>
<?php else: ?>
    <div class="cop-empty-state">
        <?=Html::encode('Não existem tarefas críticas ativas neste momento.')?>
    </div>
<?php endif; ?>

<?php Modal::end(); ?>
    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                    FIM MODAL - KPI WO'S CRÍTICAS                                                       -->
    <!---------------------------------------------------------------------------------------------------------------------------->


    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                    MODAL - KPI EFETIVOS EXTERNOS                                                         -->
    <!---------------------------------------------------------------------------------------------------------------------------->
<?php Modal::begin([
    'id' => 'externalManpower',
    'title' => '<span class="cop-modal-title-text">KPI - Efetivos externos</span>',
    'size' => Modal::SIZE_LARGE,
    'centerVertical' => true,
    'options' => ['class' => 'fade cop-modal'],
    'headerOptions' => ['class' => 'cop-modal-header'],
    'bodyOptions' => ['class' => 'cop-modal-body'],
    'closeButton' => [
        'class' => 'btn-close btn-close-white cop-modal-close',
        'aria-label' => 'Fechar',
    ],
]);
?>

    <div class="cop-modal-summary cop-modal-summary-4">
        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Efetivos agora')?></span>
            <strong class="cop-modal-kpi-value is-success"><?=Html::encode($externalOccupancy ?? 0)?></strong>
        </div>

        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Entradas totais · 24 h')?></span>
            <strong class="cop-modal-kpi-value"><?=Html::encode($externalEntries24H ?? 0)?></strong>
        </div>

        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Saídas totais · 24 h')?></span>
            <strong class="cop-modal-kpi-value"><?=Html::encode($externalExits24H ?? 0)?></strong>
        </div>

        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Diferença · 24 h')?></span>
            <strong class="cop-modal-kpi-value <?= Html::encode($kpis['externalOccupancy']['trend'] === 'stable' ? 'is-warning' : $kpis['externalOccupancy']['trendClass']) ?>"><?= Html::encode($externalOccupancyDifference24H) ?></strong>
        </div>
    </div>

    <div class="cop-modal-section-head">
        <span class="cop-eyebrow"><?=Html::encode('Quadro obrigatório')?></span>
        <h6><?=Html::encode('Militares de outras unidades alojados')?></h6>
    </div>

<?php if ($externalOccupancyProvider->getCount() > 0): ?>
    <div class="cop-modal-table-wrap">
        <div class="cop-modal-table-scroll">
            <?= GridView::widget([
                'dataProvider' => $externalOccupancyProvider,
                'tableOptions' => ['class' => 'table cop-modal-table align-middle mb-0'],
                'layout' => '{items}',
                'summary' => '',
                'columns' => [
                    [
                        'label' => 'Ramo',
                        'value' => function ($model) {
                            return $model->unit->branch->description ?? '—';
                        },
                    ],
                    [
                        'label' => 'Unidade de origem',
                        'value' => function ($model) {
                            return $model->unit->name ?? '—';
                        },
                    ],
                    [
                        'label' => 'Efetivo alojado',
                        'value' => function ($model) {
                            return $model->people_count ?? 0;
                        },
                    ],
                    [
                        'label' => 'Local de alojamento',
                        'value' => function ($model) {
                            return $model->lodgingSite->name ?? '—';
                        },
                    ],
                ],
            ]) ?>
        </div>
    </div>
<?php else: ?>
    <div class="cop-empty-state">
        <?=Html::encode('Não há efetivos externos alojados neste momento.')?>
    </div>
<?php endif; ?>

<?php Modal::end(); ?>
    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                    FIM MODAL - KPI EFETIVOS EXTERNOS                                                     -->
    <!---------------------------------------------------------------------------------------------------------------------------->


    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                    MODAL - KPI MOBILIDADE                                                              -->
    <!---------------------------------------------------------------------------------------------------------------------------->
<?php Modal::begin([
    'id' => 'mobilityModal',
    'title' => '<span class="cop-modal-title-text">KPI - Mobilidade</span>',
    'size' => Modal::SIZE_LARGE,
    'centerVertical' => true,
    'options' => ['class' => 'fade cop-modal'],
    'headerOptions' => ['class' => 'cop-modal-header'],
    'bodyOptions' => ['class' => 'cop-modal-body'],
    'closeButton' => [
        'class' => 'btn-close btn-close-white cop-modal-close',
        'aria-label' => 'Fechar',
    ],
]);
?>

    <div class="cop-modal-summary cop-modal-summary-2">
        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Corredores Críticos')?></span>
            <div class="cop-modal-kpi-value <?=Html::encode($kpis['mobility']['stateClass'])?>">
                <?=Html::encode(!$totalCriticalRoads ? 'Sem dados' : $openCriticalRoads . '/' . $totalCriticalRoads)?>
            </div>
        </div>

        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Estacionamentos Críticos')?></span>
            <strong class="cop-modal-kpi-value"><?=Html::encode(!$totalCriticalParkings ? 'Sem dados' : $openCriticalParkings . '/' . $totalCriticalParkings)?></strong>
        </div>
    </div>

<?php if ($criticalRoadsProvider->getCount() > 0 || $criticalParkingsProvider->getCount() > 0): ?>
    <div class="row">
        <div class="col-md-6">
            <div class="cop-modal-table-wrap">
                <div class="cop-modal-section-head">
                    <span class="cop-eyebrow"><?=Html::encode('STATUS DOS CORREDORES')?></span>
                </div>
                <div class="cop-modal-table-scroll">
                    <?= GridView::widget([
                        'dataProvider' => $criticalRoadsProvider,
                        'tableOptions' => ['class' => 'table cop-modal-table align-middle mb-0'],
                        'layout' => '{items}',
                        'summary' => '',
                        'columns' => [
                            'name',
                             [
                               'label' => 'Estado',
                               'format' => 'raw',
                                 'contentOptions' => [
                                     'class' => 'text-center'
                                 ],
                               'value' => function ($model) {
                                    $badge = StatusType::getStatusLabels($model->status_type_id);

                                   return Html::tag('span', Html::encode(' '), [
                                       'class' => $badge,
                                       'style' => 'font-size: 0.95rem;',
                                   ]);
                               }
                             ],
                        ],
                    ]) ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="cop-modal-table-wrap">
                <div class="cop-modal-section-head">
                    <span class="cop-eyebrow"><?=Html::encode('STATUS DOS ESTACIONAMENTOS')?></span>
                </div>
                <div class="cop-modal-table-scroll">
                    <?= GridView::widget([
                        'dataProvider' => $criticalParkingsProvider,
                        'tableOptions' => ['class' => 'table cop-modal-table align-middle mb-0'],
                        'layout' => '{items}',
                        'summary' => '',
                        'columns' => [
                            'name',
                            [
                                'label' => 'Estado',
                                'format' => 'raw',
                                'contentOptions' => [
                                    'class' => 'text-center'
                                ],
                                'value' => function ($model) {
                                    $badge = StatusType::getStatusLabels($model->status_type_id);

                                    return Html::tag('span', Html::encode(' '), [
                                        'class' => $badge,
                                        'style' => 'font-size: 0.95rem;',
                                    ]);
                                }
                            ],
                        ],
                    ]) ?>
                </div>
            </div>
        </div>

    </div>
<?php else: ?>
    <div class="cop-empty-state">
        <?=Html::encode('Não há estradas/estacionamentos críticos INOP neste momento.')?>
    </div>
<?php endif; ?>
    </div>



<?php Modal::end(); ?>
    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                    FIM MODAL - KPI MOBILIDADE                                                          -->
    <!---------------------------------------------------------------------------------------------------------------------------->





    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                    MODAL - KPI VEDAÇÃO                                                              -->
    <!---------------------------------------------------------------------------------------------------------------------------->
<?php Modal::begin([
    'id' => 'perimeterModal',
    'title' => '<span class="cop-modal-title-text">KPI - Vedação</span>',
    'size' => Modal::SIZE_LARGE,
    'centerVertical' => true,
    'options' => ['class' => 'fade cop-modal'],
    'headerOptions' => ['class' => 'cop-modal-header'],
    'bodyOptions' => ['class' => 'cop-modal-body'],
    'closeButton' => [
        'class' => 'btn-close btn-close-white cop-modal-close',
        'aria-label' => 'Fechar',
    ],
]);
?>

    <div class="cop-modal-summary text-center">
        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('% da vedação operacional')?></span>
            <div class="cop-kpi-value <?=Html::encode($kpis['perimeter']['stateClass'])?>">
                <?=Html::encode($perimeterPercentage === null ? 'Sem dados' : $perimeterPercentage . '%' )?>
            </div>
        </div>
    </div>

    <div class="cop-modal-section-head">
        <span class="cop-eyebrow"><?=Html::encode('Incidentes ativos')?></span>
    </div>

<?php if ($inopPerimeterProvider->getCount() > 0): ?>
    <div class="cop-modal-table-wrap">
        <div class="cop-modal-table-scroll">
            <?= GridView::widget([
                'dataProvider' => $inopPerimeterProvider,
                'tableOptions' => ['class' => 'table cop-modal-table align-middle mb-0'],
                'layout' => '{items}',
                'summary' => '',
                'columns' => [
                        'name',
                    [
                        'label' => 'Estado',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $badge = StatusType::getStatusLabels($model->status_type_id);

                            return Html::tag('span', Html::encode(' '), [
                                'class' => $badge,
                                'style' => 'font-size: 0.95rem;',
                            ]);
                        }
                    ],
                    'notes'
                ],
            ]) ?>
        </div>
    </div>
<?php else: ?>
    <div class="cop-empty-state">
        <?=Html::encode('Não existem incidentes de àgua ativos neste momento.')?>
    </div>
<?php endif; ?>

<?php Modal::end(); ?>
    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                    FIM MODAL - KPI VEDAÇÃO                                                          -->
    <!---------------------------------------------------------------------------------------------------------------------------->





    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                    MODAL - KPI METEO                                                              -->
    <!---------------------------------------------------------------------------------------------------------------------------->
<?php Modal::begin([
    'id' => 'meteoModal',
    'title' => '
    <div class="d-flex align-items-center justify-content-between">
        
        <span class="cop-modal-title-text pe-3">KPI - Meteorologia</span>

        <div class="cop-support-switch-meteo" role="tablist">
            <button type="button" class="cop-support-switch-btn is-active" data-support-target="hourly" title="1H">
                <i class="fa-solid fa-clock"></i></i>
            </button>
            <button type="button" class="cop-support-switch-btn" data-support-target="daily" title="24H">
                <i class="fa-solid fa-calendar-day"></i>
            </button>
        </div>
    </div>
',
    'size' => Modal::SIZE_LARGE,
    'centerVertical' => true,
    'options' => ['class' => 'fade cop-modal'],
    'headerOptions' => ['class' => 'cop-modal-header'],
    'bodyOptions' => ['class' => 'cop-modal-body'],
    'closeButton' => [
        'class' => 'btn-close btn-close-white cop-modal-close',
        'aria-label' => 'Fechar',
    ],
]); ?>
<!------------------------------------------HOURLY-------------------------------------------------------------------->
    <div class="is-active cop-support-panel" data-support-panel="hourly">
        <div class="cop-modal-summary cop-modal-summary-4">
            <div class="cop-modal-kpi">
                <span class="cop-modal-kpi-label"><?=Html::encode('Estado')?></span>
                <strong id="meteoModalStatus" class="cop-modal-kpi-value is-success"><?=Html::encode('--')?></strong>
            </div>

            <div class="cop-modal-kpi">
                <span class="cop-modal-kpi-label"><?=Html::encode('Regras de Voo')?></span>
                <strong id="meteoModalFltCat" class="cop-modal-kpi-value"><?=Html::encode('--')?></strong>
            </div>

            <div class="cop-modal-kpi">
                <span class="cop-modal-kpi-label"><?=Html::encode('Observação')?></span>
                <strong id="meteoModalReportTime" class="cop-modal-kpi-value"><?=Html::encode('--')?></strong>
            </div>

            <div class="cop-modal-kpi">
                <span class="cop-modal-kpi-label"><?=Html::encode('Estação')?></span>
                <strong id="meteoModalStation" class="cop-modal-kpi-value"><?=Html::encode('--')?></strong>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="cop-modal-section-card h-100">
                    <div class="cop-modal-section-head">
                        <span class="cop-eyebrow"><?=Html::encode('Condição Geral')?></span>
                    </div>

                    <div class="cop-breakdown-grid">
                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Teto e Visibilidade')?></span>
                            <strong id="meteoModalCover" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>

                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Visibilidade')?></span>
                            <strong id="meteoModalVisib" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>

                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Tipo de Relatório')?></span>
                            <strong id="meteoModalType" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="cop-modal-section-card h-100">
                    <div class="cop-modal-section-head">
                        <span class="cop-eyebrow"><?=Html::encode('Vento')?></span>
                    </div>

                    <div class="cop-breakdown-grid">
                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Direção')?></span>
                            <strong id="meteoModalWdir" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>

                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Velocidade')?></span>
                            <strong id="meteoModalWspd" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>

                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Direção (graus)')?></span>
                            <strong id="meteoModalWdirDeg" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>

                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Resumo')?></span>
                            <strong id="meteoModalWindSummary" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="cop-modal-section-card h-100">
                    <div class="cop-modal-section-head">
                        <span class="cop-eyebrow"><?=Html::encode('Atmosfera')?></span>
                    </div>

                    <div class="cop-breakdown-grid">
                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Temperatura')?></span>
                            <strong id="meteoModalTemp" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>

                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Ponto de Orvalho')?></span>
                            <strong id="meteoModalDewp" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>

                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('QNH')?></span>
                            <strong id="meteoModalAltim" class="cop-breakdown-value">--</strong>
                        </div>

                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Elevação')?></span>
                            <strong id="meteoModalElev" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="cop-modal-section-card h-100">
                    <div class="cop-modal-section-head">
                        <span class="cop-eyebrow"><?=Html::encode('Estação')?></span>
                    </div>

                    <div class="cop-breakdown-grid">
                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('ICAO')?></span>
                            <strong id="meteoModalIcao" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>

                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Nome')?></span>
                            <strong id="meteoModalName" class="cop-breakdown-value">--</strong>
                        </div>

                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Latitude')?></span>
                            <strong id="meteoModalLat" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>

                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Longitude')?></span>
                            <strong id="meteoModalLon" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="cop-modal-section-head">
            <span class="cop-eyebrow"><?=Html::encode('METAR bruto')?></span>
        </div>

        <div class="cop-modal-section-card">
            <code id="meteoModalRawOb" style="display:block; white-space:normal;">--</code>
        </div>
    </div>
<!------------------------------------------ FIM HOURLY---------------------------------------------------------------->



<!------------------------------------------ DAILY--------------------------------------------------------------------->
    <div class="cop-support-panel" data-support-panel="daily">
        <div class="cop-modal-summary cop-modal-summary-4">
            <div class="cop-modal-kpi">
                <span class="cop-modal-kpi-label"><?=Html::encode('Risco 24H')?></span>
                <strong id="meteoForecastStatus" class="cop-modal-kpi-value is-warning">--</strong>
            </div>

            <div class="cop-modal-kpi">
                <span class="cop-modal-kpi-label"><?=Html::encode('Emitido')?></span>
                <strong id="meteoForecastIssued" class="cop-modal-kpi-value">--</strong>
            </div>

            <div class="cop-modal-kpi">
                <span class="cop-modal-kpi-label"><?=Html::encode('Validade')?></span>
                <strong id="meteoForecastValidity" class="cop-modal-kpi-value"><?=Html::encode('--')?></strong>
            </div>

            <div class="cop-modal-kpi">
                <span class="cop-modal-kpi-label"><?=Html::encode('Aeródromo')?></span>
                <strong id="meteoForecastStation" class="cop-modal-kpi-value"><?=Html::encode('LPMR')?></strong>
            </div>
        </div>

        <div class="cop-modal-section-card mb-4">
            <div class="cop-modal-section-head">
                <span class="cop-eyebrow"><?=Html::encode('Síntese operacional')?></span>
                <h6><?=Html::encode('Leitura rápida da previsão')?></h6>
            </div>

            <div class="cop-trend-grid-modal">
                <div class="cop-trend-box-modal">
                    <span><?=Html::encode('Estado base')?></span>
                    <strong id="meteoForecastBase"><?=Html::encode('--')?></strong>
                    <small id="meteoForecastBaseDetail"><?=Html::encode('--')?></small>
                </div>

                <div class="cop-trend-box-modal is-warning">
                    <span><?=Html::encode('Principal agravamento')?></span>
                    <strong id="meteoForecastRisk"><?=Html::encode('--')?></strong>
                    <small id="meteoForecastRiskDetail"><?=Html::encode('--')?></small>
                </div>

                <div class="cop-trend-box-modal is-success">
                    <span><?=Html::encode('Evolução provável')?></span>
                    <strong id="meteoForecastTrend"><?=Html::encode('--')?></strong>
                    <small id="meteoForecastTrendDetail"><?=Html::encode('--')?></small>
                </div>
            </div>
        </div>

        <div class="cop-modal-section-head">
            <span class="cop-eyebrow"><?=Html::encode('Janela temporal')?></span>
            <h6><?=Html::encode('Evolução prevista por períodos')?></h6>
        </div>

        <div class="cop-modal-section-card mb-4">
            <div id="meteoForecastTimeline" class="cop-systems-list">
                <div class="cop-empty-state">
                    <?=Html::encode('A carregar previsão meteorológica...')?>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="cop-modal-section-card h-100">
                    <div class="cop-modal-section-head">
                        <span class="cop-eyebrow"><?=Html::encode('Indicadores principais')?></span>
                    </div>

                    <div class="cop-breakdown-grid">
                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Vento base')?></span>
                            <strong id="meteoForecastWind" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>

                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Rajada máx.')?></span>
                            <strong id="meteoForecastMaxGust" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>

                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Visibilidade min.')?></span>
                            <strong id="meteoForecastMinVisib" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>

                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Fenómeno crítico')?></span>
                            <strong id="meteoForecastWx" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="cop-modal-section-card h-100">
                    <div class="cop-modal-section-head">
                        <span class="cop-eyebrow"><?=Html::encode('Estação')?></span>
                    </div>

                    <div class="cop-breakdown-grid">
                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('ICAO')?></span>
                            <strong id="meteoForecastIcao" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>

                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Nome')?></span>
                            <strong id="meteoForecastName" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>

                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Latitude')?></span>
                            <strong id="meteoForecastLat" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>

                        <div class="cop-breakdown-cell">
                            <span class="cop-breakdown-label"><?=Html::encode('Longitude')?></span>
                            <strong id="meteoForecastLon" class="cop-breakdown-value"><?=Html::encode('--')?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="cop-modal-section-head">
            <span class="cop-eyebrow"><?=Html::encode('TAF bruto')?></span>
        </div>
        <div class="cop-modal-section-card">
            <code id="meteoForecastRaw" style="display:block; white-space:pre-line;">--</code>
        </div>
<!------------------------------------------ FIM DAILY ---------------------------------------------------------------->
    </div>
<?php Modal::end(); ?>

    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                    MODAL - KPI METEO                                                              -->
    <!---------------------------------------------------------------------------------------------------------------------------->





    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                        MODAL - KPI ENERGIA                                                             -->
    <!---------------------------------------------------------------------------------------------------------------------------->
<?php Modal::begin([
    'id' => 'energyModal',
    'title' => '<span class="cop-modal-title-text">KPI - Postos de Transformação</span>',
    'size' => Modal::SIZE_LARGE,
    'centerVertical' => true,
    'options' => ['class' => 'fade cop-modal'],
    'headerOptions' => ['class' => 'cop-modal-header'],
    'bodyOptions' => ['class' => 'cop-modal-body'],
    'closeButton' => [
        'class' => 'btn-close btn-close-white cop-modal-close',
        'aria-label' => 'Fechar',
    ],
]);
?>

    <div class="cop-modal-summary">
        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Postos Existentes')?></span>
            <strong class="cop-modal-kpi-value <?= $totalPts ? 'is-warning' : 'is-neutral' ?>"><?=Html::encode($totalPts ? count($totalPts) : 'Sem dados')?></strong>
        </div>

        <div class="cop-modal-kpi">
            <span class="cop-modal-kpi-label"><?=Html::encode('Postos Operacionais')?></span>
            <strong class="cop-modal-kpi-value <?= $totalPts ? 'is-success' : 'is-neutral' ?>"><?=Html::encode($totalPts ? $totalOpPts : 'Sem dados')?></strong>
        </div>
    </div>

    <div class="cop-modal-section-head">
        <span class="cop-eyebrow"><?=Html::encode('postos inoperacionais')?></span>
    </div>

<?php if ($inopPtsProvider->getCount() > 0): ?>
    <div class="cop-modal-table-wrap">
        <div class="cop-modal-table-scroll">
            <?= GridView::widget([
                'dataProvider' => $inopPtsProvider,
                'tableOptions' => ['class' => 'table cop-modal-table align-middle mb-0'],
                'layout' => '{items}',
                'summary' => '',
                'columns' => [
                    'name',
                    [
                        'label' => 'Estado',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $badge = StatusType::getStatusLabels($model->status_type_id);

                            return Html::tag('span', Html::encode(' '), [
                                'class' => $badge,
                                'style' => 'font-size: 0.95rem;',
                            ]);
                        }
                    ],
                    'notes'
                ],
            ]) ?>
        </div>
    </div>
<?php else: ?>
    <div class="cop-empty-state">
        <?=Html::encode('Não existem postos de transformação inoperacionais no momento.')?>
    </div>
<?php endif; ?>

<?php Modal::end(); ?>
    <!---------------------------------------------------------------------------------------------------------------------------->
    <!--                                    FIM MODAL - KPI ENERGIA                                                             -->
    <!---------------------------------------------------------------------------------------------------------------------------->





<!--JS para correr o mapa-->
<?php
$this->registerJs('window.copMapReadOnly = initCopMapReadOnly(' . Json::htmlEncode($copMapOptions) . ');');
$this->registerJs('startDashboardRefresh(' . Json::htmlEncode([
    'metar' => Url::to(['dashboard/meteo']),
    'taf' => Url::to(['dashboard/taf']),
]) . ');');
?>

<!--JS para switch de botões no KPI de apoios (lateral direita)-->
<?php
$this->registerJs(<<<JS
document.querySelectorAll('.cop-support-switch').forEach(function (switchEl) {
    const buttons = switchEl.querySelectorAll('.cop-support-switch-btn');
    const module = switchEl.closest('.cop-module');
    if (!module) return;

    const panels = module.querySelectorAll('.cop-support-panel');
    const titleEl = module.querySelector('h3');

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = btn.dataset.supportTarget;

            buttons.forEach(function (b) {
                b.classList.remove('is-active');
            });

            panels.forEach(function (panel) {
                panel.classList.remove('is-active');
            });

            btn.classList.add('is-active');

            const activePanel = module.querySelector('.cop-support-panel[data-support-panel="' + target + '"]');
            if (activePanel) {
                activePanel.classList.add('is-active');
            }

            if (titleEl) {
                if (target === 'internal') {
                    titleEl.textContent = 'Apoios Internos';
                } else if (target === 'external') {
                    titleEl.textContent = 'Apoios Externos';
                } else if (target === 'combined') {
                    titleEl.textContent = 'Visão Geral';
                }
            }
        });
    });
});
JS);
?>

<!--JS para switch de botões no KPI de meteo-->
<?php
$this->registerJs(<<<JS
document.querySelectorAll('.cop-support-switch-meteo').forEach(function (switchEl) {
    const buttons = switchEl.querySelectorAll('.cop-support-switch-btn');

    // vai ao modal inteiro
    const modal = switchEl.closest('.modal-content, .modal, .cop-modal');
    if (!modal) return;

    // procura os painéis deste modal
    const panels = modal.querySelectorAll('.cop-support-panel[data-support-panel]');

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = btn.dataset.supportTarget;

            buttons.forEach(function (b) {
                b.classList.remove('is-active');
            });

            panels.forEach(function (panel) {
                panel.classList.remove('is-active');
            });

            btn.classList.add('is-active');

            const activePanel = modal.querySelector('.cop-support-panel[data-support-panel="' + target + '"]');
            if (activePanel) {
                activePanel.classList.add('is-active');
            }
        });
    });
});
JS);
?>


<?php
$this->registerJs(<<<JS
(function () {
    const toggleBtn = document.getElementById('copNavbarToggle');
    if (!toggleBtn) return;

    const body = document.body;
    const icon = toggleBtn.querySelector('i');
    const storageKey = 'cop-navbar-hidden';

    function syncNavbarState() {
        const isHidden = body.classList.contains('cop-navbar-hidden');

        toggleBtn.setAttribute('aria-expanded', String(!isHidden));
        if (icon) {
            icon.classList.remove('fa-chevron-up', 'fa-chevron-down');
            icon.classList.add(isHidden ? 'fa-chevron-down' : 'fa-chevron-up');
        }

        toggleBtn.setAttribute(
            'title',
            isHidden ? 'Mostrar barra superior' : 'Esconder barra superior'
        );

        toggleBtn.setAttribute(
            'aria-label',
            isHidden ? 'Mostrar barra superior' : 'Esconder barra superior'
        );
    }

    if (localStorage.getItem(storageKey) === '1') {
        body.classList.add('cop-navbar-hidden');
    }

    syncNavbarState();
    toggleBtn.addEventListener('click', function () {
        body.classList.toggle('cop-navbar-hidden');

        const isHidden = body.classList.contains('cop-navbar-hidden');
        localStorage.setItem(storageKey, isHidden ? '1' : '0');

        syncNavbarState();
    });
})();
JS);
?>