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

### Gestão de dados por ficheiros JSON

Os dados do dashboard são armazenados em ficheiros JSON, permitindo uma estrutura simples, leve e fácil de atualizar. Entre os principais ficheiros de dados encontram-se:

```text
data/
├── kpis.json
├── habitabilidade.json
├── mapa.json
├── wo_tracker.json
├── decisoes.json
├── riscos.json
├── apoio_dado.json
├── equipamentos_nav.json
└── kpi_detalhes.json
```

### Editor de dados

Além do dashboard, o projeto inclui uma página de edição que permite atualizar a informação apresentada. Quando utilizado em ambiente com servidor local, o editor grava alterações através de uma pequena API em PHP e cria cópias de segurança dos ficheiros alterados.

---

## Tecnologias utilizadas

| Tecnologia | Utilização |
|---|---|
| **HTML5** | Estrutura das páginas da aplicação |
| **CSS3** | Estilização visual do dashboard e do editor |
| **JavaScript** | Lógica de carregamento, atualização e interação da interface |
| **Leaflet.js** | Visualização do mapa interativo sobre a planta da BA5 |
| **JSON** | Armazenamento e organização dos dados operacionais |
| **PHP** | API simples para leitura e escrita dos ficheiros de dados |
| **WAMP** | Ambiente local recomendado para execução com gravação de dados |

---

## Estrutura do projeto

```text
cob/
├── api/
│   ├── read.php
│   └── write.php
│
├── data/
│   ├── _backup/
│   ├── apoio_dado.json
│   ├── decisoes.json
│   ├── equipamentos_nav.json
│   ├── habitabilidade.json
│   ├── kpis.json
│   ├── kpi_detalhes.json
│   ├── mapa.json
│   ├── riscos.json
│   └── wo_tracker.json
│
├── leaflet/
│   ├── images/
│   ├── leaflet.css
│   └── leaflet.js
│
├── briefing.html
├── editor.html
├── index.html
├── planta_ba5.jpeg
├── Manual_Implementacao_COP_BA5.pdf
├── Manual_Operacao_COP_BA5.pdf
├── README_FILEMODE.txt
└── README_WAMP.txt
```

---

## Como executar

### Opção recomendada: WAMP

1. Copiar a pasta do projeto para a pasta `www` do WAMP:

```text
C:\wamp64\www\cop_ba5\
```

2. Confirmar que o Apache e o PHP estão ativos.

3. Abrir no navegador:

```text
http://localhost/cop_ba5/index.html
```

4. Para aceder ao editor:

```text
http://localhost/cop_ba5/editor.html
```

### Opção alternativa: modo local

Também é possível abrir o projeto em modo local, embora com limitações impostas pelo navegador. Neste modo, os dados JSON podem ter de ser carregados manualmente através da interface.

---

## Atualização da informação

O dashboard foi pensado para funcionar com informação atualizada de forma frequente. A aplicação permite atualizar automaticamente os dados em ambiente local com servidor, lendo os ficheiros JSON presentes na pasta `data/`.

Quando são feitas alterações através do editor, os ficheiros são gravados pela API PHP e são criadas cópias de segurança na pasta:

```text
data/_backup/
```

---

## Segurança e limitações

Esta aplicação foi desenvolvida para utilização em contexto interno/local. A API PHP utiliza uma lista de ficheiros permitidos para evitar escrita indevida noutros ficheiros, mas o projeto não deve ser exposto diretamente à Internet sem medidas adicionais de autenticação, controlo de acessos e validação.

---

## Estado do projeto

O projeto encontra-se numa versão funcional de protótipo/demonstração, com dashboard, editor, dados operacionais em JSON, mapa interativo e documentação de apoio.

---

## Autor

Desenvolvido por **Diogo Jacinto** no âmbito do projeto de estágio em **Programação de Sistemas de Informação**.

---

<div align="center">

**COB BA5 — Informação operacional clara, centralizada e orientada à decisão.**

</div>
