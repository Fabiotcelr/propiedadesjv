(function () {
    'use strict';

    var DEBOUNCE_MS = 220;

    function debounce(fn, ms) {
        var timer;
        return function () {
            var args = arguments;
            var ctx = this;
            clearTimeout(timer);
            timer = setTimeout(function () { fn.apply(ctx, args); }, ms);
        };
    }

    function cellValue(td) {
        if (!td) return '';
        if (td.dataset.filterValue) return td.dataset.filterValue.trim().toLowerCase();
        var tagged = td.querySelector('[data-filter-value]');
        if (tagged && tagged.dataset.filterValue) {
            return tagged.dataset.filterValue.trim().toLowerCase();
        }
        return td.textContent.trim().toLowerCase();
    }

    function isGroupedTable(table) {
        return table.classList.contains('admin-table--grouped');
    }

    function getTableBodies(table) {
        return [...table.querySelectorAll('tbody')].filter(function (b) {
            return !b.classList.contains('admin-table__empty-body');
        });
    }

    function getDataRows(table) {
        var rows = [];
        getTableBodies(table).forEach(function (tbody) {
            rows.push(...[...tbody.querySelectorAll('tr')].filter(function (r) {
                return !r.classList.contains('admin-table__empty-filter')
                    && !r.classList.contains('admin-table__row--detail');
            }));
        });
        return rows;
    }

    function collectUniqueValues(table, col) {
        var values = new Set();

        getDataRows(table).forEach(function (row) {
            var cells = row.querySelectorAll('td');
            var text = (cells[col] ? cells[col].textContent : '').trim();
            if (text && text !== '—') values.add(text);
        });

        return [...values].sort(function (a, b) {
            return a.localeCompare(b, 'es', { sensitivity: 'base' });
        });
    }

    function rowMatches(dataRow, filters) {
        var cells = dataRow.querySelectorAll('td');

        for (var i = 0; i < filters.length; i++) {
            var f = filters[i];
            if (!f.value) continue;

            var raw = cellValue(cells[f.col]);

            if (f.type === 'date') {
                if (raw.indexOf(f.value) !== 0) return false;
            } else if (f.type === 'select') {
                if (raw !== f.value) return false;
            } else {
                if (raw.indexOf(f.value) === -1) return false;
            }
        }
        return true;
    }

    function applyFilters(table) {
        var filterRow = table.querySelector('thead tr.admin-table__filters');
        if (!filterRow) return;

        var filters = [...filterRow.querySelectorAll('[data-col]')].map(function (el) {
            var val = el.tagName === 'SELECT' ? el.value : el.value.trim();
            return {
                col: parseInt(el.dataset.col, 10),
                type: el.dataset.filterType || 'text',
                value: val.toLowerCase(),
                el: el,
            };
        });

        var bodies = getTableBodies(table);
        if (!bodies.length) return;

        var visibleCount = 0;
        var activeFilters = 0;

        filters.forEach(function (f) {
            if (f.value) activeFilters++;
            f.el.classList.toggle('is-active', !!f.value);
            var wrap = f.el.closest('.admin-table__filter-cell');
            if (wrap) {
                var clearBtn = wrap.querySelector('.admin-table__filter-clear');
                if (clearBtn) clearBtn.hidden = !f.value;
            }
        });

        if (isGroupedTable(table)) {
            bodies.forEach(function (tbody) {
                var dataRow = tbody.querySelector('tr.admin-table__row--data');
                if (!dataRow) return;
                var visible = rowMatches(dataRow, filters);
                tbody.style.display = visible ? '' : 'none';
                if (visible) visibleCount++;
            });
        } else {
            var tbody = bodies[0];
            var rows = [...tbody.querySelectorAll('tr')];
            var processed = new Set();

            for (var i = 0; i < rows.length; i++) {
                var row = rows[i];
                if (processed.has(row)) continue;
                if (row.classList.contains('admin-table__empty-filter')) continue;

                var group = row.dataset.filterGroup;
                var dataRow = row;
                var detailRow = null;

                if (group) {
                    dataRow = rows.find(function (r) {
                        return r.dataset.filterGroup === group && r.classList.contains('admin-table__row--data');
                    }) || row;
                    detailRow = rows.find(function (r) {
                        return r.dataset.filterGroup === group && r.classList.contains('admin-table__row--detail');
                    }) || null;
                }

                if (dataRow.classList.contains('admin-table__row--detail')) continue;

                processed.add(dataRow);
                if (detailRow) processed.add(detailRow);

                var visible = rowMatches(dataRow, filters);
                dataRow.style.display = visible ? '' : 'none';
                if (detailRow) detailRow.style.display = visible ? '' : 'none';
                if (visible) visibleCount++;
            }
        }

        var total = getDataRows(table).length;
        var toolbar = table.previousElementSibling;
        if (toolbar && toolbar.classList.contains('admin-table-toolbar')) {
            var countEl = toolbar.querySelector('.admin-table-toolbar__count');
            var clearAll = toolbar.querySelector('.admin-table-toolbar__clear');

            if (countEl) {
                if (activeFilters > 0) {
                    countEl.textContent = 'Mostrando ' + visibleCount + ' de ' + total + ' registros';
                } else {
                    countEl.textContent = total + ' registro' + (total === 1 ? '' : 's');
                }
            }
            if (clearAll) clearAll.hidden = activeFilters === 0;
        }

        var emptyBody = table.querySelector('tbody.admin-table__empty-body');
        var hasData = total > 0;

        if (hasData && visibleCount === 0) {
            if (!emptyBody) {
                emptyBody = document.createElement('tbody');
                emptyBody.className = 'admin-table__empty-body';
                var emptyRow = document.createElement('tr');
                emptyRow.className = 'admin-table__empty-filter';
                var td = document.createElement('td');
                td.colSpan = table.querySelectorAll('thead tr:first-child th').length;
                td.innerHTML = '<div class="admin-table__empty-msg">Ningún resultado coincide con los filtros.<br><button type="button" class="admin-table-toolbar__clear admin-table-toolbar__clear--inline">Limpiar filtros</button></div>';
                emptyRow.appendChild(td);
                emptyBody.appendChild(emptyRow);
                table.appendChild(emptyBody);
                emptyBody.querySelector('button').addEventListener('click', function () {
                    clearAllFilters(table);
                });
            }
            emptyBody.style.display = '';
        } else if (emptyBody) {
            emptyBody.style.display = 'none';
        }
    }

    function clearAllFilters(table) {
        var filterRow = table.querySelector('thead tr.admin-table__filters');
        if (!filterRow) return;

        filterRow.querySelectorAll('input, select').forEach(function (el) {
            el.value = '';
            el.classList.remove('is-active');
            var wrap = el.closest('.admin-table__filter-cell');
            if (wrap) {
                var clearBtn = wrap.querySelector('.admin-table__filter-clear');
                if (clearBtn) clearBtn.hidden = true;
            }
        });
        applyFilters(table);
    }

    function wrapFilterControl(el) {
        var wrap = document.createElement('div');
        wrap.className = 'admin-table__filter-cell';
        wrap.appendChild(el);

        var clearBtn = document.createElement('button');
        clearBtn.type = 'button';
        clearBtn.className = 'admin-table__filter-clear';
        clearBtn.hidden = true;
        clearBtn.setAttribute('aria-label', 'Quitar filtro');
        clearBtn.innerHTML = '&times;';
        clearBtn.addEventListener('click', function () {
            el.value = '';
            el.classList.remove('is-active');
            clearBtn.hidden = true;
            applyFilters(el.closest('table'));
        });
        wrap.appendChild(clearBtn);
        return wrap;
    }

    function buildSelect(col, type, options) {
        var select = document.createElement('select');
        select.className = 'admin-table__filter-input';
        select.dataset.col = String(col);
        select.dataset.filterType = 'select';

        var html = '<option value="">Todos</option>';
        options.forEach(function (o) {
            html += '<option value="' + o.toLowerCase().replace(/"/g, '&quot;') + '">' + o + '</option>';
        });
        select.innerHTML = html;
        select.addEventListener('change', function () {
            applyFilters(select.closest('table'));
        });
        return select;
    }

    function initTable(table) {
        var headerRow = table.querySelector('thead tr:first-child');
        if (!headerRow) return;

        var ths = [...headerRow.querySelectorAll('th')];
        var filterRow = document.createElement('tr');
        filterRow.className = 'admin-table__filters';

        var toolbar = document.createElement('div');
        toolbar.className = 'admin-table-toolbar';
        toolbar.innerHTML =
            '<span class="admin-table-toolbar__count"></span>' +
            '<button type="button" class="admin-table-toolbar__clear" hidden>Limpiar filtros</button>';
        table.parentNode.insertBefore(toolbar, table);

        toolbar.querySelector('.admin-table-toolbar__clear').addEventListener('click', function () {
            clearAllFilters(table);
        });

        var debouncedApply = debounce(function () { applyFilters(table); }, DEBOUNCE_MS);

        ths.forEach(function (th, col) {
            var td = document.createElement('th');
            var filterType = th.dataset.filter || 'text';
            var isAction = filterType === 'none' || /acci[oó]n(es)?/i.test(th.textContent.trim());

            if (isAction) {
                td.innerHTML = '';
            } else if (filterType === 'date') {
                var dateInput = document.createElement('input');
                dateInput.type = 'date';
                dateInput.className = 'admin-table__filter-input admin-table__filter-input--date';
                dateInput.dataset.col = String(col);
                dateInput.dataset.filterType = 'date';
                dateInput.title = 'Filtrar por fecha';
                dateInput.addEventListener('change', function () { applyFilters(table); });
                td.appendChild(wrapFilterControl(dateInput));
            } else if (filterType === 'select' || filterType === 'select-dynamic') {
                var opts = (th.dataset.filterOptions || '').split('|').filter(Boolean);
                if (!opts.length || filterType === 'select-dynamic') {
                    opts = collectUniqueValues(table, col);
                }
                td.appendChild(wrapFilterControl(buildSelect(col, filterType, opts)));
            } else {
                var input = document.createElement('input');
                input.type = 'search';
                input.className = 'admin-table__filter-input';
                input.placeholder = th.dataset.filterPlaceholder || 'Buscar…';
                input.dataset.col = String(col);
                input.dataset.filterType = 'text';
                input.autocomplete = 'off';
                input.addEventListener('input', debouncedApply);
                input.addEventListener('search', function () { applyFilters(table); });
                td.appendChild(wrapFilterControl(input));
            }

            filterRow.appendChild(td);
        });

        headerRow.parentNode.appendChild(filterRow);
        applyFilters(table);
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.admin-table--filterable').forEach(initTable);
    });
})();
