(function () {
    function renderAllCharts() {
        const dataEl = document.getElementById('ticketreports-chart-data');
        if (!dataEl) {
            return;
        }
        if (typeof window.echarts === 'undefined') {
            setTimeout(renderAllCharts, 100);
            return;
        }

        let chartData = {};
        try {
            chartData = JSON.parse(dataEl.getAttribute('data-charts') || '{}');
        } catch (e) {
            return;
        }

        const instances = [];
        const initOpts = { renderer: 'svg' };

        // 1. Evolucao Mensal
        const elTimeline = document.getElementById('chartTimeline');
        if (elTimeline && chartData.timeline) {
            const c1 = window.echarts.init(elTimeline, null, initOpts);
            const labels = Object.keys(chartData.timeline);
            c1.setOption({
                animation: false,
                tooltip: { trigger: 'axis' },
                legend: { data: ['Abertos', 'Solucionados'], bottom: 0 },
                grid: { top: 20, left: 45, right: 20, bottom: 35 },
                xAxis: { type: 'category', data: labels },
                yAxis: { type: 'value' },
                series: [
                    {
                        name: 'Abertos',
                        type: 'line',
                        smooth: true,
                        data: labels.map(function (k) { return chartData.timeline[k].opened; }),
                        itemStyle: { color: '#206bc4' },
                        areaStyle: { color: 'rgba(32, 107, 196, 0.15)' }
                    },
                    {
                        name: 'Solucionados',
                        type: 'line',
                        smooth: true,
                        data: labels.map(function (k) { return chartData.timeline[k].solved; }),
                        itemStyle: { color: '#2fb344' },
                        areaStyle: { color: 'rgba(47, 179, 68, 0.15)' }
                    }
                ]
            });
            instances.push(c1);
        }

        // 2. Distribuicao por Status
        const elStatus = document.getElementById('chartStatus');
        if (elStatus && chartData.status) {
            const c2 = window.echarts.init(elStatus, null, initOpts);
            const stData = Object.keys(chartData.status).map(function (k) {
                return { name: k, value: chartData.status[k] };
            });
            c2.setOption({
                animation: false,
                tooltip: { trigger: 'item' },
                legend: { orient: 'horizontal', bottom: 0, textStyle: { fontSize: 11 } },
                series: [{
                    type: 'pie',
                    radius: ['42%', '68%'],
                    center: ['50%', '42%'],
                    label: { show: false },
                    data: stData
                }]
            });
            instances.push(c2);
        }

        // 3. Top 5 Categorias
        const elCat = document.getElementById('chartCategory');
        if (elCat && chartData.category) {
            const c3 = window.echarts.init(elCat, null, initOpts);
            const catKeys = Object.keys(chartData.category).reverse();
            const catVals = catKeys.map(function (k) { return chartData.category[k]; });
            c3.setOption({
                animation: false,
                tooltip: { trigger: 'axis' },
                grid: { top: 10, left: 160, right: 30, bottom: 25 },
                xAxis: { type: 'value' },
                yAxis: {
                    type: 'category',
                    data: catKeys.map(function (s) { return s.length > 28 ? s.slice(-28) : s; }),
                    axisLabel: { fontSize: 10 }
                },
                series: [{
                    type: 'bar',
                    data: catVals,
                    itemStyle: { color: '#4263eb' },
                    label: { show: true, position: 'right' }
                }]
            });
            instances.push(c3);
        }

        // 4. Chamados por Entidade
        const elEnt = document.getElementById('chartEntity');
        if (elEnt && chartData.entity) {
            const c4 = window.echarts.init(elEnt, null, initOpts);
            const entKeys = Object.keys(chartData.entity);
            const entVals = entKeys.map(function (k) { return chartData.entity[k]; });
            c4.setOption({
                animation: false,
                tooltip: { trigger: 'axis' },
                grid: { top: 20, left: 45, right: 15, bottom: 55 },
                xAxis: {
                    type: 'category',
                    data: entKeys.map(function (s) { return s.replace(/^.*>\s*/, ''); }),
                    axisLabel: { rotate: 25, fontSize: 10 }
                },
                yAxis: { type: 'value' },
                series: [{
                    type: 'bar',
                    data: entVals,
                    itemStyle: { color: '#0ca678' },
                    label: { show: true, position: 'top' }
                }]
            });
            instances.push(c4);
        }

        window.addEventListener('resize', function () {
            instances.forEach(function (inst) { inst.resize(); });
        });
        window.addEventListener('beforeprint', function () {
            instances.forEach(function (inst) { inst.resize(); });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', renderAllCharts);
    } else {
        renderAllCharts();
    }
})();
    document.querySelectorAll('.js-table-search').forEach(function (input) {
        input.addEventListener('input', function () {
            const term = this.value.toLowerCase().trim();
            const table = document.querySelector(this.getAttribute('data-target'));
            if (!table) return;
            table.querySelectorAll('tbody tr').forEach(function (tr) {
                if (tr.classList.contains('extra-print-row') && term === '') {
                    tr.classList.add('d-none');
                    return;
                }
                const match = tr.textContent.toLowerCase().indexOf(term) !== -1;
                tr.style.display = match ? '' : 'none';
                if (match && term !== '') {
                    tr.classList.remove('d-none');
                }
            });
        });
    });

    document.querySelectorAll('.js-export-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const orig = this.innerHTML;
            this.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Gerando...';
            const self = this;
            setTimeout(function () { self.innerHTML = orig; }, 3000);
        });
        document.querySelectorAll('.js-table-search').forEach(function (input) {
        input.addEventListener('input', function () {
            const term = this.value.toLowerCase().trim();
            const table = document.querySelector(this.getAttribute('data-target'));
            if (!table) return;

            table.querySelectorAll('tbody tr').forEach(function (tr) {
                const isExtra = tr.classList.contains('extra-print-row');

                if (term === '') {
                    tr.style.removeProperty('display');
                    tr.classList.remove('print-hide-filtered');
                    if (isExtra) {
                        tr.classList.add('d-none');
                    }
                    return;
                }

                const match = tr.textContent.toLowerCase().indexOf(term) !== -1;
                if (match) {
                    tr.classList.remove('d-none', 'print-hide-filtered');
                    tr.style.removeProperty('display');
                } else {
                    tr.style.setProperty('display', 'none', 'important');
                    tr.classList.add('print-hide-filtered');
                }
            });
        });
    });

    document.querySelectorAll('.js-export-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const orig = this.innerHTML;
            this.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Gerando...';
            const self = this;
            setTimeout(function () { self.innerHTML = orig; }, 3000);
        });
    });

    });

