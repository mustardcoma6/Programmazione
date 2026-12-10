const clean = value => String(value ?? '').trim();
const header = value => clean(value).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
const leagueRound = /^(\d+)\s*[ªº°.]?\s*giornata\s+lega$/i;
const seriesRound = /^(\d+)\s*[ªº°.]?\s*giornata\s+serie\s+a$/i;

function scores(value, row) {
    if (!clean(value) || clean(value) === '-') return { home_score: null, away_score: null };

    const parts = clean(value).match(/^(\d+)\s*[-–:]\s*(\d+)$/);
    if (!parts) throw new Error(`Riga ${row}: risultato non valido. Usa il formato 2-1.`);

    return { home_score: Number(parts[1]), away_score: Number(parts[2]) };
}

function dateValue(value, row) {
    if (value == null || value === '') return null;
    if (value instanceof Date && !Number.isNaN(value.valueOf())) return value.toISOString().slice(0, 10);

    const text = clean(value);
    if (/^\d{4}-\d{2}-\d{2}$/.test(text)) return text;

    const italian = text.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
    if (italian) return `${italian[3]}-${italian[2].padStart(2, '0')}-${italian[1].padStart(2, '0')}`;

    throw new Error(`Riga ${row}: data non valida. Usa una data Excel o il formato GG/MM/AAAA.`);
}

function roundValue(value, row) {
    if (!clean(value)) return null;
    const match = clean(value).match(/^(\d+)\s*[ªº°]?$/);
    if (!match) throw new Error(`Riga ${row}: la giornata deve essere un numero.`);
    return Number(match[1]);
}

function tabularMatches(rows, index, competition) {
    const columns = rows[index].map(header);
    const matches = [];
    for (let position = index + 1; position < rows.length; position++) {
        const row = rows[position];
        if (!row.some(value => clean(value))) continue;

        const val = name => row[columns.indexOf(name)];
        const line = position + 1;
        const round = roundValue(val('giornata'), line);
        const phase = clean(val('fase')) || (round ? `Giornata ${round}` : '');
        const home = clean(val('casa'));
        const away = clean(val('trasferta'));

        if (!home || !away || !phase || (competition === 'campionato' && !round)) {
            throw new Error(`Riga ${line}: completa le squadre e indica la giornata o la fase della coppa.`);
        }

        matches.push({
            phase, round, home, away,
            group_name: clean(val('girone')),
            series_round: roundValue(val('giornata serie a'), line),
            match_date: dateValue(val('data'), line),
            ...scores(val('risultato'), line),
        });
    }
    return matches;
}

export function parseFixtureRows(rows, competition) {
    const table = rows.findIndex(row => row.map(header).includes('casa') && row.map(header).includes('trasferta'));
    if (table !== -1) return tabularMatches(rows, table, competition);

    const matches = [];
    const blocks = new Map();
    for (const [index, row] of rows.entries()) {
        for (const col of [0, 6]) {
            const heading = clean(row[col]).match(leagueRound);
            if (heading) {
                if (competition !== 'campionato') {
                    throw new Error('Per importare una coppa, usa le intestazioni Casa, Trasferta e Giornata o Fase.');
                }
                blocks.set(col, {
                    round: Number(heading[1]),
                    series_round: Number(clean(row[col + 2]).match(seriesRound)?.[1]) || null,
                });
                continue;
            }

            const round = blocks.get(col);
            if (!round || (!clean(row[col]) && !clean(row[col + 3]))) continue;
            if (!clean(row[col]) || !clean(row[col + 3])) throw new Error(`Riga ${index + 1}: manca una squadra.`);

            matches.push({
                ...round,
                phase: `Giornata ${round.round}`,
                home: clean(row[col]),
                away: clean(row[col + 3]),
                ...scores(row[col + 4], index + 1),
            });
        }
    }

    return matches;
}
