const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const weather = {};
vm.runInNewContext(fs.readFileSync(__dirname + '/../../../common/web/js/script-meteo.js', 'utf8'), weather);

test('Rajadas a partir de 30 kt são críticas mesmo com boa visibilidade', () => {
    const obs = {wspd: 20, fltCat: 'VFR', cover: 'CAVOK'};
    assert.equal(weather.getMeteoStatus(obs).label, 'ALERTA');
    for (const gust of [30, 31, 40, 100]) {
        assert.equal(weather.getMeteoStatus({...obs, wgst: gust}).label, 'CRÍTICO');
        assert.equal(weather.getMeteoStatus({...obs, rawOb: '27020G' + gust + 'KT'}).label, 'CRÍTICO');
    }
});

test('Uma observação vazia não representa condições normais', () => {
    assert.equal(weather.getMeteoStatus({}).label, 'SEM DADOS');
    assert.equal(weather.getMeteoStatus({wspd: 0, fltCat: 'VFR'}).label, 'NORMAL');
});

test('Hora de Lisboa no verão e no inverno', () => {
    assert.equal(weather.formatLocalTimePT('2026-07-01T12:00:00Z'), '13:00');
    assert.equal(weather.formatLocalTimePT('2026-01-01T12:00:00Z'), '12:00');
});
