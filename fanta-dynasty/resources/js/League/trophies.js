import { competitions } from './fixtures';

export const trophyCompetitions = ['campionato', 'coppa', 'champions', 'europa'];
export const trophyName = competition => competitions[competition].name;
export const trophySeason = year => `${year}/${String(year + 1).slice(-2)}`;
