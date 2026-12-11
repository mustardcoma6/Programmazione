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

function fantasy(value, row) {
    if (!clean(value)) return null;
    const points = Number(clean(value).replace(',', '.'));
    if (!Number.isFinite(points) || points < 0) throw new Error(`Riga ${row}: fantapunteggio non valido.`);
    return points;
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
            home_fantasy_score: fantasy(val('fantapunti casa'), line),
            away_fantasy_score: fantasy(val('fantapunti trasferta'), line),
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

            const result = scores(row[col + 4], index + 1);
            matches.push({
                ...round,
                phase: `Giornata ${round.round}`,
                home: clean(row[col]),
                away: clean(row[col + 3]),
                ...result,
                home_fantasy_score: result.home_score === null ? null : fantasy(row[col + 1], index + 1),
                away_fantasy_score: result.away_score === null ? null : fantasy(row[col + 2], index + 1),
            });
        }
    }

    return matches;
}

export function parseFantasyScoreRows(rows) {
    const first = rows.findIndex(row => row.some(value => clean(value)));
    const columns = (rows[first] ?? []).map(header);
    const day = columns.findIndex(value => ['giornata', 'giornata serie a', 'giornata di serie a'].includes(value));
    const team = columns.indexOf('squadra');
    const score = columns.findIndex(value => ['fantapunteggio', 'fantapunti'].includes(value));
    if ([day, team, score].includes(-1)) {
        throw new Error('Inserisci le intestazioni Giornata, Squadra e Fantapunteggio nel primo foglio.');
    }

    const entries = rows.slice(first + 1).flatMap((row, index) => {
        if (!row.some(value => clean(value))) return [];
        const line = first + index + 2;
        const series_round = roundValue(row[day], line);
        const name = clean(row[team]);
        const fantasy_score = fantasy(row[score], line);
        if (!series_round || series_round > 38 || !name || fantasy_score === null) {
            throw new Error(`Riga ${line}: completa giornata (da 1 a 38), squadra e fantapunteggio.`);
        }
        return [{ series_round, team: name, fantasy_score }];
    });
    if (!entries.length) throw new Error('Il foglio non contiene fantapunteggi.');
    return entries;
}
