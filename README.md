<div align="center">

<img src="docs/patch-cob.png" alt="Patch COB" width="170"/>

# Common Operational Picture BA5

### Dashboard operacional para apoio à decisão, acompanhamento de ocorrências e visualização do estado da unidade em tempo quase real.

![HTML](https://img.shields.io/badge/HTML5-Interface-E34F26?style=for-the-badge&logo=html5&logoColor=white)
![CSS](https://img.shields.io/badge/CSS3-Design-1572B6?style=for-the-badge&logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Dashboard-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![PHP](https://img.shields.io/badge/PHP-API-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Leaflet](https://img.shields.io/badge/Leaflet-Mapa-199900?style=for-the-badge&logo=leaflet&logoColor=white)

</div>

---

## Sobre o projeto

O **Common Operational Picture BA5**, também referido como **COB**, é uma aplicação web desenvolvida com o objetivo de centralizar informação operacional relevante da Base Aérea Nº 5 e apresentá-la de forma clara, visual e rápida de interpretar.

A solução permite acompanhar o estado geral da unidade através de um **dashboard interativo**, onde são apresentados indicadores críticos, informação de habitabilidade, tarefas operacionais, riscos, decisões recentes, ocorrências no terreno e elementos georreferenciados sobre a planta da base.

O projeto foi pensado para apoiar a tomada de decisão em contexto operacional, permitindo que diferentes áreas de informação estejam reunidas num único ponto de consulta.

---

## Objetivo

O principal objetivo do COB é fornecer uma visão operacional comum, atualizada e acessível, permitindo:

- visualizar rapidamente o estado da unidade;
- identificar zonas condicionadas, interditas ou operacionais;
- acompanhar tarefas críticas e trabalhos em curso;
- consultar indicadores de segurança, energia, água, mobilidade e alojamento;
- registar e acompanhar decisões operacionais;
- apoiar a coordenação entre equipas e responsáveis;
- reduzir a dispersão de informação em documentos, mensagens ou ficheiros separados.

---

## Funcionalidades principais

### Dashboard operacional

O dashboard apresenta a informação de forma organizada em quatro zonas principais:

- **Barra superior de KPIs**, com indicadores de decisão rápida;
- **Mapa central**, baseado na planta da BA5 e com camadas operacionais;
- **Painéis laterais**, com informação de habitabilidade, equipamentos, pedidos e apoios;
- **Barra inferior**, dedicada ao controlo de execução, decisões e riscos.

### Mapa interativo

O mapa é construído com recurso à biblioteca **Leaflet.js** e permite representar elementos operacionais diretamente sobre a planta da unidade, incluindo:

- estado R/A/V por edifício ou área;
- corredores e vias logísticas;
- pontos críticos;
- incidentes;
- tarefas WO no terreno;
- equipamentos e elementos de navegação.

### Indicadores operacionais

A aplicação inclui KPIs para acompanhamento de áreas essenciais, tais como:

- segurança;
- perímetro;
- energia;
- água;
- mobilidade interna;
- camas disponíveis;
- efetivos externos alojados;
- tarefas WO críticas;
- meteorologia operacional.

### Gestão de dados

O painel de gestão grava os registos em MySQL. O mapa recebe as localizações e os alojamentos em GeoJSON. As permissões de cada conta determinam que operações estão disponíveis.

## Como executar em desenvolvimento

A aplicação usa Yii 2, PHP 8.2, MySQL 8 e bibliotecas JavaScript locais. A partir da raiz do projeto, com Composer e Node.js instalados, execute

```sh
composer install
npm ci --ignore-scripts
php init --env=Development --overwrite=n
```

1. Crie duas bases MySQL independentes. Importe `0_BD/ba5cop_11MAY.sql` numa base de desenvolvimento vazia. Para os testes, copie apenas a estrutura das tabelas para a segunda base.
2. Configure a ligação de desenvolvimento em `common/config/main-local.php` e a de testes em `common/config/test-local.php`. Confirme que os nomes são diferentes antes de executar os testes, que alteram dados.
3. Confirme as migrações pendentes com `php yii migrate/new` e aplique-as com `php yii migrate` antes de abrir o painel. Ao preparar a base de testes, copie a estrutura já atualizada.
4. Inicie os servidores em terminais separados. A variável `COP_FRONTEND_URL` define o destino de «Abrir COP» no painel de gestão.

```sh
php -S 127.0.0.1:20080 -t frontend/web
COP_FRONTEND_URL=http://127.0.0.1:20080/ php -S 127.0.0.1:21080 -t backend/web
```

Use `vendor/bin/codecept run` para correr os testes. O painel requer uma conta com as permissões adequadas. Os relatórios METAR e TAF dependem de acesso HTTPS a `aviationweather.gov`.

Execute também `node --test frontend/tests/js/weather.test.js` para validar as regras das rajadas e a hora de Lisboa com observações simuladas.

### Atualização do painel e dos apoios

A migração `m261220_210000_dashboard_history` cria o campo `request.approved_at` e a tabela `dashboard_change`. Os apoios passam a contar no dia da aprovação. Os pedidos antigos sem data de aprovação conhecida conservam a data de criação como referência.

O painel atualiza os dados operacionais, o mapa e a meteorologia em conjunto. Uma falha parcial identifica a fonte em falta e conserva a hora da última atualização completa. Durante as primeiras 24 horas, os cartões indicam desde quando há histórico. As alterações de camas livres, incidentes, pedidos e tarefas são registadas quando a aplicação grava os dados. Escritas diretas por SQL ficam fora deste histórico.

## Segurança e limitações

Use o modo de desenvolvimento apenas num ambiente isolado. O mapa da página inicial e o respetivo GeoJSON estão acessíveis a visitantes. Restrinja o acesso à rede autorizada e reveja os dados antes de disponibilizar a aplicação. Faça uma cópia de segurança antes de executar operações de limpeza.

---

## Autor

Desenvolvido por **Diogo Jacinto** no âmbito do projeto de estágio em **Programação de Sistemas de Informação**.

---

<div align="center">

**COB BA5 — Informação operacional clara, centralizada e orientada à decisão.**

</div>
