export const competitions = {
    campionato: { name: 'Campionato', event: '#eaf4d6', ink: '#355810', accent: '#559021' },
    champions: { name: 'Champions League', event: '#eaeaff', ink: '#303aa8', accent: '#4b54d5' },
    europa: { name: 'Europa League', event: '#fff0df', ink: '#844013', accent: '#c45c19' },
    coppa: { name: 'Coppa Italia', event: '#fcebf0', ink: '#8b2b4e', accent: '#ae3e63' },
};

export const dateLabel = date => new Intl.DateTimeFormat('it-IT', {
    dateStyle: 'long', timeZone: 'UTC',
}).format(new Date(date + 'T00:00:00Z'));

const pointsFormat = new Intl.NumberFormat('it-IT', { maximumFractionDigits: 2 });

export const matchLabel = fixture => fixture.is_formula ? fixture.home : `${fixture.home} – ${fixture.away}`;
export const isPending = fixture => !(fixture.played ?? (fixture.home_score != null));
export const scoreLabel = fixture => {
    if (fixture.is_formula) {
        return fixture.fantasy_score == null
            ? 'Da giocare'
            : `${pointsFormat.format(fixture.fantasy_score)} fantapunti`;
    }
    return fixture.home_score == null || fixture.away_score == null
        ? 'Da giocare'
        : `${pointsFormat.format(fixture.home_score)}–${pointsFormat.format(fixture.away_score)}`;
};

export function matchStyle(competition) {
    const { event, ink, accent } = competitions[competition];
    return { '--event-bg': event, '--event-ink': ink, '--event-accent': accent };
}
